<?php

namespace Tests\Feature;

use App\Models\NewsItem;
use App\Models\Pillar;
use App\Models\Program;
use App\Models\PumkBriPeriod;
use App\Models\PumkBriRealization;
use App\Models\PumkMitra;
use App\Models\PumkPinjaman;
use App\Models\ProgramKerjaRka;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Models\User;
use App\Services\PublicPages\HomeShowcaseData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomeShowcaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_home_displays_login_and_role_homes_keep_showcase_charts(): void
    {
        NewsItem::query()->create([
            'title' => 'Berita Publik Home',
            'caption' => 'Caption berita untuk pengunjung dan seluruh role.',
            'content' => 'Isi lengkap berita publik.',
            'source' => 'Lingkungan',
            'published_date' => '26 November 2026',
            'status' => 'published',
        ]);
        NewsItem::query()->create([
            'title' => 'Draft Rahasia',
            'caption' => 'Konten yang belum boleh dilihat publik.',
            'content' => 'Isi draft.',
            'source' => 'Draft',
            'published_date' => '26 November 2026',
            'status' => 'draft',
        ]);

        $this->get(route('entry'))
            ->assertOk()
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertDontSee('Portal Informasi TJSL &amp; PUMK', false)
            ->assertDontSee('Berita Publik Home')
            ->assertDontSee('id="home-showcase"', false);

        $roleHomes = [
            ['admin.home', 'admin'],
            ['superadmin.home', 'super_admin'],
            ['home', 'user'],
        ];

        foreach ($roleHomes as [$route, $role]) {
            $user = User::factory()->create([
                'role' => $role,
                'is_admin' => $role === 'admin' || $role === 'super_admin',
                'is_active' => true,
                'must_change_password' => false,
            ]);
            $guard = match ($role) {
                'super_admin' => 'superadmin',
                'admin' => 'admin',
                default => 'web',
            };

            $response = $this->actingAs($user, $guard)
                ->get(route($route))
                ->assertOk();
            $response
                ->assertSee('images/LOGO TJSL.png')
                ->assertSee('id="home-showcase"', false)
                ->assertDontSee('Portal Informasi TJSL &amp; PUMK', false)
                ->assertSee('Berita Publik Home')
                ->assertDontSee('Draft Rahasia')
                ->assertSee('Grafik &amp; Capaian', false)
                ->assertSee('data-home-chart="program-pillars"', false)
                ->assertSee('data-home-chart="program-pillar-budget"', false)
                ->assertSee('data-home-chart="program-monthly-realization"', false)
                ->assertSee('data-home-chart="program-tpb-budget"', false)
                ->assertSee('Rincian Realisasi Anggaran Program TJSL')
                ->assertSee('Nama Program &amp; Tanggal', false)
                ->assertSee('Rincian Bantuan')
                ->assertSee('Total Keseluruhan')
                ->assertSee('@page{size:A4;margin:12mm}', false)
                ->assertSee('home-print-title hidden print:block', false)
                ->assertSee('printFilterSummary', false)
                ->assertSee('rounded-2xl border border-l-4 p-5 text-left text-slate-800 shadow-sm', false)
                ->assertSee('Program Kerja</span>', false)
                ->assertSee('Realisasi (Dana TJSL)', false)
                ->assertSee('Realisasi (Valuasi)', false)
                ->assertSee('Persentase Capaian', false)
                ->assertSee('percentage(pillar.achievement_percentage)', false)
                ->assertSee('whitespace-nowrap text-right tabular-nums text-slate-800', false)
                ->assertSee("'bg-rose-50 border-rose-200 border-l-rose-500': pillar.label === 'Hukum & Tata Kelola'", false)
                ->assertSee("'bg-amber-50 border-amber-200 border-l-amber-500': pillar.label === 'Ekonomi'", false)
                ->assertSee("'bg-emerald-50 border-emerald-200 border-l-emerald-500': pillar.label === 'Lingkungan'", false)
                ->assertSee("'bg-sky-50 border-sky-200 border-l-sky-500': pillar.label === 'Sosial'", false)
                ->assertSee("'bg-rose-100 text-rose-700': pillar.label === 'Hukum & Tata Kelola'", false)
                ->assertSee("'bg-amber-100 text-amber-800': pillar.label === 'Ekonomi'", false)
                ->assertSee("'bg-emerald-100 text-emerald-700': pillar.label === 'Lingkungan'", false)
                ->assertSee("'bg-sky-100 text-sky-700': pillar.label === 'Sosial'", false);
            if ($route === 'admin.home') {
                $response->assertSee('Non-Prioritas');
                $html = $response->getContent();
                $pillarCardsStart = strpos($html, 'class="home-program-pillar-cards');
                $pillarChartsStart = $pillarCardsStart === false
                    ? false
                    : strpos($html, 'class="home-program-charts', $pillarCardsStart);
                $this->assertNotFalse($pillarCardsStart);
                $this->assertNotFalse($pillarChartsStart);
                $this->assertStringNotContainsString(
                    'Nilai Barang Bekas',
                    substr($html, $pillarCardsStart, $pillarChartsStart - $pillarCardsStart),
                );
            }
            preg_match('#<script[^>]*data-home-showcase-data[^>]*>(.*?)</script>#s', $response->getContent(), $matches);
            $showcaseData = json_decode($matches[1] ?? '', true);
            $expectedReportUrl = match ($route) {
                'admin.home' => route('admin.report-program'),
                'superadmin.home' => route('superadmin.report-program'),
                default => null,
            };
            $this->assertSame($expectedReportUrl, $showcaseData['reportUrl'] ?? null);
        }
    }

    public function test_bri_home_summary_cards_use_updated_labels_and_non_wrapping_amounts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.home'))
            ->assertOk()
            ->assertSee('RKA Penyaluran Dana PUMK ke BRI')
            ->assertSee('Total Realisasi Penyaluran Dana ke BRI')
            ->assertSee('whitespace-nowrap text-xl lg:text-2xl', false);
    }

    public function test_public_charts_aggregate_program_regular_umkm_and_bri_data(): void
    {
        $pillar = Pillar::query()->create([
            'name' => 'Sosial',
            'slug' => 'sosial',
            'color_hex' => '#2563eb',
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
            'must_change_password' => false,
        ]);
        Program::query()->create([
            'slug' => 'program-publik-home',
            'pillar_id' => $pillar->id,
            'nama_program' => 'Program Publik Home',
            'deskripsi_program' => 'Deskripsi',
            'sasaran_program' => 'Sasaran',
            'lokasi_program' => 'Madiun',
            'mitra_program' => 'Mitra',
            'rencana_anggaran' => 100000,
            'realisasi_bantuan_uang_tunai' => 1000,
            'nilai_uang_barang_bekas' => 200,
            'is_program_prioritas' => true,
            'tujuan_program' => 'Tujuan',
            'status' => 'pelaksanaan',
            'created_by' => $admin->id,
        ]);
        Program::query()->where('slug', 'program-publik-home')->firstOrFail()
            ->actualAssistanceItems()->create([
                'tipe' => 'barang',
                'nama_item' => 'Peralatan belajar',
                'jumlah' => '2',
                'nominal' => 500,
            ]);

        $regular = $this->mitra('Mitra Reguler Grafik', 'reguler');
        $this->loan($regular, 'bermasalah', 120000);
        $bri = $this->mitra('Mitra BRI Grafik', 'bri');
        $this->loan($bri, 'macet', 90000);

        $period = PumkBriPeriod::query()->create([
            'periode_tahun' => 2026,
            'anggaran_rka' => 200000,
        ]);
        PumkBriRealization::query()->create([
            'pumk_bri_period_id' => $period->id,
            'uraian' => 'Realisasi grafik',
            'waktu' => '2026-03-10',
            'pic' => 'PIC',
            'nominal' => 75000,
        ]);

        $data = app(HomeShowcaseData::class)->build();

        $this->assertSame(1, $data['programs']['total']);
        $this->assertSame(1, $data['programs']['pillars']->firstWhere('label', 'Sosial')['total']);
        $this->assertSame(1000.0, $data['programs']['summary']['cash_real']);
        $this->assertSame(700.0, $data['programs']['summary']['valuation_total']);
        $this->assertSame(1700.0, $data['programs']['summary']['total_realization']);
        $this->assertSame(1, $data['programs']['summary']['priority_total']);
        $this->assertSame(0.0, $data['programs']['summary']['priority_percent']);
        $this->assertSame(1000.0, $data['programs']['pillars']->firstWhere('label', 'Sosial')['cash_real']);
        $this->assertSame(700.0, $data['programs']['pillars']->firstWhere('label', 'Sosial')['valuation_total']);
        $this->assertSame('Sosial', $data['programs']['details']->first()['pillar']);
        $this->assertSame(1000.0, $data['programs']['details']->first()['cash_real']);
        $this->assertSame(700.0, $data['programs']['details']->first()['valuation']);
        $this->assertSame(1, $data['programs']['statuses']->firstWhere('label', 'Dilaksanakan')['total']);
        $this->assertSame(0, app(HomeShowcaseData::class)->build(['is_program_prioritas' => '0'])['programs']['total']);
        $this->assertSame(1, $data['regular']['total_mitra']);
        $this->assertSame(120000.0, $data['regular']['total_penyaluran']);
        $this->assertSame('Kota Madiun', $data['regular']['regions'][0]['label']);
        $this->assertSame('Pertanian', $data['regular']['sectors'][0]['label']);
        $this->assertSame(1, collect($data['regular']['quality'])->firstWhere('key', 'bermasalah')['total']);
        $this->assertSame(1, $data['bri']['total_mitra']);
        $this->assertSame(200000.0, $data['bri']['total_rka']);
        $this->assertSame(75000.0, $data['bri']['total_realization']);
        $this->assertSame('2026', $data['bri']['periods'][0]['year']);
        $this->assertSame(1, collect($data['bri']['quality'])->firstWhere('key', 'macet')['total']);
    }

    public function test_pillar_cards_use_filtered_program_kerja_rka_and_include_legacy_goods_in_valuation(): void
    {
        $pillar = Pillar::query()->create([
            'name' => 'Sosial',
            'slug' => 'sosial',
            'color_hex' => '#2563eb',
        ]);
        Pillar::query()->create([
            'name' => 'Ekonomi',
            'slug' => 'ekonomi',
            'color_hex' => '#f59e0b',
        ]);
        $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
        $tpb = TpbDashboard::query()->create(['nomor_tpb' => 'TPB 1', 'nama_tpb' => 'Tanpa Kemiskinan']);
        $makeProgramKerja = function (int $year, string $pilar, ?string $priority, int $rka) use ($admin): ProgramKerjaRka {
            return ProgramKerjaRka::query()->create([
                'tahun' => $year,
                'pilar' => $pilar,
                'no_tpb' => 1,
                'nama_tpb' => 'Tanpa Kemiskinan',
                'nama_program_kerja' => 'Program '.$pilar,
                'rka' => $rka,
                'jenis_program' => 'CID',
                'prioritas_bidang' => $priority,
                'is_csv' => false,
                'is_unggulan' => false,
                'created_by' => $admin->id,
            ]);
        };
        $selectedWork = $makeProgramKerja(2026, 'Sosial', 'Pendidikan', 5000);
        $makeProgramKerja(2026, 'Sosial', null, 12000);
        $makeProgramKerja(2025, 'Sosial', 'Pendidikan', 2000);
        $makeProgramKerja(2026, 'Ekonomi', 'Pendidikan', 0);

        $program = Program::query()->create([
            'slug' => 'program-pilar-filtered-home',
            'pillar_id' => $pillar->id,
            'program_kerja_id' => $selectedWork->id,
            'nama_program' => 'Program Pilar Filtered',
            'deskripsi_program' => 'Deskripsi',
            'sasaran_program' => 'Sasaran',
            'lokasi_program' => 'Madiun',
            'mitra_program' => 'Mitra',
            'tanggal_program' => '2026-03-10',
            'realisasi_bantuan_uang_tunai' => 1000,
            'nilai_valuasi_program' => 500,
            'nilai_uang_barang_bekas' => 200,
            'is_program_prioritas' => true,
            'tujuan_program' => 'Tujuan',
            'status' => 'pelaksanaan',
            'created_by' => $admin->id,
        ]);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 1000,
        ]);

        $pillars = app(HomeShowcaseData::class)->build([
            'tahun' => 2026,
            'bulan' => 3,
            'tpb_dashboard_id' => $tpb->id,
            'is_program_prioritas' => '1',
        ])['programs']['pillars'];
        $social = $pillars->firstWhere('label', 'Sosial');
        $economy = $pillars->firstWhere('label', 'Ekonomi');

        $this->assertSame(1, $social['program_kerja_count']);
        $this->assertSame(5000.0, $social['rka_budget']);
        $this->assertSame(1000.0, $social['cash_real']);
        $this->assertSame(700.0, $social['valuation_total']);
        $this->assertSame(1700.0, $social['realized_total']);
        $this->assertSame(34.0, $social['achievement_percentage']);
        $this->assertSame(1, $economy['program_kerja_count']);
        $this->assertSame(0.0, $economy['rka_budget']);
        $this->assertSame(0, $economy['achievement_percentage']);
    }

    public function test_home_showcase_uses_monthly_tpb_budgets_and_yearly_totals(): void
    {
        $pillar = Pillar::query()->create([
            'name' => 'Sosial',
            'slug' => 'sosial',
            'color_hex' => '#2563eb',
        ]);
        $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
        $tpb = TpbDashboard::query()->create(['nomor_tpb' => 'TPB 1', 'nama_tpb' => null]);

        foreach ([['Maret', '2026-03-10', 400], ['April', '2026-04-10', 600]] as [$label, $date, $realized]) {
            $program = Program::query()->create([
                'slug' => Str::slug('rka-home-'.$label),
                'pillar_id' => $pillar->id,
                'nama_program' => 'RKA Home '.$label,
                'deskripsi_program' => 'Deskripsi',
                'sasaran_program' => 'Sasaran',
                'lokasi_program' => 'Madiun',
                'mitra_program' => 'Mitra',
                'tanggal_program' => $date,
                'rencana_anggaran' => 1000,
                'tujuan_program' => 'Tujuan',
                'status' => 'pelaksanaan',
                'created_by' => $admin->id,
            ]);
            $program->tpbAllocations()->create([
                'tpb_dashboard_id' => $tpb->id,
                'tahun' => 2026,
                'rencana_anggaran' => 1000,
                'realisasi_anggaran' => $realized,
            ]);
        }

        TpbRkaBudget::query()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 3,
            'pagu_anggaran' => 3000,
        ]);
        TpbRkaBudget::query()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 4,
            'pagu_anggaran' => 5000,
        ]);

        $march = app(HomeShowcaseData::class)->build(['tahun' => 2026, 'bulan' => 3])['programs']['summary'];
        $marchProgramData = app(HomeShowcaseData::class)->build(['tahun' => 2026, 'bulan' => 3])['programs'];
        $annual = app(HomeShowcaseData::class)->build(['tahun' => 2026])['programs']['summary'];

        $this->assertSame(3000.0, $march['rka_budget']);
        $this->assertSame(400.0, $march['rka_realized']);
        $this->assertSame(2600.0, $march['remaining_budget']);
        $this->assertSame(8000.0, $annual['rka_budget']);
        $this->assertSame(1000.0, $annual['rka_realized']);
        $this->assertSame(7000.0, $annual['remaining_budget']);
        $this->assertSame(400.0, $marchProgramData['monthly_realization'][2]['other_realization']);
        $this->assertSame(400.0, $marchProgramData['details'][0]['total_realization']);
        $this->assertSame('TPB 1', $marchProgramData['tpb_realization'][0]['label']);
        $this->assertSame('', $marchProgramData['tpb_realization'][0]['name']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.home', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('>TPB 1</option>', false)
            ->assertDontSee('TPB 1 — null');
    }

    private function mitra(string $name, string $category): PumkMitra
    {
        return PumkMitra::query()->create([
            'nama_mitra' => $name,
            'kategori_binaan' => $category,
            'kabupaten_kota' => 'Kota Madiun',
            'sektor_sumber' => 'Pertanian',
            'source_key' => (string) Str::uuid(),
            'is_active' => true,
        ]);
    }

    private function loan(PumkMitra $mitra, string $quality, int $principal): PumkPinjaman
    {
        return PumkPinjaman::query()->create([
            'mitra_id' => $mitra->id,
            'pinjaman_pokok' => $principal,
            'pinjaman_bunga' => 1000,
            'kolektibilitas' => $quality,
            'is_active' => true,
            'status' => PumkPinjaman::STATUS_AKTIF,
            'source_key' => (string) Str::uuid(),
        ]);
    }
}
