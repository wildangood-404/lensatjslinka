<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\PumkBriMitra;
use App\Models\PumkBriSnapshotBulanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SuperAdminReportsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_program_and_umkm_read_only_reports(): void
    {
        $super = User::factory()->create([
            'role' => 'super_admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $briMitra = PumkBriMitra::create([
            'nama_mitra' => 'Mitra BRI Pantau',
            'source_key' => hash('sha256', 'superadmin-bri-mitra'),
        ]);
        PumkBriSnapshotBulanan::create([
            'mitra_id' => $briMitra->id,
            'bulan' => 1,
            'tahun' => 2026,
            'source_sheet' => 'Snapshot',
            'source_row' => 2,
            'nama_mitra_binaan' => 'Mitra BRI Pantau',
            'jumlah_realisasi' => 1000000,
            'outstanding' => 750000,
        ]);

        $home = $this->actingAs($super, 'superadmin')->get(route('superadmin.home'));
        $home->assertOk()
            ->assertSee('1. Program TJSL')
            ->assertSee('2. UMKM Binaan')
            ->assertSee('3. UMKM Binaan Via BRI')
            ->assertSee(route('superadmin.report-program'), false)
            ->assertSee(route('superadmin.umkm-binaan.report-outstanding'), false)
            ->assertSee(route('superadmin.umkm-binaan.index'), false)
            ->assertSee(route('superadmin.umkm-binaan-bri.report-outstanding'), false)
            ->assertSee(route('superadmin.umkm-binaan-bri.index'), false)
            ->assertDontSee('Monitoring PUMK');

        $this->get(route('superadmin.report-program'))
            ->assertOk()
            ->assertSee('Report Program TJSL')
            ->assertSee('Cetak');

        $this->get(route('superadmin.umkm-binaan.report-outstanding'))
            ->assertOk()
            ->assertSee('Report Outstanding UMKM Binaan');

        $this->get(route('superadmin.umkm-binaan.index'))
            ->assertOk()
            ->assertSee('Daftar Mitra PUMK Internal');

        $this->get(route('superadmin.umkm-binaan-bri.report-outstanding'))
            ->assertOk()
            ->assertSee('Report Outstanding UMKM Binaan Via BRI')
            ->assertSee('Cetak');

        $this->get(route('superadmin.umkm-binaan-bri.index'))
            ->assertOk()
            ->assertSee('Daftar UMKM Binaan Via BRI')
            ->assertDontSee('Tambah UMKM Binaan Via BRI')
            ->assertSee('Mitra BRI Pantau');

        $this->get(route('superadmin.umkm-binaan-bri.snapshot.show', [
            'mitra' => $briMitra->id,
            'bulan' => 1,
            'tahun' => 2026,
        ]))
            ->assertOk()
            ->assertSee('Mitra BRI Pantau')
            ->assertSee('Rp 1.000.000');
    }

    public function test_super_admin_pumk_entry_redirects_and_new_routes_are_get_only(): void
    {
        $super = User::factory()->create([
            'role' => 'super_admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($super, 'superadmin')
            ->get(route('superadmin.pumk.index'))
            ->assertRedirect(route('superadmin.umkm-binaan.report-outstanding'));

        $this->post('/superadmin/umkm-binaan/report-outstanding')->assertStatus(405);
        $this->post('/superadmin/umkm-binaan-bri/daftar')->assertStatus(405);

        $this->assertFalse(Route::has('superadmin.umkm-binaan.store'));
        $this->assertFalse(Route::has('superadmin.umkm-binaan-bri.create'));
        $this->assertFalse(Route::has('superadmin.umkm-binaan-bri.store'));
    }

    public function test_admin_cannot_access_super_admin_report_routes(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('superadmin.report-program'))
            ->assertForbidden();
    }
}
