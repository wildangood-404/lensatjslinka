<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminProgramExcelImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Pillar $pillar;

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
        $this->actingAs($this->admin, 'admin');
    }

    public function test_admin_program_status_page_links_to_import_and_template_downloads(): void
    {
        $this->get(route('admin.programs.index'))
            ->assertOk()
            ->assertSee('Import Excel 2026')
            ->assertSee(route('admin.programs.import'));

        $response = $this->get(route('admin.programs.import.template'))
            ->assertOk()
            ->assertDownload('template-program-tjsl-2026.xlsx');

        $template = $response->streamedContent();
        $this->assertStringStartsWith('PK', $template);

        $this->from(route('admin.programs.import'))->post(route('admin.programs.import.store'), [
            'import_file' => UploadedFile::fake()->createWithContent('template.xlsx', $template),
        ])->assertRedirect(route('admin.programs.import'))
            ->assertSessionHasErrors([
                'import_file' => 'File tidak berisi baris program untuk diimpor.',
            ]);
    }

    public function test_import_creates_2026_programs_and_reports_row_errors_and_duplicates(): void
    {
        $rows = [
            $this->programRow('Program Sehat 2026', '2026-03-15', 'selesai', 'Ya'),
            $this->programRow('Program Tahun Salah', '2025-03-15', 'draft', 'Tidak'),
            $this->programRow('Program Status Salah', '2026-04-15', 'not_a_status', 'Tidak'),
            $this->programRow('Program Pilar Salah', '2026-04-20', 'draft', 'Tidak'),
            $this->programRow('Program Sehat 2026', '2026-03-15', 'selesai', 'Ya'),
        ];
        $rows[3][1] = 'Pilar Tidak Terdaftar';

        $this->post(route('admin.programs.import.store'), [
            'import_file' => UploadedFile::fake()->createWithContent('program-tjsl.xlsx', $this->xlsxContent($rows)),
        ])->assertRedirect(route('admin.programs.import'))
            ->assertSessionHas('import_result.imported', 1)
            ->assertSessionHas('import_result.skipped', 1)
            ->assertSessionHas('import_result.failed', 3);

        $this->get(route('admin.programs.import'))
            ->assertOk()
            ->assertSee('1 berhasil,')
            ->assertSee('1 dilewati,')
            ->assertSee('3 gagal.')
            ->assertSee('Tanggal Program harus berada pada tahun 2026.')
            ->assertSee('Status Program tidak dikenal')
            ->assertSee('Pilar tidak dikenal')
            ->assertSee('Program dengan nama dan tanggal tersebut sudah ada')
            ->assertSee('3</td>', false)
            ->assertSee('4</td>', false)
            ->assertSee('5</td>', false)
            ->assertSee('6</td>', false);

        $program = Program::query()->where('nama_program', 'Program Sehat 2026')->firstOrFail();
        $this->assertSame('2026-03-15', $program->tanggal_program->format('Y-m-d'));
        $this->assertSame($this->pillar->id, $program->pillar_id);
        $this->assertSame('selesai', $program->status);
        $this->assertSame('1500000.00', $program->rencana_anggaran);
        $this->assertSame('1250000.00', $program->realisasi_anggaran);
        $this->assertTrue($program->is_program_prioritas);
        $this->assertSame($this->admin->id, $program->created_by);
        $this->assertSame(1, Program::query()->count());
    }

    public function test_import_requires_an_xlsx_xls_or_csv_file(): void
    {
        $this->post(route('admin.programs.import.store'), [
            'import_file' => UploadedFile::fake()->createWithContent('program.txt', 'not a spreadsheet'),
        ])->assertSessionHasErrors('import_file');

        $this->assertSame(0, Program::query()->count());
    }

    /** @return list<string> */
    private function programRow(string $name, string $date, string $status, string $priority): array
    {
        return [
            $date,
            'Sosial',
            $name,
            'Deskripsi program untuk pengujian.',
            'Masyarakat penerima manfaat',
            'Kota Madiun',
            'Internal TJSL INKA',
            'Meningkatkan kesejahteraan masyarakat.',
            '1.500.000',
            '1.250.000',
            $status,
            $priority,
        ];
    }

    /** @param list<list<string>> $rows */
    private function xlsxContent(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Program TJSL 2026');
        $sheet->fromArray([
            'Tanggal Program',
            'Pilar',
            'Nama Program',
            'Deskripsi Program',
            'Sasaran Program',
            'Lokasi Program',
            'Mitra Program',
            'Tujuan Program',
            'Rencana Anggaran',
            'Realisasi Anggaran',
            'Status',
            'Prioritas',
        ], null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $contents = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return is_string($contents) ? $contents : '';
    }
}
