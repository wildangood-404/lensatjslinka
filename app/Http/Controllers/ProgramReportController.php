<?php

namespace App\Http\Controllers;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramTpbAllocation;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Services\ProgramRealizationSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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
        $filters = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'pillar_id' => ['nullable', 'integer', 'exists:pillars,id'],
            'status' => ['nullable', Rule::in(array_unique([...Program::WORKFLOW_STATUSES, ...Program::PUBLIC_STATUSES]))],
            'tpb_dashboard_id' => ['nullable', 'integer', 'exists:tpb_dashboard,id'],
            'is_program_prioritas' => ['nullable', Rule::in(['0', '1'])],
        ]);

        $years = Program::query()
            ->get(['tanggal_program', 'created_at'])
            ->map(fn (Program $program): int => (int) Carbon::parse($program->tanggal_program ?? $program->created_at)->format('Y'))
            ->toBase()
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
            $allocations = $program->tpbAllocations->where('tahun', $selectedYear);
            if (isset($filters['tpb_dashboard_id'])) {
                $allocations = $allocations->where('tpb_dashboard_id', (int) $filters['tpb_dashboard_id']);
            }

            return [
                'program' => $program,
                'date' => $date ? Carbon::parse($date)->format('d-m-Y') : '-',
                'status_label' => self::STATUS_LABELS[$program->status] ?? ucfirst(str_replace('_', ' ', $program->status)),
                'cash_amount' => $realization['cash_real'],
                'used_goods_value' => $realization['used_goods_value'],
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

        $goodsItems = $programs->flatMap(fn (Program $program) => $program->actualAssistanceItems->where('tipe', 'barang'));
        $serviceItems = $programs->flatMap(fn (Program $program) => $program->actualAssistanceItems->where('tipe', 'jasa'));
        $summary = [
            'program_count' => $programs->count(),
            'planned_budget' => (float) $rows->sum('planned_budget'),
            'realized_budget' => (float) $rows->sum('realized_budget'),
            'cash_total' => (float) $rows->sum(fn (array $row): float => (float) $row['cash_amount']),
            'used_goods_total' => (float) $rows->sum(fn (array $row): float => (float) $row['used_goods_value']),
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

        $rkaQuery = TpbRkaBudget::query()->forPeriod($selectedYear, $selectedMonth)
            ->when(isset($filters['tpb_dashboard_id']), fn (Builder $query) => $query->where('tpb_dashboard_id', $filters['tpb_dashboard_id']));
        $rkaBudget = (float) (clone $rkaQuery)->sum('pagu_anggaran');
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

        $topRows = $rows->sortByDesc('realized_budget')->take(10)->values();
        $chartData = [
            'assistance' => [
                'labels' => ['Uang Real', 'Valuasi Barang', 'Valuasi Jasa', 'Barang Bekas'],
                'values' => [$summary['cash_total'], $summary['goods_total'], $summary['services_total'], $summary['used_goods_total']],
            ],
            'programs' => [
                'labels' => $topRows->map(fn (array $row): string => $row['program']->nama_program)->all(),
                'planned' => $topRows->pluck('planned_budget')->all(),
                'realized' => $topRows->pluck('realized_budget')->all(),
            ],
        ];
        $pillarSummaries = Pillar::query()->orderBy('name')->get()->map(function (Pillar $pillar) use ($rows): array {
            $pillarRows = $rows->filter(fn (array $row): bool => $row['program']->pillar_id === $pillar->id);

            return [
                'pillar' => $pillar,
                'total' => $pillarRows->count(),
                'realized' => (float) $pillarRows->sum('realized_budget'),
            ];
        });

        return view('admin.programs.report', [
            'rows' => $rows,
            'summary' => $summary,
            'pillarSummaries' => $pillarSummaries,
            'chartData' => $chartData,
            'years' => $years->isNotEmpty() ? $years : collect([$selectedYear]),
            'months' => self::MONTHS,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'selectedPillar' => $filters['pillar_id'] ?? null,
            'selectedStatus' => $filters['status'] ?? null,
            'selectedTpb' => $filters['tpb_dashboard_id'] ?? null,
            'selectedPriority' => $filters['is_program_prioritas'] ?? null,
            'pillars' => Pillar::query()->orderBy('name')->get(),
            'tpbs' => TpbDashboard::query()->orderBy('nomor_tpb')->get(),
            'statusLabels' => self::STATUS_LABELS,
            'periodLabel' => $selectedMonth === null
                ? (string) $selectedYear
                : self::MONTHS[$selectedMonth].' '.$selectedYear,
        ]);
    }
}
