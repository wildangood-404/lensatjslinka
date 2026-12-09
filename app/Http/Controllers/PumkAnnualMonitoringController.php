<?php

namespace App\Http\Controllers;

use App\Models\UmkmMonitoring;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PumkAnnualMonitoringController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate(['tahun' => ['nullable', 'integer', 'between:1900,2100']]);
        $year = (int) ($filters['tahun'] ?? now()->year);
        $baseQuery = UmkmMonitoring::query()->where('periode_tahun', $year);
        $records = (clone $baseQuery)
            ->with('mitra:id,nama_mitra')
            ->orderByDesc('tanggal_kunjungan')
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('pumk-admin.monitoring.annual', [
            'year' => $year,
            'years' => UmkmMonitoring::query()->select('periode_tahun')->distinct()->orderByDesc('periode_tahun')
                ->pluck('periode_tahun')->push(now()->year)->unique()->sortDesc()->values(),
            'records' => $records,
            'summary' => [
                'visits' => (int) (clone $baseQuery)->count(),
                'partners' => (int) (clone $baseQuery)->distinct('mitra_id')->count('mitra_id'),
                'followups' => (int) (clone $baseQuery)->whereNotNull('tindak_lanjut')->where('tindak_lanjut', '!=', '')->count(),
                'documented' => (int) (clone $baseQuery)->whereNotNull('dokumentasi')->count(),
            ],
        ]);
    }
}
