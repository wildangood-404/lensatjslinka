<?php

namespace Tests\Feature;

use App\Models\PumkBriFasilitas;
use App\Models\PumkBriMitra;
use App\Models\PumkBriSnapshotBulanan;
use App\Models\PumkMitra;
use App\Models\PumkPinjaman;
use App\Models\PumkSektorUsaha;
use App\Models\PumkWilayah;
use App\Models\User;
use App\Services\Pumk\PumkLoanSnapshotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PumkOutstandingReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_centralized_section_export_supports_all_report_sections(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        foreach (['all', 'reschedule', 'wilayah', 'sektor', 'mitra-reschedule'] as $section) {
            $this->get(route('pumk-admin.umkm-binaan.report-outstanding.export', [
                'section' => $section,
                'format' => 'print',
            ]))->assertOk()
                ->assertSee('Tanggal cetak:')
                ->assertSee('Total');
        }
    }

    public function test_bri_quality_category_export_uses_active_period(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $mitra = $this->briSnapshot(
            'Mitra BRI Lancar Export',
            'BRI Unit Madiun',
            'Perdagangan',
            'Lancar',
            100,
            50,
            10,
            2026,
        );

        $this->get(route('pumk-admin.umkm-binaan-bri.report-outstanding.quality-export', [
            'kategori' => 'lancar',
            'format' => 'print',
            'bulan' => 10,
            'tahun' => 2026,
        ]))->assertOk()
            ->assertSee('Daftar Mitra UMKM Binaan Via BRI - Lancar')
            ->assertSee('Periode laporan:')
            ->assertSee('Oktober 2026')
            ->assertSee('Mitra BRI Lancar Export')
            ->assertSee('Nama UMKM / Mitra');
    }

    public function test_quality_category_export_routes_match_the_report_category_data(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $wilayah = PumkWilayah::create(['nama' => 'Wilayah Barat', 'slug' => 'wilayah-barat']);
        $sektor = PumkSektorUsaha::create(['nama' => 'Perdagangan', 'slug' => 'perdagangan']);
        $mitra = $this->mitra('Mitra Lancar Export', $wilayah, $sektor);
        $this->loan($mitra, 0);

        $this->get(route('pumk-admin.umkm-binaan.report-outstanding.quality-export', [
            'kategori' => 'lancar',
            'format' => 'print',
        ]))->assertOk()
            ->assertSee('Daftar Mitra UMKM Binaan - Lancar')
            ->assertSee('Jumlah Mitra')
            ->assertSee('Mitra Lancar Export')
            ->assertSee('Nama UMKM / Mitra');
    }

    public function test_report_groups_current_balances_and_counts_distinct_mitra(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $west = PumkWilayah::create(['nama' => 'Wilayah Barat', 'slug' => 'wilayah-barat']);
        $east = PumkWilayah::create(['nama' => 'Wilayah Timur', 'slug' => 'wilayah-timur']);
        $trade = PumkSektorUsaha::create(['nama' => 'Perdagangan', 'slug' => 'perdagangan']);
        $services = PumkSektorUsaha::create(['nama' => 'Jasa', 'slug' => 'jasa']);
        $first = $this->mitra('Mitra Pertama', $west, $trade);
        $second = $this->mitra('Mitra Kedua', $west, $services);
        $third = $this->mitra('Mitra Ketiga', $east, $trade);

        $this->loan($first, 0);
        $this->loan($first, 2);
        $this->loan($second, 7);
        $this->loan($third, 10);

        $response = $this->get(route('pumk-admin.umkm-binaan.report-outstanding'));

        $response->assertOk()
            ->assertSee('Report Outstanding UMKM Binaan')
            ->assertSee('images/logo/inka.png')
            ->assertDontSee('images/logo/Logo BRI.png')
            ->assertSee('Rekapitulasi Outstanding Berdasarkan Wilayah')
            ->assertSee('Rekapitulasi Outstanding Berdasarkan Sektor Usaha')
            ->assertSee('Rekapitulasi Kualitas Piutang')
            ->assertSee('Jumlah UMKM Binaan Aktif')
            ->assertSee('Jumlah UMKM Binaan Lunas')
            ->assertSee('outstanding-active-group', false)
            ->assertSee('outstanding-lunas-group', false)
            ->assertSee('region-subheader-active', false)
            ->assertSee('region-subheader-problem', false)
            ->assertSee('region-subheader-lunas', false)
            ->assertSeeInOrder([
                'Rekapitulasi Kualitas Piutang',
                'Rekapitulasi Reschedule UMKM',
                'Rekapitulasi Outstanding Berdasarkan Wilayah',
                'Rekapitulasi Outstanding Berdasarkan Sektor Usaha',
                'Rincian Status Reschedule per Mitra',
            ])
            ->assertSee('colspan="3"', false)
            ->assertSee('Cetak');
        $content = $response->getContent();
        $this->assertStringContainsString('<div class="outstanding-header-logos">', $content);
        $this->assertStringContainsString('outstanding-section-actions', $content);
        $this->assertStringContainsString('data-section-download-menu', $content);
        $this->assertStringContainsString(route('pumk-admin.umkm-binaan.report-outstanding.export', ['section' => 'wilayah', 'format' => 'print']), $content);
        $this->assertStringContainsString(route('pumk-admin.umkm-binaan.report-outstanding.export', ['section' => 'sektor', 'format' => 'excel']), $content);
        $this->assertStringContainsString('data-quality-open', $content);
        $this->assertStringContainsString('title="Klik untuk melihat daftar mitra"', $content);
        $this->assertStringContainsString('id="quality-partners-lancar"', $content);
        $this->assertStringContainsString('id="quality-partners-dialog"', $content);
        $this->assertStringContainsString('quality-modal-table-scroll{flex:1 1 auto;min-height:0;max-height:60vh;overflow:auto', $content);
        $this->assertStringContainsString('id="quality-modal-search"', $content);
        $this->assertStringContainsString('Cari Nama UMKM / Mitra atau Wilayah', $content);
        $this->assertStringContainsString('Menampilkan 0 dari 0 mitra', $content);
        $this->assertStringContainsString("searchInput.addEventListener('input', updatePartnerSearch)", $content);
        $this->assertStringContainsString("searchInput.value = '';", $content);
        $this->assertStringContainsString("event.key === 'Escape'", $content);
        $this->assertStringContainsString('Cetak Report', $content);
        $this->assertStringContainsString('Unduh PDF', $content);
        $this->assertStringContainsString('Unduh Excel', $content);
        $this->assertStringContainsString('quality-modal-download-menu', $content);
        $this->assertStringContainsString('z-index:50', $content);
        $this->assertStringContainsString('__QUALITY_CATEGORY__', $content);
        $this->assertStringContainsString('dialog.showModal()', $content);
        $this->assertStringContainsString('if (event.target === dialog)', $content);
        $headerStart = strpos($content, '<div class="outstanding-heading">');
        $tableSectionStart = strpos($content, '<section class="pumk-card outstanding-section"');
        $this->assertNotFalse($headerStart);
        $this->assertNotFalse($tableSectionStart);

        $response->assertViewHas('regionRows', function (array $rows): bool {
            $west = collect($rows)->firstWhere('label', 'Wilayah Barat');

            return $west['mitra_count'] === 2
                && $west['principal'] === '1420.00'
                && $west['interest'] === '200.00'
                && $west['problem_count'] === 2
                && $west['problem_principal'] === '1420.00'
                && $west['problem_interest'] === '200.00';
        });

        $response->assertViewHas('regionTotal', fn (array $total): bool => $total['mitra_count'] === 3
            && $total['principal'] === '2240.00'
            && $total['interest'] === '300.00'
            && $total['problem_count'] === 3
            && $total['problem_principal'] === '2240.00'
            && $total['problem_interest'] === '300.00');
        $response->assertViewHas('qualityRows', function (array $rows): bool {
            return count($rows) === 6
                && array_column($rows, 'label') === ['Lancar', 'Kurang Lancar', 'Diragukan', 'Macet', 'Bermasalah', 'Lunas']
                && array_column($rows, 'mitra_count') === [1, 1, 1, 1, 0, 0];
        });
        $response->assertViewHas('qualityPartnerGroups', fn (array $groups): bool => array_map('count', $groups) === [
            'lancar' => 1,
            'kurang_lancar' => 1,
            'diragukan' => 1,
            'macet' => 1,
            'bermasalah' => 0,
            'lunas' => 0,
        ]);
        $response->assertViewHas('qualityTotal', fn (array $total): bool => $total['mitra_count'] === 3
            && $total['principal'] === '2860.00'
            && $total['interest'] === '400.00');
    }

    public function test_lancar_modal_partner_rows_match_the_summary_count_and_amounts(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $region = PumkWilayah::create(['nama' => 'Wilayah Barat', 'slug' => 'wilayah-barat']);
        $sector = PumkSektorUsaha::create(['nama' => 'Perdagangan', 'slug' => 'perdagangan']);
        for ($index = 1; $index <= 14; $index++) {
            $mitra = $this->mitra(
                'Mitra Lancar '.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                $region,
                $sector,
            );
            $this->loan($mitra, 0);
        }

        $response = $this->get(route('pumk-admin.umkm-binaan.report-outstanding'))
            ->assertOk()
            ->assertSee('Mitra Lancar 14');
        $viewData = $response->viewData();
        $summary = collect($viewData['qualityRows'])->firstWhere('label', 'Lancar');
        $partners = $viewData['qualityPartnerGroups']['lancar'];

        $this->assertCount(14, $partners);
        $this->assertSame($summary['mitra_count'], count($partners));
        $this->assertSame(
            $summary['principal'],
            array_reduce($partners, fn (string $total, array $partner): string => bcadd($total, $partner['pokok_piutang'], 2), '0.00'),
        );
        $this->assertSame(
            $summary['interest'],
            array_reduce($partners, fn (string $total, array $partner): string => bcadd($total, $partner['bunga'], 2), '0.00'),
        );
        $this->assertSame(
            14,
            count(array_unique(array_column($partners, 'mitra_id'))),
        );
    }

    public function test_internal_outstanding_report_tables_have_consistent_grid_header_and_total_styles(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $content = $this->get(route('pumk-admin.umkm-binaan.report-outstanding'))
            ->assertOk()
            ->getContent();

        foreach ([
            'Rekapitulasi Reschedule UMKM',
            'Rincian Status Reschedule per Mitra',
            'Rekapitulasi Outstanding Berdasarkan Wilayah',
            'Rekapitulasi Outstanding Berdasarkan Sektor Usaha',
            'Rekapitulasi Kualitas Piutang',
            'Jumlah UMKM Binaan Aktif',
            'Jumlah UMKM Binaan Lunas',
            'sector-subheader-active',
            'sector-subheader-problem',
            'sector-subheader-lunas',
            '.outstanding-table tbody tr:nth-child(odd){background:#fff}',
            '.outstanding-table tbody tr:nth-child(even){background:rgba(248,250,252,.7)}',
            '.outstanding-table tbody tr:hover{filter:brightness(.985)}',
            'td.region-active-group',
            'td.region-problem-group',
            'td.region-lunas-group',
            'data-section-download',
            'data-section-download-trigger',
            'data-section-download-menu',
            'data-section-download-close',
            'closeAllDropdowns',
            'document.addEventListener(\'click\'',
            'if (event.key === \'Escape\')',
            '.outstanding-partner-table-wrap{max-height:520px;overflow:auto}',
            '.outstanding-partner-table thead th{position:sticky;top:0;z-index:10}',
            '.quality-modal-table-scroll{flex:1 1 auto;min-height:0;max-height:60vh;overflow:auto',
            '.quality-modal-table thead th{position:sticky;top:0;z-index:2}',
            '.quality-trigger-row{cursor:pointer;transition:background-color .15s ease}',
            '.quality-modal-search-results{margin:6px 0 0;color:#64748b;font-size:12px}',
            "searchInput.addEventListener('input', updatePartnerSearch)",
            "searchInput.value = '';",
            "event.key === 'Escape'",
            'row.hidden = !matches',
            'Menampilkan ',
            '.outstanding-table th,.outstanding-table td{border-right:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;padding:10px 16px}',
            '.outstanding-table .text-left{text-align:left}',
            '.outstanding-table .number{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}',
            '.outstanding-table .center{text-align:center}',
            '.outstanding-table thead th{border-bottom:2px solid #cbd5e1;background:#eff6ff;color:#0f172a',
            '.outstanding-table thead .outstanding-group-heading{border-bottom:2px solid #94a3b8;background:#dbeafe}',
            '.outstanding-table tfoot td{border-top:2px solid #cbd5e1;background:#f1f5f9;font-weight:600}',
            '.reschedule-total-row td{border-top:2px solid #cbd5e1;background:#f1f5f9;font-weight:600}',
            'class="outstanding-group-heading outstanding-problem-group"',
            'class="outstanding-group-heading outstanding-lunas-group',
            'class="outstanding-table-wrap outstanding-partner-table-wrap"',
            'class="outstanding-table outstanding-partner-table"',
            'id="quality-partners-dialog"',
            'aria-modal="true"',
            'Nama UMKM / Mitra',
            'Status Pinjaman',
            'Aksi',
            'Tutup',
            'dialog.showModal()',
            'dialog.addEventListener(\'click\'',
        ] as $expectedMarkup) {
            $this->assertStringContainsString($expectedMarkup, $content);
        }

        $this->assertSame(6, substr_count($content, '<table class="outstanding-table'));
        $this->assertSame(5, substr_count($content, '<div class="outstanding-table-wrap'));
        $this->assertSame(6, substr_count($content, 'data-quality-category="'));
    }

    public function test_internal_and_bri_outstanding_reports_share_the_admin_shell_and_activate_their_sidebar_links(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $programStatus = $this->get(route('admin.programs.index'))->assertOk()->getContent();
        $this->assertStringContainsString('class="admin-shell min-h-screen bg-[#f5f5f5]"', $programStatus);

        $internalReport = $this->get(route('pumk-admin.umkm-binaan.report-outstanding'))
            ->assertOk()
            ->assertSee('aria-label="Notifikasi"', false)
            ->assertSee('aria-label="Profil"', false)
            ->assertSee('Hi,')
            ->assertDontSee('Monitoring Tahunan');
        $internalContent = $internalReport->getContent();
        $this->assertStringContainsString('class="admin-shell min-h-screen bg-[#f5f5f5]"', $internalContent);
        $this->assertStringContainsString('id="pumk-internal-menu"', $internalContent);
        $this->assertStringContainsString(
            'href="'.route('pumk-admin.umkm-binaan.report-outstanding').'" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 is-active"',
            $internalContent,
        );
        $this->assertStringNotContainsString('data-pumk-shell', $internalContent);

        $briReport = $this->get(route('pumk-admin.umkm-binaan-bri.report-outstanding'))
            ->assertOk()
            ->assertSee('aria-label="Notifikasi"', false)
            ->assertSee('aria-label="Profil"', false)
            ->assertSee('Hi,')
            ->assertDontSee('Monitoring Tahunan');
        $briContent = $briReport->getContent();
        $this->assertStringContainsString('class="admin-shell min-h-screen bg-[#f5f5f5]"', $briContent);
        $this->assertStringContainsString('id="pumk-bri-menu"', $briContent);
        $this->assertStringContainsString(
            'href="'.route('pumk-admin.umkm-binaan-bri.report-outstanding').'" class="sidebar-submenu-link flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors hover:bg-slate-50 is-active"',
            $briContent,
        );
        $this->assertStringNotContainsString('data-pumk-shell', $briContent);
    }

    public function test_internal_report_shows_reschedule_summary_and_distinct_partner_details(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $region = PumkWilayah::create(['nama' => 'Wilayah Reschedule', 'slug' => 'wilayah-reschedule']);
        $sector = PumkSektorUsaha::create(['nama' => 'Sektor Reschedule', 'slug' => 'sektor-reschedule']);
        $normal = $this->mitra('Mitra Normal', $region, $sector);
        $once = $this->mitra('Mitra Reschedule Satu', $region, $sector);
        $twice = $this->mitra('Mitra Reschedule Dua', $region, $sector);
        $multiple = $this->mitra('Mitra Reschedule Tiga', $region, $sector);
        $nameDetected = $this->mitra('Mitra Reschedulling ke 1', $region, $sector);
        $reconditioningName = $this->mitra('Mitra Reconditioning', $region, $sector);
        $reconditioningStatus = $this->mitra('Mitra Restrukturisasi Khusus', $region, $sector);

        $this->loan($normal, 0);
        $this->loan($once, 0)->forceFill(['reschedule_ke1' => 'SPG-001'])->save();
        $this->loan($twice, 0)->forceFill([
            'reschedule_ke1' => 'SPG-002',
            'reschedule_ke2' => 'SPG-003',
        ])->save();
        $this->loan($multiple, 0)->forceFill([
            'reschedule_ke1' => 'SPG-004',
            'reschedule_ke2' => 'SPG-005',
            'reschedule_ke3' => 'SPG-006',
        ])->save();
        $this->loan($nameDetected, 0);
        $this->loan($reconditioningName, 0);
        $this->loan($reconditioningStatus, 0)->forceFill(['status_reschedule' => 'reconditioning'])->save();

        $this->get(route('pumk-admin.umkm-binaan.report-outstanding'))
            ->assertOk()
            ->assertSee('Rekapitulasi Reschedule UMKM')
            ->assertSee('Rincian Status Reschedule per Mitra')
            ->assertSee('Normal')
            ->assertSee('Reschedule 3')
            ->assertSee('Reconditioning')
            ->assertDontSee('Tidak Reschedule / Normal')
            ->assertSee('Jumlah Mitra Binaan')
            ->assertSee('Jumlah Mitra Aktif')
            ->assertSee('Jumlah Mitra Lunas')
            ->assertSee('Total Saldo Piutang')
            ->assertSee('grid-template-columns:repeat(4,minmax(0,1fr))', false)
            ->assertViewHas('rescheduleRows', function (array $rows): bool {
                return count($rows) === 6
                    && array_column($rows, 'label') === ['Normal', 'Reschedule 1', 'Reschedule 2', 'Reschedule 3', 'Reconditioning', 'Total']
                    && array_column($rows, 'mitra_count') === [1, 2, 1, 1, 2, 7]
                    && array_column($rows, 'loan_total') === ['1000.00', '2000.00', '1000.00', '1000.00', '2000.00', '7000.00']
                    && array_column($rows, 'outstanding_total') === ['720.00', '1440.00', '720.00', '720.00', '1440.00', '5040.00']
                    && array_column($rows, 'percentage') === [14.3, 28.6, 14.3, 14.3, 28.6, 100.0]
                    && $rows[5]['is_total'];
            })
            ->assertViewHas('rescheduleSummary', [
                'normal' => 1,
                'once' => 2,
                'twice' => 1,
                'three_or_more' => 1,
                'reconditioning' => 2,
            ])
            ->assertViewHas('partnerRows', function (array $rows): bool {
                $multiple = collect($rows)->firstWhere('nama_mitra', 'Mitra Reschedule Tiga');
                $nameDetected = collect($rows)->firstWhere('nama_mitra', 'Mitra Reschedulling ke 1');
                $reconditioning = collect($rows)->firstWhere('nama_mitra', 'Mitra Reconditioning');

                return count($rows) === 7
                    && $multiple['reschedule_label'] === 'Reschedule 3'
                    && $nameDetected['reschedule_label'] === 'Reschedule 1'
                    && $reconditioning['reschedule_label'] === 'Reconditioning'
                    && $multiple['loan_total'] === '1000.00'
                    && $multiple['outstanding_total'] === '720.00';
            });
    }

    public function test_mitra_list_filters_by_the_five_reschedule_statuses(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $region = PumkWilayah::create(['nama' => 'Wilayah Status', 'slug' => 'wilayah-status']);
        $sector = PumkSektorUsaha::create(['nama' => 'Sektor Status', 'slug' => 'sektor-status']);
        $normal = $this->mitra('Mitra Normal Filter', $region, $sector);
        $once = $this->mitra('Mitra Reschedulling ke 1 Filter', $region, $sector);
        $twice = $this->mitra('Mitra Dua Filter', $region, $sector);
        $three = $this->mitra('Mitra Tiga Filter', $region, $sector);
        $reconditioningName = $this->mitra('Mitra Reconditioning Filter', $region, $sector);
        $reconditioningStatus = $this->mitra('Mitra Kondisi Khusus Filter', $region, $sector);

        $this->loan($normal, 0);
        $this->loan($once, 0);
        $this->loan($twice, 0)->forceFill([
            'reschedule_ke1' => 'RS-1',
            'reschedule_ke2' => 'RS-2',
        ])->save();
        $this->loan($three, 0)->forceFill([
            'reschedule_ke1' => 'RS-1',
            'reschedule_ke2' => 'RS-2',
            'reschedule_ke3' => 'RS-3',
        ])->save();
        $this->loan($reconditioningName, 0);
        $this->loan($reconditioningStatus, 0)->forceFill(['status_reschedule' => 'reconditioning'])->save();

        $expectedNames = [
            'normal' => 'Mitra Normal Filter',
            'reschedule_1' => 'Mitra Reschedulling ke 1 Filter',
            'reschedule_2' => 'Mitra Dua Filter',
            'reschedule_3' => 'Mitra Tiga Filter',
            'reconditioning' => ['Mitra Reconditioning Filter', 'Mitra Kondisi Khusus Filter'],
        ];
        $allNames = [
            'Mitra Normal Filter',
            'Mitra Reschedulling ke 1 Filter',
            'Mitra Dua Filter',
            'Mitra Tiga Filter',
            'Mitra Reconditioning Filter',
            'Mitra Kondisi Khusus Filter',
        ];
        foreach ($expectedNames as $status => $names) {
            $names = (array) $names;
            $response = $this->get(route('pumk-admin.umkm-binaan.index', ['status_reschedule' => $status]))
                ->assertOk();
            foreach ($names as $name) {
                $response->assertSee($name);
            }
            foreach (array_diff($allNames, $names) as $otherName) {
                $response->assertDontSee($otherName);
            }
        }
    }

    public function test_bri_report_uses_latest_snapshot_period_and_aggregates_tables_without_reschedule(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $first = $this->briSnapshot('Mitra BRI A', 'BRI Unit Madiun', 'Perdagangan', 'Lancar', 100, 50, 1, 2026);
        $this->briSnapshot('Mitra BRI A', 'BRI Unit Madiun', 'Perdagangan', 'Lancar', 1000, 800, 2, 2026, $first, rescheduleCount: 1);
        $this->briSnapshot('Mitra BRI A', 'BRI Unit Madiun', 'Perdagangan', 'Macet', 500, 200, 2, 2026, $first, rescheduleCount: 2);
        $this->briSnapshot('Mitra BRI B', 'BRI Unit Madiun', 'Perdagangan', 'Kurang Lancar', 2000, 1200, 2, 2026, rescheduleCount: 1);
        $this->briSnapshot('Mitra BRI C', 'BRI Unit Ngawi', 'Pertanian', 'Diragukan', 3000, 1500, 2, 2026);

        $region = PumkWilayah::create(['nama' => 'Wilayah Legacy', 'slug' => 'wilayah-legacy']);
        $sector = PumkSektorUsaha::create(['nama' => 'Sektor Legacy', 'slug' => 'sektor-legacy']);
        $legacyMitra = $this->mitra('Mitra BRI Lama', $region, $sector, 'bri');
        $this->problematicLoan($legacyMitra);

        $response = $this->get(route('pumk-admin.umkm-binaan-bri.report-outstanding'));
        $response->assertOk()
            ->assertSee('Februari 2026')
            ->assertSee('Rekapitulasi Outstanding Berdasarkan Unit &amp; KC BRI', false)
            ->assertSee('outstanding-header-logos', false)
            ->assertSee('class="pumk-primary-button outstanding-print-button print:hidden"', false)
            ->assertSee('outstanding-print-button,.outstanding-filter{display:none!important}', false)
            ->assertSee('Unit BRI')
            ->assertSee('KC BRI')
            ->assertSee('Nilai Realisasi (Penyaluran)')
            ->assertSee('BRI Unit Madiun')
            ->assertSee('Perdagangan')
            ->assertSee('quality-trigger-row cursor-pointer', false)
            ->assertSee('title="Klik untuk melihat daftar mitra"', false)
            ->assertSee('quality-modal-table-scroll', false)
            ->assertSee('Outstanding / Piutang (Rp)', false)
            ->assertSee('id="quality-partners-dialog"', false)
            ->assertSee('id="quality-modal-search"', false)
            ->assertSee('Cari Nama UMKM / Mitra, Unit BRI, atau KC BRI', false)
            ->assertSee('Menampilkan 0 dari 0 mitra', false)
            ->assertSee("searchInput.value = '';", false)
            ->assertSee("searchInput.addEventListener('input', updatePartnerSearch)", false)
            ->assertSee('Cetak Report', false)
            ->assertSee('Unduh PDF', false)
            ->assertSee('Unduh Excel', false)
            ->assertSee('quality-modal-download-menu', false)
            ->assertSee('z-index:50', false)
            ->assertSee('__QUALITY_CATEGORY__', false)
            ->assertSee('data-quality-dialog-close', false)
            ->assertSee('event.key === \'Escape\'', false)
            ->assertDontSee('Mitra BRI Lama')
            ->assertDontSee('Bermasalah');

        $content = $response->getContent();
        $qualityPosition = strpos($content, 'Rekapitulasi Kualitas Piutang');
        $unitPosition = strpos($content, 'Rekapitulasi Outstanding Berdasarkan Unit');
        $sectorPosition = strpos($content, 'Rekapitulasi Outstanding Berdasarkan Sektor Usaha');
        $this->assertNotFalse($qualityPosition);
        $this->assertNotFalse($unitPosition);
        $this->assertNotFalse($sectorPosition);
        $this->assertTrue($qualityPosition < $unitPosition);
        $this->assertTrue($unitPosition < $sectorPosition);

        $this->assertFirstTablePrintButtonFollowsHeading(
            $response->getContent(),
            'Rekapitulasi Outstanding Berdasarkan Unit &amp; KC BRI'
        );

        preg_match_all('/<th\b/', $response->getContent(), $headers);
        $this->assertCount(24, $headers[0]);
        $response->assertDontSee('UMKM di-reschedule')
            ->assertDontSee('Reschedule (UMKM)')
            ->assertDontSee('Reschedule 1x');

        $response->assertViewHas('regionRows', function (array $rows): bool {
            $madiun = collect($rows)->firstWhere('label', 'BRI Unit Madiun');

            return $madiun['kc_label'] === 'KC Madiun'
                && $madiun['mitra_count'] === 2
                && $madiun['realization'] === '3500.00'
                && $madiun['outstanding'] === '2200.00';
        });
        $response->assertViewHas('sectorRows', function (array $rows): bool {
            $trade = collect($rows)->firstWhere('label', 'Perdagangan');

            return $trade['mitra_count'] === 2
                && $trade['realization'] === '3500.00'
                && $trade['outstanding'] === '2200.00';
        });
        $response->assertViewHas('regionTotal', fn (array $total): bool => $total['mitra_count'] === 3
            && $total['realization'] === '6500.00'
            && $total['outstanding'] === '3700.00');
        $response->assertViewHas('qualityRows', fn (array $rows): bool => array_column($rows, 'label') === [
            'Lancar', 'Kurang Lancar', 'Diragukan', 'Macet', 'Lunas',
        ] && array_column($rows, 'mitra_count') === [0, 1, 1, 1, 0]
            && array_column($rows, 'realization') === ['0.00', '2000.00', '3000.00', '1500.00', '0.00']
            && array_column($rows, 'outstanding') === ['0.00', '1200.00', '1500.00', '1000.00', '0.00']);
        $response->assertViewHas('qualityPartnerGroups', function (array $groups): bool {
            $lessLancar = $groups['kurang_lancar'][0] ?? null;
            $doubted = $groups['diragukan'][0] ?? null;
            $bad = $groups['macet'][0] ?? null;

            return $lessLancar['nama_mitra'] === 'Mitra BRI B'
                && $lessLancar['unit_bri'] === 'BRI Unit Madiun'
                && $lessLancar['kc_bri'] === 'KC Madiun'
                && $lessLancar['sektor_usaha'] === 'Perdagangan'
                && $lessLancar['nilai_realisasi'] === '2000.00'
                && $lessLancar['outstanding'] === '1200.00'
                && str_contains($lessLancar['profile_url'], '/umkm-binaan-bri/profil/')
                && $doubted['nama_mitra'] === 'Mitra BRI C'
                && $doubted['unit_bri'] === 'BRI Unit Ngawi'
                && $doubted['kc_bri'] === 'KC Ngawi'
                && $bad['nama_mitra'] === 'Mitra BRI A';
        });
        $response->assertViewHas('qualityTotal', fn (array $total): bool => $total['mitra_count'] === 3
            && $total['realization'] === '6500.00'
            && $total['outstanding'] === '3700.00');

        $this->get(route('pumk-admin.umkm-binaan-bri.report-outstanding', [
            'bulan' => 1,
            'tahun' => 2026,
        ]))->assertOk()
            ->assertSee('Januari 2026')
            ->assertViewHas('regionTotal', fn (array $total): bool => $total['mitra_count'] === 1
                && $total['realization'] === '100.00'
                && $total['outstanding'] === '50.00');
    }

    public function test_bri_report_year_filter_defaults_to_latest_snapshot_month_in_that_year(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $this->briSnapshot('Mitra BRI 2025', 'BRI Unit Madiun', 'Perdagangan', 'Lancar', 100, 50, 10, 2025);
        $this->briSnapshot('Mitra BRI 2026', 'BRI Unit Ngawi', 'Pertanian', 'Lancar', 1000, 800, 2, 2026);

        $this->get(route('pumk-admin.umkm-binaan-bri.report-outstanding', ['tahun' => 2025]))
            ->assertOk()
            ->assertSee('Oktober 2025')
            ->assertDontSee('Mitra BRI 2026')
            ->assertViewHas('selectedMonth', 10)
            ->assertViewHas('selectedYear', 2025)
            ->assertViewHas('regionTotal', fn (array $total): bool => $total['mitra_count'] === 1
                && $total['realization'] === '100.00'
                && $total['outstanding'] === '50.00');
    }

    public function test_bri_unit_report_resolves_kc_falls_back_to_regency_and_sorts_by_kc_then_unit(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $this->briSnapshot('Mitra Kartoharjo', 'BRI Unit Kartoharjo', 'Perdagangan', 'Lancar', 100, 50, 2, 2026, regency: 'Kota Madiun');
        $this->briSnapshot('Mitra Mejayan', 'BRI Unit Mejayan', 'Perdagangan', 'Lancar', 200, 150, 2, 2026, regency: 'Kab. Madiun');
        $this->briSnapshot('Mitra Babadan', 'BRI Unit Babadan', 'Jasa', 'Lancar', 300, 250, 2, 2026, regency: 'Kab. Ponorogo');
        $this->briSnapshot('Mitra Banyuwangi', 'BRI Unit Banyuwangi', 'Jasa', 'Lancar', 400, 350, 2, 2026, regency: 'Kab. Banyuwangi');
        $this->briSnapshot('Mitra Fallback', 'BRI Unit Umum', 'Jasa', 'Lancar', 500, 450, 2, 2026, regency: 'Kabupaten Jember');
        $this->briSnapshot('Mitra Kode Unit', 'BRI Unit Umum', 'Jasa', 'Lancar', 600, 550, 2, 2026, regency: 'Kabupaten Jember', kodeUnit: 'unit-ngawi-01');

        $this->get(route('pumk-admin.umkm-binaan-bri.report-outstanding'))
            ->assertOk()
            ->assertViewHas('regionRows', function (array $rows): bool {
                return array_column($rows, 'kc_label') === [
                    'Kabupaten Jember',
                    'KC Banyuwangi',
                    'KC Madiun',
                    'KC Madiun',
                    'KC Ngawi',
                    'KC Ponorogo',
                ]
                    && array_column($rows, 'label') === [
                        'BRI Unit Umum',
                        'BRI Unit Banyuwangi',
                        'BRI Unit Kartoharjo',
                        'BRI Unit Mejayan',
                        'BRI Unit Umum',
                        'BRI Unit Babadan',
                    ];
            })
            ->assertSee('colspan="3"', false)
            ->assertViewHas('regionTotal', fn (array $total): bool => $total['mitra_count'] === 6
                && $total['realization'] === '2100.00'
                && $total['outstanding'] === '1800.00');
    }

    public function test_bri_lunas_category_and_list_filter_share_the_same_mitra_classification(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $zeroBalance = $this->briSnapshot(
            'Mitra BRI Saldo Nol', 'BRI Unit Madiun', 'Perdagangan', 'Macet', 1000, 0, 2, 2026,
        );
        $paidStatus = $this->briSnapshot(
            'Mitra BRI Status Lunas', 'BRI Unit Ngawi', 'Pertanian', 'Macet', 2000, 250, 2, 2026,
            tanggalLunas: '2026-02-20',
        );
        $mixedActive = $this->briSnapshot(
            'Mitra BRI Aktif Multi Fasilitas', 'BRI Unit Madiun', 'Perdagangan', 'Lancar', 1500, 900, 2, 2026,
        );
        $this->briSnapshot(
            'Mitra BRI Aktif Multi Fasilitas', 'BRI Unit Madiun', 'Perdagangan', 'Lancar', 500, 0, 2, 2026,
            $mixedActive,
        );

        $this->get(route('pumk-admin.umkm-binaan-bri.report-outstanding'))
            ->assertOk()
            ->assertSee('quality-badge is-lunas', false)
            ->assertViewHas('qualityRows', fn (array $rows): bool => array_column($rows, 'label') === [
                'Lancar', 'Kurang Lancar', 'Diragukan', 'Macet', 'Lunas',
            ] && array_column($rows, 'mitra_count') === [1, 0, 0, 0, 2]
                && array_column($rows, 'realization') === ['2000.00', '0.00', '0.00', '0.00', '3000.00']
                && array_column($rows, 'outstanding') === ['900.00', '0.00', '0.00', '0.00', '250.00'])
            ->assertViewHas('qualityTotal', fn (array $total): bool => $total['mitra_count'] === 3
                && $total['realization'] === '5000.00'
                && $total['outstanding'] === '1150.00');

        $lunasList = $this->get(route('pumk-admin.umkm-binaan-bri.index', [
            'bulan' => 2,
            'tahun' => 2026,
            'kolektibilitas' => 'lunas',
        ]))->assertOk()
            ->assertSee('Mitra BRI Saldo Nol')
            ->assertSee('Mitra BRI Status Lunas')
            ->assertSee('pumk-badge lunas', false)
            ->assertDontSee('Mitra BRI Aktif Multi Fasilitas')
            ->assertViewHas('mitraList', fn ($list): bool => $list->total() === 2
                && $list->contains('id', $zeroBalance->id)
                && $list->contains('id', $paidStatus->id)
                && $list->every(fn ($mitra): bool => $mitra->report_collectibility === 'Lunas'
                    && $mitra->report_collectibility_category === 'lunas'));

        $lunasList->assertSee('value="lunas" selected', false);
        $this->get(route('pumk-admin.umkm-binaan-bri.index', [
            'bulan' => 2,
            'tahun' => 2026,
            'kolektibilitas' => 'lancar',
        ]))->assertOk()
            ->assertSee('Mitra BRI Aktif Multi Fasilitas')
            ->assertSee('Lancar')
            ->assertDontSee('Mitra BRI Saldo Nol')
            ->assertDontSee('Mitra BRI Status Lunas')
            ->assertViewHas('mitraList', fn ($list): bool => $list->total() === 1);

        $this->get(route('pumk-admin.umkm-binaan-bri.index', [
            'bulan' => 2,
            'tahun' => 2026,
            'kolektibilitas' => 'macet',
        ]))->assertOk()
            ->assertDontSee('Mitra BRI Saldo Nol')
            ->assertDontSee('Mitra BRI Status Lunas')
            ->assertViewHas('mitraList', fn ($list): bool => $list->total() === 0);
    }

    public function test_bermasalah_remains_a_quality_bucket_for_regular_outstanding_reports(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $region = PumkWilayah::create(['nama' => 'Wilayah Bermasalah', 'slug' => 'wilayah-bermasalah']);
        $sector = PumkSektorUsaha::create(['nama' => 'Sektor Bermasalah', 'slug' => 'sektor-bermasalah']);
        $regular = $this->mitra('Mitra Bermasalah Reguler', $region, $sector);
        $this->problematicLoan($regular);

        $this->get(route('pumk-admin.umkm-binaan.report-outstanding'))
            ->assertOk()
            ->assertSee('Bermasalah')
            ->assertSee('quality-badge is-bermasalah', false)
            ->assertViewHas('qualityRows', fn (array $rows): bool => array_column($rows, 'label') === [
                'Lancar', 'Kurang Lancar', 'Diragukan', 'Macet', 'Bermasalah', 'Lunas',
            ] && $rows[4]['mitra_count'] === 1
                && $rows[4]['principal'] === '1000.00'
                && $rows[4]['interest'] === '100.00'
                && $rows[5]['mitra_count'] === 0)
            ->assertViewHas('qualityTotal', fn (array $total): bool => $total['mitra_count'] === 1
                && $total['principal'] === '1000.00')
            ->assertViewHas('regionTotal', fn (array $total): bool => $total['problem_count'] === 1
                && $total['problem_principal'] === '1000.00'
                && $total['problem_interest'] === '100.00')
            ->assertViewHas('sectorTotal', fn (array $total): bool => $total['problem_count'] === 1
                && $total['problem_principal'] === '1000.00');
    }

    public function test_lunas_loans_are_separated_from_active_quality_buckets_and_totals(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $region = PumkWilayah::create(['nama' => 'Wilayah Kualitas Lunas', 'slug' => 'wilayah-kualitas-lunas']);
        $sector = PumkSektorUsaha::create(['nama' => 'Sektor Kualitas Lunas', 'slug' => 'sektor-kualitas-lunas']);

        $activeMitra = $this->mitra('Mitra Lancar Aktif', $region, $sector);
        $activeLoan = $this->loan($activeMitra, 0);
        $activeLoan->forceFill(['reschedule_ke1' => 'RS-AKTIF-1'])->save();

        $paidMitra = $this->mitra('Mitra Status Lunas', $region, $sector);
        $paidLoan = $this->loan($paidMitra, 0);
        $paidLoan->forceFill([
            'status' => PumkPinjaman::STATUS_LUNAS,
            'is_active' => false,
            'lunas_at' => '2026-07-31 12:00:00',
            'reschedule_ke1' => 'RS-LUNAS-1',
            'reschedule_ke2' => 'RS-LUNAS-2',
        ])->save();

        $zeroMitra = $this->mitra('Mitra Saldo Nol', $region, $sector);
        $zeroLoan = $this->loan($zeroMitra, 0);
        $baseline = $zeroLoan->baseline_sumber;
        $baseline['sisa_pokok'] = '0.00';
        $baseline['sisa_bunga'] = '0.00';
        $baseline['formula_sumber']['sisa_pokok_raw'] = '0.00';
        $baseline['formula_sumber']['sisa_bunga_raw'] = '0.00';
        $baseline['formula_sumber']['total_sisa_raw'] = '0.00';
        $zeroLoan->forceFill([
            'baseline_sumber' => $baseline,
            'sisa_pokok' => '0.00',
            'sisa_bunga' => '0.00',
            'total_sisa' => '0.00',
            'reschedule_ke1' => 'RS-NOL-1',
            'reschedule_ke2' => 'RS-NOL-2',
            'reschedule_ke3' => 'RS-NOL-3',
        ])->save();

        $this->get(route('pumk-admin.umkm-binaan.report-outstanding'))
            ->assertOk()
            ->assertSee('quality-badge is-lunas', false)
            ->assertViewHas('qualityRows', fn (array $rows): bool => array_column($rows, 'label') === [
                'Lancar', 'Kurang Lancar', 'Diragukan', 'Macet', 'Bermasalah', 'Lunas',
            ] && $rows[0]['mitra_count'] === 1
                && $rows[0]['principal'] === '620.00'
                && $rows[0]['interest'] === '100.00'
                && $rows[0]['reschedule_once'] === 1
                && $rows[1]['mitra_count'] === 0
                && $rows[4]['mitra_count'] === 0
                && $rows[5]['mitra_count'] === 2
                && $rows[5]['principal'] === '620.00'
                && $rows[5]['interest'] === '100.00'
                && $rows[5]['reschedule_twice'] === 1
                && $rows[5]['reschedule_three_or_more'] === 1)
            ->assertViewHas('qualityTotal', fn (array $total): bool => $total['mitra_count'] === 3
                && $total['principal'] === '1240.00'
                && $total['interest'] === '200.00'
                && $total['reschedule_once'] === 1
                && $total['reschedule_twice'] === 1
                && $total['reschedule_three_or_more'] === 1)
            ->assertViewHas('regionTotal', fn (array $total): bool => $total['mitra_count'] === 3
                && $total['principal'] === '1240.00'
                && $total['interest'] === '200.00'
                && $total['active_count'] === 1
                && $total['active_principal'] === '620.00'
                && $total['active_interest'] === '100.00'
                && $total['lunas_count'] === 2
                && $total['lunas_principal'] === '620.00'
                && $total['lunas_interest'] === '100.00')
            ->assertViewHas('jumlah_mitra_binaan', 3)
            ->assertViewHas('jumlah_mitra_aktif', 1)
            ->assertViewHas('jumlah_mitra_lunas', 2)
            ->assertViewHas('total_saldo_piutang', '1440.00')
            ->assertSee('href="'.route('pumk-admin.umkm-binaan.index', ['status' => 'aktif']).'"', false)
            ->assertSee('href="'.route('pumk-admin.umkm-binaan.index', ['status' => 'semua']).'&amp;kolektibilitas=lunas"', false);
    }

    public function test_umkm_binaan_list_alias_preserves_existing_mitra_route_and_dashboard_links(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        [$region, $sector] = [
            PumkWilayah::create(['nama' => 'Wilayah Profil', 'slug' => 'wilayah-profil']),
            PumkSektorUsaha::create(['nama' => 'Sektor Profil', 'slug' => 'sektor-profil']),
        ];
        $mitra = $this->mitra('Mitra Profil', $region, $sector);
        $this->loan($mitra, 0);

        $newListUrl = route('pumk-admin.umkm-binaan.index');
        $profileUrl = route('pumk-admin.umkm-binaan.show', $mitra);

        $listResponse = $this->get($newListUrl)
            ->assertOk()
            ->assertSee('images/logo/inka.png')
            ->assertDontSee('images/logo/Logo BRI.png')
            ->assertSee('Daftar UMKM Binaan')
            ->assertSee('Tambah UMKM Binaan')
            ->assertSee('href="'.route('pumk-admin.mitra.create').'"', false)
            ->assertSee('class="pumk-action-toolbar"', false)
            ->assertSee('class="pumk-action-button pumk-action-button-primary"', false)
            ->assertSee('placeholder="Cari wilayah mitra"', false)
            ->assertSee('grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4')
            ->assertSee('placeholder="Masukkan nama mitra"', false)
            ->assertSee('href="'.$profileUrl.'"', false);
        $listContent = $listResponse->getContent();
        $this->assertLessThan(
            strpos($listContent, 'class="pumk-action-toolbar"'),
            strpos($listContent, 'aria-label="Logo kemitraan"'),
        );

        $createResponse = $this->get(route('pumk-admin.mitra.create'))
            ->assertOk()
            ->assertSee('Tambah UMKM Binaan')
            ->assertSee('Kembali ke daftar')
            ->assertSee('class="pumk-action-toolbar"', false);
        $createContent = $createResponse->getContent();
        $this->assertLessThan(
            strpos($createContent, 'class="pumk-action-toolbar"'),
            strpos($createContent, 'aria-label="Logo kemitraan"'),
        );
        $this->get($profileUrl)
            ->assertOk()
            ->assertSee('images/logo/inka.png')
            ->assertDontSee('images/logo/Logo BRI.png')
            ->assertSee('Profil UMKM Binaan')
            ->assertSee('Mitra Profil')
            ->assertSee('Sektor Profil')
            ->assertSee('Kartu Piutang');
        $this->get(route('pumk-admin.mitra.index'))->assertOk();
        $dashboard = $this->get(route('pumk-admin.home'));
        $dashboard
            ->assertOk()
            ->assertSee('UMKM Binaan')
            ->assertSee('Report Outstanding')
            ->assertSee('Daftar UMKM Binaan')
            ->assertDontSee('href="'.route('pumk-admin.mitra.create').'"', false)
            ->assertSee('href="'.$newListUrl.'"', false)
            ->assertSee('Lihat Daftar Mitra')
            ->assertSee('Tambah Mitra Binaan');
        $this->assertSame(3, substr_count($dashboard->getContent(), 'href="'.$newListUrl.'"'));
    }

    private function pumkAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    private function mitra(string $name, PumkWilayah $wilayah, PumkSektorUsaha $sektor, string $category = 'reguler'): PumkMitra
    {
        return PumkMitra::create([
            'nama_mitra' => $name,
            'kategori_binaan' => $category,
            'wilayah_id' => $wilayah->id,
            'sektor_usaha_id' => $sektor->id,
            'source_key' => (string) Str::uuid(),
            'is_active' => true,
        ]);
    }

    private function loan(PumkMitra $mitra, int $monthsOverdue): PumkPinjaman
    {
        $paid = (380 - ($monthsOverdue * 20)).'.00';
        $remainingPrincipal = bcsub('1000.00', $paid, 2);
        $category = match ($monthsOverdue) {
            0 => 'lancar',
            2 => 'kurang_lancar',
            7 => 'diragukan',
            10 => 'macet',
        };
        $monthly = '20.00';
        $loan = PumkPinjaman::create([
            'mitra_id' => $mitra->id,
            'source_key' => (string) Str::uuid(),
            'status' => PumkPinjaman::STATUS_AKTIF,
            'is_active' => true,
            'pinjaman_pokok' => '1000.00',
            'pinjaman_bunga' => '100.00',
            'sisa_pokok' => $remainingPrincipal,
            'sisa_bunga' => '100.00',
            'total_sisa' => bcadd($remainingPrincipal, '100.00', 2),
            'mulai_angsuran' => '2025-01-01',
            'nilai_angsuran_bulanan' => $monthly,
            'kolektibilitas' => $monthsOverdue === 10 ? 'lancar' : $category,
            'source_updated_at' => '2026-07-31 23:59:59',
            'baseline_sumber' => [
                'sisa_pokok' => $remainingPrincipal,
                'sisa_bunga' => '100.00',
                'total_pokok_masuk' => $paid,
                'total_bunga_masuk' => '0.00',
                'total_denda_masuk' => '0.00',
                'formula_sumber' => [
                    'mulai_angsuran' => '2025-01-01',
                    'angsuran_bulanan' => $monthly,
                    'total_kewajiban' => '1100.00',
                    'tanggal_acuan' => '2026-07-31',
                    'pokok_masuk_raw' => $paid,
                    'bunga_masuk_raw' => '0.00',
                    'sisa_pokok_raw' => $remainingPrincipal,
                    'sisa_bunga_raw' => '100.00',
                    'total_sisa_raw' => bcadd($remainingPrincipal, '100.00', 2),
                ],
            ],
        ]);

        $loan->saldoAwal()->create([
            'cutoff_date' => '2026-07-31',
            'pokok_masuk' => $paid,
            'bunga_masuk' => '0.00',
            'denda' => '0.00',
        ]);

        return $loan;
    }

    private function problematicLoan(PumkMitra $mitra): PumkPinjaman
    {
        $loan = PumkPinjaman::create([
            'mitra_id' => $mitra->id,
            'source_key' => (string) Str::uuid(),
            'status' => PumkPinjaman::STATUS_AKTIF,
            'is_active' => true,
            'pinjaman_pokok' => '1000.00',
            'pinjaman_bunga' => '100.00',
            'kolektibilitas' => 'bermasalah',
        ]);
        app(PumkLoanSnapshotService::class)->saveImported($loan, [
            'sisa_pokok' => '1000.00',
            'sisa_bunga' => '100.00',
            'total_sisa' => '1100.00',
            'kolektibilitas' => 'bermasalah',
        ]);

        return $loan;
    }

    private function assertFirstTablePrintButtonFollowsHeading(string $content, string $title): void
    {
        $start = strpos($content, '<div class="outstanding-section-heading">');
        $this->assertNotFalse($start);

        $end = strpos($content, '</div>', $start);
        $this->assertNotFalse($end);

        $heading = substr($content, $start, $end - $start);
        $titlePosition = strpos($heading, $title);
        $buttonPosition = strpos($heading, 'outstanding-print-button');

        $this->assertNotFalse($titlePosition);
        $this->assertNotFalse($buttonPosition);
        $this->assertTrue($titlePosition < $buttonPosition);
    }

    private function briSnapshot(
        string $mitraName,
        string $unit,
        string $sector,
        string $quality,
        int $realization,
        int $outstanding,
        int $month,
        int $year,
        ?PumkBriMitra $mitra = null,
        ?string $regency = null,
        ?string $kodeUnit = null,
        int $rescheduleCount = 0,
        ?string $tanggalLunas = null,
    ): PumkBriMitra {
        $mitra ??= PumkBriMitra::create([
            'nama_mitra' => $mitraName,
            'source_key' => hash('sha256', $mitraName),
        ]);
        $facility = PumkBriFasilitas::create([
            'mitra_id' => $mitra->id,
            'reference_key' => (string) Str::uuid(),
        ]);
        $qualityCode = match ($quality) {
            'Lancar' => 'L',
            'Kurang Lancar' => 'KL',
            'Diragukan' => 'D',
            'Macet' => 'M',
        };
        PumkBriSnapshotBulanan::create([
            'mitra_id' => $mitra->id,
            'fasilitas_id' => $facility->id,
            'bulan' => $month,
            'tahun' => $year,
            'saldo_piutang' => $outstanding,
            'kolektibilitas_kode' => $qualityCode,
            'kolektibilitas_label' => $quality,
            'source_sheet' => 'test',
            'source_row' => 2,
            'nama_mitra_binaan' => $mitraName,
            'kode_unit' => $kodeUnit,
            'bri_unit' => $unit,
            'provinsi' => 'Jawa Timur',
            'kabupaten_kota' => $regency ?? ($unit === 'BRI Unit Ngawi' ? 'Ngawi' : 'Kota Madiun'),
            'sektor_ekonomi_bumn' => $sector,
            'jumlah_realisasi' => $realization,
            'outstanding' => $outstanding,
            'kolektibilitas_bumn' => $quality,
            'tanggal_lunas' => $tanggalLunas,
            'jumlah_reschedule' => $rescheduleCount,
        ]);

        return $mitra;
    }
}
