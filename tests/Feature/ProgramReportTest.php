<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramKerjaRka;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ProgramReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_filters_and_summarizes_recorded_actual_assistance(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $program = $this->program($admin, $pillar, [
            'tanggal_program' => '2026-12-10',
            'jenis_bantuan' => ['uang_tunai', 'barang', 'jasa'],
            'realisasi_bantuan_uang_tunai' => 1250.75,
        ]);
        $program->actualAssistanceItems()->createMany([
            ['tipe' => 'barang', 'nama_item' => 'Paket alat sekolah', 'jumlah' => '10 paket', 'nominal' => 750.50],
            ['tipe' => 'jasa', 'nama_item' => 'Pelatihan literasi', 'jumlah' => '2 hari', 'nominal' => 500],
        ]);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Legacy',
            'tanggal_program' => '2026-12-11',
            'nominal_uang_tunai' => 3000,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'bulan' => 12,
                'pillar_id' => $pillar->id,
                'status' => 'pelaksanaan',
            ]))
            ->assertOk()
            ->assertSee('Report Program TJSL')
            ->assertDontSee('Paket alat sekolah')
            ->assertDontSee('Pelatihan literasi')
            ->assertSee('Program Legacy')
            ->assertSee('Realisasi (Dana TJSL)')
            ->assertSee('Realisasi (Valuasi)')
            ->assertSee('Rp 1.251')
            ->assertSee('Pagu RKA TPB')
            ->assertSee('Total Realisasi Program')
            ->assertSee('Pilar')
            ->assertSee('Program TJSL')
            ->assertSee('grid grid-cols-2 lg:grid-cols-4 gap-4', false)
            ->assertSee('grid grid-cols-1 md:grid-cols-3 gap-4', false)
            ->assertSee('whitespace-nowrap text-xl lg:text-2xl', false)
            ->assertSee('Grafik Ringkasan Dinamis')
            ->assertSee('data-report-chart-canvas', false)
            ->assertSee('data-report-chart-limit="8"', false)
            ->assertSee('data-report-chart-limit="all"', false)
            ->assertSee('data-report-chart-style="bar"', false)
            ->assertSee('data-report-chart-style="line"', false)
            ->assertSee('relative h-[380px] w-full', false)
            ->assertSee('Tren Realisasi per Bulan')
            ->assertDontSee('Komposisi Realisasi')
            ->assertDontSee('Capaian Program Prioritas')
            ->assertDontSee('Total Anggaran Rencana')
            ->assertSee('Cetak')
            ->assertDontSee('Realisasi Bantuan per Jenis')
            ->assertDontSee('Anggaran Rencana dan Realisasi')
            ->assertDontSee('program-assistance-chart')
            ->assertDontSee('program-budget-chart')
            ->assertDontSee('program-monthly-chart')
            ->assertDontSee('program-report-month-chart', false)
            ->assertSee('.program-report-tab-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}', false)
            ->assertDontSee('>Atur Pagu RKA TPB</a>')
            ->assertSee('@page{size:A4 landscape;margin:10mm}', false)
            ->assertSee('program-report-table-section', false);
    }

    public function test_report_exports_filtered_program_rows_to_excel_and_pdf(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $program = $this->program($admin, $pillar, [
            'nama_program' => 'Program Terhubung Ekspor',
            'jenis_cid' => 'CID',
            'is_program_prioritas' => true,
            'rencana_anggaran' => 10000,
            'realisasi_bantuan_uang_tunai' => 1200,
            'nilai_valuasi_program' => 500,
        ]);
        $programKerja = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Ekspor Sesuai Filter',
            'rka' => 10000,
            'jenis_program' => 'CID',
            'prioritas_bidang' => 'Pendidikan',
        ]);
        $program->update(['program_kerja_id' => $programKerja->id]);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 10000,
            'realisasi_anggaran' => 1700,
        ]);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Realisasi Status Lain',
            'status' => 'selesai',
            'is_program_prioritas' => true,
            'realisasi_bantuan_uang_tunai' => 9000,
            'nilai_valuasi_program' => 500,
            'program_kerja_id' => $programKerja->id,
        ]);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Realisasi Bulan Lain',
            'tanggal_program' => '2026-11-10',
            'is_program_prioritas' => true,
            'realisasi_bantuan_uang_tunai' => 8000,
            'nilai_valuasi_program' => 1000,
            'program_kerja_id' => $programKerja->id,
        ]);

        $excludedProgram = $this->program($admin, $pillar, [
            'nama_program' => 'Program Non-Prioritas Jangan Diekspor',
            'jenis_cid' => 'NON CID',
            'is_program_prioritas' => false,
        ]);
        $excludedProgramKerja = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Non-Prioritas Jangan Diekspor',
            'rka' => 5000,
            'jenis_program' => 'NON CID',
        ]);
        $excludedProgram->update(['program_kerja_id' => $excludedProgramKerja->id]);
        $excludedProgram->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 1000,
        ]);
        foreach ([
            [
                'tahun' => 2025,
                'pilar' => 'Sosial',
                'no_tpb' => 4,
                'nama_program_kerja' => 'Program Tahun Berbeda',
            ],
            [
                'tahun' => 2026,
                'pilar' => 'Ekonomi',
                'no_tpb' => 4,
                'nama_program_kerja' => 'Program Pilar Berbeda',
            ],
            [
                'tahun' => 2026,
                'pilar' => 'Sosial',
                'no_tpb' => 3,
                'nama_program_kerja' => 'Program TPB Berbeda',
            ],
        ] as $excludedRow) {
            ProgramKerjaRka::create($excludedRow + [
                'nama_tpb' => 'Nama TPB',
                'rka' => 2500,
                'jenis_program' => 'CID',
                'prioritas_bidang' => 'Prioritas',
            ]);
        }

        $filters = [
            'tahun' => 2026,
            'bulan' => 12,
            'pillar_id' => $pillar->id,
            'status' => 'pelaksanaan',
            'tpb_dashboard_id' => $tpb->id,
            'is_program_prioritas' => 1,
        ];
        $reportPage = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', $filters))
            ->assertOk()
            ->assertSee(route('admin.report-program.export.pdf', $filters))
            ->assertSee(route('admin.report-program.export.excel', $filters))
            ->assertSee('Unduh PDF')
            ->assertSee('Unduh Excel')
            ->assertSee('Program Ekspor Sesuai Filter [TPB 4]')
            ->assertSee('Grafik Ringkasan Dinamis');
        $reportMarkup = $reportPage->getContent();
        $this->assertLessThan(
            strpos($reportMarkup, '<table class="program-report-table'),
            strpos($reportMarkup, '>Grafik Ringkasan Dinamis</p>'),
        );

        $excelResponse = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program.export.excel', $filters))
            ->assertDownload('report-program-tjsl-2026.xlsx');
        $temporaryFile = tempnam(sys_get_temp_dir(), 'report-program-export-');

        try {
            file_put_contents($temporaryFile, $excelResponse->streamedContent());
            $sheet = IOFactory::load($temporaryFile)->getActiveSheet();

            $this->assertSame('Report Program TJSL', $sheet->getCell('A1')->getValue());
            $this->assertStringContainsString('Periode Desember 2026', $sheet->getCell('A2')->getValue());
            $this->assertSame('Nama Program Kerja', $sheet->getCell('B4')->getValue());
            $this->assertSame('Program Ekspor Sesuai Filter', $sheet->getCell('B5')->getValue());
            $this->assertSame('CID', $sheet->getCell('C5')->getValue());
            $this->assertSame('Sosial', $sheet->getCell('D5')->getValue());
            $this->assertSame('TPB 4', $sheet->getCell('E5')->getValue());
            $this->assertSame(10000.0, $sheet->getCell('F5')->getValue());
            $this->assertSame(1200.0, $sheet->getCell('G5')->getValue());
            $this->assertSame(500.0, $sheet->getCell('H5')->getValue());
            $this->assertSame(1700.0, $sheet->getCell('I5')->getValue());
            $this->assertSame(0.17, $sheet->getCell('J5')->getValue());
            $this->assertSame('TOTAL (1 program kerja)', $sheet->getCell('A6')->getValue());
            $this->assertSame('#,##0', $sheet->getStyle('F5')->getNumberFormat()->getFormatCode());
            $this->assertSame('0.0%', $sheet->getStyle('J5')->getNumberFormat()->getFormatCode());
            $this->assertTrue($sheet->getStyle('A4')->getFont()->getBold());
            $this->assertTrue($sheet->getStyle('A6')->getFont()->getBold());
        } finally {
            unlink($temporaryFile);
        }

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program.export.pdf', $filters))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="report-program-tjsl-2026.pdf"')
            ->assertSee('%PDF-', false);
    }

    public function test_all_report_exports_include_all_twelve_tabs_and_keep_active_filters(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $filters = [
            'tahun' => 2026,
            'bulan' => 4,
            'pillar_id' => $pillar->id,
            'status' => 'pelaksanaan',
            'tpb_dashboard_id' => $tpb->id,
            'is_program_prioritas' => 1,
        ];

        $page = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', $filters))
            ->assertOk();
        $page->assertSee(route('admin.report-program.export.type', ['type' => 'strategy-csv', 'format' => 'pdf'] + $filters))
            ->assertSee(route('admin.report-program.export.type', ['type' => 'strategy-umk', 'format' => 'excel'] + $filters))
            ->assertSee(route('admin.report-program.export.type', ['type' => 'all', 'format' => 'pdf'] + $filters));

        $allExcel = $this->get(route('admin.report-program.export.type', ['type' => 'all', 'format' => 'excel'] + $filters))
            ->assertDownload('report-program-semua-report-2026.xlsx');
        $temporaryFile = tempnam(sys_get_temp_dir(), 'report-program-all-');

        try {
            file_put_contents($temporaryFile, $allExcel->streamedContent());
            $workbook = IOFactory::load($temporaryFile);
            $this->assertSame(12, $workbook->getSheetCount());
            $this->assertSame('Report Program TJSL', $workbook->getSheet(0)->getTitle());
            $this->assertSame('Program Unggulan SROI', $workbook->getSheet(11)->getTitle());
        } finally {
            unlink($temporaryFile);
        }

        $this->get(route('admin.report-program.export.type', ['type' => 'all', 'format' => 'pdf'] + $filters))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);

        $singleExcel = $this->get(route('admin.report-program.export.type', ['type' => 'strategy-csv', 'format' => 'excel'] + $filters))
            ->assertDownload('report-program-strategy-csv-2026.xlsx');
        $temporaryFile = tempnam(sys_get_temp_dir(), 'report-program-tab-');

        try {
            file_put_contents($temporaryFile, $singleExcel->streamedContent());
            $workbook = IOFactory::load($temporaryFile);
            $this->assertSame(1, $workbook->getSheetCount());
            $this->assertSame('Program CSV 2026', $workbook->getActiveSheet()->getTitle());
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_main_program_report_table_has_the_compact_excel_column_order(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $program = $this->program($admin, $pillar, [
            'nama_program' => 'Underlying Program Record',
            'jenis_cid' => 'CID',
            'rencana_anggaran' => 10000,
            'realisasi_bantuan_uang_tunai' => 1200,
            'nilai_valuasi_program' => 500,
        ]);
        $programKerja = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja Tabel Ringkas',
            'rka' => 10000,
            'jenis_program' => 'CID',
        ]);
        $program->update(['program_kerja_id' => $programKerja->id]);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 10000,
            'realisasi_anggaran' => 1700,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("printReport('panel-program')", false)
            ->assertSee('Cetak Report Ini');

        $this->assertSame(1, preg_match(
            '/<section id="panel-program"[^>]*>(.*?)<section id="panel-tpb"/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
        $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
        preg_match_all('/<th\b[^>]*>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
        $headers = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
            $headingMatches[1],
        );

        $this->assertSame([
            'No',
            'Nama Program Kerja',
            'CID / NON CID',
            'Pilar',
            'TPB',
            'RKA (Rp)',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
            'Total Realisasi (Rp)',
            '% Realisasi',
        ], $headers);
        $this->assertStringContainsString('Program Kerja Tabel Ringkas', $tableMatches[1]);
        $this->assertStringNotContainsString('Underlying Program Record', $tableMatches[1]);
        $this->assertStringContainsString('CID', $tableMatches[1]);
        $this->assertStringContainsString('class="program-report-cid-badge is-cid">CID</span>', $tableMatches[1]);
        $this->assertStringContainsString('TPB 4', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="5">TOTAL', $tableMatches[1]);
        $this->assertStringContainsString('17,0%', $tableMatches[1]);
        $this->assertStringContainsString('class="number font-semibold text-right tabular-nums"', $tableMatches[1]);
        $this->assertSame(1, preg_match('/<tfoot>(.*?)<\/tfoot>/s', $tableMatches[1], $footerMatches));
        $this->assertStringContainsString('TOTAL (1 program kerja)', $footerMatches[1]);
        $this->assertStringContainsString('Rp 1.700', $footerMatches[1]);
        $this->assertStringContainsString('17,0%', $footerMatches[1]);
        foreach (['Tanggal', 'Kategori Program', 'Status', 'Prioritas', '% Capaian', 'Bantuan Barang Keluar', 'Bantuan Jasa Keluar'] as $hiddenColumn) {
            $this->assertStringNotContainsString($hiddenColumn, $tableMatches[1]);
        }
    }

    public function test_main_program_report_returns_zero_percent_when_rka_is_zero(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $program = $this->program($admin, $pillar, [
            'nama_program' => 'Program Tanpa RKA',
            'rencana_anggaran' => 0,
            'realisasi_bantuan_uang_tunai' => 1200,
            'nilai_valuasi_program' => 500,
        ]);
        $programKerja = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 1,
            'nama_tpb' => 'Tanpa Kemiskinan',
            'nama_program_kerja' => 'Program Kerja Tanpa RKA',
            'rka' => 0,
            'jenis_program' => 'CID',
        ]);
        $program->update(['program_kerja_id' => $programKerja->id]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk();

        $this->assertSame(1, preg_match(
            '/<section id="panel-program"[^>]*>(.*?)<section id="panel-tpb"/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertStringContainsString('0,0%', $panelMatches[1]);
        $this->assertStringContainsString('>0,0%</td>', $panelMatches[1]);
    }

    public function test_tpb_report_table_has_the_requested_column_order_and_totals(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $program = $this->program($admin, $pillar, ['nama_program' => 'Program Rekap TPB']);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 1700,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("printReport('panel-tpb')", false)
            ->assertSee('Cetak Report Ini');

        $this->assertSame(1, preg_match(
            '/<section id="panel-tpb"[^>]*>(.*?)<section id="panel-year"/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
        $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
        preg_match_all('/<th\b([^>]*)>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
        $headers = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
            $headingMatches[2],
        );

        $this->assertSame([
            'No',
            'TPB',
            'Jumlah Program',
            'RKA (Rp)',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
            'Total Realisasi (Rp)',
            '% Serapan',
        ], $headers);
        $this->assertSame(6, preg_match_all('/<th class="text-right tabular-nums">/', $headMatches[1]));
        $this->assertStringContainsString('TPB 4 — Pendidikan Berkualitas', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="2">TOTAL', $tableMatches[1]);
        $this->assertStringContainsString('class="number text-right tabular-nums"', $tableMatches[1]);
    }

    public function test_year_report_table_has_rka_column_totals_and_print_action(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $program = $this->program($admin, $pillar, [
            'nama_program' => 'Program Rekap Tahun',
            'tanggal_program' => '2026-03-10',
            'rencana_anggaran' => 4500,
            'realisasi_bantuan_uang_tunai' => 1000,
            'nilai_valuasi_program' => 250,
        ]);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 4000,
            'realisasi_anggaran' => 1250,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("printReport('panel-year')", false)
            ->assertSee('Cetak Report Ini');

        $this->assertSame(1, preg_match(
            '/<section id="panel-year"[^>]*>(.*?)<section id="panel-month"/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
        $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
        preg_match_all('/<th\b([^>]*)>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
        $headers = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
            $headingMatches[2],
        );

        $this->assertSame([
            'No',
            'Tahun',
            'Jumlah Program',
            'RKA (Rp)',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
            'Total Realisasi (Rp)',
        ], $headers);
        $this->assertSame(5, preg_match_all('/<th class="text-right tabular-nums">/', $headMatches[1]));
        $this->assertStringContainsString('2026 · Tahun terpilih', $tableMatches[1]);
        $this->assertStringContainsString('Rp 4.000', $tableMatches[1]);
        $this->assertStringContainsString('Rp 1.000', $tableMatches[1]);
        $this->assertStringContainsString('Rp 250', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="2">TOTAL', $tableMatches[1]);
        $this->assertStringContainsString('class="number text-right tabular-nums"', $tableMatches[1]);
        $response->assertViewHas('yearReportTotals', fn (array $totals): bool => $totals['planned_budget'] === 4000.0
            && $totals['cash_total'] === 1000.0
            && $totals['valuation_total'] === 250.0
            && $totals['total_realization'] === 1250.0);
    }

    public function test_monthly_report_table_has_program_counts_totals_and_print_action(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Januari Pertama',
            'tanggal_program' => '2026-01-03',
            'realisasi_bantuan_uang_tunai' => 1000,
            'nilai_valuasi_program' => 500,
        ]);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Januari Kedua',
            'tanggal_program' => '2026-01-12',
            'realisasi_bantuan_uang_tunai' => 300,
            'nilai_valuasi_program' => 200,
        ]);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Desember',
            'tanggal_program' => '2026-12-10',
            'realisasi_bantuan_uang_tunai' => 400,
            'nilai_valuasi_program' => 100,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("printReport('panel-month')", false)
            ->assertSee('Cetak Report Ini');

        $this->assertSame(1, preg_match(
            '/<section id="panel-month"[^>]*>(.*?)<section id="panel-region"/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
        $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
        preg_match_all('/<th\b([^>]*)>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
        $headers = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
            $headingMatches[2],
        );

        $this->assertSame([
            'No',
            'Bulan',
            'Jumlah Program',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
            'Total Realisasi (Rp)',
        ], $headers);
        $this->assertSame(4, preg_match_all('/<th class="text-right tabular-nums">/', $headMatches[1]));
        $this->assertStringContainsString('<td>Januari</td>', $tableMatches[1]);
        $this->assertStringContainsString('<td class="number text-right tabular-nums">2</td>', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="2">TOTAL', $tableMatches[1]);
        $this->assertStringContainsString('class="number text-right tabular-nums"', $tableMatches[1]);
        $response->assertViewHas('monthlyReportRows', fn ($rows): bool => $rows->count() === 12
            && $rows->firstWhere('month', 1)['program_count'] === 2
            && $rows->firstWhere('month', 12)['program_count'] === 1);
    }

    public function test_region_report_table_has_requested_column_order_and_totals(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Wilayah Madiun',
            'lokasi_program' => 'Kota Madiun',
            'realisasi_bantuan_uang_tunai' => 1000,
            'nilai_valuasi_program' => 500,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("printReport('panel-region')", false)
            ->assertSee('Cetak Report Ini');

        $this->assertSame(1, preg_match(
            '/<section id="panel-region"[^>]*>(.*?)<section id="panel-strategy-csv"/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
        $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
        preg_match_all('/<th\b([^>]*)>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
        $headers = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
            $headingMatches[2],
        );

        $this->assertSame([
            'No',
            'Wilayah',
            'Jumlah Program',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
            'Total Realisasi (Rp)',
            '% Kontribusi',
        ], $headers);
        $this->assertSame(5, preg_match_all('/<th class="text-right tabular-nums">/', $headMatches[1]));
        $this->assertStringContainsString('Kota Madiun', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="2">TOTAL', $tableMatches[1]);
        $this->assertStringContainsString('class="number text-right tabular-nums"', $tableMatches[1]);
    }

    public function test_csv_report_table_has_cid_column_totals_and_print_action(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $program = $this->program($admin, $pillar, [
            'nama_program' => 'Program CSV Ringkas',
            'kategori_program' => 'CSV',
            'jenis_cid' => 'CID',
            'rencana_anggaran' => 7000,
            'realisasi_bantuan_uang_tunai' => 1000,
            'nilai_valuasi_program' => 500,
        ]);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 7000,
            'realisasi_anggaran' => 1500,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("printReport('panel-strategy-csv')", false)
            ->assertSee('Cetak Report Ini');

        $this->assertSame(1, preg_match(
            '/<section id="panel-strategy-csv"[^>]*>(.*?)<section id="panel-strategy-priority"/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
        $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
        preg_match_all('/<th\b([^>]*)>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
        $headers = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
            $headingMatches[2],
        );

        $this->assertSame([
            'No',
            'Nama Program',
            'CID / NON CID',
            'Pilar',
            'TPB',
            'RKA (Rp)',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
        ], $headers);
        $this->assertSame(3, preg_match_all('/<th class="text-right tabular-nums">/', $headMatches[1]));
        $this->assertStringContainsString('Program CSV Ringkas', $tableMatches[1]);
        $this->assertStringContainsString('CID', $tableMatches[1]);
        $this->assertStringContainsString('TPB 4', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="5">TOTAL', $tableMatches[1]);
        $this->assertStringNotContainsString('Total Realisasi', $tableMatches[1]);
        $this->assertStringNotContainsString('Status', $tableMatches[1]);
    }

    public function test_priority_report_table_has_requested_columns_totals_and_print_action(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $program = $this->program($admin, $pillar, [
            'nama_program' => 'Beasiswa Pendidikan Prioritas',
            'jenis_cid' => 'NON CID',
            'is_program_prioritas' => true,
            'rencana_anggaran' => 10000,
            'realisasi_bantuan_uang_tunai' => 1200,
            'nilai_valuasi_program' => 500,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("printReport('panel-strategy-priority')", false)
            ->assertSee('Cetak Report Ini');

        $this->assertSame(1, preg_match(
            '/<section id="panel-strategy-priority"[^>]*>(.*?)<section id="panel-strategy-pendidikan"/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
        $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
        preg_match_all('/<th\b[^>]*>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
        $headers = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
            $headingMatches[1],
        );

        $this->assertSame([
            'No',
            'Nama Program',
            'CID / NON CID',
            'Pilar',
            'Bidang Prioritas',
            'TPB',
            'RKA (Rp)',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
        ], $headers);
        $this->assertSame(3, preg_match_all('/<th class="text-right tabular-nums">/', $headMatches[1]));
        $this->assertStringContainsString('Beasiswa Pendidikan Prioritas', $tableMatches[1]);
        $this->assertStringContainsString('NON CID', $tableMatches[1]);
        $this->assertStringContainsString('Program Prioritas Bidang Pendidikan', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="6">TOTAL', $tableMatches[1]);
        $this->assertStringNotContainsString('Total Realisasi', $tableMatches[1]);
        $this->assertStringNotContainsString('Status', $tableMatches[1]);
        $this->assertTrue($program->exists);
    }

    public function test_priority_area_report_tables_share_compact_columns_and_totals(): void
    {
        $admin = $this->admin();
        $socialPillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $environmentPillar = Pillar::create(['name' => 'Lingkungan', 'slug' => 'lingkungan', 'color_hex' => '#16a34a']);
        $economicPillar = Pillar::create(['name' => 'Ekonomi', 'slug' => 'ekonomi', 'color_hex' => '#d97706']);

        $this->program($admin, $socialPillar, [
            'nama_program' => 'Beasiswa Pendidikan Prioritas',
            'jenis_cid' => 'CID',
            'is_program_prioritas' => true,
        ]);
        $this->program($admin, $environmentPillar, [
            'nama_program' => 'Program Lingkungan Prioritas',
            'jenis_cid' => 'NON CID',
            'is_program_prioritas' => true,
        ]);
        $this->program($admin, $economicPillar, [
            'nama_program' => 'Pengembangan UMKM Prioritas',
            'jenis_cid' => 'CID',
            'is_program_prioritas' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk();

        $expectedHeaders = [
            'No',
            'Nama Program',
            'CID / NON CID',
            'Pilar',
            'TPB',
            'RKA (Rp)',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
        ];
        $panels = [
            ['panel-strategy-pendidikan', 'panel-strategy-lingkungan', 'Beasiswa Pendidikan Prioritas', 'CID'],
            ['panel-strategy-lingkungan', 'panel-strategy-umk', 'Program Lingkungan Prioritas', 'NON CID'],
            ['panel-strategy-umk', 'panel-strategy-non-priority', 'Pengembangan UMKM Prioritas', 'CID'],
        ];

        foreach ($panels as [$panelId, $nextPanelId, $programName, $cidValue]) {
            $response->assertSee("printReport('{$panelId}')", false);
            $this->assertSame(1, preg_match(
                '/<section id="'.$panelId.'"[^>]*>(.*?)<section id="'.$nextPanelId.'"/s',
                $response->getContent(),
                $panelMatches,
            ));
            $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
            $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
            preg_match_all('/<th\b[^>]*>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
            $headers = array_map(
                static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
                $headingMatches[1],
            );

            $this->assertSame($expectedHeaders, $headers);
            $this->assertSame(3, preg_match_all('/<th class="text-right tabular-nums">/', $headMatches[1]));
            $this->assertStringContainsString($programName, $tableMatches[1]);
            $this->assertStringContainsString($cidValue, $tableMatches[1]);
            $this->assertStringContainsString('<td colspan="5">TOTAL', $tableMatches[1]);
            $this->assertStringNotContainsString('Total Realisasi', $tableMatches[1]);
            $this->assertStringNotContainsString('Status', $tableMatches[1]);
        }
    }

    public function test_legacy_cash_assistance_label_is_normalized_and_actual_decimal_is_saved(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $program = $this->program($admin, $pillar, ['status' => 'pelaksanaan']);
        DB::table('programs')->where('id', $program->id)->update([
            'jenis_bantuan' => json_encode(['Uang', 'barang']),
            'jenis_bantuan_verifikasi' => json_encode(['Uang']),
        ]);
        $program->refresh();
        $this->assertSame(['uang_tunai', 'barang'], $program->jenis_bantuan);
        $this->assertSame(['uang'], $program->jenis_bantuan_verifikasi);

        foreach ([
            ['document_type' => 'laporan_akhir', 'kategori_tahap' => 'laporan_akhir'],
            ['document_type' => 'pist', 'kategori_tahap' => 'laporan_akhir'],
            ['document_type' => 'dokumentasi_kegiatan', 'kategori_tahap' => 'dokumentasi'],
        ] as $document) {
            $program->documents()->create([
                ...$document,
                'nama_dokumen' => 'Dokumen',
                'nama_file_asli' => 'dokumen.pdf',
                'file_path' => 'programs/'.$program->id.'/dokumen.pdf',
                'uploaded_at' => now(),
            ]);
        }

        $this->actingAs($admin, 'admin')
            ->post(route('admin.programs.laporan-akhir.store', $program), [
                'nama_program_laporan' => $program->nama_program,
                'nilai_program_realisasi' => '2500',
                'realisasi_bantuan_uang_tunai' => '1234.56',
                'nilai_uang_barang_bekas' => '200.19',
                'realized_assistance_items' => [
                    'barang' => [
                        ['nama_item' => 'Buku', 'jumlah' => '5', 'nominal' => '300.25'],
                    ],
                    'jasa' => [],
                ],
                'no_dokumen_laporan' => 'LAP-001',
                'nama_dokumen_laporan' => 'Laporan akhir',
            ])
            ->assertRedirect();

        $program->refresh();
        $this->assertSame('1234.56', $program->realisasi_bantuan_uang_tunai);
        $this->assertSame('200.19', $program->nilai_uang_barang_bekas);
        $this->assertSame('300.25', $program->actualAssistanceItems()->firstOrFail()->nominal);
        $this->assertSame('1735.00', $program->nilai_program_realisasi);
        $this->assertSame('1735.00', $program->realisasi_anggaran);
    }

    public function test_tpb_and_priority_filters_report_rka_remaining_and_priority_completion(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $completed = $this->program($admin, $pillar, [
            'nama_program' => 'Program Prioritas Selesai',
            'status' => 'selesai',
            'is_program_prioritas' => true,
        ]);
        $ongoing = $this->program($admin, $pillar, [
            'nama_program' => 'Program Prioritas Berjalan',
            'status' => 'pelaksanaan',
            'is_program_prioritas' => true,
        ]);
        foreach ([[$completed, 3000, 2000], [$ongoing, 1000, 500]] as [$program, $planned, $realized]) {
            $program->tpbAllocations()->create([
                'tpb_dashboard_id' => $tpb->id,
                'tahun' => 2026,
                'rencana_anggaran' => $planned,
                'realisasi_anggaran' => $realized,
            ]);
        }
        TpbRkaBudget::create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 12,
            'pagu_anggaran' => 10000,
        ]);
        TpbRkaBudget::create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 11,
            'pagu_anggaran' => 5000,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'bulan' => 12,
                'tpb_dashboard_id' => $tpb->id,
                'is_program_prioritas' => 1,
            ]))
            ->assertOk()
            ->assertSee('Program Prioritas Selesai')
            ->assertSee('Program Prioritas Berjalan')
            ->assertViewHas('summary', fn (array $summary): bool => $summary['planned_budget'] === 4000.0
                && $summary['realized_budget'] === 2500.0
                && $summary['remaining_budget'] === 7500.0
                && $summary['priority_total'] === 2
                && $summary['priority_completed'] === 1
                && $summary['priority_percent'] === 50.0);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'tpb_dashboard_id' => $tpb->id,
                'is_program_prioritas' => 1,
            ]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['rka_budget'] === 15000.0
                && $summary['rka_realized'] === 2500.0
                && $summary['remaining_budget'] === 12500.0);
    }

    public function test_report_tpb_rka_prefers_annual_budget_and_falls_back_to_monthly_totals(): void
    {
        $admin = $this->admin();
        $annualTpb = TpbDashboard::create(['nomor_tpb' => 'TPB 2', 'nama_tpb' => 'Energi Bersih']);
        $monthlyFallbackTpb = TpbDashboard::create(['nomor_tpb' => 'TPB 10', 'nama_tpb' => 'Mengurangi Ketimpangan']);

        TpbRkaBudget::create([
            'tpb_dashboard_id' => $annualTpb->id,
            'tahun' => 2026,
            'bulan' => 0,
            'pagu_anggaran' => 120000,
        ]);
        foreach ([
            [$annualTpb, 3, 25000],
            [$annualTpb, 4, 30000],
            [$monthlyFallbackTpb, 3, 4000],
            [$monthlyFallbackTpb, 4, 5000],
        ] as [$tpb, $month, $amount]) {
            TpbRkaBudget::create([
                'tpb_dashboard_id' => $tpb->id,
                'tahun' => 2026,
                'bulan' => $month,
                'pagu_anggaran' => $amount,
            ]);
        }

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['rka_budget'] === 129000.0)
            ->assertViewHas('tpbReportRows', function ($rows) use ($annualTpb, $monthlyFallbackTpb): bool {
                $annualRow = $rows->first(fn (array $row): bool => $row['tpb']?->id === $annualTpb->id);
                $fallbackRow = $rows->first(fn (array $row): bool => $row['tpb']?->id === $monthlyFallbackTpb->id);

                return $annualRow !== null
                    && $annualRow['program_count'] === 0
                    && $annualRow['planned_budget'] === 120000.0
                    && $fallbackRow !== null
                    && $fallbackRow['program_count'] === 0
                    && $fallbackRow['planned_budget'] === 9000.0;
            });

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026, 'bulan' => 3]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['rka_budget'] === 29000.0)
            ->assertViewHas('tpbReportRows', function ($rows) use ($annualTpb, $monthlyFallbackTpb): bool {
                $annualRow = $rows->first(fn (array $row): bool => $row['tpb']?->id === $annualTpb->id);
                $fallbackRow = $rows->first(fn (array $row): bool => $row['tpb']?->id === $monthlyFallbackTpb->id);

                return $annualRow !== null
                    && $annualRow['planned_budget'] === 25000.0
                    && $fallbackRow !== null
                    && $fallbackRow['planned_budget'] === 4000.0;
            });
    }

    public function test_pillar_cards_open_filtered_pillar_details_with_summary_and_totals(): void
    {
        $admin = $this->admin();
        $socialPillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $economicPillar = Pillar::create(['name' => 'Ekonomi', 'slug' => 'ekonomi', 'color_hex' => '#16a34a']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $socialProgram = $this->program($admin, $socialPillar, [
            'nama_program' => 'Program Rincian Sosial',
            'rencana_anggaran' => 5000,
            'realisasi_bantuan_uang_tunai' => 1000,
            'nilai_valuasi_program' => 500,
            'is_program_prioritas' => true,
        ]);
        $socialProgram->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 1500,
        ]);
        $this->program($admin, $economicPillar, [
            'nama_program' => 'Program Rincian Ekonomi',
            'rencana_anggaran' => 9000,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('pilar_detail_id='.$socialPillar->id, false)
            ->assertSee('#pillar-detail', false)
            ->assertDontSee('?pillar_id=', false);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'pilar_detail_id' => $socialPillar->id,
            ]))
            ->assertOk()
            ->assertSee('Kembali ke Ringkasan')
            ->assertSee('Cetak Pilar')
            ->assertSee('Program Rincian Sosial')
            ->assertSee('TPB 4')
            ->assertSee(route('admin.programs.show', $socialProgram), false)
            ->assertViewHas('pillarDetailSummary', fn (array $summary): bool => $summary['program_count'] === 1
                && $summary['planned_budget'] === 5000.0
                && $summary['cash_total'] === 1000.0
                && $summary['valuation_total'] === 500.0
                && $summary['total_realization'] === 1500.0
                && $summary['absorption_percent'] === 30.0);
    }

    public function test_main_report_tabs_aggregate_programs_by_tpb_year_month_and_region(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $decemberProgram = $this->program($admin, $pillar, [
            'nama_program' => 'Program Desember',
            'tanggal_program' => '2026-12-04',
            'lokasi_program' => 'Kota Madiun',
            'rencana_anggaran' => 5000,
            'realisasi_bantuan_uang_tunai' => 1200,
            'nilai_valuasi_program' => 500,
        ]);
        $decemberProgram->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 1700,
        ]);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Maret',
            'tanggal_program' => '2026-03-10',
            'lokasi_program' => 'Kab. Madiun',
            'rencana_anggaran' => 1000,
            'realisasi_bantuan_uang_tunai' => 300,
            'nilai_valuasi_program' => 100,
        ]);
        $previousYearProgram = $this->program($admin, $pillar, [
            'nama_program' => 'Program Tahun Sebelumnya',
            'tanggal_program' => '2025-12-10',
            'lokasi_program' => 'Kota Madiun',
            'rencana_anggaran' => 3000,
            'realisasi_bantuan_uang_tunai' => 400,
            'nilai_valuasi_program' => 100,
        ]);
        $previousYearProgram->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2025,
            'rencana_anggaran' => 3000,
            'realisasi_anggaran' => 500,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertDontSeeText('Kelompok 1 — Rekapitulasi Utama & Dimensi')
            ->assertDontSeeText('Kelompok 2 — Strategis, CSV & Prioritas')
            ->assertDontSeeText('Kelompok 3 — Dampak & Program Unggulan')
            ->assertSee('Report Per TPB')
            ->assertSee('Report Per Tahun')
            ->assertSee('Report Per Bulan')
            ->assertSee('Report Per Wilayah')
            ->assertSee('Program CSV 2026')
            ->assertSee('Program Prioritas 2026')
            ->assertSee('Prioritas Pendidikan')
            ->assertSee('Prioritas Lingkungan')
            ->assertSee('Prioritas Pengembangan UMK')
            ->assertSee('Program Non-Prioritas')
            ->assertSee('Program Unggulan 2026 (SROI)')
            ->assertSee('class="program-report-tab-groups grid grid-cols-1 lg:grid-cols-3 gap-4"', false)
            ->assertSee('aria-label="Rekap Utama dan Dimensi"', false)
            ->assertSee('aria-label="CSV dan Program Prioritas"', false)
            ->assertSee('aria-label="Dampak dan Program Unggulan"', false)
            ->assertSee('text-[#1E3A8A]', false)
            ->assertSee('text-[#14B8A6]', false)
            ->assertSee('data-report-tab="sroi"', false)
            ->assertSee('data-report-panel="strategy-csv"', false)
            ->assertDontSee('data-category-tab=', false)
            ->assertDontSee('data-strategy-tab=', false)
            ->assertSee('Cetak Total (Semua Report)')
            ->assertSee('Cetak Report Ini')
            ->assertSee('TJSL INKA')
            ->assertSee('<h1>TJSL INKA</h1>', false)
            ->assertDontSee('images/logo/danantara.png')
            ->assertDontSee('images/logo/inka.png')
            ->assertSee('.program-report-print-header h1{color:#000000;', false)
            ->assertSee('Filter:')
            ->assertSee('Tanggal cetak:')
            ->assertSee('Pengesahan Laporan')
            ->assertSee('@page{size:A4 landscape;margin:10mm}', false)
            ->assertSee('page-break-before:always', false)
            ->assertSee('.program-report.print-total .program-report-tab-panel[hidden]{display:block!important}', false)
            ->assertDontSee('.program-report-month-chart', false)
            ->assertSee("printAllReports()", false)
            ->assertSee("printReport('panel-program')", false)
            ->assertSee("printReport('panel-tpb')", false)
            ->assertSee("printReport('panel-year')", false)
            ->assertSee("printReport('panel-month')", false)
            ->assertSee("printReport('panel-region')", false)
            ->assertSee('TOTAL (0 program kerja)')
            ->assertViewHas('tpbReportRows', fn ($rows): bool => $rows->count() === 2
                && $rows->first(fn (array $row): bool => $row['tpb']?->id === $tpb->id)['cash_total'] === 1200.0)
            ->assertViewHas('tpbReportTotals', fn (array $totals): bool => $totals['planned_budget'] === 0.0
                && $totals['cash_total'] === 1500.0
                && $totals['valuation_total'] === 600.0
                && $totals['total_realization'] === 2100.0)
            ->assertViewHas('yearReportRows', fn ($rows): bool => $rows->count() === 2
                && $rows->firstWhere('year', 2025)['planned_budget'] === 3000.0
                && $rows->firstWhere('year', 2025)['total_realization'] === 500.0
                && $rows->firstWhere('year', 2026)['planned_budget'] === 6000.0
                && $rows->firstWhere('year', 2026)['total_realization'] === 2100.0)
            ->assertViewHas('yearReportTotals', fn (array $totals): bool => $totals['planned_budget'] === 9000.0)
            ->assertViewHas('monthlyReportRows', fn ($rows): bool => $rows->count() === 12
                && $rows->firstWhere('month', 3)['total_realization'] === 400.0
                && $rows->firstWhere('month', 12)['total_realization'] === 1700.0)
            ->assertViewHas('regionReportRows', fn ($rows): bool => $rows->count() === 2
                && $rows->firstWhere('name', 'Kota Madiun')['contribution_percent'] === 81.0);
    }

    public function test_non_priority_report_table_lists_programs_with_requested_columns_and_totals(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $program = $this->program($admin, $pillar, [
            'nama_program' => 'Program Non-Prioritas Rinci',
            'jenis_cid' => 'NON CID',
            'is_program_prioritas' => false,
            'rencana_anggaran' => 10000,
            'realisasi_bantuan_uang_tunai' => 1200,
            'nilai_valuasi_program' => 500,
        ]);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 10000,
            'realisasi_anggaran' => 1700,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("printReport('panel-strategy-non-priority')", false)
            ->assertSee('Cetak Report Ini')
            ->assertViewHas('nonPriorityRows', fn ($rows): bool => $rows->count() === 1
                && $rows->first()['program']->id === $program->id);

        $this->assertSame(1, preg_match(
            '/<section id="panel-strategy-non-priority"[^>]*>(.*?)<section id="panel-sroi"/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
        $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
        preg_match_all('/<th\b[^>]*>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
        $headers = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
            $headingMatches[1],
        );

        $this->assertSame([
            'No',
            'Nama Program',
            'CID / NON CID',
            'Pilar',
            'TPB',
            'RKA (Rp)',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
        ], $headers);
        $this->assertSame(3, preg_match_all('/<th class="text-right tabular-nums">/', $headMatches[1]));
        $this->assertStringContainsString('Program Non-Prioritas Rinci', $tableMatches[1]);
        $this->assertStringContainsString('NON CID', $tableMatches[1]);
        $this->assertStringContainsString('TPB 4', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="5">TOTAL', $tableMatches[1]);
    }

    public function test_sroi_report_table_combines_status_and_ratio_and_totals_realization(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $program = $this->program($admin, $pillar, [
            'nama_program' => 'Program Unggulan Tanpa Kolom SROI',
            'is_program_prioritas' => true,
            'tujuan_program' => 'Dampak sosial berkelanjutan',
            'realisasi_bantuan_uang_tunai' => 1200,
            'nilai_valuasi_program' => 500,
        ]);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 10000,
            'realisasi_anggaran' => 1700,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee("printReport('panel-sroi')", false)
            ->assertSee('Cetak Report Ini')
            ->assertSee('Program Unggulan Tanpa Kolom SROI')
            ->assertSee('Kandidat prioritas · status SROI belum tersedia')
            ->assertViewHas('sroiReportRows', fn ($rows): bool => $rows->count() === 1
                && $rows->first()['program']->id === $program->id
                && $rows->first()['sroi_ratio'] === null)
            ->assertViewHas('hasSroiFlagColumn', false);

        $this->assertSame(1, preg_match(
            '/<section id="panel-sroi"[^>]*>(.*?)<\/section>/s',
            $response->getContent(),
            $panelMatches,
        ));
        $this->assertSame(1, preg_match('/<table\b[^>]*>(.*?)<\/table>/s', $panelMatches[1], $tableMatches));
        $this->assertSame(1, preg_match('/<thead>(.*?)<\/thead>/s', $tableMatches[1], $headMatches));
        preg_match_all('/<th\b[^>]*>(.*?)<\/th>/s', $headMatches[1], $headingMatches);
        $headers = array_map(
            static fn (string $heading): string => trim(html_entity_decode(strip_tags($heading), ENT_QUOTES | ENT_HTML5)),
            $headingMatches[1],
        );

        $this->assertSame([
            'No',
            'Nama Program',
            'Pilar',
            'TPB',
            'Total Realisasi (Rp)',
            'Status / Rasio SROI',
            'Catatan Dampak',
        ], $headers);
        $this->assertSame(1, preg_match_all('/<th class="text-right tabular-nums">/', $headMatches[1]));
        $this->assertStringContainsString('TPB 4', $tableMatches[1]);
        $this->assertStringContainsString('Dampak sosial berkelanjutan', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="4">TOTAL', $tableMatches[1]);
        $this->assertStringNotContainsString('Total Investasi', $tableMatches[1]);
        $this->assertStringNotContainsString('<th>Rasio SROI</th>', $tableMatches[1]);
    }

    public function test_strategy_and_sroi_reports_use_available_fields_and_active_period_filters(): void
    {
        $admin = $this->admin();
        $socialPillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $economicPillar = Pillar::create(['name' => 'Ekonomi', 'slug' => 'ekonomi', 'color_hex' => '#16a34a']);
        $environmentPillar = Pillar::create(['name' => 'Lingkungan', 'slug' => 'lingkungan', 'color_hex' => '#10b981']);
        $educationTpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);

        $csvProgram = $this->program($admin, $socialPillar, [
            'nama_program' => 'Program CSV Maret',
            'kategori_program' => 'CSV',
            'tanggal_program' => '2026-03-05',
            'is_program_prioritas' => false,
        ]);
        $educationProgram = $this->program($admin, $socialPillar, [
            'nama_program' => 'Beasiswa Pendidikan Maret',
            'tanggal_program' => '2026-03-06',
            'is_program_prioritas' => true,
        ]);
        $educationProgram->tpbAllocations()->create([
            'tpb_dashboard_id' => $educationTpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 1000,
            'realisasi_anggaran' => 500,
        ]);
        $this->program($admin, $environmentPillar, [
            'nama_program' => 'Program Penghijauan Maret',
            'tanggal_program' => '2026-03-07',
            'is_program_prioritas' => true,
        ]);
        $this->program($admin, $economicPillar, [
            'nama_program' => 'Pengembangan UMKM Maret',
            'tanggal_program' => '2026-03-08',
            'is_program_prioritas' => true,
        ]);
        $this->program($admin, $socialPillar, [
            'nama_program' => 'Program Tahun Lalu',
            'tanggal_program' => '2025-03-05',
            'kategori_program' => 'CSV',
            'is_program_prioritas' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026, 'bulan' => 3]))
            ->assertOk()
            ->assertDontSeeText('Kelompok 1 — Rekapitulasi Utama & Dimensi')
            ->assertDontSeeText('Kelompok 2 — Strategis, CSV & Prioritas')
            ->assertDontSeeText('Kelompok 3 — Dampak & Program Unggulan')
            ->assertSee('Prioritas Pendidikan')
            ->assertSee('Prioritas Lingkungan')
            ->assertSee('Prioritas Pengembangan UMK')
            ->assertSee('Program CSV (Creating Shared Value) 2026')
            ->assertSee('Report Program Prioritas 2026')
            ->assertSee('Program Prioritas Bidang Pendidikan')
            ->assertSee('Program Prioritas Bidang Lingkungan')
            ->assertSee('Program Prioritas Bidang Pengembangan UMK')
            ->assertSee('Report Program Non-Prioritas')
            ->assertSee('Program Unggulan 2026')
            ->assertSee("printReport('panel-strategy-csv')", false)
            ->assertSee("printReport('panel-strategy-priority')", false)
            ->assertSee("printReport('panel-strategy-pendidikan')", false)
            ->assertSee("printReport('panel-strategy-lingkungan')", false)
            ->assertSee("printReport('panel-strategy-umk')", false)
            ->assertSee("printReport('panel-strategy-non-priority')", false)
            ->assertSee("printReport('panel-sroi')", false)
            ->assertViewHas('csvReportRows', fn ($rows): bool => $rows->count() === 1
                && $rows->first()['program']->id === $csvProgram->id)
            ->assertViewHas('priorityReportRows', fn ($rows): bool => $rows->count() === 3)
            ->assertViewHas('priorityAreaReports', fn (array $reports): bool => $reports['pendidikan']['rows']->count() === 1
                && $reports['lingkungan']['rows']->count() === 1
                && $reports['umk']['rows']->count() === 1)
            ->assertViewHas('nonPrioritySummary', fn (array $summary): bool => $summary['program_count'] === 1)
            ->assertViewHas('sroiReportRows', fn ($rows): bool => $rows->count() === 3
                && $rows->every(fn (array $row): bool => $row['sroi_ratio'] === null
                    && $row['sroi_status_label'] === 'Kandidat prioritas · status SROI belum tersedia'))
            ->assertViewHas('hasSroiFlagColumn', false);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    private function program(User $admin, Pillar $pillar, array $overrides = []): Program
    {
        return Program::create([
            'slug' => 'report-program-'.uniqid(),
            'pillar_id' => $pillar->id,
            'nama_program' => 'Program Report TJSL',
            'deskripsi_program' => 'Deskripsi',
            'sasaran_program' => 'Sasaran',
            'lokasi_program' => 'Madiun',
            'mitra_program' => 'Mitra',
            'tanggal_program' => '2026-12-01',
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 2500,
            'tujuan_program' => 'Tujuan',
            'status' => 'pelaksanaan',
            'created_by' => $admin->id,
            ...$overrides,
        ]);
    }
}
