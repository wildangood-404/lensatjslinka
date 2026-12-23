<?php

namespace Tests\Feature;

use App\Models\NewsItem;
use App\Models\Pillar;
use App\Models\Program;
use App\Models\PumkBriAnnualFundSummary;
use App\Models\PumkBriMitra;
use App\Models\PumkBriPeriod;
use App\Models\PumkBriRealization;
use App\Models\PumkBriSnapshotBulanan;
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
                ->assertDontSee('Draft Rahasia')
                ->assertSee('data-home-chart="program-pillars"', false)
                ->assertSee('data-home-chart="program-pillar-budget"', false)
                ->assertSee('data-home-chart="program-monthly-realization"', false)
                ->assertSee('data-home-chart="program-yearly-progress"', false)
                ->assertSee('data-home-chart="program-tpb-budget"', false)
                ->assertSee('data-home-chart="regular-yearly-progress"', false)
                ->assertSee('data-home-chart="bri-annual-fund-progress"', false)
                ->assertSee('id="home-annual-detail-title"', false)
                ->assertSee('aria-label="Tutup rincian tahunan"', false)
                ->assertSee('Buka Report Program')
                ->assertSee('Buka Report Outstanding')
                ->assertSee("selectedAnnualDetail?.type === 'regular' && data.regularReportUrl", false)
                ->assertSee("selectedAnnualDetail?.type === 'bri' && data.briReportUrl", false)
                ->assertSee('tabular-nums', false)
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
                $response
                    ->assertSee('Non-Prioritas')
                    ->assertSee('data-initial-mode="charts"', false)
                    ->assertSee('Grafik &amp; Capaian', false)
                    ->assertSee('lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.15fr)_minmax(0,0.9fr)_minmax(0,1fr)_auto]', false)
                    ->assertSee('items-end gap-3', false)
                    ->assertSee('shrink-0 items-center justify-center whitespace-nowrap', false)
                    ->assertSee('h-[360px] min-h-[360px]', false)
                    ->assertSee('lg:col-span-2"><h2 class="text-lg font-bold text-slate-900">Realisasi Anggaran per Bulan', false)
                    ->assertSee('lg:col-span-2"><h2 class="text-lg font-bold text-slate-900">Rencana dan Realisasi per TPB', false)
                    ->assertDontSee('News &amp; Kegiatan TJSL', false)
                    ->assertDontSee('Jelajahi kabar')
                    ->assertDontSee('Berita terbaru')
                    ->assertDontSee('Belum ada berita yang diterbitkan.')
                    ->assertDontSee('Berita terbaru akan segera hadir.')
                    ->assertDontSee('Berita Publik Home');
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
            } else {
                $response
                    ->assertSee('Berita Publik Home')
                    ->assertSee('Grafik &amp; Capaian', false);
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
            ->assertSee('whitespace-nowrap text-xl lg:text-2xl', false)
            ->assertSee('Mitra Berdasarkan Wilayah')
            ->assertSee('Mitra Berdasarkan Sektor Usaha')
            ->assertSee('Belum ada data wilayah mitra BRI.')
            ->assertSee('Belum ada data sektor usaha mitra BRI.')
            ->assertSee('Belum ada data kolektibilitas pada snapshot BRI.')
            ->assertDontSee('data-home-chart="bri-regions"', false)
            ->assertDontSee('data-home-chart="bri-sectors"', false);
    }

    public function test_bri_quality_uses_normalized_snapshot_categories_and_falls_back_to_an_available_month(): void
    {
        $qualities = [
            'Lancar',
            'KURANG_LANCAR',
            'diragukan',
            'M',
            ' Bermasalah ',
        ];
        foreach ($qualities as $index => $quality) {
            $mitra = PumkBriMitra::query()->create([
                'nama_mitra' => 'Mitra BRI Kualitas '.$index,
                'source_key' => Str::random(64),
            ]);
            PumkBriSnapshotBulanan::query()->create([
                'mitra_id' => $mitra->id,
                'bulan' => 3,
                'tahun' => 2026,
                'source_sheet' => 'Snapshot',
                'source_row' => $index + 2,
                'kolektibilitas_bumn' => $quality,
            ]);
        }

        $priorMitra = PumkBriMitra::query()->create([
            'nama_mitra' => 'Mitra BRI Kualitas Periode Sebelumnya',
            'source_key' => Str::random(64),
        ]);
        PumkBriSnapshotBulanan::query()->create([
            'mitra_id' => $priorMitra->id,
            'bulan' => 1,
            'tahun' => 2026,
            'source_sheet' => 'Snapshot',
            'source_row' => 10,
            'kolektibilitas_bumn' => 'Tidak Dikenal',
            'kolektibilitas_label' => 'KL',
        ]);

        $fallbackData = app(HomeShowcaseData::class)->build([
            'tahun' => 2026,
            'bulan' => 4,
        ])['bri']['quality'];
        $this->assertSame(
            ['lancar', 'kurang_lancar', 'diragukan', 'macet', 'bermasalah'],
            collect($fallbackData)->pluck('key')->all(),
        );
        $this->assertSame([1, 1, 1, 1, 1], collect($fallbackData)->pluck('total')->all());

        $earlierData = app(HomeShowcaseData::class)->build([
            'tahun' => 2026,
            'bulan' => 2,
        ])['bri']['quality'];
        $this->assertSame(1, collect($earlierData)->firstWhere('key', 'kurang_lancar')['total']);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->actingAs($admin, 'admin')
            ->get(route('admin.home', ['tahun' => 2026, 'bulan' => 4]))
            ->assertOk()
            ->assertSee('data-home-chart="bri-quality"', false)
            ->assertDontSee('Belum ada data kolektibilitas pada snapshot BRI.');
    }

    public function test_bri_home_charts_use_latest_snapshot_and_respect_selected_period(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $snapshots = [
            [
                'name' => 'Mitra BRI Periode Lama',
                'year' => 2025,
                'month' => 1,
                'region' => 'Ngawi',
                'sector' => 'Pertanian',
            ],
            [
                'name' => 'Mitra BRI Periode Terbaru',
                'year' => 2026,
                'month' => 3,
                'region' => 'Kota Madiun',
                'sector' => 'Perdagangan',
            ],
            [
                'name' => 'Mitra BRI Tanpa Kategori',
                'year' => 2024,
                'month' => 12,
                'region' => null,
                'sector' => null,
            ],
        ];
        foreach ($snapshots as $index => $snapshot) {
            $mitra = PumkBriMitra::query()->create([
                'nama_mitra' => $snapshot['name'],
                'wilayah' => $snapshot['region'],
                'sektor_usaha' => $snapshot['sector'],
                'source_key' => Str::random(64),
            ]);
            PumkBriSnapshotBulanan::query()->create([
                'mitra_id' => $mitra->id,
                'bulan' => $snapshot['month'],
                'tahun' => $snapshot['year'],
                'source_sheet' => 'Snapshot',
                'source_row' => $index + 2,
                'kabupaten_kota' => $snapshot['region'],
                'jenis_usaha' => $snapshot['sector'],
            ]);
        }

        $latestResponse = $this->actingAs($admin, 'admin')
            ->get(route('admin.home'))
            ->assertOk()
            ->assertSee('data-home-chart="bri-regions"', false)
            ->assertSee('data-home-chart="bri-sectors"', false)
            ->assertDontSee('Belum ada data wilayah mitra BRI.')
            ->assertDontSee('Belum ada data sektor usaha mitra BRI.');
        preg_match('#<script[^>]*data-home-showcase-data[^>]*>(.*?)</script>#s', $latestResponse->getContent(), $latestMatches);
        $latestData = json_decode($latestMatches[1] ?? '', true);
        $this->assertSame('Kota Madiun', $latestData['bri']['regions'][0]['label'] ?? null);
        $this->assertSame('Perdagangan', $latestData['bri']['sectors'][0]['label'] ?? null);

        $selectedResponse = $this->get(route('admin.home', ['tahun' => 2025, 'bulan' => 1]))
            ->assertOk();
        preg_match('#<script[^>]*data-home-showcase-data[^>]*>(.*?)</script>#s', $selectedResponse->getContent(), $selectedMatches);
        $selectedData = json_decode($selectedMatches[1] ?? '', true);
        $this->assertSame('Ngawi', $selectedData['bri']['regions'][0]['label'] ?? null);
        $this->assertSame('Pertanian', $selectedData['bri']['sectors'][0]['label'] ?? null);

        $fallbackResponse = $this->get(route('admin.home', ['tahun' => 2024, 'bulan' => 12]))
            ->assertOk();
        preg_match('#<script[^>]*data-home-showcase-data[^>]*>(.*?)</script>#s', $fallbackResponse->getContent(), $fallbackMatches);
        $fallbackData = json_decode($fallbackMatches[1] ?? '', true);
        $this->assertSame('Tidak Diketahui', $fallbackData['bri']['regions'][0]['label'] ?? null);
        $this->assertSame('Tidak Diketahui', $fallbackData['bri']['sectors'][0]['label'] ?? null);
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
        $this->loan($bri, 'lancar', 90000);
        $briSnapshotMitra = PumkBriMitra::query()->create([
            'nama_mitra' => 'Mitra BRI Grafik',
            'wilayah' => 'Kota Madiun',
            'sektor_usaha' => 'Pertanian',
            'source_key' => Str::random(64),
        ]);
        PumkBriSnapshotBulanan::query()->create([
            'mitra_id' => $briSnapshotMitra->id,
            'bulan' => 3,
            'tahun' => 2026,
            'source_sheet' => 'Mar',
            'source_row' => 2,
            'kolektibilitas_bumn' => 'Macet',
            'kabupaten_kota' => 'Kota Madiun',
            'jenis_usaha' => 'Pertanian',
        ]);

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
        $this->assertSame('Kota Madiun', $data['bri']['regions'][0]['label']);
        $this->assertSame('Pertanian', $data['bri']['sectors'][0]['label']);
        $this->assertSame(1, collect($data['bri']['quality'])->firstWhere('key', 'macet')['total']);

        $filteredData = app(HomeShowcaseData::class)->build([
            'tahun' => 2026,
            'bulan' => 3,
            'tpb_dashboard_id' => 999,
            'is_program_prioritas' => '0',
        ]);
        $this->assertSame($data['bri']['regions'], $filteredData['bri']['regions']);
        $this->assertSame($data['bri']['sectors'], $filteredData['bri']['sectors']);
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

    public function test_home_program_summary_matches_report_period_filters_and_annual_rka_precedence(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $pillar = Pillar::query()->create([
            'name' => 'Sosial',
            'slug' => 'sosial',
            'color_hex' => '#2563eb',
        ]);
        $tpb = TpbDashboard::query()->create([
            'nomor_tpb' => 'TPB 4',
            'nama_tpb' => 'Pendidikan Berkualitas',
        ]);
        $programKerja = ProgramKerjaRka::query()->create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja Pendidikan Prioritas',
            'rka' => 5000,
            'jenis_program' => 'CID',
            'prioritas_bidang' => 'Pendidikan',
        ]);
        ProgramKerjaRka::query()->create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja Prioritas Belum Terlaksana',
            'rka' => 8000,
            'jenis_program' => 'CID',
            'prioritas_bidang' => 'Pendidikan',
        ]);

        foreach ([
            ['draft', '2026-03-10', 1000, 500],
            ['pelaksanaan', '2026-03-20', 250, 150],
        ] as $index => [$status, $date, $cash, $valuation]) {
            $program = Program::query()->create([
                'slug' => 'program-report-summary-'.$index,
                'pillar_id' => $pillar->id,
                'program_kerja_id' => $programKerja->id,
                'nama_program' => 'Program Report Summary '.$index,
                'deskripsi_program' => 'Deskripsi',
                'sasaran_program' => 'Sasaran',
                'lokasi_program' => 'Madiun',
                'mitra_program' => 'Mitra',
                'tanggal_program' => $date,
                'realisasi_bantuan_uang_tunai' => $cash,
                'nilai_valuasi_program' => $valuation,
                'is_program_prioritas' => true,
                'tujuan_program' => 'Tujuan',
                'status' => $status,
                'created_by' => $admin->id,
            ]);
            $program->tpbAllocations()->create([
                'tpb_dashboard_id' => $tpb->id,
                'tahun' => 2026,
                'rencana_anggaran' => 5000,
                'realisasi_anggaran' => $cash,
            ]);
        }

        TpbRkaBudget::query()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 0,
            'pagu_anggaran' => 70000,
        ]);
        TpbRkaBudget::query()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 3,
            'pagu_anggaran' => 25000,
        ]);

        $filters = [
            'tahun' => 2026,
            'bulan' => 3,
            'tpb_dashboard_id' => $tpb->id,
            'is_program_prioritas' => '1',
        ];
        $homeSummary = app(HomeShowcaseData::class)->build($filters)['programs']['report_summary'];
        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', $filters))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['rka_budget'] === $homeSummary['rka_budget']
                && $summary['actual_realization_total'] === $homeSummary['actual_realization_total']
                && $summary['cash_total'] === $homeSummary['cash_total']
                && $summary['valuation_total'] === $homeSummary['valuation_total'])
            ->assertViewHas('programKerjaReportSummary', fn (array $summary): bool => $summary['program_count'] === $homeSummary['program_count']
                && $summary['performed_program_count'] === $homeSummary['performed_program_count']);

        $this->assertSame(25000.0, $homeSummary['rka_budget']);
        $this->assertSame(1900.0, $homeSummary['actual_realization_total']);
        $this->assertSame(1250.0, $homeSummary['cash_total']);
        $this->assertSame(650.0, $homeSummary['valuation_total']);
        $this->assertSame(2, $homeSummary['program_count']);
        $this->assertSame(1, $homeSummary['performed_program_count']);

        $annualFilters = $filters;
        unset($annualFilters['bulan']);
        $annualHomeSummary = app(HomeShowcaseData::class)->build($annualFilters)['programs']['report_summary'];
        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', $annualFilters))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['rka_budget'] === $annualHomeSummary['rka_budget']);
        $this->assertSame(70000.0, $annualHomeSummary['rka_budget']);

        $homePage = $this->actingAs($admin, 'admin')
            ->get(route('admin.home', $filters))
            ->assertOk()
            ->assertSee('grid grid-cols-1 gap-4 md:grid-cols-2', false)
            ->assertSee('Total Realisasi Program')
            ->assertSee('programs.report_summary.rka_budget', false)
            ->assertSee('programs.report_summary.performed_program_count', false);
        $this->assertSame(1, preg_match(
            '/<div class="home-program-kpis grid grid-cols-1 gap-4 md:grid-cols-2">(.*?)<div class="home-program-pillar-cards/s',
            $homePage->getContent(),
            $kpiMarkup,
        ));
        $this->assertSame(2, substr_count($kpiMarkup[1], '<article'));
    }

    public function test_annual_chart_series_use_report_groups_and_include_year_targets(): void
    {
        $year = (int) now()->year;
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $pillar = Pillar::query()->create([
            'name' => 'Sosial',
            'slug' => 'sosial',
            'color_hex' => '#2563eb',
        ]);
        $tpb = TpbDashboard::query()->create([
            'nomor_tpb' => 'TPB 1',
            'nama_tpb' => 'Tanpa Kemiskinan',
        ]);
        $otherTpb = TpbDashboard::query()->create([
            'nomor_tpb' => 'TPB 2',
            'nama_tpb' => 'Tanpa Kelaparan',
        ]);
        $programKerja = ProgramKerjaRka::query()->create([
            'tahun' => $year,
            'pilar' => 'Sosial',
            'no_tpb' => 1,
            'nama_tpb' => 'Tanpa Kemiskinan',
            'nama_program_kerja' => 'Program Kerja Tahunan',
            'rka' => 5000,
            'jenis_program' => 'CID',
        ]);

        foreach ([
            ['Pertama', 100, 10],
            ['Kedua', 200, 20],
        ] as [$name, $cash, $valuation]) {
            $program = Program::query()->create([
                'slug' => Str::slug($name.'-'.$year),
                'pillar_id' => $pillar->id,
                'program_kerja_id' => $programKerja->id,
                'nama_program' => 'Program '.$name,
                'deskripsi_program' => 'Deskripsi',
                'sasaran_program' => 'Sasaran',
                'lokasi_program' => 'Madiun',
                'mitra_program' => 'Mitra',
                'tanggal_program' => "{$year}-03-10",
                'realisasi_bantuan_uang_tunai' => $cash,
                'nilai_valuasi_program' => $valuation,
                'tujuan_program' => 'Tujuan',
                'status' => 'pelaksanaan',
                'created_by' => $admin->id,
            ]);
            $program->tpbAllocations()->create([
                'tpb_dashboard_id' => $tpb->id,
                'tahun' => $year,
                'rencana_anggaran' => 500,
                'realisasi_anggaran' => 300,
            ]);
            if ($name === 'Pertama') {
                $program->tpbAllocations()->create([
                    'tpb_dashboard_id' => $otherTpb->id,
                    'tahun' => $year,
                    'rencana_anggaran' => 700,
                    'realisasi_anggaran' => 400,
                ]);
            }
        }

        $mitra = PumkMitra::query()->create([
            'nama_mitra' => 'Mitra Tahunan',
            'kategori_binaan' => 'reguler',
            'source_key' => Str::random(64),
        ]);
        PumkPinjaman::query()->create([
            'mitra_id' => $mitra->id,
            'source_key' => Str::random(64),
            'tanggal_pencairan' => "{$year}-01-01",
            'pinjaman_pokok' => 1000000,
            'pinjaman_bunga' => 0,
            'status' => PumkPinjaman::STATUS_AKTIF,
            'is_active' => true,
        ]);
        $briMitra = PumkMitra::query()->create([
            'nama_mitra' => 'Mitra BRI',
            'kategori_binaan' => 'bri',
            'source_key' => Str::random(64),
        ]);
        PumkPinjaman::query()->create([
            'mitra_id' => $briMitra->id,
            'source_key' => Str::random(64),
            'tanggal_pencairan' => "{$year}-01-01",
            'pinjaman_pokok' => 9000000,
            'pinjaman_bunga' => 0,
            'status' => PumkPinjaman::STATUS_AKTIF,
            'is_active' => true,
        ]);
        PumkBriAnnualFundSummary::query()->create([
            'tahun' => $year,
            'total_dana_ditransfer' => 9000,
            'angsuran_pokok' => 1000,
            'jasmin' => 100,
            'penyaluran' => 7000,
            'os' => 2000,
            'sisa_dana_akhir' => 1500,
        ]);

        $data = app(HomeShowcaseData::class)->build();
        $programSeries = collect($data['programs']['annual_series'])->firstWhere('year', $year);
        $regularSeries = collect($data['regular']['annual_series'])->firstWhere('year', $year);
        $briSeries = collect($data['bri']['annual_series'])->firstWhere('year', $year);

        $this->assertSame(5000.0, $programSeries['rka']);
        $this->assertSame(1, $programSeries['program_kerja_count']);
        $this->assertSame(300.0, $programSeries['cash_real']);
        $this->assertSame(30.0, $programSeries['valuation']);
        $this->assertSame(330.0, $programSeries['realization']);
        $this->assertSame(6.6, $programSeries['percentage']);
        $this->assertSame(1000000.0, $regularSeries['outstanding']);
        $this->assertSame(1, $regularSeries['mitra_count']);
        $this->assertSame(9000.0, $briSeries['total_dana_ditransfer']);
        $this->assertSame(7000.0, $briSeries['penyaluran']);
        $this->assertSame(1500.0, $briSeries['sisa_dana_akhir']);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.home', ['tahun' => $year]))
            ->assertOk();
        preg_match('#<script[^>]*data-home-showcase-data[^>]*>(.*?)</script>#s', $response->getContent(), $matches);
        $showcaseData = json_decode($matches[1] ?? '', true);
        $programTarget = collect($showcaseData['programs']['annual_series'])->firstWhere('year', $year)['target'];
        $regularTarget = collect($showcaseData['regular']['annual_series'])->firstWhere('year', $year)['target'];
        $briTarget = collect($showcaseData['bri']['annual_series'])->firstWhere('year', $year)['target'];

        $this->assertSame(route('admin.report-program', ['tahun' => $year]), $programTarget['url']);
        $this->assertSame(['tahun' => $year], $programTarget['params']);
        $this->assertSame(route('pumk-admin.umkm-binaan.report-outstanding'), $regularTarget['url']);
        $this->assertSame(['year' => $year], $regularTarget['params']);
        $this->assertSame(route('pumk-admin.umkm-binaan-bri.pumk-bri.index'), $briTarget['url']);
        $this->assertSame(['tahun' => $year], $briTarget['params']);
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
