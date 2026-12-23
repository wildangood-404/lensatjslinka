<?php

namespace App\Services;

use App\Models\TpbRkaBudget;
use Illuminate\Support\Collection;

final class TpbRkaBudgetSummary
{
    /**
     * @return Collection<int, float>
     */
    public function forPeriod(int $year, ?int $month = null, ?int $tpbId = null): Collection
    {
        $query = TpbRkaBudget::query()
            ->where('tahun', $year)
            ->when($tpbId !== null, fn ($builder) => $builder->where('tpb_dashboard_id', $tpbId));

        if ($month !== null) {
            return (clone $query)
                ->where('bulan', $month)
                ->pluck('pagu_anggaran', 'tpb_dashboard_id')
                ->map(fn ($amount): float => (float) $amount);
        }

        $annualBudgets = (clone $query)
            ->where('bulan', 0)
            ->pluck('pagu_anggaran', 'tpb_dashboard_id')
            ->map(fn ($amount): float => (float) $amount);
        $monthlyBudgets = (clone $query)
            ->whereBetween('bulan', [1, 12])
            ->selectRaw('tpb_dashboard_id, SUM(pagu_anggaran) AS total')
            ->groupBy('tpb_dashboard_id')
            ->pluck('total', 'tpb_dashboard_id')
            ->map(fn ($amount): float => (float) $amount);

        foreach ($annualBudgets as $tpbId => $amount) {
            $monthlyBudgets->put((int) $tpbId, $amount);
        }

        return $monthlyBudgets;
    }
}
