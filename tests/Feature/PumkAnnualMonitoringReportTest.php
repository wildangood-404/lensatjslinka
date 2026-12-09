<?php

namespace Tests\Feature;

use App\Models\PumkMitra;
use App\Models\UmkmMonitoring;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PumkAnnualMonitoringReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitoring_visit_appears_in_its_annual_report_with_followup_and_documentation(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $mitra = PumkMitra::create([
            'nama_mitra' => 'UMKM Monitoring Tahunan',
            'source_key' => hash('sha256', 'monitoring-'.uniqid()),
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('pumk-admin.umkm-binaan.monitoring.store', $mitra), [
                'tanggal_kunjungan' => '2026-04-15',
                'jenis_kunjungan' => 'Kunjungan Rutin',
                'tindak_lanjut' => 'Pantau perkembangan omzet bulan depan.',
                'keterangan' => 'Usaha berjalan stabil.',
                'dokumentasi' => [UploadedFile::fake()->create('kunjungan.pdf', 10, 'application/pdf')],
            ])
            ->assertSessionHasNoErrors();

        $record = UmkmMonitoring::query()->firstOrFail();
        $this->get(route('pumk-admin.monitoring.annual', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Monitoring Kunjungan Tahunan')
            ->assertSee('15-04-2026')
            ->assertSee('Pantau perkembangan omzet bulan depan.')
            ->assertSee('Usaha berjalan stabil.')
            ->assertSee('kunjungan.pdf')
            ->assertViewHas('summary', fn (array $summary): bool => $summary === [
                'visits' => 1,
                'partners' => 1,
                'followups' => 1,
                'documented' => 1,
            ]);

        $this->get(route('pumk-admin.umkm-binaan.monitoring.document', [$mitra, $record, 0]))
            ->assertOk();
    }
}
