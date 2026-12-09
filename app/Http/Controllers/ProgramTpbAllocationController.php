<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Services\AdminTjsl\ProgramPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProgramTpbAllocationController extends Controller
{
    public function update(Request $request, Program $program, ProgramPages $pages): RedirectResponse
    {
        $pages->authorizeOwner($request, $program);
        abort_unless(! $program->is_archived && ! in_array($program->status, ['selesai', 'completed'], true), 403);

        $data = $request->validate([
            'allocations' => ['nullable', 'array', 'max:20'],
            'allocations.*.tpb_dashboard_id' => ['required', 'integer', 'distinct', 'exists:tpb_dashboard,id'],
            'allocations.*.tahun' => ['required', 'integer', 'between:1900,2100'],
            'allocations.*.rencana_anggaran' => ['required', 'numeric', 'min:0'],
            'allocations.*.realisasi_anggaran' => ['nullable', 'numeric', 'min:0'],
        ]);
        $allocations = $data['allocations'] ?? [];

        DB::transaction(function () use ($program, $allocations): void {
            $ids = collect($allocations)->pluck('tpb_dashboard_id')->all();
            $existing = $program->tpbAllocations();
            if ($ids !== []) {
                $existing->whereNotIn('tpb_dashboard_id', $ids);
            }
            $existing->delete();

            foreach ($allocations as $allocation) {
                $program->tpbAllocations()->updateOrCreate(
                    [
                        'tpb_dashboard_id' => $allocation['tpb_dashboard_id'],
                        'tahun' => $allocation['tahun'],
                    ],
                    [
                        'rencana_anggaran' => $allocation['rencana_anggaran'],
                        'realisasi_anggaran' => $allocation['realisasi_anggaran'] ?? null,
                    ],
                );
            }
        });

        return back()->with('success', 'Alokasi rencana dan realisasi TPB berhasil disimpan.');
    }
}
