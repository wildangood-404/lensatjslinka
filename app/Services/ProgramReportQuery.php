<?php

namespace App\Services;

use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

final class ProgramReportQuery
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Program>
     */
    public function forPeriod(int $year, ?int $month, array $filters = []): Collection
    {
        $periodStart = Carbon::create($year, $month ?? 1, 1)->startOfDay();
        $periodEnd = $month === null
            ? $periodStart->copy()->endOfYear()->endOfDay()
            : $periodStart->copy()->endOfMonth()->endOfDay();

        return Program::query()
            ->with(['pillar', 'programKerjaRka', 'assistanceItems', 'actualAssistanceItems', 'tpbAllocations'])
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
                ->where('tpb_dashboard_id', $filters['tpb_dashboard_id'])->where('tahun', $year)))
            ->when(isset($filters['is_program_prioritas']), fn (Builder $query) => $query->where('is_program_prioritas', (bool) $filters['is_program_prioritas']))
            ->orderByDesc('tanggal_program')
            ->orderByDesc('created_at')
            ->get();
    }
}
