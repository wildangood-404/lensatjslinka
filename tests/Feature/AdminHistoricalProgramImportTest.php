<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramKerjaRka;
use App\Models\TpbDashboard;
use App\Models\User;
use App\Services\AdminTjsl\HistoricalProgramExcelImport;
use App\Services\ProgramRealizationSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminHistoricalProgramImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Pillar $pillar;

    private TpbDashboard $tpb;

    private ProgramKerjaRka $programKerja;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->pillar = Pillar::create([
            'name' => 'Sosial',
            'slug' => 'sosial',
            'color_hex' => '#2563eb',
        ]);
        $this->tpb = TpbDashboard::query()->create([
            'nomor_tpb' => 'TPB 3',
            'nama_tpb' => 'Kehidupan Sehat dan Sejahtera',
        ]);
        $this->programKerja = $this->createProgramKerja();

        $this->actingAs($this->admin, 'admin');
    }

    public function test_admin_can_download_template_and_import_programs_linked_to_program_kerja(): void
    {
        $this->get(route('admin.programs.import-lampau'))
            ->assertOk()
            ->assertSee('Program Kerja')
            ->assertSee('Daftar Program Kerja')
            ->assertSee('14 kolom')
            ->assertSee('Penerima')
            ->assertSee('Wilayah')
            ->assertSee('Kota Madiun')
            ->assertSee('Realisasi (Dana TJSL)')
            ->assertSee('Realisasi (Dana Valuasi)')
            ->assertSee('nominal bantuan tunai')
            ->assertSee('total dana TJSL yang direalisasikan')
            ->assertSee('Nama Barang')
            ->assertSee('Nama Jasa')
            ->assertDontSee('Nama Penerima Bantuan')
            ->assertDontSee('Nomor Rekening Penerima')
            ->assertDontSee('Kategori / Pilar')
            ->assertDontSee('Program Prioritas</strong>');

        $template = $this->get(route('admin.programs.import-lampau.template'))
            ->assertOk()
            ->assertDownload('template-program-lampau.xlsx')
            ->streamedContent();
        $templatePath = tempnam(sys_get_temp_dir(), 'historical-template-');
        $this->assertNotFalse($templatePath);
        file_put_contents($templatePath, $template);
        $workbook = IOFactory::load($templatePath);
        $sheet = $workbook->getSheetByName('Input Program Lampau');
        $this->assertNotNull($sheet);
        $this->assertSame(HistoricalProgramExcelImport::TEMPLATE_HEADERS, $sheet->rangeToArray('A1:N1')[0]);
        $this->assertSame(DataValidation::TYPE_LIST, $sheet->getDataValidation('B2')->getType());
        $this->assertSame('=ProgramKerjaOptions', $sheet->getDataValidation('B2')->getFormula1());
        foreach (['F2', 'H2', 'J2'] as $cell) {
            $this->assertSame(DataValidation::TYPE_LIST, $sheet->getDataValidation($cell)->getType());
            $this->assertSame('"Ya,Tidak"', $sheet->getDataValidation($cell)->getFormula1());
        }
        $this->assertSame('"Selesai / Dilaksanakan,Berhenti"', $sheet->getDataValidation('N2')->getFormula1());
        $this->assertSame('Panduan', $workbook->getSheet(1)->getTitle());
        $guide = $workbook->getSheetByName('Panduan');
        $this->assertStringContainsString('14 kolom', (string) $guide?->getCell('A6')->getValue());
        $guideText = collect($guide?->toArray() ?? [])->flatten()->implode(' ');
        $this->assertStringContainsString('Kota Madiun', $guideText);
        $this->assertStringContainsString('nominal bantuan tunai', $guideText);
        $this->assertStringContainsString('dihitung di grafik serta report', $guideText);
        $this->assertStringNotContainsString('Nama Penerima Bantuan', $guideText);
        $this->assertStringNotContainsString('Nomor Rekening Penerima', $guideText);
        $referenceSheet = $workbook->getSheetByName('Daftar Program Kerja');
        $this->assertNotNull($referenceSheet);
        $this->assertSame(
            'Program Kerja Kesehatan [TPB 3]',
            $referenceSheet->getCell('A2')->getValue(),
        );
        $this->assertNotNull($workbook->getNamedRange('ProgramKerjaOptions'));
        $workbook->disconnectWorksheets();
        unlink($templatePath);

        $date = now()->subMonth()->format('Y-m-d');
        $rows = [
            $this->row('Program Sehat Historis', [
                1 => $this->programKerjaOption(),
                2 => $date,
                3 => 'Penerima Program Sehat',
                4 => 'Kota Madiun',
                5 => 'Ya',
                6 => '1000000',
                7 => 'Ya',
                8 => ' Tenda , Kursi ',
                9 => 'Ya',
                10 => 'Pelatihan Digital, Pendampingan ',
                11 => '1000000',
                12 => '520000',
            ]),
            $this->row('Program Dihentikan Historis', [
                1 => $this->programKerja->nama_program_kerja,
                2 => $date,
                3 => 'Penerima Program Berhenti',
                4 => 'Kab. Madiun',
                5 => 'Tidak',
                6 => '0',
                7 => 'Ya',
                8 => 'Banner',
                9 => 'Tidak',
                11 => '',
                12 => '200000',
                13 => 'Berhenti',
            ]),
            $this->row('Program Status Tidak Valid', [
                2 => $date,
                13 => 'Dibatalkan',
            ]),
            $this->row('Program Nilai Tidak Valid', [
                2 => $date,
                12 => 'Rp tidak valid',
            ]),
        ];

        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent(
                'program-lampau.xlsx',
                $this->xlsxContent($rows),
            ),
        ])->assertRedirect(route('admin.programs.import-lampau'))
            ->assertSessionHas('historical_import_result.imported', 2)
            ->assertSessionHas('historical_import_result.skipped', 0)
            ->assertSessionHas('historical_import_result.failed', 2);

        $this->get(route('admin.programs.import-lampau'))
            ->assertOk()
            ->assertSee('Program Status Tidak Valid')
            ->assertSee('Status Program harus Selesai')
            ->assertSee('Realisasi (Dana Valuasi) (Rp) harus berupa angka.');

        $program = Program::query()->where('nama_program', 'Program Sehat Historis')->firstOrFail();
        $this->assertSame($this->programKerja->id, $program->program_kerja_id);
        $this->assertSame('Penerima Program Sehat', $program->sasaran_program);
        $this->assertSame('Kota Madiun', $program->lokasi_program);
        $this->assertSame($this->pillar->id, $program->pillar_id);
        $this->assertSame('CID', $program->jenis_cid);
        $this->assertTrue($program->is_program_prioritas);
        $this->assertSame('Sosial', $program->kategori_program);
        $this->assertSame('TPB 3 — Kehidupan Sehat dan Sejahtera', $program->no_tpb);
        $this->assertSame($this->tpb->id, $program->tpb_dashboard_id);
        $this->assertSame('1520000.00', app(ProgramRealizationSummary::class)->forProgram($program)['total_realization']);
        $this->assertSame(4, $program->assistanceItems()->count());
        $this->assertSame(1000000, $program->nominal_uang_tunai);
        $this->assertSame(['uang_tunai', 'barang', 'jasa'], $program->jenis_bantuan);
        $this->assertSame(
            ['Tenda', 'Kursi', 'Pelatihan Digital', 'Pendampingan'],
            $program->assistanceItems()->orderBy('id')->pluck('nama_item')->all(),
        );
        $this->assertSame('1000000.00', $program->realisasi_bantuan_uang_tunai);
        $this->assertSame('520000.00', $program->nilai_valuasi_program);
        $stoppedProgram = Program::query()->where('nama_program', 'Program Dihentikan Historis')->firstOrFail();
        $this->assertSame('0.00', $stoppedProgram->realisasi_bantuan_uang_tunai);
    }

    public function test_legacy_goods_value_is_added_to_valuation_without_a_new_template_column(): void
    {
        $headers = [...HistoricalProgramExcelImport::TEMPLATE_HEADERS, 'Nilai Barang Bekas (Rp)'];
        $row = $this->row('Program Dengan Valuasi Historis', [
            1 => $this->programKerjaOption(),
            5 => 'Ya',
            6 => '100000',
            7 => 'Ya',
            8 => 'Barang',
            11 => '100000',
            12 => '300000',
        ]);
        $row[] = '200000';

        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent(
                'program-lampau.xlsx',
                $this->xlsxContent([$row], $headers),
            ),
        ])->assertRedirect(route('admin.programs.import-lampau'))
            ->assertSessionHas('historical_import_result.imported', 1)
            ->assertSessionHas('historical_import_result.failed', 0);

        $program = Program::query()->where('nama_program', 'Program Dengan Valuasi Historis')->firstOrFail();
        $summary = app(ProgramRealizationSummary::class)->forProgram($program);
        $this->assertSame('300000.00', $program->nilai_valuasi_program);
        $this->assertSame('200000.00', $program->nilai_uang_barang_bekas);
        $this->assertSame('500000.00', $summary['valuation_total']);
        $this->assertSame('600000.00', $summary['total_realization']);
    }

    public function test_program_kerja_exact_name_populates_derived_program_fields(): void
    {
        $economicPillar = Pillar::create([
            'name' => 'Ekonomi',
            'slug' => 'ekonomi',
            'color_hex' => '#f59e0b',
        ]);
        $tpb11 = TpbDashboard::query()->create([
            'nomor_tpb' => 'TPB 11',
            'nama_tpb' => 'Kota dan Permukiman Berkelanjutan',
        ]);
        $programKerja = $this->createProgramKerja([
            'pilar' => 'Ekonomi',
            'no_tpb' => 11,
            'nama_tpb' => 'Kota dan Permukiman Berkelanjutan',
            'nama_program_kerja' => 'Program Kerja Pengembangan UMK',
            'jenis_program' => 'PUMK',
            'prioritas_bidang' => null,
        ]);

        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent(
                'program-lampau.xlsx',
                $this->xlsxContent([
                    $this->row('Program UMK Historis', [
                        1 => $programKerja->nama_program_kerja,
                    ]),
                ]),
            ),
        ])->assertRedirect(route('admin.programs.import-lampau'))
            ->assertSessionHas('historical_import_result.imported', 1)
            ->assertSessionHas('historical_import_result.failed', 0);

        $program = Program::query()->where('nama_program', 'Program UMK Historis')->firstOrFail();
        $this->assertSame($programKerja->id, $program->program_kerja_id);
        $this->assertSame($economicPillar->id, $program->pillar_id);
        $this->assertSame('PUMK', $program->jenis_cid);
        $this->assertFalse($program->is_program_prioritas);
        $this->assertSame('Ekonomi', $program->kategori_program);
        $this->assertSame('TPB 11 — Kota dan Permukiman Berkelanjutan', $program->no_tpb);
        $this->assertSame($tpb11->id, $program->tpb_dashboard_id);
    }

    public function test_unknown_program_kerja_is_reported_for_the_import_row(): void
    {
        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent(
                'program-lampau.xlsx',
                $this->xlsxContent([
                    $this->row('Program Tanpa Acuan', [
                        1 => 'Program Kerja Tidak Terdaftar [TPB 3]',
                    ]),
                ]),
            ),
        ])->assertRedirect(route('admin.programs.import-lampau'))
            ->assertSessionHas('historical_import_result.imported', 0)
            ->assertSessionHas('historical_import_result.failed', 1)
            ->assertSessionHas('historical_import_result.rows.0.row', 2)
            ->assertSessionHas('historical_import_result.rows.0.column', 'Program Kerja')
            ->assertSessionHas('historical_import_result.rows.0.message', fn (string $message): bool => str_contains(
                $message,
                'tidak ditemukan di Program Kerja & RKA',
            ));

        $this->assertDatabaseMissing('programs', ['nama_program' => 'Program Tanpa Acuan']);
    }

    public function test_yes_assistance_flags_require_their_matching_details(): void
    {
        $rows = [
            $this->row('Program Tanpa Jumlah Uang', [5 => 'Ya', 6 => '']),
            $this->row('Program Tanpa Nama Barang', [7 => 'Ya', 8 => '']),
            $this->row('Program Tanpa Nama Jasa', [9 => 'Ya', 10 => '']),
        ];

        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent(
                'program-lampau.xlsx',
                $this->xlsxContent($rows),
            ),
        ])->assertRedirect(route('admin.programs.import-lampau'))
            ->assertSessionHas('historical_import_result.failed', 3)
            ->assertSessionHas('historical_import_result.rows.0.column', 'Jumlah Uang (Rp)')
            ->assertSessionHas('historical_import_result.rows.1.column', 'Nama Barang')
            ->assertSessionHas('historical_import_result.rows.2.column', 'Nama Jasa')
            ->assertSessionHas('historical_import_result.rows.0.message', fn (string $message): bool => str_contains($message, 'Bantuan Uang = Ya'))
            ->assertSessionHas('historical_import_result.rows.1.message', fn (string $message): bool => str_contains($message, 'Barang = Ya'))
            ->assertSessionHas('historical_import_result.rows.2.message', fn (string $message): bool => str_contains($message, 'Jasa = Ya'));

        $this->assertDatabaseMissing('programs', ['nama_program' => 'Program Tanpa Jumlah Uang']);
        $this->assertDatabaseMissing('programs', ['nama_program' => 'Program Tanpa Nama Barang']);
        $this->assertDatabaseMissing('programs', ['nama_program' => 'Program Tanpa Nama Jasa']);
    }

    public function test_duplicate_programs_with_the_same_name_date_and_realization_are_skipped(): void
    {
        $duplicateRow = $this->row('Program Duplikat Historis');
        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent(
                'program-lampau.xlsx',
                $this->xlsxContent([$duplicateRow, $duplicateRow]),
            ),
        ])->assertRedirect(route('admin.programs.import-lampau'))
            ->assertSessionHas('historical_import_result.imported', 1)
            ->assertSessionHas('historical_import_result.skipped', 1)
            ->assertSessionHas('historical_import_result.failed', 0)
            ->assertSessionHas('historical_import_result.rows.0.column', 'Nama Program, Tanggal Pelaksanaan, Nominal Total');

        $this->assertSame(1, Program::query()->where('nama_program', 'Program Duplikat Historis')->count());
    }

    public function test_import_accepts_xls_files_using_the_current_template(): void
    {
        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent(
                'program-lampau.xls',
                $this->xlsContent([$this->row('Program Excel Lama')]),
            ),
        ])->assertRedirect(route('admin.programs.import-lampau'))
            ->assertSessionHas('historical_import_result.imported', 1)
            ->assertSessionHas('historical_import_result.failed', 0);

        $this->assertDatabaseHas('programs', [
            'nama_program' => 'Program Excel Lama',
            'program_kerja_id' => $this->programKerja->id,
            'status' => 'selesai',
            'is_historical_import' => true,
        ]);
    }

    public function test_super_admin_can_open_the_historical_import_page(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($superAdmin, 'superadmin')
            ->get(route('superadmin.programs.import-lampau'))
            ->assertOk()
            ->assertSee('Download Template Excel')
            ->assertSee(route('superadmin.programs.import-lampau.template'));
    }

    public function test_imported_program_detail_accepts_archive_documents_without_changing_final_status(): void
    {
        Storage::fake('local');
        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent(
                'program-lampau.xlsx',
                $this->xlsxContent([$this->row('Program Arsip')]),
            ),
        ])->assertRedirect(route('admin.programs.import-lampau'));

        $program = Program::query()->where('nama_program', 'Program Arsip')->firstOrFail();
        $this->get(route('admin.programs.show', $program))
            ->assertOk()
            ->assertSee('Arsip Program Lampau')
            ->assertSee('Realisasi (Valuasi)');

        $this->post(route('admin.programs.archive-documents.store', $program), [
            'archive_names' => ['bast' => 'BAST Program Arsip'],
            'archive_documents' => ['bast' => UploadedFile::fake()->createWithContent('bast.pdf', 'file arsip')],
        ])->assertRedirect(route('admin.programs.show', $program))
            ->assertSessionHas('success');

        $program->refresh();
        $this->assertSame('selesai', $program->status);
        $document = $program->documents()->where('document_type', 'bast')->firstOrFail();
        $this->assertSame('BAST Program Arsip', $document->nama_dokumen);
        Storage::disk('local')->assertExists($document->file_path);
    }

    /**
     * @param array<int, string> $overrides
     * @return list<string>
     */
    private function row(string $name, array $overrides = []): array
    {
        $row = [
            $name,
            $this->programKerjaOption(),
            now()->subMonth()->format('Y-m-d'),
            'Penerima Historis',
            'Kota Madiun',
            'Tidak',
            '0',
            'Tidak',
            '',
            'Tidak',
            '',
            '0',
            '0',
            'Selesai / Dilaksanakan',
        ];
        foreach ($overrides as $index => $value) {
            $row[$index] = $value;
        }

        return array_values($row);
    }

    private function createProgramKerja(array $overrides = []): ProgramKerjaRka
    {
        return ProgramKerjaRka::query()->create(array_merge([
            'tahun' => (int) now()->subMonth()->format('Y'),
            'pilar' => 'Sosial',
            'no_tpb' => 3,
            'nama_tpb' => 'Kehidupan Sehat dan Sejahtera',
            'nama_program_kerja' => 'Program Kerja Kesehatan',
            'rka' => 1000000,
            'jenis_program' => 'CID',
            'prioritas_bidang' => 'Kesehatan',
            'is_csv' => false,
            'is_unggulan' => false,
        ], $overrides));
    }

    private function programKerjaOption(): string
    {
        return $this->programKerja->nama_program_kerja.' [TPB '.$this->programKerja->no_tpb.']';
    }

    /**
     * @param list<list<string>> $rows
     * @param list<string>|null $headers
     */
    private function xlsxContent(array $rows, ?array $headers = null): string
    {
        return $this->spreadsheetContent($rows, $headers ?? HistoricalProgramExcelImport::TEMPLATE_HEADERS, Xlsx::class);
    }

    /**
     * @param list<list<string>> $rows
     */
    private function xlsContent(array $rows): string
    {
        return $this->spreadsheetContent($rows, HistoricalProgramExcelImport::TEMPLATE_HEADERS, Xls::class);
    }

    /**
     * @param list<list<string>> $rows
     * @param list<string> $headers
     * @param class-string<Xlsx|Xls> $writerClass
     */
    private function spreadsheetContent(array $rows, array $headers, string $writerClass): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input Program Lampau');
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        ob_start();
        (new $writerClass($spreadsheet))->save('php://output');
        $contents = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return is_string($contents) ? $contents : '';
    }
}
