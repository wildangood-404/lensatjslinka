<?php

namespace App\Services\PublicPages;

use App\Models\BidangPrioritas;
use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramTpbAllocation;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Models\WilayahOperasional;
use App\Services\ProgramRealizationSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TjslDashboardPage
{
    public function monitoringTjsl(array $filters = []): View
    {
        $availableYears = Program::query()
            ->where('is_archived', false)
            ->whereIn('status', Program::OVERVIEW_STATUSES)
            ->get(['tanggal_program', 'created_at'])
            ->map(fn (Program $program): int => (int) Carbon::parse($program->tanggal_program ?? $program->created_at)->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();
        $year = (int) ($filters['tahun'] ?? $availableYears->first() ?? now()->year);
        $month = isset($filters['bulan']) && $filters['bulan'] !== '' ? (int) $filters['bulan'] : null;
        $tpbId = isset($filters['tpb_dashboard_id']) && $filters['tpb_dashboard_id'] !== ''
            ? (int) $filters['tpb_dashboard_id']
            : null;
        $priority = $filters['is_program_prioritas'] ?? '';
        $periodStart = Carbon::create($year, $month ?? 1, 1)->startOfDay();
        $periodEnd = $month === null
            ? $periodStart->copy()->endOfYear()->endOfDay()
            : $periodStart->copy()->endOfMonth()->endOfDay();
        $programs = Program::query()
            ->with(['pillar', 'actualAssistanceItems', 'tpbAllocations'])
            ->where('is_archived', false)
            ->whereIn('status', Program::OVERVIEW_STATUSES)
            ->where(function (Builder $query) use ($periodStart, $periodEnd): void {
                $query->whereBetween('tanggal_program', [$periodStart->toDateString(), $periodEnd->toDateString()])
                    ->orWhere(function (Builder $fallback) use ($periodStart, $periodEnd): void {
                        $fallback->whereNull('tanggal_program')
                            ->whereBetween('created_at', [$periodStart, $periodEnd]);
                    });
            })
            ->when($tpbId, fn (Builder $query) => $query->whereHas('tpbAllocations', fn (Builder $allocations) => $allocations
                ->where('tpb_dashboard_id', $tpbId)->where('tahun', $year)))
            ->when($priority !== '', fn (Builder $query) => $query->where('is_program_prioritas', (bool) $priority))
            ->orderByDesc('tanggal_program')
            ->orderByDesc('created_at')
            ->get();
        $programRows = $programs->map(fn (Program $program): array => [
            'program' => $program,
            'date' => Carbon::parse($program->tanggal_program ?? $program->created_at)->format('d-m-Y'),
            'realization' => app(ProgramRealizationSummary::class)->forProgram($program),
        ]);
        $financialRows = $programRows;
        $perPilar = Pillar::query()->orderBy('id')->get()->map(function (Pillar $pillar) use ($programRows, $financialRows, $year, $tpbId): object {
            $pillarRows = $programRows->filter(fn (array $row): bool => $row['program']->pillar_id === $pillar->id);
            $pillarFinancialRows = $financialRows->filter(fn (array $row): bool => $row['program']->pillar_id === $pillar->id);

            return (object) [
                'pillar_id' => $pillar->id,
                'pillar' => $pillar,
                'total' => $pillarRows->count(),
                'total_rencana' => $tpbId
                    ? (float) $pillarFinancialRows->flatMap(fn (array $row) => $row['program']->tpbAllocations
                        ->where('tahun', $year)->where('tpb_dashboard_id', $tpbId))->sum('rencana_anggaran')
                    : (float) $pillarRows->sum(fn (array $row): float => (float) $row['program']->rencana_anggaran),
                'total_realisasi' => $tpbId
                    ? (float) $pillarFinancialRows->flatMap(fn (array $row) => $row['program']->tpbAllocations
                        ->where('tahun', $year)->where('tpb_dashboard_id', $tpbId))->sum('realisasi_anggaran')
                    : (float) $pillarFinancialRows->sum(fn (array $row): float => (float) $row['realization']['total_realization']),
                'program_realized_total' => (float) $pillarFinancialRows->sum(fn (array $row): float => (float) $row['realization']['total_realization']),
                'cash_real' => (float) $pillarFinancialRows->sum(fn (array $row): float => (float) $row['realization']['cash_real']),
                'valuation_total' => (float) $pillarFinancialRows->sum(fn (array $row): float => (float) $row['realization']['valuation_total']),
            ];
        });

        $perWilayah = WilayahOperasional::query()
            ->orderByRaw('CASE WHEN nama = ? THEN 1 ELSE 0 END', ['Wilayah Lainnya'])
            ->orderByDesc('realisasi_anggaran')
            ->orderBy('nama')
            ->get();
        $bidangPrioritas = BidangPrioritas::query()
            ->orderBy('id')
            ->get();
        $tpbDashboard = TpbDashboard::query()
            ->get()
            ->sortBy(fn (TpbDashboard $tpb) => (int) preg_replace('/\D+/', '', $tpb->nomor_tpb))
            ->values();

        $totalRencana = (float) $perPilar->sum('total_rencana');
        $totalRealisasi = (float) $perPilar->sum('total_realisasi');
        $totalCashReal = (float) $financialRows->sum(fn (array $row): float => (float) $row['realization']['cash_real']);
        $totalValuation = (float) $financialRows->sum(fn (array $row): float => (float) $row['realization']['valuation_total']);
        $penyerapan = $totalRencana > 0
            ? min(100, round(($totalRealisasi / $totalRencana) * 100, 1))
            : 0;
        $budgetQuery = TpbRkaBudget::query()->forPeriod($year, $month)->when($tpbId, fn (Builder $query) => $query->where('tpb_dashboard_id', $tpbId));
        $rkaBudget = (float) (clone $budgetQuery)->sum('pagu_anggaran');
        $rkaRealized = (float) ProgramTpbAllocation::query()
            ->where('tahun', $year)
            ->whereNotNull('realisasi_anggaran')
            ->when($tpbId, fn (Builder $query) => $query->where('tpb_dashboard_id', $tpbId))
            ->whereHas('program', function (Builder $query) use ($periodStart, $periodEnd): void {
                $query->where(function (Builder $dates) use ($periodStart, $periodEnd): void {
                    $dates->whereBetween('tanggal_program', [$periodStart->toDateString(), $periodEnd->toDateString()])
                        ->orWhere(function (Builder $fallback) use ($periodStart, $periodEnd): void {
                            $fallback->whereNull('tanggal_program')->whereBetween('created_at', [$periodStart, $periodEnd]);
                        });
                });
            })
            ->sum('realisasi_anggaran');
        $selectedPillar = isset($filters['pillar_id']) ? (int) $filters['pillar_id'] : null;
        $details = $selectedPillar
            ? $financialRows->filter(fn (array $row): bool => $row['program']->pillar_id === $selectedPillar)->values()
            : collect();
        $filterState = [
            'tahun' => $year,
            'bulan' => $month,
            'tpb_dashboard_id' => $tpbId,
            'is_program_prioritas' => $priority,
        ];
        $dashboardUpdatedAt = collect([
            Pillar::query()->max('updated_at'),
            WilayahOperasional::query()->max('updated_at'),
            BidangPrioritas::query()->max('updated_at'),
            TpbDashboard::query()->max('updated_at'),
            Program::query()->max('updated_at'),
        ])
            ->filter()
            ->map(fn ($timestamp) => Carbon::parse($timestamp))
            ->sortDesc()
            ->first();

        return view('pages.home', [
            'dashboardType' => 'tjsl',
            'faqs' => json_decode(file_get_contents(resource_path('data/faqs.json')), true) ?? [],
            'perPilar' => $perPilar,
            'perWilayah' => $perWilayah,
            'bidangPrioritas' => $bidangPrioritas,
            'tpbDashboard' => $tpbDashboard,
            'totalRencana' => $totalRencana,
            'totalRealisasi' => $totalRealisasi,
            'totalCashReal' => $totalCashReal,
            'totalValuation' => $totalValuation,
            'rkaBudget' => $rkaBudget,
            'rkaRealized' => $rkaRealized,
            'remainingBudget' => $rkaBudget - $rkaRealized,
            'penyerapan' => $penyerapan,
            'programRows' => $programRows,
            'pillarDetails' => $details,
            'selectedPillar' => $selectedPillar,
            'monitoringFilters' => $filterState,
            'programYears' => $availableYears->isNotEmpty() ? $availableYears : collect([$year]),
            'programMonths' => [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ],
            'dashboardUpdatedAt' => $dashboardUpdatedAt,
        ]);
    }
}
