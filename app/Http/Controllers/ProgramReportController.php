<?php

namespace App\Http\Controllers;

use App\Exports\ReportTablesExcelExport;
use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramKerjaRka;
use App\Models\ProgramTpbAllocation;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Services\ProgramRealizationSummary;
use App\Services\ProgramReportTableBuilder;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        abort_unless(in_array($format, ['pdf', 'excel'], true), 404);
        abort_unless($type === 'all' || preg_match('/^(program|tpb|year|month|region|strategy-csv|strategy-priority|strategy-pendidikan|strategy-lingkungan|strategy-umk|strategy-non-priority|sroi)$/', $type) === 1, 404);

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

        $programs = Program::query()
            ->with(['pillar', 'assistanceItems', 'actualAssistanceItems', 'tpbAllocations'])
            ->where(function (Builder $query) use ($periodStart, $periodEnd): void {
                $query->whereBetween('tanggal_program', [$periodStart->toDateString(), $periodEnd->toDateString()])
                    ->orWhere(function (Builder $fallback) use ($periodStart, $periodEnd): void {
                        $fallback->whereNull('tanggal_program')
                            ->whereBetween('created_at', [$periodStart, $periodEnd]);
                    });
            })
            ->when(isset($filters['pillar_id']), fn (Builder $query) => $query->where('pillar_id', $filters['pillar_id']))
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(isset($filters['tpb_dashboard_id']), fn (Builder $query) => $query->whereHas('tpbAllocations', fn (Builder $allocations) => $allocations
                ->where('tpb_dashboard_id', $filters['tpb_dashboard_id'])->where('tahun', $selectedYear)))
            ->when(isset($filters['is_program_prioritas']), fn (Builder $query) => $query->where('is_program_prioritas', (bool) $filters['is_program_prioritas']))
            ->orderByDesc('tanggal_program')
            ->orderByDesc('created_at')
            ->get();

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
        $programKerjaReport = $this->buildProgramKerjaReport($selectedYear, $selectedMonth, $filters);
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

        $rkaBudgetQuery = TpbRkaBudget::query()->where('tahun', $selectedYear)
            ->when(isset($filters['tpb_dashboard_id']), fn (Builder $query) => $query->where('tpb_dashboard_id', $filters['tpb_dashboard_id']));
        if ($selectedMonth !== null) {
            $rkaBudgetsByTpb = (clone $rkaBudgetQuery)
                ->where('bulan', $selectedMonth)
                ->pluck('pagu_anggaran', 'tpb_dashboard_id')
                ->map(fn ($amount): float => (float) $amount);
        } else {
            $annualRkaBudgets = (clone $rkaBudgetQuery)
                ->where('bulan', 0)
                ->get(['tpb_dashboard_id', 'pagu_anggaran']);
            $rkaBudgetsByTpb = (clone $rkaBudgetQuery)
                ->whereBetween('bulan', [1, 12])
                ->selectRaw('tpb_dashboard_id, SUM(pagu_anggaran) AS total')
                ->groupBy('tpb_dashboard_id')
                ->pluck('total', 'tpb_dashboard_id')
                ->map(fn ($amount): float => (float) $amount);

            foreach ($annualRkaBudgets as $annualRkaBudget) {
                $rkaBudgetsByTpb->put(
                    (int) $annualRkaBudget->tpb_dashboard_id,
                    (float) $annualRkaBudget->pagu_anggaran,
                );
            }
        }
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
                ];
                $tpbReportById[$tpbId]['program_ids'][$row['program']->id] = true;
                $tpbReportById[$tpbId]['planned_budget'] += $allocations->isEmpty()
                    ? (float) $row['planned_budget']
                    : $allocatedPlan;
                $tpbReportById[$tpbId]['cash_total'] += (float) $row['cash_amount'] * $share;
                $tpbReportById[$tpbId]['valuation_total'] += (float) $row['valuation_amount'] * $share;
                $tpbReportById[$tpbId]['total_realization'] += (float) $row['total_realization'] * $share;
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

        $pillars = Pillar::query()->orderBy('name')->get();
        $pillarSummaries = $pillars->map(function (Pillar $pillar) use ($rows): array {
            $pillarRows = $rows->filter(fn (array $row): bool => $row['program']->pillar_id === $pillar->id);

            return [
                'pillar' => $pillar,
                'total' => $pillarRows->count(),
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
            : $rows->filter(fn (array $row): bool => $row['program']->pillar_id === $pillarDetail->id)->values();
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
        $reportData = [
            'rows' => $rows,
            'summary' => $summary,
            'programKerjaReportRows' => $programKerjaReport['rows'],
            'programKerjaReportSummary' => $programKerjaReport['summary'],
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
     * @param  array<string, mixed>  $filters
     * @return array{rows: Collection<int, array<string, mixed>>, summary: array<string, int|float>}
     */
    private function buildProgramKerjaReport(int $selectedYear, ?int $selectedMonth, array $filters): array
    {
        $query = ProgramKerjaRka::query()->where('tahun', $selectedYear);

        if (isset($filters['pillar_id'])) {
            $pillarName = Pillar::query()->whereKey($filters['pillar_id'])->value('name');
            $query->whereRaw('LOWER(TRIM(pilar)) = ?', [mb_strtolower(trim((string) $pillarName))]);
        }

        if (isset($filters['tpb_dashboard_id'])) {
            $tpbNumberLabel = TpbDashboard::query()->whereKey($filters['tpb_dashboard_id'])->value('nomor_tpb');
            $tpbNumber = preg_match('/\d+/', (string) $tpbNumberLabel, $matches) === 1
                ? (int) $matches[0]
                : null;
            $tpbNumber === null
                ? $query->whereRaw('1 = 0')
                : $query->where('no_tpb', $tpbNumber);
        }

        if (isset($filters['is_program_prioritas'])) {
            $query->where(function (Builder $priorities) use ($filters): void {
                if ((bool) $filters['is_program_prioritas']) {
                    $priorities->whereNotNull('prioritas_bidang')->whereRaw("TRIM(prioritas_bidang) <> ''");
                } else {
                    $priorities->whereNull('prioritas_bidang')->orWhereRaw("TRIM(prioritas_bidang) = ''");
                }
            });
        }

        $programKerjaRows = $query
            ->with(['programs' => function (HasMany $programs) use ($selectedMonth, $filters): void {
                $programs->with('actualAssistanceItems')
                    ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']));

                if ($selectedMonth !== null) {
                    $programs->where(function (Builder $dates) use ($selectedMonth): void {
                        $dates->whereNotNull('tanggal_program')->whereMonth('tanggal_program', $selectedMonth)
                            ->orWhere(function (Builder $fallback) use ($selectedMonth): void {
                                $fallback->whereNull('tanggal_program')->whereMonth('created_at', $selectedMonth);
                            });
                    });
                }
            }])
            ->orderBy('no_tpb')
            ->orderBy('nama_program_kerja')
            ->get();

        $realizationSummary = app(ProgramRealizationSummary::class);
        $rows = $programKerjaRows->map(function (ProgramKerjaRka $programKerja) use ($realizationSummary): array {
            $realization = $programKerja->programs->reduce(
                function (array $totals, Program $program) use ($realizationSummary): array {
                    $programTotals = $realizationSummary->forProgram($program);

                    return [
                        'cash_amount' => bcadd($totals['cash_amount'], $programTotals['cash_real'], 2),
                        'valuation_amount' => bcadd($totals['valuation_amount'], $programTotals['valuation_total'], 2),
                        'total_realization' => bcadd($totals['total_realization'], $programTotals['total_realization'], 2),
                    ];
                },
                ['cash_amount' => '0.00', 'valuation_amount' => '0.00', 'total_realization' => '0.00'],
            );

            return [
                'program_kerja' => $programKerja,
                'planned_budget' => (float) $programKerja->rka,
                'cash_amount' => (float) $realization['cash_amount'],
                'valuation_amount' => (float) $realization['valuation_amount'],
                'total_realization' => (float) $realization['total_realization'],
            ];
        });

        return [
            'rows' => $rows,
            'summary' => [
                'program_count' => $rows->count(),
                'planned_budget' => (float) $rows->sum('planned_budget'),
                'cash_total' => (float) $rows->sum('cash_amount'),
                'valuation_total' => (float) $rows->sum('valuation_amount'),
                'actual_realization_total' => (float) $rows->sum('total_realization'),
            ],
        ];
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
