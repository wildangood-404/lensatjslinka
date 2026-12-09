<?php

namespace App\Http\Controllers;

use App\Models\PumkPinjaman;
use App\Models\PumkBriSnapshotBulanan;
use App\Services\Pumk\PiutangCalculator;
use App\Services\Pumk\PumkCollectibilitySummaryService;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PumkOutstandingReportController extends Controller
{
    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const BRI_QUALITY_CATEGORIES = [
        'lancar' => 'Lancar',
        'kurang_lancar' => 'Kurang Lancar',
        'diragukan' => 'Diragukan',
        'macet' => 'Macet',
    ];

    private const BRI_KC_ALIASES = [
        'babadan' => 'KC Ponorogo',
        'ponorogo' => 'KC Ponorogo',
        'kartoharjo' => 'KC Madiun',
        'madiun' => 'KC Madiun',
        'magetan' => 'KC Magetan',
        'ngawi' => 'KC Ngawi',
        'banyuwangi' => 'KC Banyuwangi',
        'surakarta' => 'KC Surakarta',
        'solo' => 'KC Surakarta',
        'wonogiri' => 'KC Wonogiri',
    ];

    private const QUALITY_SQL = "CASE UPPER(TRIM(COALESCE(NULLIF(TRIM(kolektibilitas_bumn), ''), NULLIF(TRIM(kolektibilitas_label), ''), kolektibilitas_kode)))
        WHEN 'L' THEN 'lancar' WHEN 'LANCAR' THEN 'lancar'
        WHEN 'KL' THEN 'kurang_lancar' WHEN 'KURANG LANCAR' THEN 'kurang_lancar'
        WHEN 'D' THEN 'diragukan' WHEN 'DIRAGUKAN' THEN 'diragukan'
        WHEN 'M' THEN 'macet' WHEN 'MACET' THEN 'macet'
        ELSE NULL END";

    private const REALIZATION_SUM_SQL = 'COALESCE(SUM(COALESCE(jumlah_realisasi, pinjaman_sumber, 0)), 0)';

    private const OUTSTANDING_SUM_SQL = 'COALESCE(SUM(COALESCE(outstanding, saldo_piutang, 0)), 0)';

    private const QUALITY_CATEGORIES = [
        'lancar' => 'Lancar',
        'kurang_lancar' => 'Kurang Lancar',
        'diragukan' => 'Diragukan',
        'macet' => 'Macet',
        'bermasalah' => 'Bermasalah',
    ];

    private const PROBLEM_CATEGORIES = ['kurang_lancar', 'diragukan', 'macet', 'bermasalah'];

    public function __invoke(Request $request, PiutangCalculator $calculator): View
    {
        $sourceCategory = $request->routeIs('pumk-admin.umkm-binaan-bri.*', 'superadmin.umkm-binaan-bri.*') ? 'bri' : 'reguler';
        $pageTitle = $sourceCategory === 'bri'
            ? 'Report Outstanding UMKM Binaan Via BRI'
            : 'Report Outstanding UMKM Binaan';
        if ($sourceCategory === 'bri') {
            return $this->briSnapshotReport($request, $pageTitle);
        }

        $regions = [];
        $sectors = [];
        $totals = $this->emptyGroup('Total');
        $qualityTotals = $this->emptyAmounts();
        $qualityRows = [];
        $partnerSummaries = [];
        foreach (self::QUALITY_CATEGORIES as $category => $label) {
            $qualityRows[$category] = $this->emptyAmounts($label);
        }
        $unratedLoans = 0;

        $excludedSourceKeys = config('pumk.recap_excluded_source_keys', []);
        PumkPinjaman::query()
            ->where(function (Builder $query): void {
                $query->where(function (Builder $active): void {
                    $active->where('status', PumkPinjaman::STATUS_AKTIF)->where('is_active', true);
                })->orWhere('status', PumkPinjaman::STATUS_LUNAS);
            })
            ->when($excludedSourceKeys !== [], fn (Builder $query) => $query->whereNotIn('source_key', $excludedSourceKeys))
            ->whereHas('mitra', fn (Builder $query) => $query->where('kategori_binaan', $sourceCategory))
            ->with(['mitra.wilayah', 'mitra.sektorUsaha', 'saldoAwal', 'angsuran', 'rescheduleVersions'])
            ->chunkById(200, function ($loans) use (&$regions, &$sectors, &$totals, &$qualityRows, &$qualityTotals, &$unratedLoans, &$partnerSummaries, $calculator): void {
                foreach ($loans as $loan) {
                    $mitra = $loan->mitra;
                    $position = $calculator->hitungUntukPinjaman($loan);
                    $category = PumkCollectibilitySummaryService::normalizeCategory($position['kolektibilitas'] ?? null);
                    $principal = (string) ($position['sisa_pokok'] ?? '0.00');
                    $interest = (string) ($position['sisa_bunga'] ?? '0.00');
                    $mitraId = (int) $loan->mitra_id;
                    $legacyReschedules = collect([
                        $loan->reschedule_ke1,
                        $loan->reschedule_ke2,
                        $loan->reschedule_ke3,
                        $loan->reschedule_ke4,
                    ])->filter(fn ($value): bool => filled($value))->count();
                    $rescheduleCount = max($loan->rescheduleVersions->count(), $legacyReschedules);
                    $partnerSummaries[$mitraId] ??= [
                        'mitra_id' => $mitraId,
                        'nama_mitra' => $mitra->nama_mitra,
                        'reschedule_count' => 0,
                        'loan_total' => '0.00',
                        'outstanding_total' => '0.00',
                    ];
                    $partnerSummaries[$mitraId]['loan_total'] = bcadd(
                        $partnerSummaries[$mitraId]['loan_total'],
                        $this->decimalAmount($loan->pinjaman_pokok),
                        2,
                    );
                    $partnerSummaries[$mitraId]['outstanding_total'] = bcadd(
                        $partnerSummaries[$mitraId]['outstanding_total'],
                        $this->decimalAmount($position['total_sisa'] ?? null),
                        2,
                    );
                    $partnerSummaries[$mitraId]['reschedule_count'] = max(
                        $partnerSummaries[$mitraId]['reschedule_count'],
                        $rescheduleCount,
                    );
                    if ($rescheduleCount > 0) {
                        $this->addReschedule($totals, $mitraId, $rescheduleCount);
                    }

                    $this->addAmounts($totals, $mitraId, $principal, $interest);

                    $regionLabel = $mitra->kabupaten_kota
                        ?: $mitra->wilayah?->nama
                        ?: $mitra->wilayah_sumber
                        ?: 'Wilayah tidak diketahui';
                    $sectorLabel = $mitra->sektorUsaha?->nama
                        ?: $mitra->sektor_sumber
                        ?: $mitra->jenis_usaha
                        ?: 'Sektor tidak diketahui';

                    $regions[$regionLabel] ??= $this->emptyGroup($regionLabel);
                    $sectors[$sectorLabel] ??= $this->emptyGroup($sectorLabel);
                    $this->addAmounts($regions[$regionLabel], $mitraId, $principal, $interest);
                    $this->addAmounts($sectors[$sectorLabel], $mitraId, $principal, $interest);
                    if ($rescheduleCount > 0) {
                        $this->addReschedule($regions[$regionLabel], $mitraId, $rescheduleCount);
                        $this->addReschedule($sectors[$sectorLabel], $mitraId, $rescheduleCount);
                    }

                    if (isset(self::QUALITY_CATEGORIES[$category])) {
                        $this->addAmounts($qualityRows[$category], $mitraId, $principal, $interest);
                        $this->addAmounts($qualityTotals, $mitraId, $principal, $interest);
                        if ($rescheduleCount > 0) {
                            $this->addReschedule($qualityRows[$category], $mitraId, $rescheduleCount);
                            $this->addReschedule($qualityTotals, $mitraId, $rescheduleCount);
                        }
                    } else {
                        $unratedLoans++;
                    }

                    if (in_array($category, self::PROBLEM_CATEGORIES, true)) {
                        $this->addAmounts($totals['problem'], $mitraId, $principal, $interest);
                        $this->addAmounts($regions[$regionLabel]['problem'], $mitraId, $principal, $interest);
                        $this->addAmounts($sectors[$sectorLabel]['problem'], $mitraId, $principal, $interest);
                    }
                }
            });

        ksort($regions, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($sectors, SORT_NATURAL | SORT_FLAG_CASE);
        $partnerRows = array_values(array_map(function (array $partner): array {
            $partner['reschedule_label'] = $this->rescheduleLabel($partner['reschedule_count']);

            return $partner;
        }, $partnerSummaries));
        usort($partnerRows, static fn (array $left, array $right): int => strnatcasecmp($left['nama_mitra'], $right['nama_mitra']));
        $rescheduledPartners = array_filter(
            array_column($partnerSummaries, 'reschedule_count', 'mitra_id'),
            static fn (int $count): bool => $count > 0,
        );

        return view('pumk-admin.umkm-binaan.report-outstanding', [
            'pageTitle' => $pageTitle,
            'regionRows' => array_map($this->presentGroup(...), array_values($regions)),
            'regionTotal' => $this->presentGroup($totals),
            'sectorRows' => array_map($this->presentGroup(...), array_values($sectors)),
            'sectorTotal' => $this->presentGroup($totals),
            'qualityRows' => array_map($this->presentAmounts(...), array_values($qualityRows)),
            'qualityTotal' => $this->presentAmounts($qualityTotals, 'Total'),
            'unratedLoans' => $unratedLoans,
            'partnerRows' => $partnerRows,
            'rescheduleRows' => $this->rescheduleReportRows($partnerSummaries),
            'rescheduleSummary' => $this->rescheduleSummary($rescheduledPartners),
        ]);
    }

    private function briSnapshotReport(Request $request, string $pageTitle): View
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
        ]);
        if (array_key_exists('bulan', $filters) xor array_key_exists('tahun', $filters)) {
            throw ValidationException::withMessages([
                'bulan' => 'Pilih bulan dan tahun laporan secara bersamaan.',
            ]);
        }

        $periods = PumkBriSnapshotBulanan::query()
            ->select(['tahun', 'bulan'])
            ->distinct()
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();
        $latestPeriod = $periods->first();
        $selectedYear = (int) ($filters['tahun'] ?? $latestPeriod?->tahun ?? now()->year);
        $selectedMonth = (int) ($filters['bulan'] ?? $latestPeriod?->bulan ?? now()->month);
        $snapshotScope = static fn (): Builder => PumkBriSnapshotBulanan::query()
            ->where('tahun', $selectedYear)
            ->where('bulan', $selectedMonth);

        $sectorExpression = "COALESCE(NULLIF(TRIM(sektor_ekonomi_bumn), ''), 'Sektor tidak diketahui')";
        $regionRows = $this->briUnitGroups($snapshotScope);
        $sectorRows = $this->briSnapshotGroups($snapshotScope, $sectorExpression);

        $qualityGroups = $snapshotScope()
            ->selectRaw(self::QUALITY_SQL.' as quality')
            ->selectRaw('COUNT(DISTINCT mitra_id) as mitra_count')
            ->selectRaw(self::REALIZATION_SUM_SQL.' as realization')
            ->selectRaw(self::OUTSTANDING_SUM_SQL.' as outstanding')
            ->whereRaw('('.self::QUALITY_SQL.') IS NOT NULL')
            ->groupBy('quality')
            ->get()
            ->keyBy('quality');
        $qualityRows = [];
        foreach (self::BRI_QUALITY_CATEGORIES as $category => $label) {
            $aggregate = $qualityGroups->get($category);
            $qualityRows[] = [
                'label' => $label,
                'mitra_count' => (int) ($aggregate->mitra_count ?? 0),
                'realization' => $this->decimalAmount($aggregate->realization ?? '0'),
                'outstanding' => $this->decimalAmount($aggregate->outstanding ?? '0'),
            ];
        }

        $years = $periods->pluck('tahun')->map(fn ($year): int => (int) $year)->unique()->values();
        if (! $years->contains($selectedYear)) {
            $years->push($selectedYear);
        }

        return view('pumk-admin.bri.report-outstanding', [
            'pageTitle' => $pageTitle,
            'periods' => $periods,
            'months' => self::MONTHS,
            'years' => $years->sortDesc()->values(),
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'regionRows' => $regionRows,
            'regionTotal' => ['label' => 'Total', ...$this->totalBriRows($regionRows)],
            'sectorRows' => $sectorRows,
            'sectorTotal' => ['label' => 'Total', ...$this->totalBriRows($sectorRows)],
            'qualityRows' => $qualityRows,
            'qualityTotal' => ['label' => 'Total', ...$this->totalBriRows($qualityRows)],
        ]);
    }

    /** @return list<array{label:string,mitra_count:int,realization:string,outstanding:string}> */
    private function briSnapshotGroups(Closure $snapshotScope, string $groupExpression): array
    {
        return $snapshotScope()
            ->selectRaw($groupExpression.' as label')
            ->selectRaw('COUNT(DISTINCT mitra_id) as mitra_count')
            ->selectRaw(self::REALIZATION_SUM_SQL.' as realization')
            ->selectRaw(self::OUTSTANDING_SUM_SQL.' as outstanding')
            ->groupBy('label')
            ->orderBy('label')
            ->get()
            ->map(fn ($row): array => [
                'label' => (string) $row->label,
                'mitra_count' => (int) $row->mitra_count,
                'realization' => $this->decimalAmount($row->realization),
                'outstanding' => $this->decimalAmount($row->outstanding),
            ])
            ->all();
    }

    /**
     * @return list<array{label:string,kc_label:string,mitra_count:int,realization:string,outstanding:string}>
     */
    private function briUnitGroups(Closure $snapshotScope): array
    {
        $snapshotGroups = $snapshotScope()
            ->select(['kode_unit', 'bri_unit', 'kabupaten_kota', 'wilayah_sumber'])
            ->selectRaw('COUNT(DISTINCT mitra_id) as mitra_count')
            ->selectRaw(self::REALIZATION_SUM_SQL.' as realization')
            ->selectRaw(self::OUTSTANDING_SUM_SQL.' as outstanding')
            ->groupBy(['kode_unit', 'bri_unit', 'kabupaten_kota', 'wilayah_sumber'])
            ->get();
        $groups = [];

        foreach ($snapshotGroups as $snapshotGroup) {
            $unitLabel = trim((string) ($snapshotGroup->bri_unit
                ?: $snapshotGroup->kabupaten_kota
                ?: $snapshotGroup->wilayah_sumber
                ?: 'Unit BRI tidak diketahui'));
            $kcLabel = $this->resolveBriKc(
                $snapshotGroup->kode_unit,
                $snapshotGroup->bri_unit,
                $snapshotGroup->kabupaten_kota,
                $snapshotGroup->wilayah_sumber,
            );
            $key = mb_strtolower($kcLabel).'|'.mb_strtolower($unitLabel);
            $groups[$key] ??= [
                'label' => $unitLabel,
                'kc_label' => $kcLabel,
                'mitra_count' => 0,
                'realization' => '0.00',
                'outstanding' => '0.00',
            ];
            $groups[$key]['mitra_count'] += (int) $snapshotGroup->mitra_count;
            $groups[$key]['realization'] = bcadd($groups[$key]['realization'], $this->decimalAmount($snapshotGroup->realization), 2);
            $groups[$key]['outstanding'] = bcadd($groups[$key]['outstanding'], $this->decimalAmount($snapshotGroup->outstanding), 2);
        }

        $rows = array_values($groups);
        usort($rows, static fn (array $left, array $right): int => strnatcasecmp($left['kc_label'], $right['kc_label'])
            ?: strnatcasecmp($left['label'], $right['label']));

        return $rows;
    }

    private function resolveBriKc(
        ?string $kodeUnit,
        ?string $briUnit,
        ?string $kabupatenKota,
        ?string $wilayah,
    ): string {
        foreach ([$kodeUnit, $briUnit, $kabupatenKota, $wilayah] as $source) {
            if (! filled($source)) {
                continue;
            }

            $normalized = strtolower(trim(preg_replace('/[^a-z0-9]+/i', ' ', $source) ?? ''));
            foreach (self::BRI_KC_ALIASES as $alias => $kcName) {
                if (str_contains(' '.$normalized.' ', ' '.$alias.' ')) {
                    return $kcName;
                }
            }
        }

        return trim((string) ($kabupatenKota ?: $wilayah ?: 'KC tidak diketahui'));
    }

    /**
     * @param  list<array{label:string,mitra_count:int,realization:string,outstanding:string}>  $rows
     * @return array{mitra_count:int,realization:string,outstanding:string}
     */
    private function totalBriRows(array $rows): array
    {
        return array_reduce($rows, static fn (array $total, array $row): array => [
            'mitra_count' => $total['mitra_count'] + $row['mitra_count'],
            'realization' => bcadd($total['realization'], $row['realization'], 2),
            'outstanding' => bcadd($total['outstanding'], $row['outstanding'], 2),
        ], [
            'mitra_count' => 0,
            'realization' => '0.00',
            'outstanding' => '0.00',
        ]);
    }

    /**
     * @param array<int, int> $partners
     * @return array{total:int,once:int,twice:int,three_or_more:int}
     */
    private function rescheduleSummary(array $partners): array
    {
        return [
            'total' => count($partners),
            'once' => count(array_filter($partners, static fn (int $count): bool => $count === 1)),
            'twice' => count(array_filter($partners, static fn (int $count): bool => $count === 2)),
            'three_or_more' => count(array_filter($partners, static fn (int $count): bool => $count >= 3)),
        ];
    }

    /**
     * @param array<int, array{reschedule_count:int,loan_total:string,outstanding_total:string}> $partners
     * @return list<array{label:string,mitra_count:int,loan_total:string,outstanding_total:string,percentage:float,is_total:bool}>
     */
    private function rescheduleReportRows(array $partners): array
    {
        $categories = [
            'normal' => 'Tidak Reschedule / Normal',
            'once' => 'Reschedule 1x',
            'twice' => 'Reschedule 2x',
            'three_or_more' => 'Reschedule 3x atau lebih',
        ];
        $groups = [];
        foreach ($categories as $key => $label) {
            $groups[$key] = [
                'label' => $label,
                'mitra_count' => 0,
                'loan_total' => '0.00',
                'outstanding_total' => '0.00',
            ];
        }

        $totalLoan = '0.00';
        $totalOutstanding = '0.00';
        foreach ($partners as $partner) {
            $tier = match (true) {
                $partner['reschedule_count'] === 0 => 'normal',
                $partner['reschedule_count'] === 1 => 'once',
                $partner['reschedule_count'] === 2 => 'twice',
                default => 'three_or_more',
            };
            $groups[$tier]['mitra_count']++;
            $groups[$tier]['loan_total'] = bcadd($groups[$tier]['loan_total'], $partner['loan_total'], 2);
            $groups[$tier]['outstanding_total'] = bcadd($groups[$tier]['outstanding_total'], $partner['outstanding_total'], 2);
            $totalLoan = bcadd($totalLoan, $partner['loan_total'], 2);
            $totalOutstanding = bcadd($totalOutstanding, $partner['outstanding_total'], 2);
        }

        $partnerCount = count($partners);
        $rows = [];
        foreach ($groups as $group) {
            $rows[] = [
                ...$group,
                'percentage' => $partnerCount === 0 ? 0.0 : round($group['mitra_count'] / $partnerCount * 100, 1),
                'is_total' => false,
            ];
        }
        $rows[] = [
            'label' => 'Total',
            'mitra_count' => $partnerCount,
            'loan_total' => $totalLoan,
            'outstanding_total' => $totalOutstanding,
            'percentage' => $partnerCount === 0 ? 0.0 : 100.0,
            'is_total' => true,
        ];

        return $rows;
    }

    private function rescheduleLabel(int $count): string
    {
        return match (true) {
            $count === 0 => 'Tidak Reschedule / Normal',
            $count === 1 => 'Reschedule 1x',
            $count === 2 => 'Reschedule 2x',
            default => 'Reschedule 3x atau lebih',
        };
    }

    private function decimalAmount(mixed $amount): string
    {
        return bcadd((string) ($amount ?? '0'), '0', 2);
    }

    /** @return array<string, mixed> */
    private function emptyGroup(string $label): array
    {
        return [
            ...$this->emptyAmounts(),
            'label' => $label,
            'problem' => $this->emptyAmounts(),
        ];
    }

    /** @return array<string, mixed> */
    private function emptyAmounts(?string $label = null): array
    {
        return [
            'label' => $label,
            'mitra_ids' => [],
            'reschedule_levels' => [],
            'principal' => '0.00',
            'interest' => '0.00',
        ];
    }

    /** @param array<string, mixed> $group */
    private function addAmounts(array &$group, int $mitraId, string $principal, string $interest): void
    {
        $group['mitra_ids'][$mitraId] = true;
        $group['principal'] = bcadd($group['principal'], $principal, 2);
        $group['interest'] = bcadd($group['interest'], $interest, 2);
    }

    /** @param array<string, mixed> $group */
    private function addReschedule(array &$group, int $mitraId, int $count): void
    {
        $group['reschedule_levels'][$mitraId] = max($group['reschedule_levels'][$mitraId] ?? 0, $count);
    }

    /** @param array<string, mixed> $group
     * @return array{label:?string,mitra_count:int,principal:string,interest:string,problem_count?:int,problem_principal?:string,problem_interest?:string}
     */
    private function presentGroup(array $group): array
    {
        return [
            'label' => $group['label'],
            ...$this->presentAmounts($group),
            'problem_count' => count($group['problem']['mitra_ids']),
            'problem_principal' => $group['problem']['principal'],
            'problem_interest' => $group['problem']['interest'],
        ];
    }

    /** @param array<string, mixed> $amounts
     * @return array{label:?string,mitra_count:int,principal:string,interest:string}
     */
    private function presentAmounts(array $amounts, ?string $label = null): array
    {
        return [
            'label' => $label ?? $amounts['label'],
            'mitra_count' => count($amounts['mitra_ids']),
            'principal' => $amounts['principal'],
            'interest' => $amounts['interest'],
            'reschedule_once' => count(array_filter($amounts['reschedule_levels'], static fn (int $count): bool => $count === 1)),
            'reschedule_twice' => count(array_filter($amounts['reschedule_levels'], static fn (int $count): bool => $count === 2)),
            'reschedule_three_or_more' => count(array_filter($amounts['reschedule_levels'], static fn (int $count): bool => $count >= 3)),
        ];
    }
}
