<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Models\User;
use App\Models\WilayahOperasional;
use Database\Seeders\BidangPrioritasSeeder;
use Database\Seeders\WilayahOperasionalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicHomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_tjsl_monitoring_filters_period_and_priority_and_shows_selected_pillar_realizations(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $pillar = Pillar::create(['name' => 'Ekonomi', 'slug' => 'ekonomi', 'color_hex' => '#f59e0b']);
        $program = $this->createProgram($user, $pillar, 'pelaksanaan', 'monitoring-prioritas', 5000, 0);
        $program->update([
            'tanggal_program' => '2026-03-12',
            'is_program_prioritas' => true,
            'realisasi_bantuan_uang_tunai' => 1200,
            'nilai_uang_barang_bekas' => 50,
        ]);
        $program->actualAssistanceItems()->create([
            'tipe' => 'barang',
            'nama_item' => 'Peralatan produksi',
            'jumlah' => '2',
            'nominal' => 300,
        ]);
        $otherProgram = $this->createProgram($user, $pillar, 'pelaksanaan', 'monitoring-bulan-lain', 5000, 0);
        $otherProgram->update(['tanggal_program' => '2026-04-12', 'is_program_prioritas' => false]);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 3', 'nama_tpb' => 'Kesehatan yang Baik']);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 1000,
            'realisasi_anggaran' => 400,
        ]);
        $otherProgram->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 2000,
            'realisasi_anggaran' => 600,
        ]);
        TpbRkaBudget::create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 3,
            'pagu_anggaran' => 3000,
        ]);
        TpbRkaBudget::create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 4,
            'pagu_anggaran' => 5000,
        ]);

        $response = $this->actingAs($user, 'web')->get(route('monitoring.tjsl', [
            'tahun' => 2026,
            'bulan' => 3,
            'is_program_prioritas' => 1,
            'pillar_id' => $pillar->id,
        ]));

        $response->assertOk()
            ->assertSee('Pagu RKA TPB')
            ->assertSee('Realisasi (Dana TJSL)')
            ->assertSee('Realisasi (Valuasi)')
            ->assertSee('Rincian Program — Ekonomi')
            ->assertSee('Monitoring prioritas')
            ->assertDontSee('Monitoring bulan lain');
        $this->assertSame(1200.0, $response->viewData('totalCashReal'));
        $this->assertSame(350.0, $response->viewData('totalValuation'));
        $this->assertCount(1, $response->viewData('pillarDetails'));
        $this->assertSame(3000.0, $response->viewData('rkaBudget'));
        $this->assertSame(400.0, $response->viewData('rkaRealized'));
        $this->assertSame(2600.0, $response->viewData('remainingBudget'));

        $annual = $this->actingAs($user, 'web')->get(route('monitoring.tjsl', ['tahun' => 2026]));
        $annual->assertOk();
        $this->assertSame(8000.0, $annual->viewData('rkaBudget'));
        $this->assertSame(1000.0, $annual->viewData('rkaRealized'));
        $this->assertSame(7000.0, $annual->viewData('remainingBudget'));
    }

    public function test_monitoring_navigation_uses_the_existing_dashboard_routes_without_the_old_selector(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $destinations = [
            'home' => null,
            'monitoring.tjsl' => null,
            'monitoring.bri' => 'monitoring.bri',
            'monitoring.inka' => 'monitoring.inka',
            'teras' => null,
        ];
        $links = [
            'monitoring.bri' => 'PUMK BRI',
            'monitoring.inka' => 'PUMK PT INKA',
        ];

        foreach ($destinations as $pageRoute => $activeRoute) {
            $response = $this->actingAs($user, 'web')->get(route($pageRoute));
            $response->assertOk()->assertDontSee('monitoring-dashboard-nav');

            $document = new \DOMDocument;
            @$document->loadHTML($response->getContent());
            $xpath = new \DOMXPath($document);

            foreach (['monitoring-desktop-menu', 'monitoring-mobile-menu'] as $menuId) {
                $menu = $xpath->query("//*[@id='{$menuId}']")->item(0);
                $this->assertNotNull($menu);
                $this->assertTrue($menu->hasAttribute('hidden'));

                $items = $xpath->query("//*[@id='{$menuId}']/a");
                $this->assertCount(2, $items);
                $index = 0;
                foreach ($links as $destination => $label) {
                    $link = $items->item($index++);
                    $this->assertSame(route($destination), $link->getAttribute('href'));
                    $this->assertSame($label, trim($link->textContent));
                    $this->assertSame($destination === $activeRoute ? 'page' : '', $link->getAttribute('aria-current'));
                }
            }

            foreach (['monitoring-desktop-menu', 'monitoring-mobile-menu'] as $menuId) {
                $button = $xpath->query("//button[@aria-controls='{$menuId}']")->item(0);
                $this->assertNotNull($button);
                $this->assertSame('false', $button->getAttribute('aria-expanded'));
                $this->assertSame('Monitoring', trim($button->textContent));
                $this->assertSame($activeRoute !== null, str_contains($button->getAttribute('class'), 'text-inka-red'));
            }
        }
    }

    public function test_tjsl_monitoring_aggregates_visible_programs_and_keeps_sheet_maps(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $sosial = Pillar::create([
            'name' => 'Sosial',
            'slug' => 'sosial',
            'color_hex' => '#2563eb',
            'dashboard_rencana_anggaran' => 3000,
            'dashboard_realisasi_anggaran' => 1300,
        ]);
        $ekonomi = Pillar::create([
            'name' => 'Ekonomi',
            'slug' => 'ekonomi',
            'color_hex' => '#f59e0b',
            'dashboard_rencana_anggaran' => 5000,
            'dashboard_realisasi_anggaran' => 2500,
        ]);
        $lingkungan = Pillar::create(['name' => 'Lingkungan', 'slug' => 'lingkungan', 'color_hex' => '#16a34a']);
        $hukum = Pillar::create(['name' => 'Hukum & Tata Kelola', 'slug' => 'hukum-tata-kelola', 'color_hex' => '#dc2626']);
        $madiun = WilayahOperasional::create([
            'nama' => 'Kota Madiun',
            'latitude' => -7.6298,
            'longitude' => 111.5239,
            'realisasi_anggaran' => 1300,
        ]);
        WilayahOperasional::create([
            'nama' => 'Kab. Banyuwangi',
            'latitude' => -8.2192,
            'longitude' => 114.3691,
            'realisasi_anggaran' => 2500,
        ]);
        $this->seed(BidangPrioritasSeeder::class);
        TpbDashboard::create([
            'nomor_tpb' => 1,
            'nama_tpb' => 'Tanpa Kemiskinan',
            'rencana_anggaran' => 2000,
            'realisasi_anggaran' => 1200,
        ]);

        $this->createProgram($user, $sosial, 'completed', 'program-tidak-menjadi-sumber-dashboard', 99999, 99999);
        $this->createProgram($user, $sosial, 'pending_fase1', 'program-pending', 99999, 99999);

        $response = $this->actingAs($user, 'web')->get(route('monitoring.tjsl'));

        $response->assertOk()
            ->assertSee('class="tjsl-report-frame"', false)
            ->assertSee('class="report-grid"', false)
            ->assertSee('id="per-pilar-chart"', false)
            ->assertSee('id="tpb-chart"', false)
            ->assertSee('data-per-tpb=', false)
            ->assertSee('id="priority-chart"', false)
            ->assertSee('id="region-chart"', false)
            ->assertSee('id="peta-wilayah"', false)
            ->assertSee('Realisasi Anggaran Program TJSL')
            ->assertSee('Cetak')
            ->assertSee('Realisasi Anggaran untuk Bidang Prioritas')
            ->assertDontSee('Realisasi Anggaran untuk Program Unggulan')
            ->assertDontSee('class="pumk-report-frame pumk-bri-frame"', false)
            ->assertDontSee('id="pumk-bri-map"', false)
            ->assertDontSee('Dashboard PUMK PT. INKA (Persero)')
            ->assertSee('class="faq-frame"', false)
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('Lensa TJSL INKA adalah platform digital')
            ->assertSee('data-account-button', false)
            ->assertSee('data-account-menu', false)
            ->assertSee('Profil')
            ->assertSee('Logout')
            ->assertSee('href="'.route('public.profile').'"', false)
            ->assertSee('action="'.route('public.logout').'"', false)
            ->assertSee('Kota Madiun')
            ->assertSee('Kab. Banyuwangi')
            ->assertSee('Bidang Pendidikan')
            ->assertSee('Bidang Pengembangan UMK')
            ->assertSee('Bidang Lingkungan')
            ->assertSee('Lingkungan')
            ->assertSee('Hukum &amp; Tata Kelola', false);

        $briResponse = $this->actingAs($user, 'web')->get(route('monitoring.bri'));
        $briResponse->assertOk()
            ->assertSee('class="pumk-report-frame pumk-bri-frame"', false)
            ->assertSee('Dashboard Program PUMK BRI')
            ->assertSee('id="pumk-portfolio-chart"', false)
            ->assertSee('id="pumk-quality-chart"', false)
            ->assertSee('id="pumk-bri-map"', false)
            ->assertSee('id="pumk-outstanding-month-chart"', false)
            ->assertSee('id="pumk-bri-data-mitra"', false)
            ->assertSee('Input RKA Penyaluran')
            ->assertDontSee('id="per-pilar-chart"', false)
            ->assertDontSee('Dashboard PUMK PT. INKA (Persero)');

        $perPilar = $response->viewData('perPilar');
        $perWilayah = $response->viewData('perWilayah');
        $bidangPrioritas = $response->viewData('bidangPrioritas');
        $tpbDashboard = $response->viewData('tpbDashboard');
        $sosialTotal = $perPilar->firstWhere('pillar_id', $sosial->id);
        $lingkunganTotal = $perPilar->firstWhere('pillar_id', $lingkungan->id);
        $hukumTotal = $perPilar->firstWhere('pillar_id', $hukum->id);
        $madiunTotal = $perWilayah->firstWhere('id', $madiun->id);

        $this->assertCount(4, $perPilar);
        $this->assertCount(3, $bidangPrioritas);
        $this->assertCount(1, $tpbDashboard);
        $this->assertSame(99999.0, $response->viewData('totalRencana'));
        $this->assertSame(99999.0, $response->viewData('totalRealisasi'));
        $this->assertSame(100.0, $response->viewData('penyerapan'));
        $this->assertSame(99999.0, (float) $sosialTotal->total_rencana);
        $this->assertSame(99999.0, (float) $sosialTotal->total_realisasi);
        $this->assertSame(0.0, (float) $lingkunganTotal->total_rencana);
        $this->assertSame(0.0, (float) $lingkunganTotal->total_realisasi);
        $this->assertSame(0.0, (float) $hukumTotal->total_rencana);
        $this->assertSame(0.0, (float) $hukumTotal->total_realisasi);
        $this->assertSame(1300.0, (float) $madiunTotal->realisasi_anggaran);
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

    public function test_public_home_uses_all_regions_and_keeps_wilayah_lainnya_at_the_bottom(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $this->seed(WilayahOperasionalSeeder::class);

        $response = $this->actingAs($user, 'web')->get(route('monitoring.tjsl'));

        $response->assertOk()
            ->assertSee('Kota Madiun')
            ->assertSee('Kab. Madiun')
            ->assertSee('Kab. Banyuwangi')
            ->assertSee('Wilayah Lainnya')
            ->assertSee('Kab. Ngawi')
            ->assertSee('Kab. Magetan')
            ->assertSee('Kab. Ponorogo')
            ->assertSee('Kab. Pacitan')
            ->assertSee('id="region-chart"', false)
            ->assertSee('id="peta-wilayah"', false);

        $perWilayah = $response->viewData('perWilayah');

        $this->assertCount(8, $perWilayah);
        $this->assertSame('Kota Madiun', $perWilayah->first()->nama);
        $this->assertSame('Wilayah Lainnya', $perWilayah->last()->nama);
        $this->assertSame(0.0, (float) $perWilayah->firstWhere('nama', 'Kab. Pacitan')->realisasi_anggaran);
        $response->assertSee('Chart.defaults.devicePixelRatio = chartPixelRatio', false);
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

    private function createProgram(
        User $user,
        Pillar $pillar,
        string $status,
        string $slug,
        float $rencana,
        float $realisasi,
    ): Program {
        return Program::create([
            'slug' => $slug,
            'pillar_id' => $pillar->id,
            'nama_program' => ucfirst(str_replace('-', ' ', $slug)),
            'deskripsi_program' => 'Deskripsi',
            'sasaran_program' => 'Sasaran',
            'lokasi_program' => 'Lokasi program bebas',
            'mitra_program' => 'Mitra',
            'rencana_anggaran' => $rencana,
            'realisasi_anggaran' => $realisasi,
            'tujuan_program' => 'Tujuan',
            'status' => $status,
            'created_by' => $user->id,
        ]);
    }
}
