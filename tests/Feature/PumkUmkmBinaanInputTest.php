<?php

namespace Tests\Feature;

use App\Models\PumkMitra;
use App\Models\PumkPinjaman;
use App\Models\User;
use App\Services\Monitoring\MonitoringXlsxReader;
use App\Services\Pumk\PiutangCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Phar;
use PharData;
use Tests\TestCase;

class PumkUmkmBinaanInputTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_download_contains_the_required_headers(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $response = $this->get(route('pumk-admin.umkm-binaan.template'))
            ->assertOk()
            ->assertDownload('template-umkm-binaan.xlsx');
        $path = tempnam(sys_get_temp_dir(), 'umkm-binaan-test-');
        $this->assertNotFalse($path);
        file_put_contents($path, $response->streamedContent());

        try {
            $workbook = app(MonitoringXlsxReader::class)->read($path, ['UMKM Binaan']);
            $this->assertSame([
                'umkm_binaan',
                'alamat',
                'wilayah',
                'pemilik',
                'kontak',
                'sektor',
                'pencairan',
                'tahun',
                'kolektibilitas',
                'sisa_pinjaman_(pokok_&_bunga)',
                'sisa_pinjaman_pokok',
                'sisa_pinjaman_bunga',
                'denda',
                'status',
            ], $workbook['UMKM Binaan']['headers']);

            $styledWorkbook = IOFactory::load($path);
            $sheet = $styledWorkbook->getActiveSheet();
            $this->assertSame('A2', $sheet->getFreezePane());
            $this->assertSame('FF1E3A8A', $sheet->getStyle('A1')->getFill()->getStartColor()->getARGB());
            $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold());
            $this->assertGreaterThan(10, $sheet->getColumnDimension('A')->getWidth());
            $this->assertSame('Panduan', $styledWorkbook->getSheet(1)->getTitle());
            $this->assertStringContainsString('Contoh UMKM', json_encode($styledWorkbook->getSheet(1)->toArray()));
            $styledWorkbook->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }

    public function test_manual_form_persists_and_edits_one_of_the_five_reschedule_statuses(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $this->get(route('pumk-admin.mitra.create'))
            ->assertOk()
            ->assertSee('Status Reschedule')
            ->assertSee('Normal')
            ->assertSee('Reschedule 1')
            ->assertSee('Reschedule 2')
            ->assertSee('Reschedule 3')
            ->assertSee('Reconditioning');

        $this->post(route('pumk-admin.mitra.store'), [
            'nama_mitra' => 'Mitra Status Reschedule Form',
            'status_reschedule' => 'reschedule_2',
            'financial_snapshot' => '1',
        ])->assertRedirect();

        $mitra = PumkMitra::query()->where('nama_mitra', 'Mitra Status Reschedule Form')->firstOrFail();
        $loan = $mitra->pinjaman()->firstOrFail();
        $this->assertSame('reschedule_2', $loan->status_reschedule);

        $this->get(route('pumk-admin.mitra.edit', [$mitra, 'pinjaman' => $loan->id]))
            ->assertOk()
            ->assertSee('Status Reschedule')
            ->assertSee('Reschedule 2');
    }

    public function test_csv_import_saves_profile_region_and_snapshot_and_skips_duplicate_rows(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');
        $csv = implode("\n", [
            'UMKM Binaan,Alamat,Wilayah,Pemilik,Kontak,Sektor,Pencairan,Tahun,Kolektibilitas,Sisa Pinjaman (Pokok & Bunga),Sisa Pinjaman Pokok,Sisa Pinjaman Bunga,Denda,Status',
            'Toko Uji,Alamat usaha,Kota Madiun,Pemilik Uji,081234567890,Jasa,1.000.000,2026,Lancar,750.000,500.000,250.000,0,Aktif',
            'Toko Uji,Alamat duplikat,Kota Lain,Pemilik Duplikat,,Jasa,100.000,2026,Macet,100.000,50.000,50.000,0,Aktif',
            ',Alamat gagal,Kota Madiun,,,,,,,,,,,,',
        ]);

        $this->followingRedirects()->post(route('pumk-admin.umkm-binaan.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('umkm-binaan.csv', $csv),
        ])->assertOk()
            ->assertSee('Berhasil diimpor')
            ->assertSee('Dilewati')
            ->assertSee('Gagal')
            ->assertSee('Duplikat: kombinasi Nama Usaha "Toko Uji", Tahun 2026, dan Status "Aktif" sudah terdaftar.');

        $mitra = PumkMitra::query()->where('nama_mitra', 'Toko Uji')->firstOrFail();
        $this->assertSame('Kota Madiun', $mitra->kabupaten_kota);
        $this->assertSame('Alamat usaha', $mitra->alamat_ktp_lengkap);
        $this->assertSame('Pemilik Uji', $mitra->nama_pemilik);
        $this->assertSame('081234567890', $mitra->no_telepon_encrypted);

        $loan = PumkPinjaman::query()->where('mitra_id', $mitra->id)->firstOrFail();
        $this->assertSame('2026', (string) $loan->tahun_pencairan);
        $this->assertSame('500000.00', $loan->sisa_pokok);
        $this->assertSame('250000.00', $loan->sisa_bunga);
        $this->assertSame('750000.00', $loan->total_sisa);
        $this->assertTrue($loan->baseline_sumber['manual_snapshot']);
        $calculated = app(PiutangCalculator::class)->hitungUntukPinjaman($loan);
        $this->assertSame('500000.00', $calculated['sisa_pokok']);
        $this->assertSame('250000.00', $calculated['sisa_bunga']);
        $this->assertSame('750000.00', $calculated['total_sisa']);
        $this->assertSame('lancar', $calculated['kolektibilitas']);
        $this->assertSame(1, PumkMitra::query()->count());
        $this->assertSame(1, PumkPinjaman::query()->count());
    }

    public function test_same_business_name_can_import_distinct_loan_years_and_statuses(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');
        $csv = implode("\n", [
            'UMKM Binaan,Alamat,Wilayah,Pemilik,Kontak,Sektor,Pencairan,Tahun,Kolektibilitas,Sisa Pinjaman (Pokok & Bunga),Sisa Pinjaman Pokok,Sisa Pinjaman Bunga,Denda,Status',
            'Riwayat Berulang,Alamat,Kota Madiun,Pemilik,,Jasa,2024-01-10,2024,Lancar,200000,150000,50000,0,Aktif',
            'riwayat berulang ,Alamat Lama,Kota Madiun,Pemilik,,Jasa,1000000,2024,Macet,0,0,0,0,Lunas',
            'RIWAYAT BERULANG,Alamat Baru,Kota Madiun,Pemilik,,Jasa,1500000,2025,Lancar,100000,60000,40000,0,Aktif',
            'Riwayat Berulang,Alamat,Kota Madiun,Pemilik,,Jasa,2024-01-20,2024,Lancar,175000,125000,50000,0,Aktif',
        ]);

        $this->followingRedirects()->post(route('pumk-admin.umkm-binaan.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('riwayat-berulang.csv', $csv),
        ])->assertOk()
            ->assertSee('Berhasil diimpor')
            ->assertSee('4</strong> total', false);

        $mitra = PumkMitra::query()->whereRaw('LOWER(TRIM(nama_mitra)) = ?', ['riwayat berulang'])->firstOrFail();
        $this->assertSame(1, PumkMitra::query()->count());
        $this->assertSame(4, $mitra->pinjaman()->count());
        $this->assertDatabaseHas('pumk_pinjaman', [
            'mitra_id' => $mitra->id,
            'tahun_pencairan' => 2024,
            'status_pinjaman' => 'aktif',
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('pumk_pinjaman', [
            'mitra_id' => $mitra->id,
            'tahun_pencairan' => 2024,
            'status_pinjaman' => 'lunas',
            'status' => 'lunas',
        ]);
        $this->assertDatabaseHas('pumk_pinjaman', [
            'mitra_id' => $mitra->id,
            'tahun_pencairan' => 2025,
            'status_pinjaman' => 'aktif',
        ]);
        $this->assertTrue($mitra->pinjaman->contains(
            fn (PumkPinjaman $loan): bool => $loan->tanggal_pencairan?->toDateString() === '2024-01-20'
                && $loan->status_pinjaman === 'aktif',
        ));
    }

    public function test_update_option_updates_existing_name_and_year_loan_instead_of_skipping_or_adding(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');
        $headers = 'UMKM Binaan,Alamat,Wilayah,Pemilik,Kontak,Sektor,Pencairan,Tahun,Kolektibilitas,Sisa Pinjaman (Pokok & Bunga),Sisa Pinjaman Pokok,Sisa Pinjaman Bunga,Denda,Status';
        $firstImport = $headers."\n".'Mitra Update,Alamat,Kota Madiun,Pemilik,,Jasa,1000000,2024,Lancar,75000,50000,25000,0,Aktif';
        $this->post(route('pumk-admin.umkm-binaan.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('mitra-awal.csv', $firstImport),
        ])->assertRedirect(route('pumk-admin.mitra.create'));

        $updatedImport = $headers."\n".'Mitra Update,Alamat Terbaru,Kota Madiun,Pemilik,,Jasa,1200000,2024,Lancar,40000,25000,15000,0,Lunas';
        $this->followingRedirects()->post(route('pumk-admin.umkm-binaan.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('mitra-update.csv', $updatedImport),
            'update_existing' => '1',
        ])->assertOk()
            ->assertSee('Berhasil diimpor');

        $mitra = PumkMitra::query()->where('nama_mitra', 'Mitra Update')->firstOrFail();
        $this->assertSame(1, $mitra->pinjaman()->count());
        $loan = $mitra->pinjaman()->firstOrFail();
        $this->assertSame('lunas', $loan->status_pinjaman);
        $this->assertSame('lunas', $loan->status);
        $this->assertSame('40000.00', $loan->total_sisa);
        $this->assertSame('Alamat Terbaru', $mitra->alamat_ktp_lengkap);
        $this->assertDatabaseCount('pumk_loan_closures', 1);
    }

    public function test_import_keeps_negative_corrections_and_historical_paid_rows_with_audit_warnings(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');
        $csv = implode("\n", [
            'UMKM Binaan,Alamat,Wilayah,Pemilik,Kontak,Sektor,Pencairan,Tahun,Kolektibilitas,Sisa Pinjaman (Pokok & Bunga),Sisa Pinjaman Pokok,Sisa Pinjaman Bunga,Denda,Status',
            'Koreksi Historis,Alamat,Kota Madiun,Pemilik,,Jasa,1000000,2024,Lancar,3500,-1500,5000,-11296,Aktif',
            'Lunas Historis,Alamat,Kota Madiun,Pemilik,,Jasa,5000000,2019,Lancar,250000,200000,50000,0,Lunas',
            'Lunas Total Saja,Alamat,Kota Madiun,Pemilik,,Jasa,1000000,2020,Lancar,150000,,,0,Lunas',
        ]);

        $this->followingRedirects()->post(route('pumk-admin.umkm-binaan.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('umkm-binaan.csv', $csv),
        ])->assertOk()
            ->assertSee('Berhasil diimpor (valid penuh)')
            ->assertSee('Berhasil dengan catatan')
            ->assertSee('Denda bernilai negatif')
            ->assertSee('Perlu Rekonsiliasi: status Lunas')
            ->assertSee('Rp 150.000')
            ->assertSee('tanpa mengubah saldo');

        $this->assertDatabaseHas('pumk_pinjaman', [
            'mitra_id' => PumkMitra::query()->where('nama_mitra', 'Koreksi Historis')->value('id'),
            'sisa_pokok' => -1500,
            'denda' => -11296,
            'status' => 'aktif',
        ]);

        $paidLoan = PumkPinjaman::query()
            ->whereHas('mitra', fn ($query) => $query->where('nama_mitra', 'Lunas Historis'))
            ->firstOrFail();
        $this->assertSame('lunas', $paidLoan->status);
        $this->assertFalse($paidLoan->is_active);
        $this->assertNull($paidLoan->lunas_at);
        $this->assertSame('200000.00', $paidLoan->sisa_pokok);
        $this->assertSame('50000.00', $paidLoan->sisa_bunga);
        $this->assertDatabaseCount('pumk_loan_closures', 0);
        $incompletePaidLoan = PumkPinjaman::query()
            ->whereHas('mitra', fn ($query) => $query->where('nama_mitra', 'Lunas Total Saja'))
            ->firstOrFail();
        $this->assertSame('lunas', $incompletePaidLoan->status);
        $this->assertNull($incompletePaidLoan->sisa_pokok);
        $this->assertSame('150000.00', $incompletePaidLoan->total_sisa);
    }

    public function test_import_rejects_non_numeric_symbols_and_accepts_iso_pencairan_date(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');
        $csv = implode("\n", [
            'UMKM Binaan,Alamat,Wilayah,Pemilik,Kontak,Sektor,Pencairan,Tahun,Kolektibilitas,Sisa Pinjaman (Pokok & Bunga),Sisa Pinjaman Pokok,Sisa Pinjaman Bunga,Denda,Status',
            'Tanggal Cair,Alamat,Kota Madiun,Pemilik,,Jasa,2025-03-15,,Lancar,0,0,0,0,Aktif',
            'Nominal Ilegal,Alamat,Kota Madiun,Pemilik,,Jasa,1000000,2025,Lancar,0,0,0,Rp -5,Aktif',
        ]);

        $this->followingRedirects()->post(route('pumk-admin.umkm-binaan.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('umkm-binaan.csv', $csv),
        ])->assertOk()
            ->assertSee('Pencairan')
            ->assertSee('harus berupa angka');

        $dateLoan = PumkPinjaman::query()
            ->whereHas('mitra', fn ($query) => $query->where('nama_mitra', 'Tanggal Cair'))
            ->firstOrFail();
        $this->assertSame('2025-03-15', $dateLoan->tanggal_pencairan->toDateString());
        $this->assertNull($dateLoan->pinjaman_pokok);
        $this->assertDatabaseMissing('pumk_mitra', ['nama_mitra' => 'Nominal Ilegal']);
    }

    public function test_legacy_lunas_sheet_imports_a_date_formatted_pencairan_serial(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');
        $xlsx = $this->xlsxContent([[
            'UMKM Tanggal Excel',
            'Alamat',
            'Kota Madiun',
            'Pemilik',
            '',
            'Jasa',
            '__excel_date__:45658',
            '',
            'Lancar',
            '0',
            '0',
            '0',
            '0',
            'Lunas',
        ]], 'UMKM BINAAN eks_LUNAS');

        $this->followingRedirects()->post(route('pumk-admin.umkm-binaan.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('umkm-binaan.xlsx', $xlsx),
        ])->assertOk()
            ->assertSee('Berhasil diimpor');

        $loan = PumkPinjaman::query()
            ->whereHas('mitra', fn ($query) => $query->where('nama_mitra', 'UMKM Tanggal Excel'))
            ->firstOrFail();
        $this->assertSame('2025-01-01', $loan->tanggal_pencairan->toDateString());
        $this->assertNull($loan->pinjaman_pokok);
    }

    public function test_xlsx_import_reads_template_columns_and_saves_rows(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');
        $xlsx = $this->xlsxContent([[
            'UMKM Excel',
            'Alamat Excel',
            'Kabupaten Ngawi',
            'Pemilik Excel',
            '081200000000',
            'Perdagangan',
            '2500000',
            '2025',
            'Bermasalah',
            '1500000',
            '1000000',
            '500000',
            '0',
            'Aktif',
        ]]);

        $this->post(route('pumk-admin.umkm-binaan.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('umkm-binaan.xlsx', $xlsx),
        ])->assertRedirect(route('pumk-admin.mitra.create'))
            ->assertSessionHas('import_result.imported', 1)
            ->assertSessionHas('import_result.failed', 0);

        $mitra = PumkMitra::query()->where('nama_mitra', 'UMKM Excel')->firstOrFail();
        $this->assertSame('Kabupaten Ngawi', $mitra->kabupaten_kota);
        $this->assertSame('Perdagangan', $mitra->sektor_sumber);
        $this->assertSame('bermasalah', $mitra->pinjaman()->firstOrFail()->kolektibilitas);
        $this->get(route('pumk-admin.umkm-binaan.index', ['kolektibilitas' => 'bermasalah']))
            ->assertOk()
            ->assertSee('UMKM Excel')
            ->assertSee('value="bermasalah" selected', false);
    }

    public function test_manual_create_form_exposes_profile_fields_and_import_tabs(): void
    {
        $this->actingAs($this->pumkAdmin(), 'admin');

        $this->get(route('pumk-admin.mitra.create'))
            ->assertOk()
            ->assertSee('images/logo/inka.png')
            ->assertDontSee('images/logo/Logo BRI.png')
            ->assertSee('Input Manual')
            ->assertSee('Import Excel (Input Massal)')
            ->assertSee('Unggah Pasfoto')
            ->assertSee('JPG/PNG, maks. 5 MB')
            ->assertSee('Alamat domisili sama dengan alamat KTP')
            ->assertSee('Alamat usaha sama dengan alamat KTP')
            ->assertSee('Download Template Excel')
            ->assertSee('Perbarui data jika nama &amp; tahun sudah terdaftar (Update)', false)
            ->assertSee('name="update_existing"', false)
            ->assertSee('file:rounded-xl file:border-0 file:bg-blue-50', false)
            ->assertSee('bg-blue-600 px-6 py-2.5', false)
            ->assertSee('Bermasalah')
            ->assertSee('Sisa Pinjaman Total (Pokok &amp; Bunga - otomatis)', false);
    }

    public function test_manual_create_saves_distinct_addresses_and_supporting_documents(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pumkAdmin(), 'admin');

        $response = $this->post(route('pumk-admin.mitra.store'), [
            'nama_mitra' => 'UMKM Alamat Lengkap',
            'nama_pemilik' => 'Pemilik Uji',
            'nik' => '1234567890123456',
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => 'Madiun',
            'tanggal_lahir' => '1990-01-02',
            'no_telepon' => '081234567890',
            'email' => 'pemilik@example.test',
            'alamat_ktp_provinsi' => 'Jawa Timur',
            'alamat_ktp_kabupaten_kota' => 'Kota Madiun',
            'alamat_ktp_kecamatan' => 'Manguharjo',
            'alamat_ktp_desa' => 'Pangongangan',
            'alamat_ktp_rt' => '01',
            'alamat_ktp_rw' => '02',
            'alamat_ktp_lengkap' => 'Jl. KTP No. 1',
            'alamat_ktp_share_lok' => '-7.63, 111.52',
            'alamat_domisili_berbeda_ktp' => '1',
            'alamat_domisili_provinsi' => 'Jawa Timur',
            'alamat_domisili_kabupaten_kota' => 'Kabupaten Madiun',
            'alamat_domisili_kecamatan' => 'Wungu',
            'alamat_domisili_desa' => 'Mojopurno',
            'alamat_domisili_lengkap' => 'Jl. Domisili No. 2',
            'alamat_usaha_sama_ktp' => '1',
            'sektor_usaha' => 'Jasa',
            'financial_snapshot' => '1',
            'sisa_pokok' => '100000',
            'sisa_bunga' => '25000',
            'total_sisa' => '125000',
            'kolektibilitas' => 'bermasalah',
            'status_pinjaman' => 'aktif',
            'dokumen_pendukung' => [
                UploadedFile::fake()->createWithContent('dokumen-uji.txt', 'dokumen pendukung'),
            ],
        ]);

        $mitra = PumkMitra::query()->where('nama_mitra', 'UMKM Alamat Lengkap')->firstOrFail();
        $response->assertRedirect(route('pumk-admin.umkm-binaan.show', $mitra));
        $this->assertSame('Kota Madiun', $mitra->kabupaten_kota);
        $this->assertSame('Kabupaten Madiun', $mitra->alamat_domisili_kabupaten_kota);
        $this->assertSame('Kota Madiun', $mitra->alamat_usaha_kabupaten_kota);
        $this->assertFalse($mitra->alamat_domisili_sama_ktp);
        $this->assertTrue($mitra->alamat_usaha_sama_ktp);
        $this->assertDatabaseHas('pumk_pinjaman', [
            'mitra_id' => $mitra->id,
            'sisa_pokok' => 100000,
            'sisa_bunga' => 25000,
            'total_sisa' => 125000,
            'kolektibilitas' => 'bermasalah',
        ]);
        $document = $mitra->dokumenPendukung()->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->get(route('pumk-admin.umkm-binaan.documents.download', [$mitra, $document]))
            ->assertOk()
            ->assertDownload('dokumen-uji.txt');
        $this->get(route('pumk-admin.umkm-binaan.show', $mitra))
            ->assertOk()
            ->assertSee('UMKM Alamat Lengkap')
            ->assertSee('Pemilik Uji')
            ->assertSee('Kabupaten Madiun')
            ->assertSee('Bermasalah')
            ->assertSee('umkm-status-badge is-critical', false);
        $this->get(route('pumk-admin.umkm-binaan.index', ['kolektibilitas' => 'bermasalah']))
            ->assertOk()
            ->assertSee('UMKM Alamat Lengkap');
        $this->get(route('pumk-admin.mitra.edit', [
            $mitra,
            'pinjaman' => $mitra->pinjaman()->value('id'),
            'return_to_profile' => 1,
        ]))
            ->assertOk()
            ->assertSee('Edit UMKM Binaan')
            ->assertSee('name="return_to_profile" value="1"', false)
            ->assertSee('Jl. KTP No. 1');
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

    /** @param list<list<string>> $rows */
    private function xlsxContent(array $rows, string $sheetName = 'UMKM Binaan'): string
    {
        $headers = [
            'UMKM Binaan', 'Alamat', 'Wilayah', 'Pemilik', 'Kontak', 'Sektor', 'Pencairan',
            'Tahun', 'Kolektibilitas', 'Sisa Pinjaman (Pokok & Bunga)',
            'Sisa Pinjaman Pokok', 'Sisa Pinjaman Bunga', 'Denda', 'Status',
        ];
        $sheetRows = [];
        foreach (array_merge([$headers], $rows) as $rowIndex => $rowValues) {
            $cells = '';
            foreach ($rowValues as $columnIndex => $value) {
                $reference = $this->columnName($columnIndex + 1).($rowIndex + 1);
                if ($rowIndex > 0 && $columnIndex === 6 && str_starts_with($value, '__excel_date__:')) {
                    $cells .= '<c r="'.$reference.'" s="1"><v>'
                        .htmlspecialchars(substr($value, strlen('__excel_date__:')), ENT_QUOTES | ENT_XML1, 'UTF-8')
                        .'</v></c>';
                    continue;
                }
                $cells .= '<c r="'.$reference.'" t="inlineStr"><is><t>'
                    .htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8')
                    .'</t></is></c>';
            }
            $sheetRows[] = '<row r="'.($rowIndex + 1).'">'.$cells.'</row>';
        }
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'umkm-import-'.uniqid('', true).'.zip';
        $archive = new PharData($path, 0, null, Phar::ZIP);
        $archive->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $archive->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $archive->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.htmlspecialchars($sheetName, ENT_QUOTES | ENT_XML1, 'UTF-8').'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $archive->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $archive->addFromString('xl/styles.xml', '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="0"/><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="1"><fill><patternFill patternType="none"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="14" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs></styleSheet>');
        $archive->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.implode('', $sheetRows).'</sheetData></worksheet>');
        unset($archive);
        $contents = file_get_contents($path);
        unlink($path);

        return $contents ?: '';
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)).$name;
            $number = intdiv($number, 26);
        }

        return $name;
    }
}
