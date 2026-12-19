<?php

namespace Tests\Feature;

use App\Models\ProgramKerjaRka;
use App\Models\User;
use App\Services\ProgramKerjaRkaImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ProgramKerjaRkaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_program_kerja_and_rka_with_title_case_fields(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.tpb-rka.index'))
            ->assertOk()
            ->assertSee('<title>Program Kerja &amp; RKA', false)
            ->assertSeeText('Tambah Program Kerja & RKA')
            ->assertSeeText('Per Tahun')
            ->assertSee('type="number" name="no_tpb"', false)
            ->assertSee('placeholder="Contoh: 1"', false)
            ->assertSee('placeholder="Contoh: Tanpa Kemiskinan"', false)
            ->assertDontSee('data-tpb-name-map', false)
            ->assertDontSee('Pagu RKA (Rp)')
            ->assertDontSee('Realisasi (Rp)')
            ->assertDontSee('Simpan Pagu RKA')
            ->assertDontSee('name="bulan"', false);

        $this->post(route('admin.tpb-rka.program-kerja.store'), [
            'tahun' => 2026,
            'pilar' => 'pilar sosial utama',
            'no_tpb' => 4,
            'nama_tpb' => 'pendidikan berkualitas khusus',
            'nama_program_kerja' => 'bantuan alat sekolah',
            'rka' => '15000000',
            'jenis_program' => 'CID',
            'prioritas_bidang' => 'pendidikan vokasi',
            'is_csv' => '1',
            'is_unggulan' => '0',
        ])
            ->assertRedirect(route('admin.tpb-rka.index', ['tahun' => 2026]))
            ->assertSessionHas('success', 'Program Kerja & RKA berhasil ditambahkan.');

        $this->assertDatabaseHas('program_kerja_rka', [
            'tahun' => 2026,
            'pilar' => 'Pilar Sosial Utama',
            'no_tpb' => 4,
            'nama_tpb' => 'Pendidikan Berkualitas Khusus',
            'nama_program_kerja' => 'Bantuan Alat Sekolah',
            'rka' => 15000000,
            'jenis_program' => 'CID',
            'prioritas_bidang' => 'Pendidikan Vokasi',
            'is_csv' => true,
            'is_unggulan' => false,
            'created_by' => $admin->id,
        ]);

        $this->get(route('admin.tpb-rka.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSeeText('Bantuan Alat Sekolah')
            ->assertSeeText('Pendidikan Berkualitas Khusus')
            ->assertSeeText('Pendidikan Vokasi')
            ->assertSeeText('TOTAL RKA (Rp)')
            ->assertSeeText('Rp 15.000.000')
            ->assertSeeText('Download Template')
            ->assertSeeText('Edit')
            ->assertSeeText('Hapus')
            ->assertViewHas('programKerjaRows', fn ($rows): bool => $rows->count() === 1
                && $rows->first() instanceof ProgramKerjaRka);
    }

    public function test_template_has_the_nine_required_headers_in_order(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.tpb-rka.program-kerja.template'))
            ->assertOk()
            ->assertDownload('template-program-kerja-rka.xlsx');

        $path = tempnam(sys_get_temp_dir(), 'rka-template-');
        file_put_contents($path, $response->streamedContent());
        $spreadsheet = IOFactory::load($path);
        $headers = $spreadsheet->getActiveSheet()->rangeToArray('A1:I1', null, true, false, false)[0];
        $spreadsheet->disconnectWorksheets();
        unlink($path);

        $this->assertSame(ProgramKerjaRkaImport::HEADERS, $headers);
    }

    public function test_admin_can_import_xlsx_and_csv_rows_for_the_selected_year(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->actingAs($admin, 'admin');

        $xlsx = $this->xlsxContent([
            ProgramKerjaRkaImport::HEADERS,
            ['lingkungan', 4, 'pendidikan berkualitas', 'bantuan alat sekolah', 15000000, 'CID', 'pendidikan vokasi', 'Ya', 'Tidak'],
        ]);
        $this->post(route('admin.tpb-rka.program-kerja.import'), [
            'tahun' => 2026,
            'import_file' => UploadedFile::fake()->createWithContent('program-kerja.xlsx', $xlsx),
        ])->assertRedirect(route('admin.tpb-rka.index', ['tahun' => 2026]))
            ->assertSessionHas('success', '1 Program Kerja & RKA berhasil diimpor.');

        $this->post(route('admin.tpb-rka.program-kerja.import'), [
            'tahun' => 2027,
            'import_file' => UploadedFile::fake()->createWithContent(
                'program-kerja.csv',
                implode(',', ProgramKerjaRkaImport::HEADERS)."\nPendidikan,3,Kesehatan,bantuan kesehatan,2500000,NON CID,,Tidak,Ya\n"
            ),
        ])->assertRedirect(route('admin.tpb-rka.index', ['tahun' => 2027]))
            ->assertSessionHas('success', '1 Program Kerja & RKA berhasil diimpor.');

        $this->assertDatabaseHas('program_kerja_rka', [
            'tahun' => 2026,
            'pilar' => 'Lingkungan',
            'nama_program_kerja' => 'Bantuan Alat Sekolah',
            'rka' => 15000000,
            'is_csv' => true,
            'is_unggulan' => false,
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('program_kerja_rka', [
            'tahun' => 2027,
            'pilar' => 'Pendidikan',
            'nama_program_kerja' => 'Bantuan Kesehatan',
            'nama_tpb' => 'Kesehatan',
            'jenis_program' => 'NON CID',
            'is_csv' => false,
            'is_unggulan' => true,
        ]);
    }

    public function test_import_rejects_a_template_without_program_rows(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.tpb-rka.index'))
            ->post(route('admin.tpb-rka.program-kerja.import'), [
                'tahun' => 2026,
                'import_file' => UploadedFile::fake()->createWithContent(
                    'template.xlsx',
                    $this->xlsxContent([ProgramKerjaRkaImport::HEADERS])
                ),
            ])
            ->assertRedirect(route('admin.tpb-rka.index'))
            ->assertSessionHasErrors([
                'import_file' => 'File tidak berisi baris program kerja untuk diimpor.',
            ]);

        $this->assertDatabaseCount('program_kerja_rka', 0);
    }

    public function test_admin_can_edit_and_delete_a_program_kerja_row(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $programKerja = ProgramKerjaRka::query()->create([
            'tahun' => 2026,
            'pilar' => 'Sosial',
            'no_tpb' => 1,
            'nama_tpb' => 'Tanpa Kemiskinan',
            'nama_program_kerja' => 'Program Lama',
            'rka' => 1000000,
            'jenis_program' => 'CID',
            'prioritas_bidang' => null,
            'is_csv' => false,
            'is_unggulan' => false,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.tpb-rka.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('type="number" name="no_tpb"', false)
            ->assertSee('type="text" name="nama_tpb"', false)
            ->assertDontSee('data-tpb-name-map', false);

        $this->put(route('admin.tpb-rka.program-kerja.update', $programKerja), [
            'tahun' => 2026,
            'pilar' => 'pilar kesehatan',
            'no_tpb' => 3,
            'nama_tpb' => 'kehidupan sehat',
            'nama_program_kerja' => 'program baru',
            'rka' => '2500000',
            'jenis_program' => 'PUMK',
            'prioritas_bidang' => 'layanan kesehatan',
            'is_csv' => '1',
            'is_unggulan' => '1',
        ])
            ->assertRedirect(route('admin.tpb-rka.index', ['tahun' => 2026]))
            ->assertSessionHas('success', 'Program Kerja & RKA berhasil diperbarui.');

        $this->assertDatabaseHas('program_kerja_rka', [
            'id' => $programKerja->id,
            'pilar' => 'Pilar Kesehatan',
            'nama_tpb' => 'Kehidupan Sehat',
            'nama_program_kerja' => 'Program Baru',
            'rka' => 2500000,
            'prioritas_bidang' => 'Layanan Kesehatan',
            'is_csv' => true,
            'is_unggulan' => true,
        ]);

        $this->delete(route('admin.tpb-rka.program-kerja.destroy', $programKerja))
            ->assertRedirect(route('admin.tpb-rka.index', ['tahun' => 2026]))
            ->assertSessionHas('success', 'Program Kerja & RKA berhasil dihapus.');
        $this->assertDatabaseMissing('program_kerja_rka', ['id' => $programKerja->id]);
    }

    public function test_program_kerja_rejects_invalid_tpb_and_non_digit_rka(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.tpb-rka.index'))
            ->post(route('admin.tpb-rka.program-kerja.store'), [
                'tahun' => 2026,
                'pilar' => 'Sosial',
                'no_tpb' => 18,
                'nama_tpb' => 'TPB tidak valid',
                'nama_program_kerja' => 'Program Contoh',
                'rka' => 'Rp 1.000',
                'jenis_program' => 'CID',
                'prioritas_bidang' => '',
                'is_csv' => '0',
                'is_unggulan' => '0',
            ])
            ->assertRedirect(route('admin.tpb-rka.index'))
            ->assertSessionHasErrors(['no_tpb', 'rka']);

        $this->assertDatabaseCount('program_kerja_rka', 0);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function xlsxContent(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'rka-import-');
        (new Xlsx($spreadsheet))->save($path);
        $content = file_get_contents($path);
        unlink($path);
        $spreadsheet->disconnectWorksheets();

        return $content;
    }
}
