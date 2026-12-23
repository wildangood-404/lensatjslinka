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

    public function test_report_without_filters_shows_default_data_without_filter_form(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Default Laporan',
            'tanggal_program' => '2026-12-10',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program'))
            ->assertOk()
            ->assertSee('Report Program TJSL')
            ->assertSee('Cetak Total (Semua Report)')
            ->assertSee('Unduh Report')
            ->assertSee('Unduh PDF')
            ->assertSee('Unduh Excel')
            ->assertSee(route('admin.report-program.export.type', ['type' => 'all', 'format' => 'pdf', 'tahun' => 2026]), false)
            ->assertSee(route('admin.report-program.export.type', ['type' => 'all', 'format' => 'excel', 'tahun' => 2026]), false)
            ->assertSee('Periode laporan:')
            ->assertSee('Program Default Laporan')
            ->assertSee('Pilar')
            ->assertDontSee('class="program-report-filter"', false)
            ->assertDontSee('id="report-year"', false)
            ->assertDontSee('name="bulan"', false)
            ->assertDontSee('name="pillar_id"', false)
            ->assertDontSee('name="status"', false)
            ->assertDontSee('name="tpb_dashboard_id"', false)
            ->assertDontSee('name="is_program_prioritas"', false)
            ->assertDontSee('>Atur ulang</a>', false)
            ->assertDontSee('>Tampilkan</button>', false);
    }

    public function test_program_and_program_kerja_counts_are_labeled_as_distinct_sources(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $programKerja = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja Bersama',
            'rka' => 5000,
            'jenis_program' => 'CID',
        ]);
        foreach (['Program TJSL Pertama', 'Program TJSL Kedua'] as $name) {
            $this->program($admin, $pillar, [
                'nama_program' => $name,
                'program_kerja_id' => $programKerja->id,
            ]);
        }
        $this->program($admin, $pillar, ['nama_program' => 'Program TJSL Tanpa RKA']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertDontSee('Total Program Kerja RKA')
            ->assertSee('program-report-financial-summary', false)
            ->assertSee('>RKA</span>', false)
            ->assertSee('Periode Januari-Desember 2026')
            ->assertSee('program-report-footer-row', false)
            ->assertSee('flex-col space-y-1', false)
            ->assertSee('1 program', false)
            ->assertSee('Report Detail Program')
            ->assertSee('id="tab-detail-program"', false)
            ->assertSee('id="panel-detail-program"', false)
            ->assertSee('SUBTOTAL', false)
            ->assertSee('GRAND TOTAL', false)
            ->assertSee('Total Realisasi Program')
            ->assertSee('Satu baris per Program Kerja RKA tahun 2026')
            ->assertSee('Jumlah Program Kerja RKA')
            ->assertSee('TOTAL (1 program kerja RKA)')
            ->assertViewHas('summary', fn (array $summary): bool => $summary['program_count'] === 3)
            ->assertViewHas('pillarSummaries', fn ($summaries): bool => $summaries->sum('total') === 3)
            ->assertViewHas('programKerjaReportSummary', fn (array $summary): bool => $summary['program_count'] === 1);
    }

    public function test_chart_summary_shows_realization_breakdown_and_execution_counts(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        foreach ([
            ['name' => 'Program Realisasi Dana', 'status' => 'selesai', 'cash' => 2000],
            ['name' => 'Program Realisasi Valuasi', 'status' => 'pelaksanaan', 'cash' => 4000, 'valuation' => 1000],
            ['name' => 'Program Tanpa Realisasi', 'status' => 'selesai'],
        ] as $data) {
            $programKerja = ProgramKerjaRka::create([
                'tahun' => 2026,
                'pilar' => 'Sosial',
                'no_tpb' => 4,
                'nama_tpb' => 'Pendidikan Berkualitas',
                'nama_program_kerja' => $data['name'],
                'rka' => 5000,
                'jenis_program' => 'CID',
            ]);
            $program = $this->program($admin, $pillar, [
                'nama_program' => $data['name'],
                'status' => $data['status'],
                'realisasi_bantuan_uang_tunai' => $data['cash'] ?? 0,
                'nilai_valuasi_program' => $data['valuation'] ?? 0,
            ]);
            $program->update(['program_kerja_id' => $programKerja->id]);
        }

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('data-report-chart-summary', false)
            ->assertSee('data-report-summary-total', false)
            ->assertSee('data-report-summary-cash', false)
            ->assertSee('data-report-summary-valuation', false)
            ->assertSee('data-report-summary-performed', false)
            ->assertSee('data-report-summary-not-performed', false)
            ->assertSee('data-report-summary-trigger="cash"', false)
            ->assertSee('data-report-summary-trigger="valuation"', false)
            ->assertSee('data-report-summary-trigger="performed"', false)
            ->assertSee('data-report-summary-trigger="not-performed"', false)
            ->assertSee('data-report-summary-dialog', false)
            ->assertSee('data-report-summary-dialog-rows', false)
            ->assertSee('data-report-program-name=', false)
            ->assertSee('data-report-program-cash="2000"', false)
            ->assertSee('data-report-program-valuation="0"', false)
            ->assertSee('data-report-program-row-number', false)
            ->assertSee('Total Realisasi')
            ->assertSee('Realisasi Dana (TJSL)')
            ->assertSee('Realisasi (Valuasi)')
            ->assertSee('Program terlaksana')
            ->assertSee('program terlaksana dari')
            ->assertSee('text-slate-900', false)
            ->assertSee('Program belum terlaksana')
            ->assertSee('Rp 6.000')
            ->assertSee('Rp 7.000')
            ->assertSee('Rp 1.000')
            ->assertSee('data-report-summary-performed>2</span>', false)
            ->assertSee('data-report-summary-not-performed>1</span>', false);

        $response->assertViewHas('programKerjaReportSummary', fn (array $summary): bool => $summary['program_count'] === 3
            && $summary['performed_program_count'] === 2
            && $summary['not_performed_program_count'] === 1
            && $summary['cash_total'] === 6000.0
            && $summary['valuation_total'] === 1000.0
            && $summary['actual_realization_total'] === 7000.0);
    }

    public function test_program_report_renders_realization_filter_controls_with_reset(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program'))
            ->assertOk()
            ->assertSee('Filter Realisasi Dana (TJSL)')
            ->assertSee('Terealisasi')
            ->assertSee('Belum terealisasi')
            ->assertSee('Filter Realisasi (Valuasi)')
            ->assertSee('Valuasi')
            ->assertSee('Belum tervaluasi')
            ->assertSee('data-report-filter-realization-cash', false)
            ->assertSee('data-report-filter-realization-valuation', false)
            ->assertSee('data-report-realization-filters', false)
            ->assertSee('value="semua"', false)
            ->assertSee('value="terealisasi"', false)
            ->assertSee('value="belum_terealisasi"', false)
            ->assertSee('value="valuasi"', false)
            ->assertSee('value="belum_tervaluasi"', false)
            ->assertSee('data-report-program-body', false)
            ->assertSee('data-report-program-empty', false)
            ->assertSee('data-report-program-total-row', false)
            ->assertSee('data-report-filter-total="planned"', false)
            ->assertSee('data-report-filter-total="cash"', false)
            ->assertSee('data-report-filter-total="valuation"', false)
            ->assertSee('data-report-filter-total="realized"', false)
            ->assertSee('data-report-filter-total="absorption"', false)
            ->assertSee('type="reset"', false)
            ->assertSee('>Atur ulang</button>', false);

        $response->assertDontSee('name="filter-realisasi-dana"', false)
            ->assertDontSee('name="filter-realisasi-valuasi"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'data-report-realization-filters'));
        $this->assertSame(12, substr_count($response->getContent(), 'data-report-filter-table'));

        foreach ([
            'strategy-csv',
            'strategy-priority',
            'strategy-pendidikan',
            'strategy-lingkungan',
            'strategy-umk',
            'strategy-non-priority',
            'sroi',
        ] as $reportType) {
            $this->assertSame(
                1,
                preg_match(
                    '/<section id="panel-'.preg_quote($reportType, '/').'".*?<table\b[^>]*data-report-filter-table[^>]*>.*?data-report-filter-empty/s',
                    $response->getContent(),
                ),
                "The {$reportType} report should retain an empty state for filtered results.",
            );
        }
    }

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
            ->assertSee('>RKA</span>', false)
            ->assertSee('Total Realisasi Program')
            ->assertSee('Pilar')
            ->assertSee('Program TJSL')
            ->assertSee('grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 lg:grid-cols-4', false)
            ->assertSee('grid grid-cols-1 divide-y divide-slate-200 md:grid-cols-2 md:divide-x md:divide-y-0', false)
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
            $this->assertSame('Tanggal Program', $sheet->getCell('B4')->getValue());
            $this->assertSame('Nama Program Kerja', $sheet->getCell('C4')->getValue());
            $this->assertSame('01/12/2026', $sheet->getCell('B5')->getValue());
            $this->assertSame('Program Ekspor Sesuai Filter', $sheet->getCell('C5')->getValue());
            $this->assertSame('CID', $sheet->getCell('D5')->getValue());
            $this->assertSame('Sosial', $sheet->getCell('E5')->getValue());
            $this->assertSame('TPB 4', $sheet->getCell('F5')->getValue());
            $this->assertSame(10000.0, $sheet->getCell('G5')->getValue());
            $this->assertSame(1200.0, $sheet->getCell('H5')->getValue());
            $this->assertSame(500.0, $sheet->getCell('I5')->getValue());
            $this->assertSame(1700.0, $sheet->getCell('J5')->getValue());
            $this->assertSame(0.17, $sheet->getCell('K5')->getValue());
            $this->assertSame('TOTAL (1 program kerja)', $sheet->getCell('A6')->getValue());
            $this->assertSame('#,##0', $sheet->getStyle('G5')->getNumberFormat()->getFormatCode());
            $this->assertSame('0.0%', $sheet->getStyle('K5')->getNumberFormat()->getFormatCode());
            $this->assertTrue($sheet->getStyle('A4')->getFont()->getBold());
            $this->assertTrue($sheet->getStyle('A6')->getFont()->getBold());
        } finally {
            unlink($temporaryFile);
        }

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program.export.type', ['type' => 'program', 'format' => 'print'] + $filters))
            ->assertOk()
            ->assertSee('<th>Tanggal Program</th>', false)
            ->assertSee('01/12/2026');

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
            $this->assertSame(13, $workbook->getSheetCount());
            $this->assertSame('Report Program TJSL', $workbook->getSheet(0)->getTitle());
            $this->assertSame('Program Unggulan SROI', $workbook->getSheet(12)->getTitle());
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

    public function test_detail_program_preview_and_downloads_preserve_group_subtotals_and_grand_total(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $programKerja = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja Berkelompok',
            'rka' => 10000,
            'jenis_program' => 'CID',
        ]);
        foreach (['Program Detail A', 'Program Detail B'] as $name) {
            $program = $this->program($admin, $pillar, ['nama_program' => $name]);
            $program->update(['program_kerja_id' => $programKerja->id]);
        }

        $filters = ['tahun' => 2026];
        $reportPage = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', $filters))
            ->assertOk()
            ->assertSee('Cetak Report')
            ->assertSee(route('admin.report-program.export.type', ['type' => 'detail-program', 'format' => 'print'] + $filters), false)
            ->assertSee('target="_blank" rel="noopener"', false)
            ->assertSee(route('admin.report-program.export.type', ['type' => 'detail-program', 'format' => 'pdf'] + $filters), false)
            ->assertSee(route('admin.report-program.export.type', ['type' => 'detail-program', 'format' => 'excel'] + $filters), false);
        $this->assertSame(1, preg_match(
            '/<td rowspan="2" class="text-left align-top">Program Kerja Berkelompok<\/td>/',
            $reportPage->getContent(),
        ));

        $preview = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program.export.type', ['type' => 'detail-program', 'format' => 'print'] + $filters))
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=UTF-8')
            ->assertSee('Report Detail Program')
            ->assertSee('SUBTOTAL — Program Kerja Berkelompok')
            ->assertSee('<td colspan="6">SUBTOTAL — Program Kerja Berkelompok</td>', false)
            ->assertSee('GRAND TOTAL');
        $this->assertSame(1, preg_match(
            '/<td\s+rowspan="2"[^>]*>\s*Program Kerja Berkelompok\s*<\/td>/s',
            $preview->getContent(),
        ));
        $this->assertStringContainsString('align-top', $preview->getContent());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program.export.type', ['type' => 'detail-program', 'format' => 'pdf'] + $filters))
            ->assertDownload('report-program-detail-program-2026.pdf')
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);

        $excel = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program.export.type', ['type' => 'detail-program', 'format' => 'excel'] + $filters))
            ->assertDownload('report-program-detail-program-2026.xlsx');
        $temporaryFile = tempnam(sys_get_temp_dir(), 'report-detail-program-');

        try {
            file_put_contents($temporaryFile, $excel->streamedContent());
            $sheet = IOFactory::load($temporaryFile)->getActiveSheet();

            $this->assertSame('Nama Program Kerja', $sheet->getCell('B4')->getValue());
            $this->assertSame('Program Kerja Berkelompok', $sheet->getCell('B5')->getValue());
            $this->assertSame('Program Detail A', $sheet->getCell('C5')->getValue());
            $this->assertNull($sheet->getCell('B6')->getValue());
            $this->assertSame('Program Detail B', $sheet->getCell('C6')->getValue());
            $this->assertContains('B5:B6', $sheet->getMergeCells());
            $this->assertSame('SUBTOTAL — Program Kerja Berkelompok', $sheet->getCell('A7')->getValue());
            $this->assertContains('A7:F7', $sheet->getMergeCells());
            $this->assertSame('0.00%', $sheet->getStyle('K5')->getNumberFormat()->getFormatCode());
            $this->assertSame('GRAND TOTAL', $sheet->getCell('A8')->getValue());
            $this->assertContains('A8:F8', $sheet->getMergeCells());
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
            'Tanggal Program',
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
        $this->assertStringContainsString('whitespace-nowrap tabular-nums">01/12/2026</td>', $tableMatches[1]);
        $this->assertStringContainsString('Program Kerja Tabel Ringkas', $tableMatches[1]);
        $this->assertStringNotContainsString('Underlying Program Record', $tableMatches[1]);
        $this->assertStringContainsString('CID', $tableMatches[1]);
        $this->assertStringContainsString('class="program-report-cid-badge is-cid">CID</span>', $tableMatches[1]);
        $this->assertStringContainsString('TPB 4', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="6">TOTAL', $tableMatches[1]);
        $this->assertStringContainsString('17,0%', $tableMatches[1]);
        $this->assertStringContainsString('class="number font-semibold text-right tabular-nums"', $tableMatches[1]);
        $this->assertSame(1, preg_match('/<tfoot>(.*?)<\/tfoot>/s', $tableMatches[1], $footerMatches));
        $this->assertStringContainsString('TOTAL (1 program kerja RKA)', $footerMatches[1]);
        $this->assertStringContainsString('Rp 1.700', $footerMatches[1]);
        $this->assertStringContainsString('17,0%', $footerMatches[1]);
        foreach (['Kategori Program', 'Status', 'Prioritas', '% Capaian', 'Bantuan Barang Keluar', 'Bantuan Jasa Keluar'] as $hiddenColumn) {
            $this->assertStringNotContainsString($hiddenColumn, $tableMatches[1]);
        }
    }

    public function test_program_report_uses_linked_execution_date_range_and_dash_when_no_program_exists(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $programKerja = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja Rentang Tanggal',
            'rka' => 10000,
            'jenis_program' => 'CID',
        ]);
        foreach ([
            ['tanggal_program' => '2026-02-01', 'tanggal_pelaksanaan' => '2026-02-15'],
            ['tanggal_program' => '2026-04-01', 'tanggal_pelaksanaan' => '2026-04-07'],
        ] as $dates) {
            $program = $this->program($admin, $pillar, $dates);
            $program->update(['program_kerja_id' => $programKerja->id]);
        }
        ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja Tanpa Rekaman',
            'rka' => 5000,
            'jenis_program' => 'CID',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertViewHas('programKerjaReportRows', function ($rows): bool {
                $datedRow = $rows->first(fn (array $row): bool => $row['program_kerja']->nama_program_kerja === 'Program Kerja Rentang Tanggal');
                $undatedRow = $rows->first(fn (array $row): bool => $row['program_kerja']->nama_program_kerja === 'Program Kerja Tanpa Rekaman');

                return $datedRow['program_date'] === '15/02/2026 – 07/04/2026'
                    && $undatedRow['program_date'] === '-';
            });

        $this->assertStringContainsString('whitespace-nowrap tabular-nums">15/02/2026 – 07/04/2026</td>', $response->getContent());
        $this->assertStringContainsString('whitespace-nowrap tabular-nums">-</td>', $response->getContent());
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
        $response->assertViewHas('tpbReportRows', function ($rows) use ($program, $tpb): bool {
            $row = $rows->first(fn (array $candidate): bool => $candidate['tpb']?->id === $tpb->id);

            return $row !== null
                && collect($row['filter_sources'])->contains(fn (array $source): bool => $source['program_id'] === $program->id
                    && array_key_exists('filter_cash', $source)
                    && array_key_exists('filter_valuation', $source));
        });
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
            && $totals['total_realization'] === 1250.0)
            ->assertViewHas('yearReportRows', fn ($rows): bool => collect($rows->firstWhere('year', 2026)['filter_sources'])
                ->contains(fn (array $source): bool => $source['program_id'] === $program->id
                    && $source['filter_cash'] === 1000.0
                    && $source['filter_valuation'] === 250.0));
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
        $this->assertStringContainsString('data-report-filter-row-count>2</td>', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="2">TOTAL', $tableMatches[1]);
        $this->assertStringContainsString('class="number text-right tabular-nums"', $tableMatches[1]);
        $response->assertViewHas('monthlyReportRows', fn ($rows): bool => $rows->count() === 12
            && $rows->firstWhere('month', 1)['program_count'] === 2
            && $rows->firstWhere('month', 12)['program_count'] === 1
            && count($rows->firstWhere('month', 1)['filter_sources']) === 2);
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
        $response->assertViewHas('regionReportRows', fn ($rows): bool => collect($rows->firstWhere('name', 'Kota Madiun')['filter_sources'])
            ->contains(fn (array $source): bool => $source['filter_cash'] === 1000.0
                && $source['filter_valuation'] === 500.0));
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

        $response = $this->actingAs($admin, 'admin')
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

    public function test_pillar_cards_match_home_order_palette_and_program_kerja_counts(): void
    {
        $admin = $this->admin();
        $pillars = [
            ['name' => 'Sosial', 'slug' => 'sosial', 'count' => 2],
            ['name' => 'Ekonomi', 'slug' => 'ekonomi', 'count' => 1],
            ['name' => 'Lingkungan', 'slug' => 'lingkungan', 'count' => 3],
            ['name' => 'Hukum & Tata Kelola', 'slug' => 'hukum-tata-kelola', 'count' => 4],
        ];

        foreach ($pillars as $pillarData) {
            Pillar::create([
                'name' => $pillarData['name'],
                'slug' => $pillarData['slug'],
                'color_hex' => '#2563eb',
            ]);
            for ($index = 1; $index <= $pillarData['count']; $index++) {
                ProgramKerjaRka::create([
                    'tahun' => 2026,
                    'pilar' => $pillarData['name'],
                    'no_tpb' => 4,
                    'nama_tpb' => 'Pendidikan Berkualitas',
                    'nama_program_kerja' => $pillarData['name'].' Program Kerja '.$index,
                    'rka' => 5000,
                    'jenis_program' => 'CID',
                ]);
            }
        }

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 lg:grid-cols-4', false)
            ->assertSee('bg-sky-50 border-sky-200 border-l-sky-500', false)
            ->assertSee('bg-amber-50 border-amber-200 border-l-amber-500', false)
            ->assertSee('bg-emerald-50 border-emerald-200 border-l-emerald-500', false)
            ->assertSee('bg-rose-50 border-rose-200 border-l-rose-500', false)
            ->assertSee('bg-sky-100 text-sky-700', false)
            ->assertSee('bg-amber-100 text-amber-800', false)
            ->assertSee('bg-emerald-100 text-emerald-700', false)
            ->assertSee('bg-rose-100 text-rose-700', false)
            ->assertSee('Program Kerja')
            ->assertSee('Klik untuk rincian')
            ->assertViewHas('pillarSummaries', fn ($summaries): bool => $summaries
                ->map(fn (array $summary): array => [
                    $summary['pillar']->name,
                    $summary['program_kerja_count'],
                ])
                ->all() === [
                    ['Sosial', 2],
                    ['Ekonomi', 1],
                    ['Lingkungan', 3],
                    ['Hukum & Tata Kelola', 4],
                ]);
    }

    public function test_pillar_cards_show_filtered_financial_totals_and_safe_zero_budget_percentage(): void
    {
        $admin = $this->admin();
        $socialPillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $economyPillar = Pillar::create(['name' => 'Ekonomi', 'slug' => 'ekonomi', 'color_hex' => '#f59e0b']);

        $socialRka = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja Sosial',
            'rka' => 10000,
            'jenis_program' => 'CID',
        ]);
        $socialProgram = $this->program($admin, $socialPillar, [
            'nama_program' => 'Program Sosial dengan Realisasi',
            'realisasi_bantuan_uang_tunai' => 1200,
            'nilai_valuasi_program' => 500,
        ]);
        $socialProgram->update(['program_kerja_id' => $socialRka->id]);

        $economyRka = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Ekonomi',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja Ekonomi',
            'rka' => 0,
            'jenis_program' => 'CID',
        ]);
        $economyProgram = $this->program($admin, $economyPillar, [
            'nama_program' => 'Program Ekonomi dengan Realisasi',
            'realisasi_bantuan_uang_tunai' => 250,
        ]);
        $economyProgram->update(['program_kerja_id' => $economyRka->id]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk();

        $this->assertSame(1, preg_match(
            '/<section class="program-report-summary-group" aria-labelledby="pillar-summary-title">(.*?)<\/section>/s',
            $response->getContent(),
            $pillarCards,
        ));
        foreach (['RKA', 'Realisasi (Dana TJSL)', 'Realisasi (Valuasi)', 'Total Realisasi', 'Persentase Capaian'] as $label) {
            $this->assertStringContainsString($label, $pillarCards[1]);
        }
        foreach (['Rp 10.000', 'Rp 1.200', 'Rp 500', 'Rp 1.700', '17,0%', 'Rp 0', 'Rp 250', '0,0%'] as $value) {
            $this->assertStringContainsString($value, $pillarCards[1]);
        }
        $this->assertStringContainsString('font-semibold text-slate-900', $pillarCards[1]);
        $response->assertSee('Klik untuk rincian');
        $response->assertViewHas('pillarSummaries', function ($summaries): bool {
            $social = $summaries->first(fn (array $summary): bool => $summary['pillar']->name === 'Sosial');
            $economy = $summaries->first(fn (array $summary): bool => $summary['pillar']->name === 'Ekonomi');

            return $social['rka_budget'] === 10000.0
                && $social['cash_realization'] === 1200.0
                && $social['valuation_realization'] === 500.0
                && $social['total_realization'] === 1700.0
                && $social['achievement_percentage'] === 17.0
                && $economy['rka_budget'] === 0.0
                && $economy['total_realization'] === 250.0
                && $economy['achievement_percentage'] === 0.0;
        });
    }

    public function test_pillar_detail_lists_program_kerja_names_and_keeps_table_columns_aligned(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $programKerja = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja RKA Tertaut',
            'rka' => 5000,
            'jenis_program' => 'CID',
            'prioritas_bidang' => 'Pendidikan',
        ]);
        $linkedProgram = $this->program($admin, $pillar, [
            'nama_program' => 'Program TJSL Tertaut',
            'tanggal_program' => '2026-12-01',
        ]);
        $linkedProgram->update(['program_kerja_id' => $programKerja->id]);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program TJSL Tanpa Tautan',
            'tanggal_program' => '2026-12-02',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'pilar_detail_id' => $pillar->id,
            ]))
            ->assertOk()
            ->assertSee('pillar-detail/pdf?tahun=2026&amp;pilar_detail_id='.$pillar->id, false)
            ->assertSee('pillar-detail/excel?tahun=2026&amp;pilar_detail_id='.$pillar->id, false);
        $this->assertSame(1, preg_match(
            '/<table class="program-report-table program-report-pillar-detail-table">(.*?)<\/table>/s',
            $response->getContent(),
            $tableMatches,
        ));
        $this->assertSame(1, preg_match('/<thead>\s*<tr>(.*?)<\/tr>/s', $tableMatches[1], $headerMatches));
        preg_match_all('/<th\b[^>]*>(.*?)<\/th>/s', $headerMatches[1], $headingMatches);
        $this->assertSame([
            'No',
            'Tanggal Program',
            'Nama Program Kerja',
            'Nama Program',
            'TPB',
            'Prioritas',
            'Status',
            'Realisasi (Dana TJSL) (Rp)',
            'Realisasi (Valuasi) (Rp)',
            'Total Realisasi (Rp)',
            'Aksi',
        ], array_map(static fn (string $heading): string => trim(strip_tags($heading)), $headingMatches[1]));
        $this->assertStringContainsString('<td rowspan="1">Program Kerja RKA Tertaut</td>', $tableMatches[1]);
        $this->assertMatchesRegularExpression(
            '/<td rowspan="1">-<\/td>\s*<td>Program TJSL Tanpa Tautan<\/td>/',
            $tableMatches[1],
        );
        $this->assertStringContainsString('Prioritas Bidang Pendidikan', $tableMatches[1]);
        $this->assertStringContainsString('Non-Prioritas', $tableMatches[1]);
        $this->assertStringContainsString('<td colspan="7">TOTAL</td>', $tableMatches[1]);

        $emptyPillar = Pillar::create(['name' => 'Ekonomi', 'slug' => 'ekonomi', 'color_hex' => '#16a34a']);
        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'pilar_detail_id' => $emptyPillar->id,
            ]))
            ->assertOk()
            ->assertSee('<td class="empty-row" colspan="11">Tidak ada program pada pilar dan filter yang dipilih.</td>', false);
    }

    public function test_pillar_detail_maps_boolean_priority_flags_to_sidebar_priority_areas(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        foreach ([
            ['nama_program' => 'Beasiswa Pendidikan Prioritas', 'is_program_prioritas' => true],
            ['nama_program' => 'Program Penghijauan Lingkungan', 'is_program_prioritas' => true],
            ['nama_program' => 'Pengembangan Usaha Mikro', 'is_program_prioritas' => true],
            ['nama_program' => 'Program Prioritas Umum', 'is_program_prioritas' => true],
            ['nama_program' => 'Program Sosial Biasa', 'is_program_prioritas' => false],
        ] as $programData) {
            $this->program($admin, $pillar, $programData);
        }

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'pilar_detail_id' => $pillar->id,
            ]))
            ->assertOk();

        $this->assertSame(1, preg_match(
            '/<table class="program-report-table program-report-pillar-detail-table">(.*?)<\/table>/s',
            $response->getContent(),
            $tableMatches,
        ));
        foreach ([
            'Prioritas Bidang Pendidikan',
            'Prioritas Bidang Lingkungan',
            'Prioritas Bidang Pengembangan UMK',
            'Prioritas umum',
            'Non-Prioritas',
        ] as $priorityLabel) {
            $this->assertStringContainsString($priorityLabel, $tableMatches[1]);
        }

        $filters = ['tahun' => 2026, 'pilar_detail_id' => $pillar->id];
        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program.export.type', ['type' => 'pillar-detail', 'format' => 'print'] + $filters))
            ->assertOk()
            ->assertSee('Prioritas Bidang Pendidikan')
            ->assertSee('Prioritas Bidang Lingkungan')
            ->assertSee('Prioritas Bidang Pengembangan UMK')
            ->assertSee('Prioritas umum')
            ->assertSee('Non-Prioritas');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program.export.type', ['type' => 'pillar-detail', 'format' => 'pdf'] + $filters))
            ->assertDownload('report-program-pillar-detail-2026.pdf');

        $excelResponse = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program.export.type', ['type' => 'pillar-detail', 'format' => 'excel'] + $filters))
            ->assertDownload('report-program-pillar-detail-2026.xlsx');
        $temporaryFile = tempnam(sys_get_temp_dir(), 'report-program-pillar-');

        try {
            file_put_contents($temporaryFile, $excelResponse->streamedContent());
            $sheet = IOFactory::load($temporaryFile)->getActiveSheet();
            $this->assertSame('Prioritas', $sheet->getCell('F4')->getValue());
            $priorityLabels = collect(range(5, 9))
                ->map(fn (int $row): string => (string) $sheet->getCell('F'.$row)->getValue())
                ->sort()
                ->values()
                ->all();
            $this->assertSame([
                'Non-Prioritas',
                'Prioritas Bidang Lingkungan',
                'Prioritas Bidang Pendidikan',
                'Prioritas Bidang Pengembangan UMK',
                'Prioritas umum',
            ], $priorityLabels);
            $this->assertSame(28.0, $sheet->getColumnDimension('F')->getWidth());
            $this->assertTrue($sheet->getStyle('F5')->getAlignment()->getWrapText());
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_pillar_detail_groups_by_program_kerja_and_sorts_programs_by_latest_date(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $programKerjaA = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja A',
            'rka' => 5000,
            'jenis_program' => 'CID',
        ]);
        $programKerjaB = ProgramKerjaRka::create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas',
            'nama_program_kerja' => 'Program Kerja B',
            'rka' => 5000,
            'jenis_program' => 'CID',
        ]);
        foreach ([
            ['name' => 'Program A Lama', 'date' => '2026-03-01', 'program_kerja_id' => $programKerjaA->id],
            ['name' => 'Program A Terbaru', 'date' => '2026-12-05', 'program_kerja_id' => $programKerjaA->id],
            ['name' => 'Program B', 'date' => '2026-06-10', 'program_kerja_id' => $programKerjaB->id],
            ['name' => 'Program Tanpa Program Kerja', 'date' => '2026-12-20'],
        ] as $programData) {
            $this->program($admin, $pillar, [
                'nama_program' => $programData['name'],
                'tanggal_program' => $programData['date'],
                'program_kerja_id' => $programData['program_kerja_id'] ?? null,
            ]);
        }

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'pilar_detail_id' => $pillar->id,
            ]))
            ->assertOk()
            ->assertSee('.program-report-table-wrap{overflow-x:auto}', false)
            ->assertSee('.program-report.has-pillar-detail .program-report-table-wrap{overflow:visible}', false)
            ->assertSee('.program-report.has-pillar-detail .program-report-pillar-detail-table tr{break-inside:avoid;page-break-inside:avoid}', false)
            ->assertViewHas('pillarDetailRows', fn ($rows): bool => $rows
                ->map(fn (array $row): string => $row['program']->nama_program)
                ->all() === [
                    'Program A Terbaru',
                    'Program A Lama',
                    'Program B',
                    'Program Tanpa Program Kerja',
                ])
            ->assertViewHas('pillarDetailSummary', fn (array $summary): bool => $summary['program_count'] === 4);

        preg_match(
            '/<table class="program-report-table program-report-pillar-detail-table">(.*?)<\/table>/s',
            $response->getContent(),
            $tableMatches,
        );
        preg_match('/<tbody>(.*?)<\/tbody>/s', $tableMatches[1], $bodyMatches);
        preg_match_all('/<tr\b[^>]*>\s*<td>(\d+)<\/td>/', $bodyMatches[1], $numberMatches);
        $this->assertSame(['1', '2', '3', '4'], $numberMatches[1]);
        $this->assertStringContainsString('<td rowspan="2">Program Kerja A</td>', $tableMatches[1]);
        $this->assertSame(2, substr_count($tableMatches[1], 'class="program-report-group-start"'));
        $this->assertStringContainsString('<td colspan="7">TOTAL</td>', $tableMatches[1]);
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
            ->assertSee('class="program-report-card program-report-tab-container"', false)
            ->assertSee('class="program-report-tab-groups grid grid-cols-1 md:grid-cols-3 gap-6"', false)
            ->assertDontSee('program-report-tab-group rounded-2xl border', false)
            ->assertSee('.program-report-report-groups{display:grid;gap:24px;margin-top:24px}', false)
            ->assertSee('.program-report-tab-container{padding:24px}', false)
            ->assertSee('.program-report-tab-groups{display:grid;grid-template-columns:minmax(0,1fr);gap:24px}', false)
            ->assertSee('.program-report-tabs{display:flex;flex-wrap:wrap;gap:10px}', false)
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
            ->assertSee('TOTAL (0 program kerja RKA)')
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

        $response = $this->actingAs($admin, 'admin')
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

        $this->assertGreaterThan(
            0,
            preg_match_all(
                '/<tr data-report-filter-row[^>]*data-report-filter-cash="[^"]*"[^>]*data-report-filter-valuation="[^"]*"/',
                $response->getContent(),
            ),
            'Report rows should expose separate realization amounts for the shared filters.',
        );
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
