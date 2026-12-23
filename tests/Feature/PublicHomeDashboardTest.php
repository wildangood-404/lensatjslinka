<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicHomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_navigation_omits_monitoring_dropdown(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $response = $this->actingAs($user, 'web')->get(route('home'));

        $response->assertOk()
            ->assertDontSee('monitoring-desktop-menu')
            ->assertDontSee('monitoring-mobile-menu')
            ->assertDontSee('data-mobile-monitoring-button');
    }

    public function test_pumk_bri_dashboard_still_renders_without_tjsl_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $response = $this->actingAs($user, 'web')->get(route('monitoring.bri'));

        $response->assertOk()
            ->assertSee('class="pumk-report-frame pumk-bri-frame"', false)
            ->assertSee('Dashboard Program PUMK BRI')
            ->assertSee('id="pumk-portfolio-chart"', false)
            ->assertSee('id="pumk-quality-chart"', false)
            ->assertSee('id="pumk-bri-map"', false)
            ->assertSee('id="pumk-outstanding-month-chart"', false)
            ->assertSee('id="pumk-bri-data-mitra"', false)
            ->assertSee('Input RKA Penyaluran')
            ->assertDontSee('Dashboard PUMK PT. INKA (Persero)');
    }

    public function test_region_is_not_part_of_admin_program_form_or_storage(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'must_change_password' => false,
        ]);
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $formResponse = $this->actingAs($admin, 'admin')->get(
            route('admin.programs.cooperation.form', ['jenisKerjasama' => 'pks']),
        );

        $formResponse->assertOk()
            ->assertDontSee('name="wilayah_id"', false)
            ->assertDontSee('Pilih wilayah');

        $response = $this->actingAs($admin, 'admin')->post(route('admin.programs.store'), [
            'pillar_id' => $pillar->id,
            'nama_program' => 'Program Wilayah',
            'deskripsi_program' => 'Deskripsi',
            'sasaran_program' => 'Sasaran',
            'lokasi_program' => 'Kelurahan Kartoharjo, Kota Madiun',
            'mitra_program' => 'Mitra',
            'rencana_anggaran' => 1000000,
            'realisasi_anggaran' => 500000,
            'tujuan_program' => 'Tujuan',
            'action' => 'draft',
        ]);

        $program = Program::query()->firstOrFail();

        $response->assertRedirect(route('admin.programs.show', $program));
        $this->assertFalse(Schema::hasColumn('programs', 'wilayah_id'));
        $this->assertSame('Kelurahan Kartoharjo, Kota Madiun', $program->lokasi_program);
    }

    public function test_public_logout_clears_the_shared_internal_admin_session(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'must_change_password' => false,
        ]);

        $this->actingAs($admin, 'admin');
        $response = $this->actingAs($admin, 'web')->post(route('public.logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest('web');
        $this->assertGuest('admin');
    }

}
