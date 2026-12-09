<?php

namespace App\Http\Controllers;

use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Models\ProgramTpbAllocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TpbRkaBudgetController extends Controller
{
    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $year = (int) ($filters['tahun'] ?? now()->year);
        $month = (int) ($filters['bulan'] ?? now()->month);
        $periodStart = Carbon::create($year, $month, 1)->startOfDay();
        $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();
        $tpbs = TpbDashboard::query()->orderBy('nomor_tpb')->get();
        $budgets = TpbRkaBudget::query()->forPeriod($year, $month)->get()->keyBy('tpb_dashboard_id');
        $realizations = ProgramTpbAllocation::query()
            ->where('tahun', $year)
            ->whereNotNull('realisasi_anggaran')
            ->whereHas('program', function (Builder $query) use ($periodStart, $periodEnd): void {
                $query->where(function (Builder $dates) use ($periodStart, $periodEnd): void {
                    $dates->whereBetween('tanggal_program', [$periodStart->toDateString(), $periodEnd->toDateString()])
                        ->orWhere(function (Builder $fallback) use ($periodStart, $periodEnd): void {
                            $fallback->whereNull('tanggal_program')
                                ->whereBetween('created_at', [$periodStart, $periodEnd]);
                        });
                });
            })
            ->selectRaw('tpb_dashboard_id, SUM(realisasi_anggaran) AS total')
            ->groupBy('tpb_dashboard_id')
            ->pluck('total', 'tpb_dashboard_id');

        return view('admin.programs.tpb-rka', [
            'tpbs' => $tpbs,
            'budgets' => $budgets,
            'realizations' => $realizations,
            'year' => $year,
            'month' => $month,
            'months' => self::MONTHS,
            'years' => TpbRkaBudget::query()->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun')
                ->push(now()->year)->unique()->sortDesc()->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:1900,2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'budgets' => ['required', 'array'],
            'budgets.*.tpb_dashboard_id' => ['required', 'integer', 'distinct', 'exists:tpb_dashboard,id'],
            'budgets.*.pagu_anggaran' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data['budgets'] as $budget) {
                TpbRkaBudget::updateOrCreate(
                    [
                        'tpb_dashboard_id' => $budget['tpb_dashboard_id'],
                        'tahun' => $data['tahun'],
                        'bulan' => $data['bulan'],
                    ],
                    ['pagu_anggaran' => $budget['pagu_anggaran']],
                );
            }
        });

        return redirect()->route('admin.tpb-rka.index', ['tahun' => $data['tahun'], 'bulan' => $data['bulan']])
            ->with('success', 'Pagu RKA TPB berhasil disimpan.');
    }
}
