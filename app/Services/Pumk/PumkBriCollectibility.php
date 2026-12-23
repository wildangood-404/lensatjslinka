<?php

namespace App\Services\Pumk;

use App\Models\PumkBriSnapshotBulanan;
use Illuminate\Support\Collection;

final class PumkBriCollectibility
{
    private const LABELS = [
        'lancar' => 'Lancar',
        'kurang_lancar' => 'Kurang Lancar',
        'diragukan' => 'Diragukan',
        'macet' => 'Macet',
        'lunas' => 'Lunas',
    ];

    private const RISK_RANKS = [
        'lancar' => 1,
        'kurang_lancar' => 2,
        'diragukan' => 3,
        'macet' => 4,
    ];

    /** @return array<string, string> */
    public static function options(): array
    {
        return self::LABELS;
    }

    /** @param iterable<PumkBriSnapshotBulanan> $snapshots */
    public static function categoryForSnapshots(iterable $snapshots): ?string
    {
        $snapshots = $snapshots instanceof Collection ? $snapshots : collect($snapshots);
        if ($snapshots->isEmpty()) {
            return null;
        }

        $totalOutstanding = '0.00';
        $allSettled = true;
        $activeCategories = [];
        foreach ($snapshots as $snapshot) {
            $outstanding = (string) ($snapshot->outstanding ?? $snapshot->saldo_piutang ?? '0.00');
            $totalOutstanding = bcadd($totalOutstanding, $outstanding, 2);
            $settled = $snapshot->tanggal_lunas !== null;
            $allSettled = $allSettled && $settled;
            if (! $settled && bccomp($outstanding, '0.00', 2) > 0) {
                $category = self::categoryFromQuality($snapshot);
                if ($category !== null) {
                    $activeCategories[] = $category;
                }
            }
        }

        if (bccomp($totalOutstanding, '0.00', 2) === 0 || $allSettled) {
            return 'lunas';
        }

        if ($activeCategories === []) {
            foreach ($snapshots as $snapshot) {
                $category = self::categoryFromQuality($snapshot);
                if ($category !== null) {
                    $activeCategories[] = $category;
                }
            }
        }

        if ($activeCategories === []) {
            return null;
        }

        usort($activeCategories, static fn (string $left, string $right): int =>
            (self::RISK_RANKS[$right] ?? 0) <=> (self::RISK_RANKS[$left] ?? 0));

        return $activeCategories[0];
    }

    /** @param iterable<PumkBriSnapshotBulanan> $snapshots */
    public static function labelForSnapshots(iterable $snapshots): string
    {
        $category = self::categoryForSnapshots($snapshots);

        return $category === null ? 'Belum dinilai' : self::LABELS[$category];
    }

    private static function categoryFromQuality(PumkBriSnapshotBulanan $snapshot): ?string
    {
        $value = collect([
            $snapshot->kolektibilitas_bumn,
            $snapshot->kolektibilitas_label,
            $snapshot->kolektibilitas_kode,
        ])->first(fn ($candidate): bool => filled($candidate));

        return match (strtoupper(trim((string) $value))) {
            'L', 'LANCAR' => 'lancar',
            'KL', 'KURANG LANCAR', 'KURANG_LANCAR' => 'kurang_lancar',
            'D', 'DIRAGUKAN' => 'diragukan',
            'M', 'MACET' => 'macet',
            default => null,
        };
    }
}
