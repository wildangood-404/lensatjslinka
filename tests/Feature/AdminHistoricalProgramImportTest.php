<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\TpbDashboard;
use App\Models\User;
use App\Services\AdminTjsl\HistoricalProgramExcelImport;
use App\Services\ProgramRealizationSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            'nomor_tpb' => 'TPB-03',
            'nama_tpb' => 'Kehidupan Sehat dan Sejahtera',
        ]);

        $this->actingAs($this->admin, 'admin');
    }

    public function test_admin_can_download_template_and_import_completed_historical_programs(): void
    {
        $this->get(route('admin.programs.import-lampau'))
            ->assertOk()
            ->assertSee('Input Program Lampau')
            ->assertSee('Download Template Excel');

        $template = $this->get(route('admin.programs.import-lampau.template'))
            ->assertOk()
            ->assertDownload('template-program-lampau.xlsx')
            ->streamedContent();
        $this->assertStringStartsWith('PK', $template);

        $date = now()->subMonth()->format('Y-m-d');
        $rows = [
            [
                'Program Sehat Historis', 'Program dukungan layanan kesehatan.', $date, 'PKS',
                'Proposal TJSL', 'Sosial', 'TPB-03', 'Ya',
                'Bantuan Uang Tunai, Barang, Jasa', "Barang: Tenda\nJasa: Pelatihan",
                '1000000', '500000', '20000', 'Siti Penerima', '001234567890',
                'Selesai / Dilaksanakan',
            ],
            [
                'Program Dihentikan Historis', 'Program historis yang dihentikan.', $date, 'NON PKS',
                'External (Stakeholder)', 'Sosial', '', 'Tidak',
                'Barang', 'Banner', '', '200000', '', '', '',
                'Berhenti',
            ],
            [
                'Program Status Tidak Valid', 'Program dengan status invalid.', $date, 'PKS',
                'Proposal TJSL', 'Sosial', '', 'Tidak',
                'Bantuan Uang Tunai', '', '100000', '', '', '', '',
                'Dibatalkan',
            ],
            [
                'Program Nilai Tidak Valid', 'Program dengan nilai invalid.', $date, 'PKS',
                'Proposal TJSL', 'Sosial', '', 'Tidak',
                'Bantuan Uang Tunai', '', '100000', '', 'Rp tidak valid', '', '',
                'Selesai / Dilaksanakan',
            ],
        ];

        $this->from(route('admin.programs.import-lampau'))->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent('program-lampau.xlsx', $this->xlsxContent($rows)),
        ])->assertRedirect(route('admin.programs.import-lampau'))
            ->assertSessionHas('historical_import_result.imported', 2)
            ->assertSessionHas('historical_import_result.skipped', 0)
            ->assertSessionHas('historical_import_result.failed', 2);

        $this->get(route('admin.programs.import-lampau'))
            ->assertOk()
            ->assertSee('Berhasil diimpor')
            ->assertSee('Dilewati')
            ->assertSee('Gagal')
            ->assertSee('Status Akhir Program harus Selesai')
            ->assertSee('Nilai Barang Bekas harus berupa angka.');

        $program = Program::query()->where('nama_program', 'Program Sehat Historis')->firstOrFail();
        $this->assertSame('selesai', $program->status);
        $this->assertTrue($program->is_historical_import);
        $this->assertSame($this->admin->id, $program->created_by);
        $this->assertSame('Siti Penerima', $program->nama_pemilik_rekening);
        $this->assertSame('001234567890', $program->nomor_rekening);
        $this->assertSame($this->tpb->id, $program->tpb_dashboard_id);
        $this->assertSame(['uang_tunai', 'barang', 'jasa'], $program->jenis_bantuan);
        $this->assertDatabaseHas('program_tpb_allocations', [
            'program_id' => $program->id,
            'tpb_dashboard_id' => $this->tpb->id,
            'tahun' => (int) substr($date, 0, 4),
            'realisasi_anggaran' => '1520000.00',
        ]);

        $summary = app(ProgramRealizationSummary::class)->forProgram($program);
        $this->assertSame('1000000.00', $summary['cash_real']);
        $this->assertSame('520000.00', $summary['valuation_total']);
        $this->assertSame('1520000.00', $summary['total_realization']);
        $this->assertSame(2, $program->assistanceItems()->count());

        $stopped = Program::query()->where('nama_program', 'Program Dihentikan Historis')->firstOrFail();
        $this->assertSame('berhenti', $stopped->status);
        $this->assertTrue($stopped->is_historical_import);

        $this->get(route('admin.programs.index'))
            ->assertOk()
            ->assertSee('Program Sehat Historis')
            ->assertSee('Program Dihentikan Historis');
        $this->get(route('admin.report-program', ['tahun' => (int) substr($date, 0, 4)]))
            ->assertOk()
            ->assertSee('Program Sehat Historis')
            ->assertSee('Program Dihentikan Historis')
            ->assertSee('Tenda')
            ->assertSee('Pelatihan');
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

    public function test_import_accepts_legacy_xls_files(): void
    {
        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent('program-lampau.xls', $this->xlsContent([
                [
                    'Program Excel Lama', 'Program historis dari Excel lama.', now()->subMonth()->format('Y-m-d'),
                    'NON PKS', 'External (Stakeholder)', 'Sosial', '', 'Tidak', 'Barang', 'Tenda',
                    '', '100000', '', '', '', 'Berhenti',
                ],
            ])),
        ])->assertRedirect(route('admin.programs.import-lampau'))
            ->assertSessionHas('historical_import_result.imported', 1)
            ->assertSessionHas('historical_import_result.failed', 0);

        $this->assertDatabaseHas('programs', [
            'nama_program' => 'Program Excel Lama',
            'status' => 'berhenti',
            'is_historical_import' => true,
        ]);
    }

    public function test_imported_program_detail_accepts_archive_documents_without_changing_final_status(): void
    {
        Storage::fake('local');
        $date = now()->subMonth()->format('Y-m-d');
        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent('program-lampau.xlsx', $this->xlsxContent([
                [
                    'Program Arsip', 'Program lama untuk arsip.', $date, 'NON PKS',
                    'Proposal TJSL', 'Sosial', '', 'Tidak', 'Barang', 'Tenda',
                    '', '300000', '', '', '', 'Selesai / Dilaksanakan',
                ],
            ])),
        ])->assertRedirect(route('admin.programs.import-lampau'));

        $program = Program::query()->where('nama_program', 'Program Arsip')->firstOrFail();
        $this->get(route('admin.programs.show', $program))
            ->assertOk()
            ->assertSee('Arsip Program Lampau')
            ->assertSee('Nilai Valuasi');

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

    public function test_non_historical_program_cannot_use_archive_upload(): void
    {
        $this->post(route('admin.programs.import-lampau.store'), [
            'import_file' => UploadedFile::fake()->createWithContent('program-lampau.xlsx', $this->xlsxContent([
                [
                    'Program Bukan Arsip', 'Program historis untuk pengujian.', now()->subMonth()->format('Y-m-d'),
                    'NON PKS', 'Proposal TJSL', 'Sosial', '', 'Tidak', 'Barang', 'Tenda',
                    '', '300000', '', '', '', 'Selesai / Dilaksanakan',
                ],
            ])),
        ])->assertRedirect(route('admin.programs.import-lampau'));
        $program = Program::query()->where('nama_program', 'Program Bukan Arsip')->firstOrFail();
        $program->update(['is_historical_import' => false]);

        $this->post(route('admin.programs.archive-documents.store', $program), [
            'archive_documents' => ['bast' => UploadedFile::fake()->createWithContent('bast.pdf', 'file arsip')],
        ])->assertForbidden();
    }

    /** @param list<list<string>> $rows */
    private function xlsxContent(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input Program Lampau');
        $sheet->fromArray(HistoricalProgramExcelImport::TEMPLATE_HEADERS, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $contents = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return is_string($contents) ? $contents : '';
    }

    /** @param list<list<string>> $rows */
    private function xlsContent(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input Program Lampau');
        $sheet->fromArray(HistoricalProgramExcelImport::TEMPLATE_HEADERS, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        ob_start();
        (new Xls($spreadsheet))->save('php://output');
        $contents = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return is_string($contents) ? $contents : '';
    }
}
