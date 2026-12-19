<?php

namespace Tests\Feature;

use App\Models\PumkBriMitra;
use App\Models\PumkBriSnapshotBulanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PumkBriMonthlySnapshotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]), 'admin');
    }

    public function test_reupload_replaces_only_the_selected_month_and_list_defaults_to_latest_period(): void
    {
        $this->uploadCsv(1, 2026, 750000)
            ->assertRedirect(route('pumk-admin.umkm-binaan-bri.create'))
            ->assertSessionHas('import_result.status', 'imported');
        $this->uploadCsv(2, 2026, 650000)
            ->assertRedirect(route('pumk-admin.umkm-binaan-bri.create'))
            ->assertSessionHas('import_result.status', 'imported');
        $this->uploadCsv(1, 2026, 700000)
            ->assertRedirect(route('pumk-admin.umkm-binaan-bri.create'))
            ->assertSessionHas('import_result.status', 'imported');

        $this->assertSame(1, PumkBriMitra::count());
        $this->assertSame(2, PumkBriSnapshotBulanan::count());
        $this->assertDatabaseHas('pumk_bri_snapshot_bulanan', [
            'bulan' => 1,
            'tahun' => 2026,
            'outstanding' => 700000,
        ]);
        $this->assertDatabaseHas('pumk_bri_snapshot_bulanan', [
            'bulan' => 2,
            'tahun' => 2026,
            'outstanding' => 650000,
        ]);

        $this->get(route('pumk-admin.umkm-binaan-bri.index'))
            ->assertOk()
            ->assertSee('Februari 2026')
            ->assertSee('value="2" selected', false)
            ->assertSee('Rp 650.000');
        $this->get(route('pumk-admin.umkm-binaan-bri.index', ['bulan' => 1, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('value="1" selected', false)
            ->assertSee('Rp 700.000');
        $this->get(route('pumk-admin.umkm-binaan-bri.index', [
            'bulan' => 1,
            'tahun' => 2026,
            'wilayah' => 'Madiun',
            'sektor' => 'Perdagangan',
            'kolektibilitas' => 'lancar',
        ]))->assertOk()->assertSee('Mitra Snapshot Bulanan');

        $mitra = PumkBriMitra::firstOrFail();
        $this->get(route('pumk-admin.umkm-binaan-bri.snapshot.show', [
            'mitra' => $mitra->id,
            'bulan' => 1,
            'tahun' => 2026,
        ]))->assertOk()
            ->assertSee('Februari 2026')
            ->assertSee('Rp 650.000');
    }

    public function test_upload_page_has_an_expandable_guide_and_row_errors_are_in_the_result(): void
    {
        $this->get(route('pumk-admin.umkm-binaan-bri.create'))
            ->assertOk()
            ->assertSee('Panduan Pengisian Excel')
            ->assertSee('Download Template Excel')
            ->assertSee('bg-blue-50/70 px-5 py-3.5 text-blue-900', false)
            ->assertSee('file:rounded-xl file:border-0 file:bg-blue-50', false)
            ->assertSee('bg-blue-600 px-6 py-2.5', false)
            ->assertSee('grid grid-cols-1 gap-4 sm:grid-cols-2', false);

        $csv = implode("\n", [
            implode(',', \App\Services\Pumk\PumkBriMonthlySnapshotImportService::TEMPLATE_HEADERS),
            implode(',', [
                '001', 'BRI Unit Madiun', 'Mitra Invalid', 'Alamat', 'Jawa Timur',
                'Kota Madiun', 'Perdagangan', '36 Bulan', 'tanggal-salah', '',
                '1000000', '750000', 'Lancar', '', 'Kuliner', '10000', '5000',
            ]),
        ]);

        $this->post(route('pumk-admin.umkm-binaan-bri.import'), [
            'bulan' => 1,
            'tahun' => 2026,
            'import_file' => UploadedFile::fake()->createWithContent('snapshot-bri.csv', $csv),
        ])->assertSessionHas('import_result.status', 'failed')
            ->assertSessionHas('import_result.failed', 1)
            ->assertSessionHas('import_result.rows.0.identity', 'Mitra Invalid')
            ->assertSessionHas('import_result.rows.0.column', 'Tanggal Realisasi')
            ->assertSessionHas('import_result.rows.0.status', 'Gagal');

        $this->assertDatabaseCount('pumk_bri_snapshot_bulanan', 0);
    }

    public function test_xls_upload_is_supported_and_template_contains_all_17_columns(): void
    {
        $template = $this->get(route('pumk-admin.umkm-binaan-bri.template'))
            ->assertOk()
            ->assertDownload('template-umkm-binaan-via-bri.xlsx')
            ->streamedContent();
        $templatePath = tempnam(sys_get_temp_dir(), 'pumk-bri-template-');
        $this->assertNotFalse($templatePath);
        file_put_contents($templatePath, $template);
        $templateWorkbook = IOFactory::load($templatePath);
        $templateSheet = $templateWorkbook->getActiveSheet();
        $this->assertSame('A2', $templateSheet->getFreezePane());
        $this->assertSame('FF1E3A8A', $templateSheet->getStyle('A1')->getFill()->getStartColor()->getARGB());
        $this->assertTrue($templateSheet->getStyle('A1')->getFont()->getBold());
        $this->assertGreaterThan(8, $templateSheet->getColumnDimension('A')->getWidth());
        $this->assertSame('Panduan', $templateWorkbook->getSheet(1)->getTitle());
        $this->assertStringContainsString('2025-01-15', json_encode($templateWorkbook->getSheet(1)->toArray()));
        $templateWorkbook->disconnectWorksheets();
        unlink($templatePath);

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            \App\Services\Pumk\PumkBriMonthlySnapshotImportService::TEMPLATE_HEADERS,
            [
                '001', 'BRI Unit Madiun', 'Mitra XLS', 'Jl. Mawar', 'Jawa Timur',
                'Kota Madiun', 'Perdagangan', '36 Bulan', '15/01/2026',
                '15/01/2029', '1000000', '750000', 'Lancar', '',
                'Kuliner', '10000', '5000',
            ],
        ], null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'pumk-bri-xls-');
        $this->assertNotFalse($path);

        try {
            (new Xls($spreadsheet))->save($path);
            $upload = UploadedFile::fake()->createWithContent('laporan-bri.xls', file_get_contents($path));
        } finally {
            $spreadsheet->disconnectWorksheets();
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->post(route('pumk-admin.umkm-binaan-bri.import'), [
            'bulan' => 1,
            'tahun' => 2026,
            'import_file' => $upload,
        ])->assertRedirect(route('pumk-admin.umkm-binaan-bri.create'))
            ->assertSessionHas('import_result.status', 'imported');

        $this->assertDatabaseHas('pumk_bri_snapshot_bulanan', [
            'nama_mitra_binaan' => 'Mitra XLS',
            'jumlah_realisasi' => 1000000,
            'outstanding' => 750000,
        ]);
    }

    public function test_xlsx_upload_is_read_using_the_17_column_template(): void
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            \App\Services\Pumk\PumkBriMonthlySnapshotImportService::TEMPLATE_HEADERS,
            [
                '002', 'BRI Unit Ngawi', 'Mitra XLSX', 'Jl. Melati', 'Jawa Timur',
                'Ngawi', 'Industri', '24 Bulan', '01/02/2026', '01/02/2028',
                '2500000', '2000000', 'Kurang Lancar', '', 'Kerajinan', '25000', '12000',
            ],
        ], null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'pumk-bri-xlsx-');
        $this->assertNotFalse($path);

        try {
            (new Xlsx($spreadsheet))->save($path);
            $upload = UploadedFile::fake()->createWithContent('laporan-bri.xlsx', file_get_contents($path));
        } finally {
            $spreadsheet->disconnectWorksheets();
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->post(route('pumk-admin.umkm-binaan-bri.import'), [
            'bulan' => 2,
            'tahun' => 2026,
            'import_file' => $upload,
        ])->assertRedirect(route('pumk-admin.umkm-binaan-bri.create'))
            ->assertSessionHas('import_result.status', 'imported');

        $this->assertDatabaseHas('pumk_bri_snapshot_bulanan', [
            'nama_mitra_binaan' => 'Mitra XLSX',
            'bri_unit' => 'BRI Unit Ngawi',
            'outstanding' => 2000000,
            'kolektibilitas_bumn' => 'Kurang Lancar',
        ]);
    }

    public function test_snake_case_headers_skip_the_guide_sheet_and_save_valid_rows_alongside_row_errors(): void
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->setTitle('Panduan');
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'Panduan laporan');
        $report = $spreadsheet->createSheet();
        $report->setTitle('Laporan BRI');
        $report->fromArray([
            [
                'kode_unit', 'bri_unit', 'nama_mitra_binaan', 'alamat', 'provinsi',
                'kabupaten_kota', 'sektor_ekonomi_bumn', 'jangka_waktu', 'tanggal_realisasi',
                'tanggal_jatuh_tempo', 'jumlah_realisasi_rp', 'outstanding_rp',
                'kolektibilitas_bumn', 'tanggal_lunas', 'jenis_usaha', 'accrued_interest',
                'angsuran_bunga_yang_diterima_giro',
            ],
            [
                '001', 'BRI Unit Madiun', 'Mitra Snake Valid', 'Alamat', 'Jawa Timur',
                'Kota Madiun', 'Perdagangan', '36 Bulan', '2026-01-15', '2029-01-15',
                '1000000', '750000', 'Lancar', '', 'Kuliner', '10000', '5000',
            ],
            [
                '002', 'BRI Unit Ngawi', 'Mitra Snake Invalid', 'Alamat', 'Jawa Timur',
                'Ngawi', 'Industri', '24 Bulan', 'tanggal-salah', '2028-01-15',
                '2000000', '1500000', 'Lancar', '', 'Kerajinan', '10000', '5000',
            ],
        ], null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'pumk-bri-snake-');
        $this->assertNotFalse($path);

        try {
            (new Xlsx($spreadsheet))->save($path);
            $upload = UploadedFile::fake()->createWithContent('laporan-bri.xlsx', file_get_contents($path));
        } finally {
            $spreadsheet->disconnectWorksheets();
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->post(route('pumk-admin.umkm-binaan-bri.import'), [
            'bulan' => 1,
            'tahun' => 2026,
            'import_file' => $upload,
        ])->assertRedirect(route('pumk-admin.umkm-binaan-bri.create'))
            ->assertSessionHas('import_result.status', 'imported_with_issues')
            ->assertSessionHas('import_result.imported', 1)
            ->assertSessionHas('import_result.failed', 1)
            ->assertSessionHas('import_result.rows.0.row', 3)
            ->assertSessionHas('import_result.rows.0.identity', 'Mitra Snake Invalid')
            ->assertSessionHas('import_result.rows.0.column', 'tanggal_realisasi');

        $this->assertDatabaseHas('pumk_bri_snapshot_bulanan', [
            'nama_mitra_binaan' => 'Mitra Snake Valid',
            'outstanding' => 750000,
        ]);
        $this->assertDatabaseMissing('pumk_bri_snapshot_bulanan', [
            'nama_mitra_binaan' => 'Mitra Snake Invalid',
        ]);

        $this->get(route('pumk-admin.umkm-binaan-bri.create'))
            ->assertOk()
            ->assertSee('Januari 2026')
            ->assertSee('Total outstanding Rp 750.000')
            ->assertSee('Berhasil diimpor (valid penuh)')
            ->assertSee('Berhasil dengan catatan')
            ->assertSee('Baris Excel')
            ->assertSee('Kolom Bermasalah')
            ->assertSee('tanggal_realisasi')
            ->assertSee('Gagal');
    }

    public function test_same_name_with_different_realization_dates_or_amounts_is_distinct_and_exact_duplicates_are_skipped(): void
    {
        $headers = \App\Services\Pumk\PumkBriMonthlySnapshotImportService::TEMPLATE_HEADERS;
        $base = [
            '001', 'BRI Unit Madiun', 'MUHAMMAD HAKK*', 'Alamat', 'Jawa Timur',
            'Kota Madiun', 'Perdagangan', '36 Bulan', '2026-01-15', '2029-01-15',
            '1000000', '800000', 'Lancar', '', 'Kuliner', '10000', '5000',
        ];
        $differentDate = $base;
        $differentDate[8] = '2026-06-15';
        $differentDate[11] = '600000';
        $differentAmount = $base;
        $differentAmount[10] = '1500000';
        $differentAmount[11] = '500000';
        $exactDuplicate = $base;
        $exactDuplicate[11] = '700000';
        $csv = implode("\n", [
            implode(',', $headers),
            implode(',', $base),
            implode(',', $differentDate),
            implode(',', $differentAmount),
            implode(',', $exactDuplicate),
        ]);

        foreach ([1, 2] as $month) {
            $this->post(route('pumk-admin.umkm-binaan-bri.import'), [
                'bulan' => $month,
                'tahun' => 2026,
                'import_file' => UploadedFile::fake()->createWithContent('snapshot-duplikat-bri.csv', $csv),
            ])->assertRedirect(route('pumk-admin.umkm-binaan-bri.create'))
                ->assertSessionHas('import_result.status', 'imported_with_issues')
                ->assertSessionHas('import_result.imported', 3)
                ->assertSessionHas('import_result.skipped', 1)
                ->assertSessionHas('import_result.failed', 0)
                ->assertSessionHas('import_result.rows.0.row', 5)
                ->assertSessionHas('import_result.rows.0.status', 'Dilewati')
                ->assertSessionHas('import_result.rows.0.column', 'Nama Mitra Binaan, Kode Unit, Tanggal Realisasi, Jumlah Realisasi (Rp)');
        }

        $this->assertSame(3, PumkBriMitra::count());
        $this->assertDatabaseCount('pumk_bri_fasilitas', 3);
        $this->assertSame(6, PumkBriSnapshotBulanan::count());
        $this->assertSame(
            [2, 3, 4],
            PumkBriSnapshotBulanan::query()
                ->where('tahun', 2026)
                ->where('bulan', 2)
                ->orderBy('source_row')
                ->pluck('source_row')
                ->all(),
        );
    }

    public function test_optional_reschedule_column_is_saved_when_present(): void
    {
        $headers = \App\Services\Pumk\PumkBriMonthlySnapshotImportService::TEMPLATE_HEADERS;
        $headers[] = 'Reschedule Ke';
        $values = [
            '003', 'BRI Unit Madiun', 'Mitra Reschedule', 'Jl. Kenanga', 'Jawa Timur',
            'Kota Madiun', 'Perdagangan', '36 Bulan', '15/01/2026', '15/01/2029',
            '1000000', '750000', 'Lancar', '', 'Kuliner', '10000', '5000', '2',
        ];
        $this->post(route('pumk-admin.umkm-binaan-bri.import'), [
            'bulan' => 1,
            'tahun' => 2026,
            'import_file' => UploadedFile::fake()->createWithContent(
                'snapshot-reschedule.csv',
                implode("\n", [implode(',', $headers), implode(',', $values)]),
            ),
        ])->assertRedirect(route('pumk-admin.umkm-binaan-bri.create'))
            ->assertSessionHas('import_result.status', 'imported');

        $this->assertDatabaseHas('pumk_bri_snapshot_bulanan', [
            'nama_mitra_binaan' => 'Mitra Reschedule',
            'jumlah_reschedule' => 2,
        ]);
    }

    private function uploadCsv(int $month, int $year, int $outstanding): \Illuminate\Testing\TestResponse
    {
        $csv = implode("\n", [
            implode(',', \App\Services\Pumk\PumkBriMonthlySnapshotImportService::TEMPLATE_HEADERS),
            implode(',', [
                '001',
                'BRI Unit Madiun',
                'Mitra Snapshot Bulanan',
                'Alamat usaha',
                'Jawa Timur',
                'Kota Madiun',
                'Perdagangan',
                '36 Bulan',
                '15/01/2026',
                '15/01/2029',
                '1.000.000',
                number_format($outstanding, 0, ',', '.'),
                'Lancar',
                '',
                'Kuliner',
                '10.000',
                '5.000',
            ]),
        ]);

        return $this->post(route('pumk-admin.umkm-binaan-bri.import'), [
            'bulan' => $month,
            'tahun' => $year,
            'import_file' => UploadedFile::fake()->createWithContent('snapshot-bri.csv', $csv),
        ]);
    }
}
