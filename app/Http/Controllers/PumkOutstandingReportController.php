<?php

namespace App\Http\Controllers;

use App\Models\PumkPinjaman;
use App\Models\PumkBriSnapshotBulanan;
use App\Services\Pumk\PiutangCalculator;
use App\Services\Pumk\PumkBriCollectibility;
use App\Services\Pumk\PumkCollectibilitySummaryService;
use App\Services\Pumk\PumkRescheduleStatus;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\StreamedResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PumkOutstandingReportController extends Controller
{
    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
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

    private const REALIZATION_SUM_SQL = 'COALESCE(SUM(COALESCE(jumlah_realisasi, pinjaman_sumber, 0)), 0)';

    private const OUTSTANDING_SUM_SQL = 'COALESCE(SUM(COALESCE(outstanding, saldo_piutang, 0)), 0)';

    private const QUALITY_CATEGORIES = [
        'lancar' => 'Lancar',
        'kurang_lancar' => 'Kurang Lancar',
        'diragukan' => 'Diragukan',
        'macet' => 'Macet',
        'bermasalah' => 'Bermasalah',
        'lunas' => 'Lunas',
    ];

    private const PROBLEM_CATEGORIES = ['kurang_lancar', 'diragukan', 'macet', 'bermasalah'];

    public function __invoke(
        Request $request,
        PiutangCalculator $calculator,
        PumkCollectibilitySummaryService $collectibilitySummary,
    ): View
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
        $qualityPartnerGroups = [];
        $partnerSummaries = [];
        $mitraQualityLoans = [];
        foreach (self::QUALITY_CATEGORIES as $category => $label) {
            $qualityRows[$category] = $this->emptyAmounts($label);
            $qualityPartnerGroups[$category] = [];
        }
        $unratedLoans = 0;
        $profileRoute = $request->routeIs('superadmin.*')
            ? 'superadmin.pumk.kartu'
            : 'pumk-admin.umkm-binaan.show';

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
            ->chunkById(200, function ($loans) use (&$regions, &$sectors, &$totals, &$qualityRows, &$qualityPartnerGroups, &$qualityTotals, &$unratedLoans, &$partnerSummaries, &$mitraQualityLoans, $calculator, $collectibilitySummary, $profileRoute): void {
                foreach ($loans as $loan) {
                    $mitra = $loan->mitra;
                    $position = $calculator->hitungUntukPinjaman($loan);
                    $category = $collectibilitySummary->categoryForLoan($loan, $position);
                    $principal = (string) ($position['sisa_pokok'] ?? '0.00');
                    $interest = (string) ($position['sisa_bunga'] ?? '0.00');
                    $mitraId = (int) $loan->mitra_id;
                    $rescheduleCount = PumkRescheduleStatus::countForLoan($loan, $mitra->nama_mitra);
                    $rescheduleStatus = PumkRescheduleStatus::statusForLoan($loan, $mitra->nama_mitra, $rescheduleCount);
                    $partnerSummaries[$mitraId] ??= [
                        'mitra_id' => $mitraId,
                        'nama_mitra' => $mitra->nama_mitra,
                        'reschedule_count' => 0,
                        'reschedule_status' => 'normal',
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
                    $partnerSummaries[$mitraId]['reschedule_status'] = PumkRescheduleStatus::merge(
                        $partnerSummaries[$mitraId]['reschedule_status'],
                        $rescheduleStatus,
                    );
                    if ($rescheduleCount > 0) {
                        $this->addReschedule($totals, $mitraId, $rescheduleCount);
                    }

                    $this->addAmounts($totals, $mitraId, $principal, $interest);

                    $regionLabel = $this->normalizeReportLabel(
                        $mitra->kabupaten_kota
                            ?: $mitra->wilayah?->nama
                            ?: $mitra->wilayah_sumber
                            ?: 'Wilayah tidak diketahui',
                    );
                    $sectorLabel = $this->normalizeReportLabel(
                        $mitra->sektorUsaha?->nama
                            ?: $mitra->sektor_sumber
                            ?: $mitra->jenis_usaha
                            ?: 'Sektor tidak diketahui',
                    );

                    $regions[$regionLabel] ??= $this->emptyGroup($regionLabel);
                    $sectors[$sectorLabel] ??= $this->emptyGroup($sectorLabel);
                    $this->addAmounts($regions[$regionLabel], $mitraId, $principal, $interest);
                    $this->addAmounts($sectors[$sectorLabel], $mitraId, $principal, $interest);
                    if ($rescheduleCount > 0) {
                        $this->addReschedule($regions[$regionLabel], $mitraId, $rescheduleCount);
                        $this->addReschedule($sectors[$sectorLabel], $mitraId, $rescheduleCount);
                    }

                    $qualityPartnerGroups[$category][$mitraId] ??= [
                        'mitra_id' => $mitraId,
                        'nama_mitra' => $mitra->nama_mitra,
                        'wilayah' => $regionLabel,
                        'sektor_usaha' => $sectorLabel,
                        'status_pinjaman' => [],
                        'status_reschedule' => 'normal',
                        'pokok_piutang' => '0.00',
                        'bunga' => '0.00',
                        'profile_url' => route($profileRoute, $mitraId),
                    ];
                    $qualityPartnerGroups[$category][$mitraId]['pokok_piutang'] = bcadd(
                        $qualityPartnerGroups[$category][$mitraId]['pokok_piutang'],
                        $principal,
                        2,
                    );
                    $qualityPartnerGroups[$category][$mitraId]['bunga'] = bcadd(
                        $qualityPartnerGroups[$category][$mitraId]['bunga'],
                        $interest,
                        2,
                    );
                    $qualityPartnerGroups[$category][$mitraId]['status_pinjaman'][$loan->status] = match ($loan->status) {
                        PumkPinjaman::STATUS_AKTIF => 'Aktif',
                        PumkPinjaman::STATUS_LUNAS => 'Lunas',
                        default => 'Tidak diketahui',
                    };
                    $qualityPartnerGroups[$category][$mitraId]['status_reschedule'] = PumkRescheduleStatus::merge(
                        $qualityPartnerGroups[$category][$mitraId]['status_reschedule'],
                        $rescheduleStatus,
                    );

                    $mitraQualityLoans[$mitraId] ??= [
                        'mitra' => $mitra,
                        'loans' => [],
                        'positions' => [],
                    ];
                    $mitraQualityLoans[$mitraId]['loans'][] = $loan;
                    $mitraQualityLoans[$mitraId]['positions'][$loan->id] = $position;
                    if (in_array($category, self::PROBLEM_CATEGORIES, true)) {
                        $this->addAmounts($totals['problem'], $mitraId, $principal, $interest);
                        $this->addAmounts($regions[$regionLabel]['problem'], $mitraId, $principal, $interest);
                        $this->addAmounts($sectors[$sectorLabel]['problem'], $mitraId, $principal, $interest);
                    }

                    $this->addAmounts($qualityRows[$category], $mitraId, $principal, $interest);
                    $this->addAmounts($qualityTotals, $mitraId, $principal, $interest);
                }
            });

        // Wilayah dan sektor harus dihitung satu kali per mitra dari hasil klasifikasi
        // mutual-exclusive yang sama dengan tabel Rekapitulasi Kualitas Piutang.
        $regions = [];
        $sectors = [];
        $totals = $this->emptyGroup('Total');
        foreach ($mitraQualityLoans as $mitraId => $mitraQuality) {
            $mitra = $mitraQuality['mitra'];
            $category = $collectibilitySummary->categoryForMitra(
                $mitraQuality['loans'],
                $mitraQuality['positions'],
            );
            if (! isset(self::QUALITY_CATEGORIES[$category])) {
                $unratedLoans += count($mitraQuality['loans']);

                continue;
            }

            $principal = '0.00';
            $interest = '0.00';
            $statusPinjaman = [];
            $statusReschedule = 'normal';
            $rescheduleCountMax = 0;
            $regionLabel = $this->normalizeReportLabel(
                $mitra->kabupaten_kota
                    ?: $mitra->wilayah?->nama
                    ?: $mitra->wilayah_sumber
                    ?: 'Wilayah tidak diketahui',
            );
            $sectorLabel = $this->normalizeReportLabel(
                $mitra->sektorUsaha?->nama
                    ?: $mitra->sektor_sumber
                    ?: $mitra->jenis_usaha
                    ?: 'Sektor tidak diketahui',
            );

            foreach ($mitraQuality['loans'] as $loan) {
                $loanCategory = $collectibilitySummary->categoryForLoan(
                    $loan,
                    $mitraQuality['positions'][$loan->id] ?? null,
                );
                if ($loanCategory !== $category) {
                    continue;
                }
                $position = $mitraQuality['positions'][$loan->id];
                $loanPrincipal = (string) ($position['sisa_pokok'] ?? '0.00');
                $loanInterest = (string) ($position['sisa_bunga'] ?? '0.00');
                $principal = bcadd($principal, $loanPrincipal, 2);
                $interest = bcadd($interest, $loanInterest, 2);
                $statusPinjaman[$loan->status] = match ($loan->status) {
                    PumkPinjaman::STATUS_AKTIF => 'Aktif',
                    PumkPinjaman::STATUS_LUNAS => 'Lunas',
                    default => 'Tidak diketahui',
                };
                $rescheduleCount = PumkRescheduleStatus::countForLoan($loan, $mitra->nama_mitra);
                $rescheduleCountMax = max($rescheduleCountMax, $rescheduleCount);
                $statusReschedule = PumkRescheduleStatus::merge(
                    $statusReschedule,
                    PumkRescheduleStatus::statusForLoan($loan, $mitra->nama_mitra, $rescheduleCount),
                );
            }

            $this->addAmounts($totals, $mitraId, $principal, $interest);
            $regions[$regionLabel] ??= $this->emptyGroup($regionLabel);
            $sectors[$sectorLabel] ??= $this->emptyGroup($sectorLabel);
            $this->addAmounts($regions[$regionLabel], $mitraId, $principal, $interest);
            $this->addAmounts($sectors[$sectorLabel], $mitraId, $principal, $interest);
            if ($category === 'lunas') {
                $this->addLunas($totals, $mitraId, $principal, $interest);
                $this->addLunas($regions[$regionLabel], $mitraId, $principal, $interest);
                $this->addLunas($sectors[$sectorLabel], $mitraId, $principal, $interest);
            } else {
                $this->addActive($totals, $mitraId, $principal, $interest);
                $this->addActive($regions[$regionLabel], $mitraId, $principal, $interest);
                $this->addActive($sectors[$sectorLabel], $mitraId, $principal, $interest);
            }
            if ($rescheduleCountMax > 0) {
                $this->addReschedule($totals, $mitraId, $rescheduleCountMax);
                $this->addReschedule($regions[$regionLabel], $mitraId, $rescheduleCountMax);
                $this->addReschedule($sectors[$sectorLabel], $mitraId, $rescheduleCountMax);
            }
            if (in_array($category, self::PROBLEM_CATEGORIES, true)) {
                $this->addAmounts($totals['problem'], $mitraId, $principal, $interest);
                $this->addAmounts($regions[$regionLabel]['problem'], $mitraId, $principal, $interest);
                $this->addAmounts($sectors[$sectorLabel]['problem'], $mitraId, $principal, $interest);
            }

            if ($rescheduleCountMax > 0) {
                $this->addReschedule($qualityRows[$category], $mitraId, $rescheduleCountMax);
                $this->addReschedule($qualityTotals, $mitraId, $rescheduleCountMax);
            }
        }

        ksort($regions, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($sectors, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($qualityPartnerGroups as $category => $partners) {
            $groupRows = array_map(static function (array $partner): array {
                if (is_array($partner['status_pinjaman'])) {
                    $partner['status_pinjaman'] = implode(' / ', array_values($partner['status_pinjaman']));
                }
                $partner['status_reschedule'] = PumkRescheduleStatus::label($partner['status_reschedule']);

                return $partner;
            }, array_values($partners));
            usort($groupRows, static fn (array $left, array $right): int => strnatcasecmp($left['nama_mitra'], $right['nama_mitra']));
            $qualityPartnerGroups[$category] = $groupRows;
        }
        $partnerRows = array_values(array_map(function (array $partner): array {
            $partner['reschedule_label'] = PumkRescheduleStatus::label($partner['reschedule_status']);

            return $partner;
        }, $partnerSummaries));
        usort($partnerRows, static fn (array $left, array $right): int => strnatcasecmp($left['nama_mitra'], $right['nama_mitra']));
        $partnerStatuses = array_column($partnerSummaries, 'reschedule_status', 'mitra_id');
        $qualitySummary = $this->qualitySummaryMetrics(
            $qualityRows,
            $qualityTotals,
            count($mitraQualityLoans),
            $partnerSummaries,
        );

        return view('pumk-admin.umkm-binaan.report-outstanding', [
            'pageTitle' => $pageTitle,
            'regionRows' => array_map($this->presentGroup(...), array_values($regions)),
            'regionTotal' => $this->presentGroup($totals),
            'sectorRows' => array_map($this->presentGroup(...), array_values($sectors)),
            'sectorTotal' => $this->presentGroup($totals),
            'qualityRows' => array_map($this->presentAmounts(...), array_values($qualityRows)),
            'qualityPartnerGroups' => $qualityPartnerGroups,
            'qualityTotal' => $this->presentAmounts($qualityTotals, 'Total'),
            ...$qualitySummary,
            'qualitySummaryMetrics' => $qualitySummary,
            'unratedLoans' => $unratedLoans,
            'partnerRows' => $partnerRows,
            'rescheduleRows' => $this->rescheduleReportRows($partnerSummaries),
            'rescheduleSummary' => $this->rescheduleSummary($partnerStatuses),
        ]);
    }

    /**
     * @return array{rescheduleRows:list<array<string,mixed>>,partnerRows:list<array<string,mixed>>,regionRows:list<array<string,mixed>>,regionTotal:array<string,mixed>,sectorRows:list<array<string,mixed>>,sectorTotal:array<string,mixed>}
     */
    private function regularSectionExportData(
        PiutangCalculator $calculator,
        PumkCollectibilitySummaryService $collectibilitySummary,
    ): array {
        $regions = [];
        $sectors = [];
        $partnerSummaries = [];
        $mitraQualityLoans = [];
        $qualityRows = [];
        $qualityTotals = $this->emptyAmounts();
        $qualityPartnerGroups = [];
        foreach (self::QUALITY_CATEGORIES as $category => $label) {
            $qualityRows[$category] = $this->emptyAmounts($label);
            $qualityPartnerGroups[$category] = [];
        }
        $excludedSourceKeys = config('pumk.recap_excluded_source_keys', []);

        PumkPinjaman::query()
            ->where(function (Builder $query): void {
                $query->where(function (Builder $active): void {
                    $active->where('status', PumkPinjaman::STATUS_AKTIF)->where('is_active', true);
                })->orWhere('status', PumkPinjaman::STATUS_LUNAS);
            })
            ->when($excludedSourceKeys !== [], fn (Builder $query) => $query->whereNotIn('source_key', $excludedSourceKeys))
            ->whereHas('mitra', fn (Builder $query) => $query->where('kategori_binaan', 'reguler'))
            ->with(['mitra.wilayah', 'mitra.sektorUsaha', 'saldoAwal', 'angsuran', 'rescheduleVersions'])
            ->chunkById(200, function ($loans) use (&$partnerSummaries, &$mitraQualityLoans, $calculator): void {
                foreach ($loans as $loan) {
                    $mitra = $loan->mitra;
                    $position = $calculator->hitungUntukPinjaman($loan);
                    $mitraId = (int) $loan->mitra_id;
                    $rescheduleCount = PumkRescheduleStatus::countForLoan($loan, $mitra->nama_mitra);
                    $partnerSummaries[$mitraId] ??= [
                        'mitra_id' => $mitraId,
                        'nama_mitra' => $mitra->nama_mitra,
                        'reschedule_status' => 'normal',
                        'loan_total' => '0.00',
                        'outstanding_total' => '0.00',
                    ];
                    $partnerSummaries[$mitraId]['loan_total'] = bcadd($partnerSummaries[$mitraId]['loan_total'], $this->decimalAmount($loan->pinjaman_pokok), 2);
                    $partnerSummaries[$mitraId]['outstanding_total'] = bcadd($partnerSummaries[$mitraId]['outstanding_total'], $this->decimalAmount($position['total_sisa'] ?? null), 2);
                    $partnerSummaries[$mitraId]['reschedule_status'] = PumkRescheduleStatus::merge(
                        $partnerSummaries[$mitraId]['reschedule_status'],
                        PumkRescheduleStatus::statusForLoan($loan, $mitra->nama_mitra, $rescheduleCount),
                    );
                    $mitraQualityLoans[$mitraId] ??= ['mitra' => $mitra, 'loans' => [], 'positions' => []];
                    $mitraQualityLoans[$mitraId]['loans'][] = $loan;
                    $mitraQualityLoans[$mitraId]['positions'][$loan->id] = $position;
                }
            });

        $totals = $this->emptyGroup('Total');
        foreach ($mitraQualityLoans as $mitraId => $mitraQuality) {
            $mitra = $mitraQuality['mitra'];
            $category = $collectibilitySummary->categoryForMitra($mitraQuality['loans'], $mitraQuality['positions']);
            if (! isset(self::QUALITY_CATEGORIES[$category])) {
                continue;
            }
            $principal = '0.00';
            $interest = '0.00';
            $rescheduleCountMax = 0;
            foreach ($mitraQuality['loans'] as $loan) {
                $position = $mitraQuality['positions'][$loan->id];
                if ($collectibilitySummary->categoryForLoan($loan, $position) !== $category) {
                    continue;
                }
                $principal = bcadd($principal, (string) ($position['sisa_pokok'] ?? '0.00'), 2);
                $interest = bcadd($interest, (string) ($position['sisa_bunga'] ?? '0.00'), 2);
                $rescheduleCountMax = max($rescheduleCountMax, PumkRescheduleStatus::countForLoan($loan, $mitra->nama_mitra));
            }
            $regionLabel = $this->normalizeReportLabel($mitra->kabupaten_kota ?: $mitra->wilayah?->nama ?: $mitra->wilayah_sumber ?: 'Wilayah tidak diketahui');
            $sectorLabel = $this->normalizeReportLabel($mitra->sektorUsaha?->nama ?: $mitra->sektor_sumber ?: $mitra->jenis_usaha ?: 'Sektor tidak diketahui');

            $this->addAmounts($totals, $mitraId, $principal, $interest);
            $regions[$regionLabel] ??= $this->emptyGroup($regionLabel);
            $sectors[$sectorLabel] ??= $this->emptyGroup($sectorLabel);
            $this->addAmounts($regions[$regionLabel], $mitraId, $principal, $interest);
            $this->addAmounts($sectors[$sectorLabel], $mitraId, $principal, $interest);
            if ($category === 'lunas') {
                $this->addLunas($totals, $mitraId, $principal, $interest);
                $this->addLunas($regions[$regionLabel], $mitraId, $principal, $interest);
                $this->addLunas($sectors[$sectorLabel], $mitraId, $principal, $interest);
            } else {
                $this->addActive($totals, $mitraId, $principal, $interest);
                $this->addActive($regions[$regionLabel], $mitraId, $principal, $interest);
                $this->addActive($sectors[$sectorLabel], $mitraId, $principal, $interest);
            }
            if ($rescheduleCountMax > 0) {
                $this->addReschedule($totals, $mitraId, $rescheduleCountMax);
                $this->addReschedule($regions[$regionLabel], $mitraId, $rescheduleCountMax);
                $this->addReschedule($sectors[$sectorLabel], $mitraId, $rescheduleCountMax);
            }
            if (in_array($category, self::PROBLEM_CATEGORIES, true)) {
                $this->addAmounts($totals['problem'], $mitraId, $principal, $interest);
                $this->addAmounts($regions[$regionLabel]['problem'], $mitraId, $principal, $interest);
                $this->addAmounts($sectors[$sectorLabel]['problem'], $mitraId, $principal, $interest);
            }
        }

        ksort($regions, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($sectors, SORT_NATURAL | SORT_FLAG_CASE);
        $partnerRows = array_values(array_map(function (array $partner): array {
            $partner['reschedule_label'] = PumkRescheduleStatus::label($partner['reschedule_status']);
            return $partner;
        }, $partnerSummaries));
        usort($partnerRows, static fn (array $left, array $right): int => strnatcasecmp($left['nama_mitra'], $right['nama_mitra']));

        return [
            'rescheduleRows' => $this->rescheduleReportRows($partnerSummaries),
            'partnerRows' => $partnerRows,
            'regionRows' => array_map($this->presentGroup(...), array_values($regions)),
            'regionTotal' => $this->presentGroup($totals),
            'sectorRows' => array_map($this->presentGroup(...), array_values($sectors)),
            'sectorTotal' => $this->presentGroup($totals),
            'qualityRows' => array_map($this->presentAmounts(...), array_values($qualityRows)),
            'qualityTotal' => $this->presentAmounts($qualityTotals, 'Total'),
            'qualityPartnerGroups' => $qualityPartnerGroups,
        ];
    }

    public function sectionExport(
        Request $request,
        PiutangCalculator $calculator,
        PumkCollectibilitySummaryService $collectibilitySummary,
        string $section,
        string $format,
    ): Response|StreamedResponse {
        abort_unless(in_array($section, ['all', 'reschedule', 'wilayah', 'sektor', 'mitra-reschedule'], true), 404);
        abort_unless(in_array($format, ['print', 'pdf', 'excel'], true), 404);

        $data = $this->regularSectionExportData($calculator, $collectibilitySummary);
        $export = match ($section) {
            'all' => $this->allSectionExport($data),
            'reschedule' => $this->rescheduleSectionExport($data),
            'wilayah' => $this->wilayahSectionExport($data),
            'sektor' => $this->sektorSectionExport($data),
            'mitra-reschedule' => $this->mitraRescheduleSectionExport($data),
        };
        $title = $export['title'];
        $filename = 'report-outstanding-umkm-binaan-'.$section;
        $payload = [
            ...$export,
            'generatedAt' => now(),
            'printPreview' => $format === 'print',
        ];

        if ($format === 'excel') {
            $spreadsheet = $section === 'all'
                ? $this->allSectionExcelSpreadsheet($payload, $data)
                : $this->sectionExcelSpreadsheet($payload);

            return response()->streamDownload(static function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
                $spreadsheet->disconnectWorksheets();
            }, $filename.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        $htmlView = $section === 'all'
            ? 'pumk-admin.umkm-binaan.exports.all-section-report'
            : 'pumk-admin.umkm-binaan.exports.section-report';
        $html = view($htmlView, $payload)->render();
        if ($format === 'print') {
            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * @param array<string,mixed> $data
     * @return array{title:string,headers:list<string>,rows:list<list<string|int>>,totals:list<string|int>,sheetTitle:string}
     */
    private function rescheduleSectionExport(array $data): array
    {
        $rows = [];
        $totalLoan = '0.00';
        $totalOutstanding = '0.00';
        foreach ($data['rescheduleRows'] as $row) {
            if ($row['is_total']) {
                continue;
            }
            $rows[] = [
                $row['label'],
                (int) $row['mitra_count'],
                $this->excelAmount($row['loan_total']),
                $this->excelAmount($row['outstanding_total']),
                number_format((float) $row['percentage'], 1, ',', '.').'%',
            ];
            $totalLoan = bcadd($totalLoan, $row['loan_total'], 2);
            $totalOutstanding = bcadd($totalOutstanding, $row['outstanding_total'], 2);
        }

        return [
            'title' => 'Rekapitulasi Reschedule UMKM',
            'headers' => ['Kategori / Tahap Reschedule', 'Jumlah UMKM (Mitra)', 'Total Nilai Pinjaman / Realisasi', 'Total Sisa Outstanding / Piutang', 'Persentase UMKM'],
            'rows' => $rows,
            'totals' => ['Total', count(array_unique(array_column($data['partnerRows'], 'mitra_id'))), $this->excelAmount($totalLoan), $this->excelAmount($totalOutstanding), '100,0%'],
            'sheetTitle' => 'Reschedule',
        ];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{title:string,headers:list<string>,rows:list<list<string|int>>,totals:list<string|int>,sheetTitle:string}
     */
    private function wilayahSectionExport(array $data): array
    {
        $rows = [];
        foreach ($data['regionRows'] as $row) {
            $rows[] = [
                $row['label'],
                (int) $row['active_count'],
                $this->excelAmount($row['active_principal']),
                $this->excelAmount($row['active_interest']),
                (int) $row['problem_count'],
                $this->excelAmount($row['problem_principal']),
                $this->excelAmount($row['problem_interest']),
                (int) $row['lunas_count'],
                $this->excelAmount($row['lunas_principal']),
                $this->excelAmount($row['lunas_interest']),
            ];
        }
        $total = $data['regionTotal'];

        return [
            'title' => 'Rekapitulasi Outstanding Berdasarkan Wilayah',
            'headers' => ['Wilayah', 'Aktif - Jumlah UMKM', 'Aktif - Pokok (Rp)', 'Aktif - Bunga (Rp)', 'Bermasalah - Jumlah UMKM', 'Bermasalah - Pokok (Rp)', 'Bermasalah - Bunga (Rp)', 'Lunas - Jumlah UMKM', 'Lunas - Pokok (Rp)', 'Lunas - Bunga (Rp)'],
            'rows' => $rows,
            'totals' => ['Total', (int) $total['active_count'], $this->excelAmount($total['active_principal']), $this->excelAmount($total['active_interest']), (int) $total['problem_count'], $this->excelAmount($total['problem_principal']), $this->excelAmount($total['problem_interest']), (int) $total['lunas_count'], $this->excelAmount($total['lunas_principal']), $this->excelAmount($total['lunas_interest'])],
            'sheetTitle' => 'Wilayah',
        ];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{title:string,headers:list<string>,rows:list<list<string|int>>,totals:list<string|int>,sheetTitle:string}
     */
    private function sektorSectionExport(array $data): array
    {
        $rows = [];
        foreach ($data['sectorRows'] as $row) {
            $rows[] = [
                $row['label'],
                (int) $row['active_count'],
                $this->excelAmount($row['active_principal']),
                $this->excelAmount($row['active_interest']),
                (int) $row['problem_count'],
                $this->excelAmount($row['problem_principal']),
                $this->excelAmount($row['problem_interest']),
                (int) $row['lunas_count'],
                $this->excelAmount($row['lunas_principal']),
                $this->excelAmount($row['lunas_interest']),
            ];
        }
        $total = $data['sectorTotal'];

        return [
            'title' => 'Rekapitulasi Outstanding Berdasarkan Sektor Usaha',
            'headers' => ['Sektor Usaha', 'Aktif - Jumlah UMKM', 'Aktif - Pokok (Rp)', 'Aktif - Bunga (Rp)', 'Bermasalah - Jumlah UMKM', 'Bermasalah - Pokok (Rp)', 'Bermasalah - Bunga (Rp)', 'Lunas - Jumlah UMKM', 'Lunas - Pokok (Rp)', 'Lunas - Bunga (Rp)'],
            'rows' => $rows,
            'totals' => ['Total', (int) $total['active_count'], $this->excelAmount($total['active_principal']), $this->excelAmount($total['active_interest']), (int) $total['problem_count'], $this->excelAmount($total['problem_principal']), $this->excelAmount($total['problem_interest']), (int) $total['lunas_count'], $this->excelAmount($total['lunas_principal']), $this->excelAmount($total['lunas_interest'])],
            'sheetTitle' => 'Sektor',
        ];
    }

    /**
     * @param array<string,mixed> $data
     * @return array{title:string,headers:list<string>,rows:list<list<string|int>>,totals:list<string|int>,sheetTitle:string}
     */
    private function mitraRescheduleSectionExport(array $data): array
    {
        $rows = [];
        $totalLoan = '0.00';
        $totalOutstanding = '0.00';
        foreach ($data['partnerRows'] as $index => $partner) {
            $rows[] = [
                $index + 1,
                $partner['nama_mitra'],
                $partner['reschedule_label'],
                $this->excelAmount($partner['loan_total']),
                $this->excelAmount($partner['outstanding_total']),
            ];
            $totalLoan = bcadd($totalLoan, $partner['loan_total'], 2);
            $totalOutstanding = bcadd($totalOutstanding, $partner['outstanding_total'], 2);
        }

        return [
            'title' => 'Rincian Status Reschedule per Mitra',
            'headers' => ['No', 'Nama UMKM / Mitra', 'Status Reschedule', 'Total Nilai Pinjaman / Realisasi', 'Sisa Outstanding / Piutang'],
            'rows' => $rows,
            'totals' => ['', 'Total', '', $this->excelAmount($totalLoan), $this->excelAmount($totalOutstanding)],
            'sheetTitle' => 'Rincian Mitra',
        ];
    }

    private function sectionExcelSpreadsheet(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($data['sheetTitle'], 0, 31));
        $lastColumn = $this->excelColumnName(count($data['headers']));
        $sheet->mergeCells('A1:'.$lastColumn.'1');
        $sheet->setCellValue('A1', $data['title']);
        $sheet->mergeCells('A2:'.$lastColumn.'2');
        $sheet->setCellValue('A2', 'Tanggal cetak: '.$data['generatedAt']->format('d-m-Y H:i'));
        $sheet->fromArray([$data['headers']], null, 'A4');

        $rowNumber = 5;
        foreach ($data['rows'] as $row) {
            $sheet->fromArray([$row], null, 'A'.$rowNumber);
            $rowNumber++;
        }
        $sheet->fromArray([$data['totals']], null, 'A'.$rowNumber);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->getStyle('A4:'.$lastColumn.'4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle('A4:'.$lastColumn.$rowNumber)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A'.$rowNumber.':'.$lastColumn.$rowNumber)->getFont()->setBold(true);
        $sheet->getStyle('A'.$rowNumber.':'.$lastColumn.$rowNumber)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        for ($column = 1; $column <= count($data['headers']); $column++) {
            $columnName = $this->excelColumnName($column);
            $sheet->getColumnDimension($columnName)->setAutoSize(true);
        }
        $sheet->freezePane('A5');
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);

        return $spreadsheet;
    }

    private function excelColumnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr($number % 26 + 65).$name;
            $number = intdiv($number, 26);
        }
        return $name;
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function allSectionExport(array $data): array
    {
        $qualityRows = [];
        $activeCount = 0;
        $lunasCount = 0;
        $qualityPrincipal = '0.00';
        $qualityInterest = '0.00';
        foreach ($data['qualityRows'] as $row) {
            $qualityRows[] = [
                $row['label'],
                (int) $row['mitra_count'],
                $this->excelAmount($row['principal']),
                $this->excelAmount($row['interest']),
                (int) $row['reschedule_once'],
                (int) $row['reschedule_twice'],
                (int) $row['reschedule_three_or_more'],
            ];
            $qualityPrincipal = bcadd($qualityPrincipal, $row['principal'], 2);
            $qualityInterest = bcadd($qualityInterest, $row['interest'], 2);
            if ($row['label'] === 'Lunas') {
                $lunasCount = (int) $row['mitra_count'];
            } else {
                $activeCount += (int) $row['mitra_count'];
            }
        }

        $reschedule = $this->rescheduleSectionExport($data);
        $wilayah = $this->wilayahSectionExport($data);
        $sektor = $this->sektorSectionExport($data);
        $mitra = $this->mitraRescheduleSectionExport($data);
        $totalSaldoReschedule = '0.00';
        foreach ($data['partnerRows'] as $partner) {
            $totalSaldoReschedule = bcadd($totalSaldoReschedule, $partner['outstanding_total'], 2);
        }
        $qualityTotalSaldo = bcadd($qualityPrincipal, $qualityInterest, 2);

        return [
            'title' => 'Report Outstanding UMKM Binaan - Semua Bagian',
            'headers' => ['Bagian'],
            'rows' => [],
            'totals' => [''],
            'sheetTitle' => 'All Report',
            'blocks' => [
                'summary' => [
                    'title' => 'Ringkasan 4 Card',
                    'items' => [
                        ['Jumlah Mitra Binaan', (int) $data['qualityTotal']['mitra_count']],
                        ['Jumlah Mitra Aktif', $activeCount],
                        ['Jumlah Mitra Lunas', $lunasCount],
                        ['Total Saldo Piutang', 'Rp '.$this->excelAmount($qualityTotalSaldo)],
                    ],
                    'note' => 'Selisih dengan Total Sisa Reschedule: Rp '.$this->excelAmount(bcsub($totalSaldoReschedule, $qualityTotalSaldo, 2)),
                ],
                'quality' => [
                    'title' => 'Rekapitulasi Kualitas Piutang',
                    'headers' => ['Kategori', 'Jumlah UMKM', 'Pokok (Rp)', 'Bunga (Rp)', 'Reschedule 1x', 'Reschedule 2x', 'Reschedule 3x+'],
                    'rows' => $qualityRows,
                    'totals' => ['Total', (int) $data['qualityTotal']['mitra_count'], $this->excelAmount($data['qualityTotal']['principal']), $this->excelAmount($data['qualityTotal']['interest']), (int) $data['qualityTotal']['reschedule_once'], (int) $data['qualityTotal']['reschedule_twice'], (int) $data['qualityTotal']['reschedule_three_or_more']],
                ],
                'reschedule' => [
                    'title' => $reschedule['title'],
                    'headers' => $reschedule['headers'],
                    'rows' => $reschedule['rows'],
                    'totals' => $reschedule['totals'],
                ],
                'wilayah' => [
                    'title' => $wilayah['title'],
                    'headers' => $wilayah['headers'],
                    'rows' => $wilayah['rows'],
                    'totals' => $wilayah['totals'],
                ],
                'sektor' => [
                    'title' => $sektor['title'],
                    'headers' => $sektor['headers'],
                    'rows' => $sektor['rows'],
                    'totals' => $sektor['totals'],
                ],
                'mitra' => [
                    'title' => $mitra['title'],
                    'headers' => $mitra['headers'],
                    'rows' => $mitra['rows'],
                    'totals' => $mitra['totals'],
                ],
            ],
        ];
    }

    private function allSectionExcelSpreadsheet(array $payload, array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);
        $blocks = $payload['blocks'];

        $sectionBlocks = [
            'Ringkasan' => 'summary',
            'Kualitas Piutang' => 'quality',
            'Reschedule' => 'reschedule',
            'Wilayah' => 'wilayah',
            'Sektor' => 'sektor',
            'Rincian Mitra' => 'mitra',
        ];
        foreach ($sectionBlocks as $sheetName => $blockName) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle(substr($sheetName, 0, 31));
            $block = $blocks[$blockName];
            $sheet->mergeCells('A1:H1');
            $sheet->setCellValue('A1', $block['title']);
            if ($blockName === 'summary') {
                $sheet->fromArray([['Ringkasan', 'Nilai']], null, 'A3');
                $rowNumber = 4;
                foreach ($block['items'] as $item) {
                    $sheet->fromArray([$item], null, 'A'.$rowNumber);
                    $rowNumber++;
                }
                $sheet->mergeCells('A'.$rowNumber.':H'.$rowNumber);
                $sheet->setCellValue('A'.$rowNumber, $block['note']);
            } else {
                $lastColumn = $this->excelColumnName(count($block['headers']));
                $sheet->mergeCells('A1:'.$lastColumn.'1');
                $sheet->setCellValue('A1', $block['title']);
                $sheet->mergeCells('A2:'.$lastColumn.'2');
                $sheet->setCellValue('A2', 'Tanggal cetak: '.$payload['generatedAt']->format('d-m-Y H:i'));
                $sheet->fromArray([$block['headers']], null, 'A4');
                $rowNumber = 5;
                foreach ($block['rows'] as $row) {
                    $sheet->fromArray([$row], null, 'A'.$rowNumber);
                    $rowNumber++;
                }
                $sheet->fromArray([$block['totals']], null, 'A'.$rowNumber);
                $sheet->getStyle('A4:'.$lastColumn.'4')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
                ]);
                $sheet->getStyle('A4:'.$lastColumn.$rowNumber)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            }
            foreach (range('A', 'H') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
            $sheet->freezePane('A4');
        }
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function qualityExport(
        PiutangCalculator $calculator,
        PumkCollectibilitySummaryService $collectibilitySummary,
        string $kategori,
        string $format,
    ): Response|StreamedResponse {
        abort_unless(array_key_exists($kategori, self::QUALITY_CATEGORIES), 404);
        abort_unless(in_array($format, ['print', 'pdf', 'excel'], true), 404);

        $partners = $this->qualityPartnerExportRows(
            $calculator,
            $collectibilitySummary,
            $kategori,
        );
        $principal = '0.00';
        $interest = '0.00';
        foreach ($partners as $partner) {
            $principal = bcadd($principal, $partner['pokok_piutang'], 2);
            $interest = bcadd($interest, $partner['bunga'], 2);
        }
        $categoryLabel = self::QUALITY_CATEGORIES[$kategori];
        $documentTitle = 'Daftar Mitra UMKM Binaan - '.$categoryLabel;
        $data = [
            'documentTitle' => $documentTitle,
            'categoryLabel' => $categoryLabel,
            'partners' => $partners,
            'mitraCount' => count($partners),
            'principalTotal' => $principal,
            'interestTotal' => $interest,
            'printPreview' => $format === 'print',
            'generatedAt' => now(),
        ];

        $filename = 'daftar-mitra-umkm-binaan-'.Str::slug($categoryLabel);
        if ($format === 'excel') {
            $spreadsheet = $this->qualityExcelSpreadsheet($data);

            return response()->streamDownload(static function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
                $spreadsheet->disconnectWorksheets();
            }, $filename.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        $html = view('pumk-admin.umkm-binaan.exports.quality-mitra', $data)->render();
        if ($format === 'print') {
            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * @return list<array{
     *   mitra_id:int,nama_mitra:string,wilayah:string,sektor_usaha:string,
     *   status_pinjaman:string,status_reschedule:string,pokok_piutang:string,bunga:string
     * }>
     */
    private function qualityPartnerExportRows(
        PiutangCalculator $calculator,
        PumkCollectibilitySummaryService $collectibilitySummary,
        string $kategori,
    ): array {
        $partners = [];
        $mitraLoans = [];
        $excludedSourceKeys = config('pumk.recap_excluded_source_keys', []);

        PumkPinjaman::query()
            ->where(function (Builder $query): void {
                $query->where(function (Builder $active): void {
                    $active->where('status', PumkPinjaman::STATUS_AKTIF)->where('is_active', true);
                })->orWhere('status', PumkPinjaman::STATUS_LUNAS);
            })
            ->when($excludedSourceKeys !== [], fn (Builder $query) => $query->whereNotIn('source_key', $excludedSourceKeys))
            ->whereHas('mitra', fn (Builder $query) => $query->where('kategori_binaan', 'reguler'))
            ->with(['mitra.wilayah', 'mitra.sektorUsaha', 'saldoAwal', 'angsuran', 'rescheduleVersions'])
            ->chunkById(200, function ($loans) use (&$mitraLoans, $calculator): void {
                foreach ($loans as $loan) {
                    $position = $calculator->hitungUntukPinjaman($loan);
                    $mitraId = (int) $loan->mitra_id;
                    $mitraLoans[$mitraId] ??= ['mitra' => $loan->mitra, 'loans' => [], 'positions' => []];
                    $mitraLoans[$mitraId]['loans'][] = $loan;
                    $mitraLoans[$mitraId]['positions'][$loan->id] = $position;
                }
            });

        foreach ($mitraLoans as $mitraId => $mitraData) {
            $mitra = $mitraData['mitra'];
            $mitraCategory = $collectibilitySummary->categoryForMitra($mitraData['loans'], $mitraData['positions']);
            if ($mitraCategory !== $kategori) {
                continue;
            }

            $regionLabel = $this->normalizeReportLabel(
                $mitra->kabupaten_kota
                    ?: $mitra->wilayah?->nama
                    ?: $mitra->wilayah_sumber
                    ?: 'Wilayah tidak diketahui',
            );
            $sectorLabel = $this->normalizeReportLabel(
                $mitra->sektorUsaha?->nama
                    ?: $mitra->sektor_sumber
                    ?: $mitra->jenis_usaha
                    ?: 'Sektor tidak diketahui',
            );
            $principal = '0.00';
            $interest = '0.00';
            $statusPinjaman = [];
            $statusReschedule = 'normal';

            foreach ($mitraData['loans'] as $loan) {
                $position = $mitraData['positions'][$loan->id];
                $loanCategory = $collectibilitySummary->categoryForLoan($loan, $position);
                if ($loanCategory !== $mitraCategory) {
                    continue;
                }
                $principal = bcadd($principal, (string) ($position['sisa_pokok'] ?? '0.00'), 2);
                $interest = bcadd($interest, (string) ($position['sisa_bunga'] ?? '0.00'), 2);
                $statusPinjaman[$loan->status] = match ($loan->status) {
                    PumkPinjaman::STATUS_AKTIF => 'Aktif',
                    PumkPinjaman::STATUS_LUNAS => 'Lunas',
                    default => 'Tidak diketahui',
                };
                $rescheduleCount = PumkRescheduleStatus::countForLoan($loan, $mitra->nama_mitra);
                $statusReschedule = PumkRescheduleStatus::merge(
                    $statusReschedule,
                    PumkRescheduleStatus::statusForLoan($loan, $mitra->nama_mitra, $rescheduleCount),
                );
            }

            $partners[$mitraId] = [
                'mitra_id' => $mitraId,
                'nama_mitra' => $mitra->nama_mitra,
                'wilayah' => $regionLabel,
                'sektor_usaha' => $sectorLabel,
                'status_pinjaman' => implode(' / ', array_values($statusPinjaman)),
                'status_reschedule' => $statusReschedule,
                'pokok_piutang' => $principal,
                'bunga' => $interest,
            ];
        }

        $rows = array_map(static function (array $partner): array {
            if (is_array($partner['status_pinjaman'])) {
                $partner['status_pinjaman'] = implode(' / ', array_values($partner['status_pinjaman']));
            }
            $partner['status_reschedule'] = PumkRescheduleStatus::label($partner['status_reschedule']);

            return $partner;
        }, array_values($partners));
        usort($rows, static fn (array $left, array $right): int => strnatcasecmp($left['nama_mitra'], $right['nama_mitra']));

        return $rows;
    }

    private function qualityExcelSpreadsheet(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($data['categoryLabel'], 0, 31));
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', $data['documentTitle']);
        $sheet->mergeCells('A2:H2');
        $sheet->setCellValue('A2', 'Jumlah Mitra: '.$data['mitraCount'].' | Total Nilai Pokok Piutang: Rp '.$this->excelAmount($data['principalTotal']).' | Total Bunga: Rp '.$this->excelAmount($data['interestTotal']));
        $sheet->fromArray([[
            'No',
            'Nama UMKM / Mitra',
            'Wilayah',
            'Sektor Usaha',
            'Status Pinjaman',
            'Status Reschedule',
            'Pokok Piutang (Rp)',
            'Bunga (Rp)',
        ]], null, 'A4');

        $rowNumber = 5;
        foreach ($data['partners'] as $index => $partner) {
            $sheet->fromArray([[
                $index + 1,
                $partner['nama_mitra'],
                $partner['wilayah'],
                $partner['sektor_usaha'],
                $partner['status_pinjaman'],
                $partner['status_reschedule'],
                (float) $partner['pokok_piutang'],
                (float) $partner['bunga'],
            ]], null, 'A'.$rowNumber);
            $rowNumber++;
        }

        $sheet->mergeCells('A'.$rowNumber.':F'.$rowNumber);
        $sheet->setCellValue('A'.$rowNumber, 'Total');
        $sheet->setCellValue('G'.$rowNumber, (float) $data['principalTotal']);
        $sheet->setCellValue('H'.$rowNumber, (float) $data['interestTotal']);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $sheet->getStyle('A4:H4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle('A4:H'.$rowNumber)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A'.$rowNumber.':H'.$rowNumber)->getFont()->setBold(true);
        $sheet->getStyle('A'.$rowNumber.':H'.$rowNumber)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        foreach (['G', 'H'] as $column) {
            $sheet->getStyle($column.'5:'.$column.$rowNumber)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle($column.'5:'.$column.$rowNumber)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->freezePane('A5');
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);

        return $spreadsheet;
    }

    private function excelAmount(string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.');
    }

    public function briQualityExport(
        Request $request,
        string $kategori,
        string $format,
    ): Response|StreamedResponse {
        abort_unless(array_key_exists($kategori, PumkBriCollectibility::options()), 404);
        abort_unless(in_array($format, ['print', 'pdf', 'excel'], true), 404);

        $filters = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:1900,2100'],
        ]);
        $selectedMonth = (int) $filters['bulan'];
        $selectedYear = (int) $filters['tahun'];
        $partners = $this->briQualityPartnerExportRows($selectedMonth, $selectedYear, $kategori);
        $realization = '0.00';
        $outstanding = '0.00';
        foreach ($partners as $partner) {
            $realization = bcadd($realization, $partner['nilai_realisasi'], 2);
            $outstanding = bcadd($outstanding, $partner['outstanding'], 2);
        }

        $categoryLabel = PumkBriCollectibility::options()[$kategori];
        $documentTitle = 'Daftar Mitra UMKM Binaan Via BRI - '.$categoryLabel;
        $data = [
            'documentTitle' => $documentTitle,
            'categoryLabel' => $categoryLabel,
            'periodLabel' => self::MONTHS[$selectedMonth].' '.$selectedYear,
            'partners' => $partners,
            'mitraCount' => count($partners),
            'realizationTotal' => $realization,
            'outstandingTotal' => $outstanding,
            'printPreview' => $format === 'print',
            'generatedAt' => now(),
        ];

        $filename = 'daftar-mitra-umkm-binaan-via-bri-'.Str::slug($categoryLabel).'-'.Str::slug($data['periodLabel']);
        if ($format === 'excel') {
            $spreadsheet = $this->briQualityExcelSpreadsheet($data);

            return response()->streamDownload(static function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
                $spreadsheet->disconnectWorksheets();
            }, $filename.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        $html = view('pumk-admin.bri.exports.quality-mitra', $data)->render();
        if ($format === 'print') {
            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * @return list<array{
     *   mitra_id:int,nama_mitra:string,unit_bri:string,kc_bri:string,
     *   sektor_usaha:string,nilai_realisasi:string,outstanding:string
     * }>
     */
    private function briQualityPartnerExportRows(int $month, int $year, string $kategori): array
    {
        $partnerSnapshots = PumkBriSnapshotBulanan::query()
            ->where('bulan', $month)
            ->where('tahun', $year)
            ->select([
                'mitra_id', 'jumlah_realisasi', 'pinjaman_sumber', 'outstanding', 'saldo_piutang',
                'kolektibilitas_bumn', 'kolektibilitas_label', 'kolektibilitas_kode', 'tanggal_lunas',
                'nama_mitra_binaan', 'nama_mitra_sumber', 'kode_unit', 'bri_unit',
                'kabupaten_kota', 'wilayah_sumber', 'sektor_ekonomi_bumn', 'jenis_usaha',
                'sektor_usaha_sumber',
            ])
            ->with('mitra')
            ->get()
            ->groupBy('mitra_id');

        $partners = [];
        foreach ($partnerSnapshots as $snapshots) {
            if (PumkBriCollectibility::categoryForSnapshots($snapshots) !== $kategori) {
                continue;
            }

            $realization = '0.00';
            $outstanding = '0.00';
            foreach ($snapshots as $snapshot) {
                $realization = bcadd($realization, $this->decimalAmount($snapshot->jumlah_realisasi ?? $snapshot->pinjaman_sumber), 2);
                $outstanding = bcadd($outstanding, $this->decimalAmount($snapshot->outstanding ?? $snapshot->saldo_piutang), 2);
            }

            $mitraId = (int) $snapshots->first()->mitra_id;
            $mitraName = $snapshots
                ->map(fn ($snapshot): ?string => $snapshot->nama_mitra_binaan
                    ?: $snapshot->nama_mitra_sumber
                    ?: $snapshot->mitra?->nama_mitra)
                ->filter()
                ->first()
                ?: 'Nama mitra tidak diketahui';
            $unitBri = $snapshots
                ->map(fn ($snapshot): ?string => $snapshot->bri_unit)
                ->filter()
                ->unique()
                ->implode(', ') ?: 'Unit BRI tidak diketahui';
            $kcBri = $snapshots
                ->map(fn ($snapshot): string => $this->resolveBriKc(
                    $snapshot->kode_unit,
                    $snapshot->bri_unit,
                    $snapshot->kabupaten_kota,
                    $snapshot->wilayah_sumber,
                ))
                ->filter()
                ->unique()
                ->implode(', ') ?: 'KC tidak diketahui';
            $sector = $snapshots
                ->map(fn ($snapshot): ?string => $snapshot->sektor_ekonomi_bumn
                    ?: $snapshot->jenis_usaha
                    ?: $snapshot->sektor_usaha_sumber)
                ->filter()
                ->unique()
                ->implode(', ') ?: 'Sektor tidak diketahui';

            $partners[] = [
                'mitra_id' => $mitraId,
                'nama_mitra' => $mitraName,
                'unit_bri' => $unitBri,
                'kc_bri' => $kcBri,
                'sektor_usaha' => $sector,
                'nilai_realisasi' => $realization,
                'outstanding' => $outstanding,
            ];
        }

        usort($partners, static fn (array $left, array $right): int => strnatcasecmp($left['nama_mitra'], $right['nama_mitra']));

        return $partners;
    }

    private function briQualityExcelSpreadsheet(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($data['categoryLabel'], 0, 31));
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', $data['documentTitle']);
        $sheet->mergeCells('A2:G2');
        $sheet->setCellValue('A2', 'Periode laporan: '.$data['periodLabel']);
        $sheet->mergeCells('A3:G3');
        $sheet->setCellValue('A3', 'Jumlah UMKM: '.$data['mitraCount'].' | Total Nilai Realisasi (Penyaluran): Rp '.$this->excelAmount($data['realizationTotal']).' | Total Outstanding / Piutang: Rp '.$this->excelAmount($data['outstandingTotal']));
        $sheet->fromArray([[
            'No',
            'Nama UMKM / Mitra',
            'Unit BRI',
            'KC BRI',
            'Sektor Usaha',
            'Nilai Realisasi (Rp)',
            'Outstanding / Piutang (Rp)',
        ]], null, 'A5');

        $rowNumber = 6;
        foreach ($data['partners'] as $index => $partner) {
            $sheet->fromArray([[
                $index + 1,
                $partner['nama_mitra'],
                $partner['unit_bri'],
                $partner['kc_bri'],
                $partner['sektor_usaha'],
                (float) $partner['nilai_realisasi'],
                (float) $partner['outstanding'],
            ]], null, 'A'.$rowNumber);
            $rowNumber++;
        }

        $sheet->mergeCells('A'.$rowNumber.':E'.$rowNumber);
        $sheet->setCellValue('A'.$rowNumber, 'Total');
        $sheet->setCellValue('F'.$rowNumber, (float) $data['realizationTotal']);
        $sheet->setCellValue('G'.$rowNumber, (float) $data['outstandingTotal']);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2:A3')->getFont()->setSize(10);
        $sheet->getStyle('A5:G5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle('A5:G'.$rowNumber)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A'.$rowNumber.':G'.$rowNumber)->getFont()->setBold(true);
        $sheet->getStyle('A'.$rowNumber.':G'.$rowNumber)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        foreach (['F', 'G'] as $column) {
            $sheet->getStyle($column.'6:'.$column.$rowNumber)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle($column.'6:'.$column.$rowNumber)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        foreach (range('A', 'G') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->freezePane('A6');
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);

        return $spreadsheet;
    }

    private function briSnapshotReport(Request $request, string $pageTitle): View
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
        ]);
        if (array_key_exists('bulan', $filters) && ! array_key_exists('tahun', $filters)) {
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
        $selectedPeriod = $periods->firstWhere('tahun', $selectedYear) ?? $latestPeriod;
        $selectedMonth = (int) ($filters['bulan'] ?? $selectedPeriod?->bulan ?? now()->month);
        $snapshotScope = static fn (): Builder => PumkBriSnapshotBulanan::query()
            ->where('tahun', $selectedYear)
            ->where('bulan', $selectedMonth);

        $sectorExpression = "COALESCE(NULLIF(TRIM(sektor_ekonomi_bumn), ''), 'Sektor tidak diketahui')";
        $regionRows = $this->briUnitGroups($snapshotScope);
        $sectorRows = $this->briSnapshotGroups($snapshotScope, $sectorExpression);

        $qualityGroups = [];
        foreach (PumkBriCollectibility::options() as $category => $label) {
            $qualityGroups[$category] = [
                'label' => $label,
                'mitra_count' => 0,
                'realization' => '0.00',
                'outstanding' => '0.00',
            ];
        }
        $qualityPartnerGroups = [];
        foreach (PumkBriCollectibility::options() as $category => $label) {
            $qualityPartnerGroups[$category] = [];
        }
        $partnerSnapshots = $snapshotScope()
            ->select([
                'mitra_id', 'jumlah_realisasi', 'pinjaman_sumber', 'outstanding', 'saldo_piutang',
                'kolektibilitas_bumn', 'kolektibilitas_label', 'kolektibilitas_kode', 'tanggal_lunas',
                'nama_mitra_binaan', 'nama_mitra_sumber', 'kode_unit', 'bri_unit',
                'kabupaten_kota', 'wilayah_sumber', 'sektor_ekonomi_bumn', 'jenis_usaha',
                'sektor_usaha_sumber',
            ])
            ->with('mitra')
            ->get()
            ->groupBy('mitra_id');
        $profileRoute = $request->routeIs('superadmin.*')
            ? 'superadmin.umkm-binaan-bri.snapshot.show'
            : 'pumk-admin.umkm-binaan-bri.snapshot.show';
        foreach ($partnerSnapshots as $snapshots) {
            $category = PumkBriCollectibility::categoryForSnapshots($snapshots);
            if ($category === null) {
                continue;
            }

            $qualityGroups[$category]['mitra_count']++;
            $realization = '0.00';
            $outstanding = '0.00';
            foreach ($snapshots as $snapshot) {
                $snapshotRealization = $this->decimalAmount($snapshot->jumlah_realisasi ?? $snapshot->pinjaman_sumber);
                $snapshotOutstanding = $this->decimalAmount($snapshot->outstanding ?? $snapshot->saldo_piutang);
                $qualityGroups[$category]['realization'] = bcadd(
                    $qualityGroups[$category]['realization'],
                    $snapshotRealization,
                    2,
                );
                $qualityGroups[$category]['outstanding'] = bcadd(
                    $qualityGroups[$category]['outstanding'],
                    $snapshotOutstanding,
                    2,
                );
                $realization = bcadd($realization, $snapshotRealization, 2);
                $outstanding = bcadd($outstanding, $snapshotOutstanding, 2);
            }

            $mitraId = (int) $snapshots->first()->mitra_id;
            $mitraName = $snapshots
                ->map(fn ($snapshot): ?string => $snapshot->nama_mitra_binaan
                    ?: $snapshot->nama_mitra_sumber
                    ?: $snapshot->mitra?->nama_mitra)
                ->filter()
                ->first()
                ?: 'Nama mitra tidak diketahui';
            $unitBri = $snapshots
                ->map(fn ($snapshot): ?string => $snapshot->bri_unit)
                ->filter()
                ->unique()
                ->implode(', ') ?: 'Unit BRI tidak diketahui';
            $kcBri = $snapshots
                ->map(fn ($snapshot): string => $this->resolveBriKc(
                    $snapshot->kode_unit,
                    $snapshot->bri_unit,
                    $snapshot->kabupaten_kota,
                    $snapshot->wilayah_sumber,
                ))
                ->filter()
                ->unique()
                ->implode(', ') ?: 'KC tidak diketahui';
            $sector = $snapshots
                ->map(fn ($snapshot): ?string => $snapshot->sektor_ekonomi_bumn
                    ?: $snapshot->jenis_usaha
                    ?: $snapshot->sektor_usaha_sumber)
                ->filter()
                ->unique()
                ->implode(', ') ?: 'Sektor tidak diketahui';

            $qualityPartnerGroups[$category][] = [
                'mitra_id' => $mitraId,
                'nama_mitra' => $mitraName,
                'unit_bri' => $unitBri,
                'bri_unit' => $unitBri,
                'kc_bri' => $kcBri,
                'sektor_usaha' => $sector,
                'nilai_realisasi' => $realization,
                'realization' => $realization,
                'outstanding' => $outstanding,
                'outstanding_piutang' => $outstanding,
                'profile_url' => $mitraId > 0
                    ? route($profileRoute, [
                        'mitra' => $mitraId,
                        'bulan' => $selectedMonth,
                        'tahun' => $selectedYear,
                    ])
                    : null,
            ];
        }
        $qualityRows = array_values($qualityGroups);
        foreach ($qualityPartnerGroups as $category => $partners) {
            usort($partners, static fn (array $left, array $right): int => strnatcasecmp($left['nama_mitra'], $right['nama_mitra']));
            $qualityPartnerGroups[$category] = $partners;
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
            'qualityPartnerGroups' => $qualityPartnerGroups,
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

    /** @param array<int, string> $partners
     * @return array{normal:int,once:int,twice:int,three_or_more:int,reconditioning:int}
     */
    private function rescheduleSummary(array $partners): array
    {
        $summary = ['normal' => 0, 'once' => 0, 'twice' => 0, 'three_or_more' => 0, 'reconditioning' => 0];
        foreach ($partners as $status) {
            $key = match ($status) {
                'reschedule_1' => 'once',
                'reschedule_2' => 'twice',
                'reschedule_3' => 'three_or_more',
                'reconditioning' => 'reconditioning',
                default => 'normal',
            };
            $summary[$key]++;
        }

        return $summary;
    }

    /**
     * @param array<int, array{reschedule_count:int,loan_total:string,outstanding_total:string}> $partners
     * @return list<array{label:string,mitra_count:int,loan_total:string,outstanding_total:string,percentage:float,is_total:bool}>
     */
    private function rescheduleReportRows(array $partners): array
    {
        $categories = [
            'normal' => 'Normal',
            'reschedule_1' => 'Reschedule 1',
            'reschedule_2' => 'Reschedule 2',
            'reschedule_3' => 'Reschedule 3',
            'reconditioning' => 'Reconditioning',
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
            $tier = $partner['reschedule_status'];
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

    private function decimalAmount(mixed $amount): string
    {
        return bcadd((string) ($amount ?? '0'), '0', 2);
    }

    private function normalizeReportLabel(mixed $value): string
    {
        $label = trim(preg_replace('/\s+/u', ' ', (string) ($value ?? '')) ?? '');
        if ($label === '') {
            return 'Tidak diketahui';
        }

        $normalized = mb_strtolower($label, 'UTF-8');
        if (str_contains($normalized, 'wonogiri')) {
            return 'Wonogiri';
        }

        return mb_convert_case($normalized, MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * Ringkasan reguler dihitung dari mitra_ids yang sama dengan tabel Rekapitulasi Kualitas Piutang.
     * total_saldo_piutang adalah pokok + bunga, sehingga konsisten dengan Nilai Pokok Piutang dan Bunga
     * pada baris Total tabel kualitas; ini dapat berbeda dari ringkasan reschedule bila status reschedule
     * belum mencakup seluruh pinjaman pada kategori yang sama.
     *
     * @param array<string, array<string, mixed>> $qualityRows
     * @param array<string, mixed> $qualityTotals
     * @param array<int, array<string, mixed>> $partnerSummaries
     * @return array{jumlah_mitra_binaan:int,jumlah_mitra_aktif:int,jumlah_mitra_lunas:int,total_saldo_piutang:string,total_sisa_reschedule:string}
     */
    private function qualitySummaryMetrics(
        array $qualityRows,
        array $qualityTotals,
        int $datasetMitraCount,
        array $partnerSummaries,
    ): array
    {
        $activeMitraIds = [];
        $lunasMitraIds = [];
        foreach ($qualityRows as $category => $row) {
            if ($category === 'lunas') {
                $lunasMitraIds = array_merge($lunasMitraIds, array_keys($row['mitra_ids']));

                continue;
            }
            $activeMitraIds = array_merge($activeMitraIds, array_keys($row['mitra_ids']));
        }

        $activeMitraIds = array_values(array_unique(array_map('intval', $activeMitraIds)));
        $lunasMitraIds = array_values(array_unique(array_map('intval', $lunasMitraIds)));
        $totalSaldoPiutang = bcadd($qualityTotals['principal'], $qualityTotals['interest'], 2);
        $totalSisaReschedule = '0.00';
        foreach ($partnerSummaries as $partner) {
            $totalSisaReschedule = bcadd($totalSisaReschedule, $partner['outstanding_total'], 2);
        }

        return [
            'jumlah_mitra_binaan' => $datasetMitraCount,
            'jumlah_mitra_aktif' => count($activeMitraIds),
            'jumlah_mitra_lunas' => count($lunasMitraIds),
            'total_saldo_piutang' => $totalSaldoPiutang,
            'total_sisa_reschedule' => $totalSisaReschedule,
        ];
    }

    /** @return array<string, mixed> */
    private function emptyGroup(string $label): array
    {
        return [
            ...$this->emptyAmounts(),
            'label' => $label,
            'problem' => $this->emptyAmounts(),
            'lunas' => $this->emptyAmounts(),
            'active' => $this->emptyAmounts(),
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
    private function addLunas(array &$group, int $mitraId, string $principal, string $interest): void
    {
        $this->addAmounts($group['lunas'], $mitraId, $principal, $interest);
    }

    /** @param array<string, mixed> $group */
    private function addActive(array &$group, int $mitraId, string $principal, string $interest): void
    {
        $this->addAmounts($group['active'], $mitraId, $principal, $interest);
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
        $activeCount = count($group['active']['mitra_ids']);
        $lunasCount = count($group['lunas']['mitra_ids']);
        $activePrincipal = $group['active']['principal'];
        $lunasPrincipal = $group['lunas']['principal'];
        $activeInterest = $group['active']['interest'];
        $lunasInterest = $group['lunas']['interest'];

        return [
            'label' => $group['label'],
            ...$this->presentAmounts($group),
            'mitra_count' => $activeCount + $lunasCount,
            'principal' => bcadd($activePrincipal, $lunasPrincipal, 2),
            'interest' => bcadd($activeInterest, $lunasInterest, 2),
            'problem_count' => count($group['problem']['mitra_ids']),
            'problem_principal' => $group['problem']['principal'],
            'problem_interest' => $group['problem']['interest'],
            'active_count' => count($group['active']['mitra_ids']),
            'active_principal' => $group['active']['principal'],
            'active_interest' => $group['active']['interest'],
            'lunas_count' => count($group['lunas']['mitra_ids']),
            'lunas_principal' => $group['lunas']['principal'],
            'lunas_interest' => $group['lunas']['interest'],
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
