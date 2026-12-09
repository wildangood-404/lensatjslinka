<?php

namespace Tests\Feature;

use App\Models\PumkMitra;
use App\Models\PumkPinjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PumkRescheduleDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_reschedule_status_and_note_are_visible_in_the_partner_list_and_profile_summary(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $mitra = PumkMitra::create([
            'nama_mitra' => 'Mitra Reschedule',
            'source_key' => hash('sha256', 'mitra-reschedule-display'),
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $loan = PumkPinjaman::create([
            'mitra_id' => $mitra->id,
            'source_key' => hash('sha256', 'loan-reschedule-display'),
            'spj_awal' => 'SPJ-RES-001',
            'tanggal_pencairan' => '2026-01-01',
            'mulai_angsuran' => '2026-01-01',
            'selesai_angsuran' => '2027-01-01',
            'pinjaman_pokok' => 100000,
            'pinjaman_bunga' => 10000,
            'nilai_angsuran_bulanan' => 10000,
            'status' => PumkPinjaman::STATUS_AKTIF,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $loan->rescheduleVersions()->create([
            'version' => 1,
            'nomor_spg' => 'SPG-RES-001',
            'surat_path' => 'pumk-reschedules/1/surat.pdf',
            'surat_nama_asli' => 'surat-reschedule.pdf',
            'surat_mime' => 'application/pdf',
            'surat_size' => 100,
            'tanggal_efektif' => '2026-03-01',
            'mulai_angsuran' => '2026-03-01',
            'selesai_angsuran' => '2027-01-01',
            'nilai_angsuran_bulanan' => 5000,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('pumk-admin.umkm-binaan.index'))
            ->assertOk()
            ->assertSee('Reschedule')
            ->assertSee('Jadwal pinjaman pernah diperbarui.');

        $this->get(route('pumk-admin.umkm-binaan.show', $mitra))
            ->assertOk()
            ->assertSee('Status Reschedule')
            ->assertSee('Pernah di-reschedule')
            ->assertSee('Jadwal pinjaman telah diperbarui; lihat Riwayat Reschedule Bertingkat.')
            ->assertSee('Reschedule 1x');
    }
}
