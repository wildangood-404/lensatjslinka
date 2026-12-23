<?php

namespace App\Http\Controllers;

use App\Exports\ReportTablesExcelExport;
use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramKerjaRka;
use App\Models\ProgramTpbAllocation;
use App\Models\TpbDashboard;
use App\Services\ProgramKerjaRkaSummary;
use App\Services\ProgramRealizationSummary;
use App\Services\ProgramReportQuery;
use App\Services\ProgramReportTableBuilder;
use App\Services\TpbRkaBudgetSummary;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgramReportController extends Controller
{
    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const STATUS_LABELS = [
        'draft' => 'Draft',
        'pending_fase1' => 'Menunggu Persetujuan Fase 1',
        'approved_fase1' => 'Disetujui Fase 1',
        'pending_fase2' => 'Menunggu Fase 2',
        'completed' => 'Selesai',
        'menunggu_review_proposal' => 'Menunggu Review Proposal',
        'revisi' => 'Revisi Proposal',
        'proposal_approve' => 'Proposal Disetujui',
        'menunggu_review_survei' => 'Menunggu Review Survei',
        'perbaikan' => 'Perbaikan',
        'survei_disetujui' => 'Survei Disetujui',
        'tertunda' => 'Tertunda',
        'pelaksanaan' => 'Pelaksanaan',
        'kasbon_disetujui' => 'Kasbon Disetujui',
        'kasbon_ditolak' => 'Kasbon Ditolak',
        'menunggu_review_laporan_akhir' => 'Menunggu Review Laporan Akhir',
        'revisi_laporan_akhir' => 'Revisi Laporan Akhir',
        'selesai' => 'Selesai',
        'berhenti' => 'Berhenti',
        'ditolak' => 'Ditolak',
    ];

    public function __invoke(Request $request): View
    {
        return view('admin.programs.report', $this->buildReportData($request));
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        return $this->exportType($request, 'program', 'excel');
    }

    public function exportPdf(Request $request): Response
    {
        return $this->exportType($request, 'program', 'pdf');
    }

    public function exportType(Request $request, string $type, string $format): Response|StreamedResponse
    {
        abort_unless(in_array($format, ['print', 'pdf', 'excel'], true), 404);
        abort_unless($type === 'all' || preg_match('/^(program|detail-program|pillar-detail|tpb|year|month|region|strategy-csv|strategy-priority|strategy-pendidikan|strategy-lingkungan|strategy-umk|strategy-non-priority|sroi)$/', $type) === 1, 404);

        $data = $this->buildReportData($request);
        $allTables = app(ProgramReportTableBuilder::class)->build($data);
        $tables = $type === 'all'
            ? $allTables
            : array_values(array_filter($allTables, fn (array $table): bool => $table['type'] === $type));
        abort_if($tables === [], 404);

        $fileType = match ($type) {
            'all' => 'semua-report',
            'program' => 'tjsl',
            default => Str::slug($type),
        };
        $extension = $format === 'excel' ? 'xlsx' : 'pdf';
        $filename = 'report-program-'.$fileType.'-'.$data['selectedYear'].'.'.$extension;

        if ($format === 'excel') {
            $spreadsheet = (new ReportTablesExcelExport($tables))->spreadsheet();

            return response()->streamDownload(static function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
                $spreadsheet->disconnectWorksheets();
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        if ($format === 'print') {
            $html = view('admin.report-program.pdf.tables', [
                'tables' => $tables,
                'documentTitle' => $type === 'all' ? 'Semua Report Program TJSL' : $tables[0]['title'],
                'printPreview' => true,
            ])->render();

            return response($html, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('admin.report-program.pdf.tables', [
            'tables' => $tables,
            'documentTitle' => $type === 'all' ? 'Semua Report Program TJSL' : $tables[0]['title'],
        ])->render(), 'UTF-8');
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function buildReportData(Request $request): array
    {
        $filters = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'pillar_id' => ['nullable', 'integer', 'exists:pillars,id'],
            'pilar_detail_id' => ['nullable', 'integer', 'exists:pillars,id'],
            'status' => ['nullable', Rule::in(array_unique([...Program::WORKFLOW_STATUSES, ...Program::PUBLIC_STATUSES]))],
            'tpb_dashboard_id' => ['nullable', 'integer', 'exists:tpb_dashboard,id'],
            'is_program_prioritas' => ['nullable', Rule::in(['0', '1'])],
        ]);

        $programYears = Program::query()
            ->get(['tanggal_program', 'created_at'])
            ->map(fn (Program $program): int => (int) Carbon::parse($program->tanggal_program ?? $program->created_at)->format('Y'))
            ->toBase();
        $years = $programYears
            ->merge(ProgramKerjaRka::query()->distinct()->pluck('tahun')->map(fn ($year): int => (int) $year))
            ->unique()
            ->sortDesc()
            ->values();
        $selectedYear = (int) ($filters['tahun'] ?? $years->first() ?? now()->year);
        $selectedMonth = isset($filters['bulan']) ? (int) $filters['bulan'] : null;
        $periodStart = Carbon::create($selectedYear, $selectedMonth ?? 1, 1)->startOfDay();
        $periodEnd = $selectedMonth === null
            ? $periodStart->copy()->endOfYear()->endOfDay()
            : $periodStart->copy()->endOfMonth()->endOfDay();

        $programs = app(ProgramReportQuery::class)->forPeriod($selectedYear, $selectedMonth, $filters);

        $rows = $programs->map(function (Program $program) use ($selectedYear, $filters): array {
            $goods = $program->actualAssistanceItems->where('tipe', 'barang')->values();
            $services = $program->actualAssistanceItems->where('tipe', 'jasa')->values();
            if ($program->is_historical_import && $program->actualAssistanceItems->isEmpty()) {
                $historicalItems = $program->assistanceItems->map(fn ($item): object => (object) [
                    'tipe' => $item->tipe,
                    'nama_item' => $item->nama_item,
                    'jumlah' => $item->jumlah,
                    'nominal' => null,
                    'tanggal_keluar' => null,
                ]);
                $goods = $historicalItems->where('tipe', 'barang')->values();
                $services = $historicalItems->where('tipe', 'jasa')->values();
            }
            $realization = app(ProgramRealizationSummary::class)->forProgram($program);
            $date = $program->tanggal_program ?? $program->created_at;
            $programDate = $date ? Carbon::parse($date) : null;
            $allocations = $program->tpbAllocations->where('tahun', $selectedYear);
            if (isset($filters['tpb_dashboard_id'])) {
                $allocations = $allocations->where('tpb_dashboard_id', (int) $filters['tpb_dashboard_id']);
            }

            return [
                'program' => $program,
                'date' => $programDate?->format('d-m-Y') ?? '-',
                'year' => $programDate?->year ?? $selectedYear,
                'month' => $programDate?->month ?? null,
                'status_label' => self::STATUS_LABELS[$program->status] ?? ucfirst(str_replace('_', ' ', $program->status)),
                'cash_amount' => $realization['cash_real'],
                'valuation_amount' => $realization['valuation_total'],
                'total_realization' => $realization['total_realization'],
                'goods' => $goods,
                'services' => $services,
                'goods_total' => (float) $goods->sum(fn ($item): float => (float) $item->nominal),
                'services_total' => (float) $services->sum(fn ($item): float => (float) $item->nominal),
                'planned_budget' => $allocations->isNotEmpty()
                    ? (float) $allocations->sum(fn ($allocation): float => (float) $allocation->rencana_anggaran)
                    : (float) $program->rencana_anggaran,
                'realized_budget' => $allocations->isNotEmpty()
                    ? (float) $allocations->sum(fn ($allocation): float => (float) $allocation->realisasi_anggaran)
                    : (float) $realization['total_realization'],
                'tpb_allocations' => $allocations,
            ];
        });
        $programKerjaReport = app(ProgramKerjaRkaSummary::class)->forReport($selectedYear, $selectedMonth, $filters);
        $yearPrograms = Program::query()
            ->with(['actualAssistanceItems', 'tpbAllocations'])
            ->when(isset($filters['pillar_id']), fn (Builder $query) => $query->where('pillar_id', $filters['pillar_id']))
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(isset($filters['tpb_dashboard_id']), fn (Builder $query) => $query->whereHas('tpbAllocations', fn (Builder $allocations) => $allocations
                ->where('tpb_dashboard_id', $filters['tpb_dashboard_id'])))
            ->when(isset($filters['is_program_prioritas']), fn (Builder $query) => $query->where('is_program_prioritas', (bool) $filters['is_program_prioritas']))
            ->when($selectedMonth !== null, function (Builder $query) use ($selectedMonth): void {
                $query->where(function (Builder $dates) use ($selectedMonth): void {
                    $dates->whereNotNull('tanggal_program')->whereMonth('tanggal_program', $selectedMonth)
                        ->orWhere(function (Builder $fallback) use ($selectedMonth): void {
                            $fallback->whereNull('tanggal_program')->whereMonth('created_at', $selectedMonth);
                        });
                });
            })
            ->get()
            ->filter(function (Program $program) use ($filters): bool {
                if (! isset($filters['tpb_dashboard_id'])) {
                    return true;
                }

                $programYear = (int) Carbon::parse($program->tanggal_program ?? $program->created_at)->format('Y');

                return $program->tpbAllocations
                    ->where('tahun', $programYear)
                    ->contains(fn ($allocation): bool => (int) $allocation->tpb_dashboard_id === (int) $filters['tpb_dashboard_id']);
            })
            ->map(function (Program $program) use ($filters): array {
                $year = (int) Carbon::parse($program->tanggal_program ?? $program->created_at)->format('Y');
                $allocations = $program->tpbAllocations->where('tahun', $year);
                if (isset($filters['tpb_dashboard_id'])) {
                    $allocations = $allocations->where('tpb_dashboard_id', (int) $filters['tpb_dashboard_id']);
                }
                $realization = app(ProgramRealizationSummary::class)->forProgram($program);

                return [
                    'program_id' => (int) $program->id,
                    'program_name' => (string) $program->nama_program,
                    'year' => $year,
                    'planned_budget' => $allocations->isNotEmpty()
                        ? (float) $allocations->sum(fn ($allocation): float => (float) $allocation->rencana_anggaran)
                        : (float) $program->rencana_anggaran,
                    'cash_amount' => (float) $realization['cash_real'],
                    'valuation_amount' => (float) $realization['valuation_total'],
                    'total_realization' => (float) $realization['total_realization'],
                ];
            });
        $yearReportRows = $yearPrograms->groupBy('year')->map(fn ($yearRows, $year): array => [
            'year' => (int) $year,
            'program_count' => $yearRows->count(),
            'planned_budget' => (float) $yearRows->sum('planned_budget'),
            'cash_total' => (float) $yearRows->sum('cash_amount'),
            'valuation_total' => (float) $yearRows->sum('valuation_amount'),
            'total_realization' => (float) $yearRows->sum('total_realization'),
            'filter_sources' => $yearRows->map(fn (array $row): array => [
                'program_id' => $row['program_id'],
                'name' => $row['program_name'],
                'count' => 1,
                'planned' => $row['planned_budget'],
                'filter_cash' => $row['cash_amount'],
                'filter_valuation' => $row['valuation_amount'],
                'filter_realized' => $row['total_realization'],
                'cash' => $row['cash_amount'],
                'valuation' => $row['valuation_amount'],
                'realized' => $row['total_realization'],
            ])->values()->all(),
        ])->sortBy('year')->values();

        $goodsItems = $programs->flatMap(fn (Program $program) => $program->actualAssistanceItems->where('tipe', 'barang'));
        $serviceItems = $programs->flatMap(fn (Program $program) => $program->actualAssistanceItems->where('tipe', 'jasa'));
        $summary = [
            'program_count' => $programs->count(),
            'planned_budget' => (float) $rows->sum('planned_budget'),
            'realized_budget' => (float) $rows->sum('realized_budget'),
            'cash_total' => (float) $rows->sum(fn (array $row): float => (float) $row['cash_amount']),
            'valuation_total' => (float) $rows->sum(fn (array $row): float => (float) $row['valuation_amount']),
            'actual_realization_total' => (float) $rows->sum(fn (array $row): float => (float) $row['total_realization']),
            'goods_count' => $goodsItems->count(),
            'goods_total' => (float) $goodsItems->sum(fn ($item): float => (float) $item->nominal),
            'services_count' => $serviceItems->count(),
            'services_total' => (float) $serviceItems->sum(fn ($item): float => (float) $item->nominal),
        ];
        $priorityPrograms = $programs->where('is_program_prioritas', true);
        $summary['priority_total'] = $priorityPrograms->count();
        $summary['priority_completed'] = $priorityPrograms->whereIn('status', ['selesai', 'completed'])->count();
        $summary['priority_percent'] = $summary['priority_total'] > 0
            ? round($summary['priority_completed'] / $summary['priority_total'] * 100, 1)
            : 0;

        $rkaBudgetsByTpb = app(TpbRkaBudgetSummary::class)->forPeriod(
            $selectedYear,
            $selectedMonth,
            isset($filters['tpb_dashboard_id']) ? (int) $filters['tpb_dashboard_id'] : null,
        );
        $rkaBudget = (float) $rkaBudgetsByTpb->sum();
        $rkaStart = $selectedMonth === null
            ? Carbon::create($selectedYear, 1, 1)->startOfDay()
            : $periodStart;
        $rkaEnd = $periodEnd;
        $rkaRealized = (float) ProgramTpbAllocation::query()
            ->where('tahun', $selectedYear)
            ->whereNotNull('realisasi_anggaran')
            ->when(isset($filters['tpb_dashboard_id']), fn (Builder $query) => $query->where('tpb_dashboard_id', $filters['tpb_dashboard_id']))
            ->whereHas('program', function (Builder $query) use ($rkaStart, $rkaEnd): void {
                $query->where(function (Builder $dates) use ($rkaStart, $rkaEnd): void {
                    $dates->whereBetween('tanggal_program', [$rkaStart->toDateString(), $rkaEnd->toDateString()])
                        ->orWhere(function (Builder $fallback) use ($rkaStart, $rkaEnd): void {
                            $fallback->whereNull('tanggal_program')->whereBetween('created_at', [$rkaStart, $rkaEnd]);
                        });
                });
            })
            ->sum('realisasi_anggaran');
        $summary['rka_budget'] = $rkaBudget;
        $summary['rka_realized'] = $rkaRealized;
        $summary['remaining_budget'] = $rkaBudget - $rkaRealized;

        $monthlyReportRows = collect(self::MONTHS)->map(function (string $monthName, int $month) use ($rows): array {
            $monthRows = $rows->where('month', $month);

            return [
                'month' => $month,
                'name' => $monthName,
                'program_count' => $monthRows->count(),
                'cash_total' => (float) $monthRows->sum(fn (array $row): float => (float) $row['cash_amount']),
                'valuation_total' => (float) $monthRows->sum(fn (array $row): float => (float) $row['valuation_amount']),
                'total_realization' => (float) $monthRows->sum(fn (array $row): float => (float) $row['total_realization']),
                'filter_sources' => $monthRows->map(fn (array $row): array => [
                    'program_id' => (int) $row['program']->id,
                    'name' => (string) $row['program']->nama_program,
                    'count' => 1,
                    'filter_cash' => (float) $row['cash_amount'],
                    'filter_valuation' => (float) $row['valuation_amount'],
                    'filter_realized' => (float) $row['total_realization'],
                    'cash' => (float) $row['cash_amount'],
                    'valuation' => (float) $row['valuation_amount'],
                    'realized' => (float) $row['total_realization'],
                ])->values()->all(),
            ];
        })->values();

        $regionReportRows = $rows->groupBy(function (array $row): string {
            $region = trim((string) $row['program']->lokasi_program);

            return strtolower($region !== '' ? $region : 'Wilayah tidak disebutkan');
        })->map(function ($regionRows): array {
            $region = trim((string) $regionRows->first()['program']->lokasi_program);

            return [
                'name' => $region !== '' ? $region : 'Wilayah tidak disebutkan',
                'program_count' => $regionRows->count(),
                'cash_total' => (float) $regionRows->sum(fn (array $row): float => (float) $row['cash_amount']),
                'valuation_total' => (float) $regionRows->sum(fn (array $row): float => (float) $row['valuation_amount']),
                'total_realization' => (float) $regionRows->sum(fn (array $row): float => (float) $row['total_realization']),
                'filter_sources' => $regionRows->map(fn (array $row): array => [
                    'program_id' => (int) $row['program']->id,
                    'name' => (string) $row['program']->nama_program,
                    'count' => 1,
                    'filter_cash' => (float) $row['cash_amount'],
                    'filter_valuation' => (float) $row['valuation_amount'],
                    'filter_realized' => (float) $row['total_realization'],
                    'cash' => (float) $row['cash_amount'],
                    'valuation' => (float) $row['valuation_amount'],
                    'realized' => (float) $row['total_realization'],
                ])->values()->all(),
            ];
        })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()
            ->map(function (array $region) use ($summary): array {
                $region['contribution_percent'] = $summary['actual_realization_total'] > 0
                    ? round($region['total_realization'] / $summary['actual_realization_total'] * 100, 1)
                    : 0;

                return $region;
            });

        $tpbReportById = [];
        foreach ($rows as $row) {
            $allocationGroups = $row['tpb_allocations']->groupBy(fn ($allocation): int => (int) $allocation->tpb_dashboard_id);
            if ($allocationGroups->isEmpty()) {
                $allocationGroups = collect([0 => collect()]);
            }
            $totalAllocationPlan = (float) $allocationGroups->sum(
                fn ($allocations): float => (float) $allocations->sum(fn ($allocation): float => (float) $allocation->rencana_anggaran),
            );

            foreach ($allocationGroups as $tpbId => $allocations) {
                $tpbId = (int) $tpbId;
                $allocatedPlan = (float) $allocations->sum(fn ($allocation): float => (float) $allocation->rencana_anggaran);
                $share = $totalAllocationPlan > 0
                    ? $allocatedPlan / $totalAllocationPlan
                    : 1 / $allocationGroups->count();
                $tpbReportById[$tpbId] ??= [
                    'tpb' => $allocations->first()?->tpb,
                    'program_ids' => [],
                    'planned_budget' => 0.0,
                    'cash_total' => 0.0,
                    'valuation_total' => 0.0,
                    'total_realization' => 0.0,
                    'filter_sources' => [],
                ];
                $tpbReportById[$tpbId]['program_ids'][$row['program']->id] = true;
                $tpbReportById[$tpbId]['planned_budget'] += $allocations->isEmpty()
                    ? (float) $row['planned_budget']
                    : $allocatedPlan;
                $tpbReportById[$tpbId]['cash_total'] += (float) $row['cash_amount'] * $share;
                $tpbReportById[$tpbId]['valuation_total'] += (float) $row['valuation_amount'] * $share;
                $tpbReportById[$tpbId]['total_realization'] += (float) $row['total_realization'] * $share;
                $tpbReportById[$tpbId]['filter_sources'][] = [
                    'program_id' => (int) $row['program']->id,
                    'name' => (string) $row['program']->nama_program,
                    'count' => 1,
                    'filter_cash' => (float) $row['cash_amount'],
                    'filter_valuation' => (float) $row['valuation_amount'],
                    'filter_realized' => (float) $row['total_realization'],
                    'cash' => (float) $row['cash_amount'] * $share,
                    'valuation' => (float) $row['valuation_amount'] * $share,
                    'realized' => (float) $row['total_realization'] * $share,
                ];
            }
        }
        $budgetTpbs = $rkaBudgetsByTpb->isNotEmpty()
            ? TpbDashboard::query()->whereIn('id', $rkaBudgetsByTpb->keys())->get()->keyBy('id')
            : collect();
        foreach ($rkaBudgetsByTpb as $tpbId => $plannedBudget) {
            $tpbId = (int) $tpbId;
            $tpbReportById[$tpbId] ??= [
                'tpb' => $budgetTpbs->get($tpbId),
                'program_ids' => [],
                'planned_budget' => 0.0,
                'cash_total' => 0.0,
                'valuation_total' => 0.0,
                'total_realization' => 0.0,
                'filter_sources' => [],
            ];
            $tpbReportById[$tpbId]['planned_budget'] = (float) $plannedBudget;
        }
        $tpbReportRows = collect(array_values($tpbReportById))
            ->map(function (array $tpbRow) use ($rkaBudgetsByTpb): array {
                $tpbRow['program_count'] = count($tpbRow['program_ids']);
                $tpbRow['name'] = $tpbRow['tpb']?->nama_tpb ?? 'Belum dipetakan';
                $tpbRow['nomor'] = $tpbRow['tpb']?->nomor_tpb ?? '';
                $tpbId = (int) ($tpbRow['tpb']?->id ?? 0);
                $tpbRow['planned_budget'] = (float) $rkaBudgetsByTpb->get($tpbId, 0);
                $tpbRow['absorption_percent'] = $tpbRow['planned_budget'] > 0
                    ? round($tpbRow['total_realization'] / $tpbRow['planned_budget'] * 100, 1)
                    : 0;

                return $tpbRow;
            })->sortBy(fn (array $tpbRow): string => $tpbRow['nomor'].' '.$tpbRow['name'], SORT_NATURAL | SORT_FLAG_CASE)->values();
        $tpbReportTotals = [
            'program_count' => $summary['program_count'],
            'planned_budget' => (float) $tpbReportRows->sum('planned_budget'),
            'cash_total' => (float) $tpbReportRows->sum('cash_total'),
            'valuation_total' => (float) $tpbReportRows->sum('valuation_total'),
            'total_realization' => (float) $tpbReportRows->sum('total_realization'),
        ];
        $tpbReportTotals['absorption_percent'] = $tpbReportTotals['planned_budget'] > 0
            ? round($tpbReportTotals['total_realization'] / $tpbReportTotals['planned_budget'] * 100, 1)
            : 0;
        $yearReportTotals = [
            'program_count' => (int) $yearReportRows->sum('program_count'),
            'planned_budget' => (float) $yearReportRows->sum('planned_budget'),
            'cash_total' => (float) $yearReportRows->sum('cash_total'),
            'valuation_total' => (float) $yearReportRows->sum('valuation_total'),
            'total_realization' => (float) $yearReportRows->sum('total_realization'),
        ];
        $buildProgramSummary = static fn ($reportRows): array => [
            'program_count' => $reportRows->count(),
            'planned_budget' => (float) $reportRows->sum('planned_budget'),
            'cash_total' => (float) $reportRows->sum(fn (array $row): float => (float) $row['cash_amount']),
            'valuation_total' => (float) $reportRows->sum(fn (array $row): float => (float) $row['valuation_amount']),
            'total_realization' => (float) $reportRows->sum(fn (array $row): float => (float) $row['total_realization']),
        ];
        $programReportText = static fn (Program $program): string => strtolower(implode(' ', array_filter([
            $program->kategori_program,
            $program->jenis_program_tpb,
            $program->nama_program,
            $program->deskripsi_program,
            $program->tujuan_program,
            $program->sasaran_program,
        ], fn ($value): bool => is_string($value) && trim($value) !== '')));
        $matchesTopic = static function (array $row, array $keywords) use ($programReportText): bool {
            $text = $programReportText($row['program']);

            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    return true;
                }
            }

            return false;
        };
        $hasTpb = static fn (array $row, array $numbers): bool => $row['tpb_allocations']->contains(
            fn ($allocation): bool => in_array(
                preg_replace('/\D+/', '', (string) ($allocation->tpb?->nomor_tpb ?? '')),
                $numbers,
                true,
            ),
        );
        $priorityRows = $rows->filter(fn (array $row): bool => (bool) $row['program']->is_program_prioritas)->values();
        $csvReportRows = $rows->filter(function (array $row) use ($programReportText): bool {
            return preg_match('/\bCSV\b|creating\s+shared\s+value/i', $programReportText($row['program'])) === 1;
        })->values();
        $priorityEducationRows = $priorityRows->filter(fn (array $row): bool => $hasTpb($row, ['4'])
            || $matchesTopic($row, ['pendidikan', 'sekolah', 'literasi', 'beasiswa', 'vokasi']))->values();
        $priorityEnvironmentRows = $priorityRows->filter(function (array $row) use ($hasTpb, $matchesTopic): bool {
            return str_contains(strtolower((string) ($row['program']->pillar?->name ?? '')), 'lingkungan')
                || $hasTpb($row, ['6', '12', '13', '14', '15'])
                || $matchesTopic($row, ['lingkungan', 'sampah', 'penghijauan', 'air bersih', 'konservasi', 'energi', 'iklim', 'hutan']);
        })->values();
        $priorityUmkRows = $priorityRows->filter(function (array $row) use ($matchesTopic): bool {
            return str_contains(strtolower((string) ($row['program']->pillar?->name ?? '')), 'ekonomi')
                || $matchesTopic($row, ['umkm', 'umk', 'usaha mikro', 'usaha kecil', 'kewirausahaan', 'pengembangan usaha']);
        })->values();
        $priorityReportRows = [
            'pendidikan' => [
                'title' => 'Program Prioritas Bidang Pendidikan',
                'rows' => $priorityEducationRows,
                'summary' => $buildProgramSummary($priorityEducationRows),
            ],
            'lingkungan' => [
                'title' => 'Program Prioritas Bidang Lingkungan',
                'rows' => $priorityEnvironmentRows,
                'summary' => $buildProgramSummary($priorityEnvironmentRows),
            ],
            'umk' => [
                'title' => 'Program Prioritas Bidang Pengembangan UMK',
                'rows' => $priorityUmkRows,
                'summary' => $buildProgramSummary($priorityUmkRows),
            ],
        ];
        $nonPriorityRows = $rows->filter(fn (array $row): bool => ! (bool) $row['program']->is_program_prioritas)->values();
        $hasSroiFlagColumn = Schema::hasColumn('programs', 'is_unggulan');
        $hasSroiRatioColumn = Schema::hasColumn('programs', 'sroi_ratio');
        $hasSroiStatusColumn = Schema::hasColumn('programs', 'sroi_status');
        $sroiReportRows = $rows->filter(function (array $row) use ($hasSroiFlagColumn, $hasSroiRatioColumn, $hasSroiStatusColumn): bool {
            $attributes = $row['program']->getAttributes();
            $isFlagged = $hasSroiFlagColumn
                ? (bool) ($attributes['is_unggulan'] ?? false)
                : (bool) $row['program']->is_program_prioritas;
            $hasSroiData = ($hasSroiRatioColumn && array_key_exists('sroi_ratio', $attributes) && $attributes['sroi_ratio'] !== null)
                || ($hasSroiStatusColumn && trim((string) ($attributes['sroi_status'] ?? '')) !== '');

            return $isFlagged || $hasSroiData;
        })->map(function (array $row) use ($hasSroiFlagColumn, $hasSroiRatioColumn, $hasSroiStatusColumn): array {
            $program = $row['program'];
            $attributes = $program->getAttributes();
            $ratio = $hasSroiRatioColumn ? ($attributes['sroi_ratio'] ?? null) : null;
            $status = $hasSroiStatusColumn ? trim((string) ($attributes['sroi_status'] ?? '')) : '';
            $impactNote = collect([
                $attributes['catatan_dampak'] ?? null,
                $program->tujuan_program,
                $program->sasaran_program,
                $program->catatan_terakhir,
                $program->deskripsi_program,
            ])->first(fn ($value): bool => is_string($value) && trim($value) !== '');
            $row['sroi_ratio'] = $ratio;
            $row['sroi_status_label'] = $status !== ''
                ? $status
                : ($ratio !== null
                    ? 'Rasio SROI tersedia'
                    : ($hasSroiFlagColumn
                        ? 'Ditandai unggulan · data SROI belum lengkap'
                        : 'Kandidat prioritas · status SROI belum tersedia'));
            $row['impact_note'] = $impactNote ?: 'Catatan dampak belum tersedia.';

            return $row;
        })->values();

        $pillarOrder = array_flip(['Sosial', 'Ekonomi', 'Lingkungan', 'Hukum & Tata Kelola']);
        $pillars = Pillar::query()->get()
            ->sort(function (Pillar $left, Pillar $right) use ($pillarOrder): int {
                $leftOrder = $pillarOrder[$left->name] ?? count($pillarOrder);
                $rightOrder = $pillarOrder[$right->name] ?? count($pillarOrder);
                $order = $leftOrder <=> $rightOrder;

                return $order !== 0 ? $order : strnatcasecmp($left->name, $right->name);
            })->values();
        $programKerjaRowsByPillar = $programKerjaReport['rows']->groupBy(
            fn (array $row): string => mb_strtolower(trim((string) $row['program_kerja']->pilar)),
        );
        $pillarSummaries = $pillars->map(function (Pillar $pillar) use ($rows, $programKerjaRowsByPillar): array {
            $pillarRows = $rows->filter(fn (array $row): bool => $row['program']->pillar_id === $pillar->id);
            $programKerjaRows = $programKerjaRowsByPillar->get(mb_strtolower(trim($pillar->name)), collect());
            $rkaBudget = (float) $programKerjaRows->sum('planned_budget');
            $cashRealization = (float) $programKerjaRows->sum('cash_amount');
            $valuationRealization = (float) $programKerjaRows->sum('valuation_amount');
            $totalRealization = (float) $programKerjaRows->sum('total_realization');

            return [
                'pillar' => $pillar,
                'total' => $pillarRows->count(),
                'program_kerja_count' => $programKerjaRows->count(),
                'rka_budget' => $rkaBudget,
                'cash_realization' => $cashRealization,
                'valuation_realization' => $valuationRealization,
                'total_realization' => $totalRealization,
                'achievement_percentage' => $rkaBudget > 0
                    ? round($totalRealization / $rkaBudget * 100, 1)
                    : 0.0,
                'realized' => (float) $pillarRows->sum('realized_budget'),
            ];
        });
        $nonPriorityPillarRows = $pillars->map(function (Pillar $pillar) use ($nonPriorityRows, $buildProgramSummary): array {
            $pillarRows = $nonPriorityRows->filter(fn (array $row): bool => $row['program']->pillar_id === $pillar->id);

            return [
                'name' => $pillar->name,
                ...$buildProgramSummary($pillarRows),
            ];
        });
        $unassignedNonPriorityRows = $nonPriorityRows->filter(fn (array $row): bool => $row['program']->pillar_id === null);
        if ($unassignedNonPriorityRows->isNotEmpty()) {
            $nonPriorityPillarRows->push([
                'name' => 'Belum ditentukan',
                ...$buildProgramSummary($unassignedNonPriorityRows),
            ]);
        }
        $nonPrioritySummary = $buildProgramSummary($nonPriorityRows);
        $prioritySummary = $buildProgramSummary($priorityRows);
        $csvSummary = $buildProgramSummary($csvReportRows);
        $sroiSummary = $buildProgramSummary($sroiReportRows);
        $pillarDetail = isset($filters['pilar_detail_id'])
            ? Pillar::query()->findOrFail($filters['pilar_detail_id'])
            : null;
        $pillarDetailRows = $pillarDetail === null
            ? collect()
            : $rows->filter(fn (array $row): bool => $row['program']->pillar_id === $pillarDetail->id)
                ->sort(function (array $left, array $right): int {
                    $leftProgram = $left['program'];
                    $rightProgram = $right['program'];
                    $leftProgramKerja = $leftProgram->programKerjaRka;
                    $rightProgramKerja = $rightProgram->programKerjaRka;

                    if ($leftProgramKerja === null || $rightProgramKerja === null) {
                        if ($leftProgramKerja === null && $rightProgramKerja !== null) {
                            return 1;
                        }
                        if ($leftProgramKerja !== null && $rightProgramKerja === null) {
                            return -1;
                        }
                    } else {
                        $nameOrder = strnatcasecmp(
                            trim((string) $leftProgramKerja->nama_program_kerja),
                            trim((string) $rightProgramKerja->nama_program_kerja),
                        );
                        if ($nameOrder !== 0) {
                            return $nameOrder;
                        }

                        $programKerjaOrder = (int) $leftProgramKerja->id <=> (int) $rightProgramKerja->id;
                        if ($programKerjaOrder !== 0) {
                            return $programKerjaOrder;
                        }
                    }

                    $leftDate = Carbon::parse($leftProgram->tanggal_program ?? $leftProgram->created_at)->getTimestamp();
                    $rightDate = Carbon::parse($rightProgram->tanggal_program ?? $rightProgram->created_at)->getTimestamp();
                    $dateOrder = $rightDate <=> $leftDate;

                    return $dateOrder !== 0
                        ? $dateOrder
                        : (int) $leftProgram->id <=> (int) $rightProgram->id;
                })
                ->values()
                ->map(function (array $row) use ($priorityReportRows): array {
                    $row['priority_label'] = $this->priorityLabelForProgram($row['program'], $priorityReportRows);

                    return $row;
                });
        $pillarDetailSummary = [
            'program_count' => $pillarDetailRows->count(),
            'planned_budget' => (float) $pillarDetailRows->sum('planned_budget'),
            'cash_total' => (float) $pillarDetailRows->sum(fn (array $row): float => (float) $row['cash_amount']),
            'valuation_total' => (float) $pillarDetailRows->sum(fn (array $row): float => (float) $row['valuation_amount']),
            'total_realization' => (float) $pillarDetailRows->sum(fn (array $row): float => (float) $row['total_realization']),
        ];
        $pillarDetailSummary['absorption_percent'] = $pillarDetailSummary['planned_budget'] > 0
            ? round($pillarDetailSummary['total_realization'] / $pillarDetailSummary['planned_budget'] * 100, 1)
            : 0;

        $tpbs = TpbDashboard::query()->orderBy('nomor_tpb')->get();
        $programDetailReport = $this->buildProgramDetailReport($programKerjaReport['rows'], $selectedYear);
        $reportData = [
            'rows' => $rows,
            'summary' => $summary,
            'programKerjaReportRows' => $programKerjaReport['rows'],
            'programKerjaReportSummary' => $programKerjaReport['summary'],
            'programDetailReport' => $programDetailReport,
            'pillarSummaries' => $pillarSummaries,
            'pillarDetail' => $pillarDetail,
            'pillarDetailRows' => $pillarDetailRows,
            'pillarDetailSummary' => $pillarDetailSummary,
            'years' => $years->isNotEmpty() ? $years : collect([$selectedYear]),
            'months' => self::MONTHS,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'selectedPillar' => $filters['pillar_id'] ?? null,
            'selectedStatus' => $filters['status'] ?? null,
            'selectedTpb' => $filters['tpb_dashboard_id'] ?? null,
            'selectedPriority' => $filters['is_program_prioritas'] ?? null,
            'priorityReportRows' => $priorityRows,
            'priorityReportSummary' => $prioritySummary,
            'priorityAreaReports' => $priorityReportRows,
            'csvReportRows' => $csvReportRows,
            'csvReportSummary' => $csvSummary,
            'nonPriorityRows' => $nonPriorityRows,
            'nonPriorityPillarRows' => $nonPriorityPillarRows,
            'nonPrioritySummary' => $nonPrioritySummary,
            'sroiReportRows' => $sroiReportRows,
            'sroiReportSummary' => $sroiSummary,
            'hasSroiFlagColumn' => $hasSroiFlagColumn,
            'hasSroiRatioColumn' => $hasSroiRatioColumn,
            'tpbReportRows' => $tpbReportRows,
            'tpbReportTotals' => $tpbReportTotals,
            'yearReportRows' => $yearReportRows,
            'yearReportTotals' => $yearReportTotals,
            'monthlyReportRows' => $monthlyReportRows,
            'regionReportRows' => $regionReportRows,
            'pillars' => $pillars,
            'tpbs' => $tpbs,
            'statusLabels' => self::STATUS_LABELS,
            'periodLabel' => $selectedMonth === null
                ? (string) $selectedYear
                : self::MONTHS[$selectedMonth].' '.$selectedYear,
        ];
        $reportData['filterSummary'] = $this->filterSummary($reportData);

        return $reportData;
    }

    /**
     * @param Collection<int, array<string, mixed>> $programKerjaRows
     * @return array{groups:Collection<int,array<string,mixed>>,grand_total:array<string,mixed>}
     */
    private function buildProgramDetailReport(Collection $programKerjaRows, int $selectedYear): array
    {
        $realizationSummary = app(ProgramRealizationSummary::class);
        $grand = [
            'rka' => 0.0,
            'cash' => 0.0,
            'valuation' => 0.0,
            'total' => 0.0,
        ];
        $groups = $programKerjaRows
            ->sortBy(fn (array $row): string => (string) $row['program_kerja']->nama_program_kerja)
            ->groupBy(fn (array $row): string => trim((string) $row['program_kerja']->nama_program_kerja))
            ->map(function (Collection $rows, string $programKerjaName) use ($realizationSummary, &$grand, $selectedYear): array {
                $programRows = [];
                $subtotal = [
                    'rka' => 0.0,
                    'cash' => 0.0,
                    'valuation' => 0.0,
                    'total' => 0.0,
                ];

                foreach ($rows as $row) {
                    $programKerja = $row['program_kerja'];
                    foreach ($programKerja->programs as $program) {
                        $realization = $realizationSummary->forProgram($program);
                        $allocationRows = $program->tpbAllocations
                            ->where('tahun', $selectedYear)
                            ->where('tpb_dashboard_id', $programKerja->no_tpb);
                        $plannedBudget = $allocationRows->isNotEmpty()
                            ? (float) $allocationRows->sum(fn ($allocation): float => (float) $allocation->rencana_anggaran)
                            : (float) $program->rencana_anggaran;
                        $cash = (float) $realization['cash_real'];
                        $valuation = (float) $realization['valuation_total'];
                        $total = (float) $realization['total_realization'];
                        $percentage = $plannedBudget > 0
                            ? round($total / $plannedBudget * 100, 2)
                            : 0.0;

                        $programRows[] = [
                            'nama_program' => (string) $program->nama_program,
                            'cid_non_cid' => $programKerja->jenis_program ?: '—',
                            'pilar' => $programKerja->pilar ?: ($program->effective_pilar ?: '—'),
                            'tpb' => 'TPB '.$programKerja->no_tpb,
                            'rka' => $plannedBudget,
                            'cash' => $cash,
                            'valuation' => $valuation,
                            'total' => $total,
                            'percentage' => $percentage,
                        ];
                        $subtotal['rka'] += $plannedBudget;
                        $subtotal['cash'] += $cash;
                        $subtotal['valuation'] += $valuation;
                        $subtotal['total'] += $total;
                        $grand['rka'] += $plannedBudget;
                        $grand['cash'] += $cash;
                        $grand['valuation'] += $valuation;
                        $grand['total'] += $total;
                    }

                    if ($programKerja->programs->isEmpty()) {
                        $plannedBudget = (float) $row['planned_budget'];
                        $cash = (float) $row['cash_amount'];
                        $valuation = (float) $row['valuation_amount'];
                        $total = (float) $row['total_realization'];
                        $subtotal['rka'] += $plannedBudget;
                        $subtotal['cash'] += $cash;
                        $subtotal['valuation'] += $valuation;
                        $subtotal['total'] += $total;
                        $grand['rka'] += $plannedBudget;
                        $grand['cash'] += $cash;
                        $grand['valuation'] += $valuation;
                        $grand['total'] += $total;
                    }
                }

                $subtotal['percentage'] = $subtotal['rka'] > 0
                    ? round($subtotal['total'] / $subtotal['rka'] * 100, 2)
                    : 0.0;

                $first = $rows->first()['program_kerja'];

                return [
                    'nama_program_kerja' => $programKerjaName,
                    'cid_non_cid' => $first->jenis_program ?: '—',
                    'pilar' => $first->pilar ?: '—',
                    'tpb' => 'TPB '.$first->no_tpb,
                    'programs' => collect($programRows),
                    'subtotal' => $subtotal,
                ];
            })
            ->values();

        $grand['percentage'] = $grand['rka'] > 0
            ? round($grand['total'] / $grand['rka'] * 100, 2)
            : 0.0;

        return [
            'groups' => $groups,
            'grand_total' => $grand,
        ];
    }

    private function priorityLabelForProgram(Program $program, array $priorityReportRows): string
    {
        foreach ([$program->programKerjaRka?->prioritas_bidang, $program->jenis_program_tpb] as $fieldValue) {
            $priorityField = trim((string) $fieldValue);
            $normalizedField = mb_strtolower($priorityField);

            if ($priorityField === '') {
                continue;
            }

            if (in_array($normalizedField, ['non-prioritas', 'non prioritas', 'tidak', 'false', '0'], true)) {
                return 'Non-Prioritas';
            }

            if (in_array($normalizedField, ['prioritas', 'prioritas umum', 'umum', 'ya', 'true', '1'], true)) {
                continue;
            }

            $knownAreas = [
                'pendidikan' => 'Prioritas Bidang Pendidikan',
                'lingkungan' => 'Prioritas Bidang Lingkungan',
                'umk' => 'Prioritas Bidang Pengembangan UMK',
                'umkm' => 'Prioritas Bidang Pengembangan UMK',
            ];
            $labels = collect($knownAreas)
                ->filter(fn (string $label, string $keyword): bool => str_contains($normalizedField, $keyword))
                ->unique()
                ->values();

            if ($labels->isNotEmpty()) {
                return $labels->implode(', ');
            }

            return str_contains($normalizedField, 'prioritas bidang')
                ? Str::title($priorityField)
                : 'Prioritas Bidang '.Str::title($priorityField);
        }

        if (! $program->is_program_prioritas) {
            return 'Non-Prioritas';
        }

        $matchingAreas = collect($priorityReportRows)
            ->filter(fn (array $area): bool => $area['rows']->contains(
                fn (array $row): bool => $row['program']->id === $program->id,
            ))
            ->map(fn (array $area): string => Str::after($area['title'], 'Program '))
            ->values();

        return $matchingAreas->isNotEmpty()
            ? $matchingAreas->implode(', ')
            : 'Prioritas umum';
    }

    private function filterSummary(array $reportData): string
    {
        return implode(' · ', [
            'Tahun '.$reportData['selectedYear'],
            $reportData['selectedMonth'] ? self::MONTHS[$reportData['selectedMonth']] : 'Semua bulan',
            $reportData['selectedPillar']
                ? ($reportData['pillars']->firstWhere('id', (int) $reportData['selectedPillar'])?->name ?? 'Pilar terpilih')
                : 'Semua pilar',
            $reportData['selectedStatus']
                ? ($reportData['statusLabels'][$reportData['selectedStatus']] ?? $reportData['selectedStatus'])
                : 'Semua status',
            $reportData['selectedTpb']
                ? ($reportData['tpbs']->firstWhere('id', (int) $reportData['selectedTpb'])?->nomor_tpb ?? 'TPB terpilih')
                : 'Semua TPB',
            $reportData['selectedPriority'] === '1'
                ? 'Program prioritas'
                : ($reportData['selectedPriority'] === '0' ? 'Program non-prioritas' : 'Semua program'),
        ]);
    }
}
