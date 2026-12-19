<?php

namespace App\Services\Pumk;

use App\Models\PumkPinjaman;
use Illuminate\Database\Eloquent\Builder;

final class PumkRescheduleStatus
{
    private const LABELS = [
        'normal' => 'Normal',
        'reschedule_1' => 'Reschedule 1',
        'reschedule_2' => 'Reschedule 2',
        'reschedule_3' => 'Reschedule 3',
        'reconditioning' => 'Reconditioning',
    ];

    private const RESCHEDULE_RANKS = [
        'reschedule_1' => 1,
        'reschedule_2' => 2,
        'reschedule_3' => 3,
    ];

    private const LEGACY_COUNT_SQL = '(CASE WHEN NULLIF(TRIM(reschedule_ke1), \'\') IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN NULLIF(TRIM(reschedule_ke2), \'\') IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN NULLIF(TRIM(reschedule_ke3), \'\') IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN NULLIF(TRIM(reschedule_ke4), \'\') IS NOT NULL THEN 1 ELSE 0 END)';

    public static function options(): array
    {
        return self::LABELS;
    }

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? self::LABELS['normal'];
    }

    public static function countForLoan(PumkPinjaman $loan, ?string $mitraName): int
    {
        $loan->loadMissing('rescheduleVersions');
        $mitraName = $mitraName ?? '';
        $legacyCount = collect([
            $loan->reschedule_ke1,
            $loan->reschedule_ke2,
            $loan->reschedule_ke3,
            $loan->reschedule_ke4,
        ])->filter(fn ($value): bool => filled($value))->count();
        $explicitCount = self::RESCHEDULE_RANKS[$loan->status_reschedule] ?? 0;

        return max(
            $legacyCount,
            $loan->rescheduleVersions->count(),
            self::countInName($mitraName),
            $explicitCount,
        );
    }

    public static function statusForLoan(PumkPinjaman $loan, ?string $mitraName, ?int $rescheduleCount = null): string
    {
        $mitraName = $mitraName ?? '';

        if ($loan->status_reschedule === 'reconditioning' || self::isReconditioningName($mitraName)) {
            return 'reconditioning';
        }

        $count = $rescheduleCount ?? self::countForLoan($loan, $mitraName);

        return match (true) {
            $count >= 3 => 'reschedule_3',
            $count === 2 => 'reschedule_2',
            $count === 1 => 'reschedule_1',
            in_array($loan->status_reschedule, array_keys(self::LABELS), true) => $loan->status_reschedule,
            default => 'normal',
        };
    }

    public static function merge(string $current, string $next): string
    {
        if ($current === 'reconditioning' || $next === 'reconditioning') {
            return 'reconditioning';
        }

        $currentRank = self::RESCHEDULE_RANKS[$current] ?? 0;
        $nextRank = self::RESCHEDULE_RANKS[$next] ?? 0;

        return $nextRank > $currentRank ? $next : $current;
    }

    public static function constrainQuery(Builder $query, string $status): Builder
    {
        if ($status === 'reconditioning') {
            return $query->where(function (Builder $condition): void {
                $condition->where('status_reschedule', 'reconditioning')
                    ->orWhereHas('mitra', fn (Builder $mitra) => self::whereReconditioningName($mitra));
            });
        }

        if ($status === 'normal') {
            return $query
                ->where(fn (Builder $condition) => $condition->whereNull('status_reschedule')->orWhere('status_reschedule', 'normal'))
                ->whereRaw(self::LEGACY_COUNT_SQL.' = 0')
                ->has('rescheduleVersions', '=', 0)
                ->whereDoesntHave('mitra', fn (Builder $mitra) => self::whereRescheduleNameAtLeast($mitra, 1))
                ->whereDoesntHave('mitra', fn (Builder $mitra) => self::whereReconditioningName($mitra));
        }

        $rank = self::RESCHEDULE_RANKS[$status] ?? null;
        abort_if($rank === null, 422, 'Status reschedule tidak valid.');
        self::whereEvidenceAtLeast($query, $rank);

        $higherStatuses = array_keys(array_filter(
            self::RESCHEDULE_RANKS,
            static fn (int $value): bool => $value > $rank,
        ));
        if ($higherStatuses !== []) {
            $query->where(fn (Builder $condition) => $condition
                ->whereNull('status_reschedule')
                ->orWhereNotIn('status_reschedule', $higherStatuses));
            $query->whereRaw(self::LEGACY_COUNT_SQL.' < ?', [$rank + 1])
                ->has('rescheduleVersions', '<', $rank + 1)
                ->whereDoesntHave('mitra', fn (Builder $mitra) => self::whereRescheduleNameAtLeast($mitra, $rank + 1));
        }

        return $query
            ->where(fn (Builder $condition) => $condition->whereNull('status_reschedule')->orWhere('status_reschedule', '!=', 'reconditioning'))
            ->whereDoesntHave('mitra', fn (Builder $mitra) => self::whereReconditioningName($mitra));
    }

    private static function countInName(string $name): int
    {
        preg_match_all('/reschedul\w*[\s_-]*(?:ke[\s_-]*)?(\d+)\s*x?/iu', $name, $matches);

        return $matches[1] === [] ? 0 : max(array_map('intval', $matches[1]));
    }

    private static function isReconditioningName(string $name): bool
    {
        return str_contains(mb_strtolower($name), 'recondition');
    }

    private static function whereEvidenceAtLeast(Builder $query, int $rank): void
    {
        $statuses = array_keys(array_filter(
            self::RESCHEDULE_RANKS,
            static fn (int $value): bool => $value >= $rank,
        ));
        $query->where(function (Builder $condition) use ($rank, $statuses): void {
            $condition->whereIn('status_reschedule', $statuses)
                ->orWhereRaw(self::LEGACY_COUNT_SQL.' >= ?', [$rank])
                ->orHas('rescheduleVersions', '>=', $rank)
                ->orWhereHas('mitra', fn (Builder $mitra) => self::whereRescheduleNameAtLeast($mitra, $rank));
        });
    }

    private static function whereRescheduleNameAtLeast(Builder $query, int $rank): void
    {
        $patterns = [];
        for ($count = $rank; $count <= 99; $count++) {
            $patterns[] = '%reschedul%ke '.$count.'%';
            $patterns[] = '%reschedul%'.$count.'x%';
        }

        $query->where(function (Builder $condition) use ($patterns): void {
            foreach ($patterns as $pattern) {
                $condition->orWhereRaw('LOWER(nama_mitra) LIKE ?', [$pattern]);
            }
        });
    }

    private static function whereReconditioningName(Builder $query): void
    {
        $query->whereRaw('LOWER(nama_mitra) LIKE ?', ['%recondition%']);
    }
}
