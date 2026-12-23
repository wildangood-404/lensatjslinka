<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tpb_dashboard_id' => ['nullable', 'integer', 'exists:tpb_dashboard,id'],
            'is_program_prioritas' => ['nullable', Rule::in(['0', '1'])],
        ]);
        $filters['tahun'] = (int) ($filters['tahun'] ?? now()->year);
        $filters['bri_latest_snapshot'] = ! $request->filled('tahun') && ! $request->filled('bulan');

        return view('admin.dashboard', ['dashboardFilters' => $filters]);
    }
}
