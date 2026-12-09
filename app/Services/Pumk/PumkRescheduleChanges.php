<?php

namespace App\Services\Pumk;

use App\Models\PumkMitra;
use App\Models\PumkPinjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class PumkRescheduleChanges
{
    public function store(Request $request, PumkMitra $mitra, PumkPinjaman $pinjaman, PumkActivityLogger $activity): void
    {
        PumkMitraOwnership::loan($mitra, $pinjaman);
        abort_unless($pinjaman->status === PumkPinjaman::STATUS_AKTIF && $pinjaman->is_active, 422);

        $data = $request->validate([
            'nomor_spg' => ['nullable', 'string', 'max:255'],
            'tanggal_efektif' => ['required', 'date'],
            'mulai_angsuran' => ['required', 'date'],
            'selesai_angsuran' => ['required', 'date', 'after_or_equal:mulai_angsuran'],
            'nilai_angsuran_bulanan' => ['required', 'numeric', 'gt:0'],
            'surat_reschedule' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $file = $data['surat_reschedule'];
        $path = $file->store("pumk-reschedules/{$pinjaman->id}", 'local');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Surat reschedule tidak dapat disimpan.');
        }

        try {
            DB::transaction(function () use ($request, $mitra, $pinjaman, $activity, $data, $file, $path): void {
                PumkPinjaman::query()->lockForUpdate()->findOrFail($pinjaman->id);
                $version = ((int) $pinjaman->rescheduleVersions()->max('version')) + 1;
                $record = $pinjaman->rescheduleVersions()->create([
                    'version' => $version,
                    'nomor_spg' => $data['nomor_spg'] ?? null,
                    'surat_path' => $path,
                    'surat_nama_asli' => $file->getClientOriginalName(),
                    'surat_mime' => $file->getMimeType() ?: $file->getClientMimeType(),
                    'surat_size' => $file->getSize(),
                    'tanggal_efektif' => $data['tanggal_efektif'],
                    'mulai_angsuran' => $data['mulai_angsuran'],
                    'selesai_angsuran' => $data['selesai_angsuran'],
                    'nilai_angsuran_bulanan' => $data['nilai_angsuran_bulanan'],
                    'created_by' => $request->user()->id,
                ]);
                $activity->record(
                    'create_loan_reschedule',
                    $mitra->kategori_binaan === 'bri' ? 'pumk_bri' : 'pumk_internal',
                    "Menyimpan jadwal reschedule {$version}x untuk pinjaman UMKM binaan.",
                    $record,
                    metadata: ['mitra_id' => $mitra->id, 'pinjaman_id' => $pinjaman->id, 'version' => $version],
                );
            });
        } catch (Throwable $exception) {
            if (! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('Surat reschedule gagal dibersihkan setelah penyimpanan dibatalkan.', 0, $exception);
            }

            throw $exception;
        }
    }
}
