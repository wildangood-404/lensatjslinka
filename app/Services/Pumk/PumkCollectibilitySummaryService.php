<?php

namespace App\Services\Pumk;

use App\Models\PumkPinjaman;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class PumkCollectibilitySummaryService
{
    private const CATEGORIES = ['lancar', 'kurang_lancar', 'diragukan', 'macet', 'bermasalah', 'lunas', 'belum_dinilai'];

    public function __construct(private readonly PiutangCalculator $calculator) {}

    /**
     * @param  array<string, mixed>  $filters  Validated list filters; status does not limit this summary.
     * @return array{nominal:array<string,string>,subtotal:string,unknown_balances:int,cache_differences:int,status_flag_mismatches:int}
     */
    public function summarize(array $filters, ?string $selectedCategory = null): array
    {
        if ($selectedCategory !== null && ! in_array($selectedCategory, self::CATEGORIES, true)) {
            throw new InvalidArgumentException('Kategori kolektibilitas tidak dikenal.');
        }

        $amounts = array_fill_keys(self::CATEGORIES, '0.00');
        $unknownBalances = 0;
        $cacheDifferences = 0;
        $scope = $this->ownerScope($filters);
        $statusFlagMismatches = $selectedCategory === null
            ? (clone $scope)
                ->where(fn (Builder $query) => $query
                    ->where(fn (Builder $active) => $active->where('status', PumkPinjaman::STATUS_AKTIF)->where('is_active', false))
                    ->orWhere(fn (Builder $inactive) => $inactive->where('status', '!=', PumkPinjaman::STATUS_AKTIF)->where('is_active', true)))
                ->count()
            : 0;

        $mitraLoans = [];
        $this->recapScope($scope)
            ->with(['saldoAwal', 'angsuran'])
            ->chunkById(200, function ($loans) use (&$mitraLoans): void {
                foreach ($loans as $loan) {
                    $position = $this->positionForLoan($loan);
                    $mitraId = (int) $loan->mitra_id;
                    $mitraLoans[$mitraId] ??= ['loans' => [], 'positions' => []];
                    $mitraLoans[$mitraId]['loans'][] = $loan;
                    $mitraLoans[$mitraId]['positions'][$loan->id] = $position;
                }
            });

        foreach ($mitraLoans as $mitraData) {
            $mitraCategory = $this->categoryForMitra($mitraData['loans'], $mitraData['positions']);
            if ($mitraCategory === null || ($selectedCategory !== null && $mitraCategory !== $selectedCategory)) {
                continue;
            }
            foreach ($mitraData['loans'] as $loan) {
                $position = $mitraData['positions'][$loan->id];
                if ($this->categoryForLoan($loan, $position) !== $mitraCategory) {
                    continue;
                }
                $amount = $position['balance'];
                $cacheDifferences += (int) $position['cache_difference'];
                if ($amount === null) {
                    $unknownBalances++;

                    continue;
                }
                $amounts[$mitraCategory] = bcadd($amounts[$mitraCategory], $position['raw_balance'] ?? $amount, 20);
            }
        }

        $rawSubtotal = array_reduce($amounts, fn (string $sum, string $amount): string => bcadd($sum, $amount, 20), '0.00');

        return [
            'nominal' => array_map(PumkDecimal::roundCents(...), $amounts),
            'subtotal' => PumkDecimal::roundCents($rawSubtotal),
            'unknown_balances' => $unknownBalances,
            'cache_differences' => $cacheDifferences,
            'status_flag_mismatches' => $statusFlagMismatches,
        ];
    }

    /** The audit, filter, and footer use one read-only financial position.
     * @return array{category:string,balance:?string,raw_balance:?string,cache_difference:bool}
     */
    public function positionForLoan(PumkPinjaman $loan): array
    {
        $loan->loadMissing(['saldoAwal', 'angsuran']);
        if (! $this->hasCardComponents($loan)) {
            return ['category' => 'belum_dinilai', 'balance' => null, 'raw_balance' => null, 'cache_difference' => false];
        }
        $calculated = $this->calculator->hitungUntukPinjaman($loan);
        $balance = (string) $calculated['total_sisa'];
        $cached = $loan->total_sisa === null ? null : (string) $loan->total_sisa;

        return [
            'category' => self::normalizeCategory($calculated['kolektibilitas']),
            'balance' => $balance,
            'raw_balance' => (string) $calculated['total_sisa_raw'],
            'cache_difference' => $cached === null || bccomp($cached, $balance, 2) !== 0,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $position  A previously calculated loan position, when available.
     */
    public function categoryForLoan(PumkPinjaman $loan, ?array $position = null): string
    {
        if ($loan->status === PumkPinjaman::STATUS_LUNAS) {
            return 'lunas';
        }

        $position ??= $this->positionForLoan($loan);
        $balance = $position['balance'] ?? $position['total_sisa'] ?? null;
        if ($balance !== null && bccomp((string) $balance, '0.00', 2) === 0) {
            return 'lunas';
        }

        return array_key_exists('category', $position)
            ? (string) $position['category']
            : self::normalizeCategory(isset($position['kolektibilitas']) ? (string) $position['kolektibilitas'] : null);
    }

    /**
     * Klasifikasi mitra bersifat mutual-exclusive.
     * Mitra lunas hanya jika seluruh pinjaman recap-nya berstatus lunas atau bersaldo nol.
     * Jika ada pinjaman aktif, kategori mitra diambil dari kategori aktif risiko tertinggi.
     *
     * @param iterable<PumkPinjaman> $loans
     * @param array<int, array<string, mixed>>|null $positions
     */
    public function categoryForMitra(iterable $loans, ?array $positions = null): ?string
    {
        $loanList = $loans instanceof \Illuminate\Support\Collection ? $loans : collect($loans);
        if ($loanList->isEmpty()) {
            return null;
        }

        $categories = [];
        $positions ??= [];
        foreach ($loanList as $loan) {
            $position = $positions[(int) $loan->id] ?? null;
            $categories[] = $this->categoryForLoan($loan, $position);
        }

        $activeCategories = array_values(array_filter(
            $categories,
            static fn (string $category): bool => $category !== 'lunas',
        ));
        if ($activeCategories === []) {
            return 'lunas';
        }

        $riskRank = [
            'lancar' => 1,
            'kurang_lancar' => 2,
            'diragukan' => 3,
            'macet' => 4,
            'bermasalah' => 5,
        ];
        usort($activeCategories, static fn (string $left, string $right): int =>
            ($riskRank[$right] ?? 0) <=> ($riskRank[$left] ?? 0));

        return $activeCategories[0] !== 'belum_dinilai'
            ? $activeCategories[0]
            : 'belum_dinilai';
    }

    /**
     * @param  array<string, mixed>|null  $position  A previously calculated loan position, when available.
     */
    public function categoryLabelForLoan(PumkPinjaman $loan, ?array $position = null): string
    {
        return match ($this->categoryForLoan($loan, $position)) {
            'lunas' => 'Lunas',
            'lancar' => 'Lancar',
            'kurang_lancar' => 'Kurang Lancar',
            'diragukan' => 'Diragukan',
            'macet' => 'Macet',
            'bermasalah' => 'Bermasalah',
            default => 'Belum Dinilai',
        };
    }

    /** Match the table to the same financial category policy as the footer.
     * @param  array<string,mixed>  $filters
     * @return list<int>
     */
    public function matchingLoanIds(array $filters, string $category, string $mitraCategory = 'reguler'): array
    {
        if (! in_array($category, self::CATEGORIES, true)) {
            throw new InvalidArgumentException('Kategori kolektibilitas tidak dikenal.');
        }
        $mitraLoans = [];
        $this->recapScope($this->ownerScope($filters, $mitraCategory))
            ->with(['saldoAwal', 'angsuran'])
            ->chunkById(200, function ($loans) use (&$mitraLoans): void {
                foreach ($loans as $loan) {
                    $position = $this->positionForLoan($loan);
                    $mitraId = (int) $loan->mitra_id;
                    $mitraLoans[$mitraId] ??= ['loans' => [], 'positions' => []];
                    $mitraLoans[$mitraId]['loans'][] = $loan;
                    $mitraLoans[$mitraId]['positions'][$loan->id] = $position;
                }
            });

        $ids = [];
        foreach ($mitraLoans as $mitraData) {
            $mitraCategoryValue = $this->categoryForMitra($mitraData['loans'], $mitraData['positions']);
            if ($mitraCategoryValue !== $category) {
                continue;
            }
            foreach ($mitraData['loans'] as $loan) {
                $loanCategory = $this->categoryForLoan($loan, $mitraData['positions'][$loan->id] ?? null);
                if ($loanCategory === $mitraCategoryValue) {
                    $ids[] = $loan->id;
                }
            }
        }

        return $ids;
    }

    /**
     * The category-filtered list needs matching IDs and a footer for the same
     * scope. Calculate each loan only once during this read-only operation.
     *
     * @param  array<string, mixed>  $filters
     * @return array{ids:list<int>,summary:array{nominal:array<string,string>,subtotal:string,unknown_balances:int,cache_differences:int,status_flag_mismatches:int}}
     */
    public function matchingLoanIdsWithSummary(
        array $filters,
        string $category,
        string $mitraCategory = 'reguler',
        ?string $rescheduleStatus = null,
    ): array
    {
        if (! in_array($category, self::CATEGORIES, true)) {
            throw new InvalidArgumentException('Kategori kolektibilitas tidak dikenal.');
        }

        $mitraLoans = [];
        $amounts = array_fill_keys(self::CATEGORIES, '0.00');
        $unknownBalances = 0;
        $cacheDifferences = 0;
        $this->recapScope($this->ownerScope($filters, $mitraCategory))
            ->with(['saldoAwal', 'angsuran', 'rescheduleVersions', 'mitra'])
            ->chunkById(200, function ($loans) use (&$mitraLoans): void {
                foreach ($loans as $loan) {
                    $position = $this->positionForLoan($loan);
                    $mitraId = (int) $loan->mitra_id;
                    $mitraLoans[$mitraId] ??= ['loans' => [], 'positions' => []];
                    $mitraLoans[$mitraId]['loans'][] = $loan;
                    $mitraLoans[$mitraId]['positions'][$loan->id] = $position;
                }
            });

        $ids = [];
        foreach ($mitraLoans as $mitraData) {
            $mitraCategoryValue = $this->categoryForMitra($mitraData['loans'], $mitraData['positions']);
            if ($mitraCategoryValue !== $category) {
                continue;
            }
            foreach ($mitraData['loans'] as $loan) {
                $position = $mitraData['positions'][$loan->id];
                $loanCategory = $this->categoryForLoan($loan, $position);
                if ($loanCategory !== $mitraCategoryValue) {
                    continue;
                }
                if ($rescheduleStatus !== null
                    && PumkRescheduleStatus::statusForLoan($loan, (string) ($loan->mitra?->nama_mitra ?? '')) !== $rescheduleStatus) {
                    continue;
                }
                $ids[] = $loan->id;
                $amount = $position['balance'];
                $cacheDifferences += (int) $position['cache_difference'];
                if ($amount === null) {
                    $unknownBalances++;

                    continue;
                }
                $amounts[$category] = bcadd($amounts[$category], $position['raw_balance'] ?? $amount, 20);
            }
        }

        $summary = $this->summarize($filters, $category);
        $summary['status_flag_mismatches'] = 0;

        return [
            'ids' => $ids,
            'summary' => $summary,
        ];
    }

    /** @param array<string, mixed> $filters */
    private function ownerScope(array $filters, string $mitraCategory = 'reguler'): Builder
    {
        return PumkPinjaman::query()->whereHas('mitra', function (Builder $query) use ($filters, $mitraCategory): void {
            $query->where('kategori_binaan', $mitraCategory);
            if (filled($filters['q'] ?? null)) {
                $query->where('nama_mitra', 'like', '%'.trim((string) $filters['q']).'%');
            }
            if (filled($filters['wilayah'] ?? null)) {
                $location = trim((string) $filters['wilayah']);
                $query->where(function (Builder $locationQuery) use ($location): void {
                    $locationQuery
                        ->where('kabupaten_kota', 'like', '%'.$location.'%')
                        ->orWhere('provinsi', 'like', '%'.$location.'%')
                        ->orWhere('wilayah_sumber', 'like', '%'.$location.'%')
                        ->when(ctype_digit($location), fn (Builder $query) => $query->orWhere('wilayah_id', (int) $location))
                        ->orWhereHas('wilayah', fn ($region) => $region->where('nama', 'like', '%'.$location.'%'));
                });
            }
            if (filled($filters['sektor'] ?? null)) {
                $query->where('sektor_usaha_id', $filters['sektor']);
            }
        });
    }

    private function recapScope(Builder $scope): Builder
    {
        $excluded = config('pumk.recap_excluded_source_keys', []);
        if ($excluded !== []) {
            $scope->whereNotIn('source_key', $excluded);
        }

        return $scope->where(fn (Builder $query) => $query
            ->where(fn (Builder $active) => $active->where('status', PumkPinjaman::STATUS_AKTIF)->where('is_active', true))
            ->orWhere('status', PumkPinjaman::STATUS_LUNAS));
    }

    public function isIncluded(PumkPinjaman $loan): bool
    {
        return (($loan->status === PumkPinjaman::STATUS_AKTIF && $loan->is_active)
            || $loan->status === PumkPinjaman::STATUS_LUNAS)
            && ! in_array($loan->source_key, config('pumk.recap_excluded_source_keys', []), true);
    }

    private function hasCardComponents(PumkPinjaman $loan): bool
    {
        $baseline = $loan->baseline_sumber ?? ['sisa_pokok' => $loan->sisa_pokok, 'sisa_bunga' => $loan->sisa_bunga];

        return (($loan->source_updated_at !== null && isset($baseline['sisa_pokok'])) || $loan->pinjaman_pokok !== null)
            && (($loan->source_updated_at !== null && isset($baseline['sisa_bunga'])) || $loan->pinjaman_bunga !== null);
    }

    public static function normalizeCategory(?string $value): string
    {
        return match (str_replace([' ', '-'], '_', strtolower(trim((string) $value)))) {
            'l', 'lancar' => 'lancar',
            'kl', 'kurang_lancar' => 'kurang_lancar',
            'd', 'diragukan' => 'diragukan',
            'm', 'macet' => 'macet',
            'bermasalah' => 'bermasalah',
            default => 'belum_dinilai',
        };
    }
}
