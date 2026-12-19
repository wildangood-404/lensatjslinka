<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramActualAssistanceItem;
use App\Models\TpbDashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProgramCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_edit_program_and_manage_actual_assistance_with_synced_totals(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 8', 'nama_tpb' => 'Pekerjaan Layak']);
        $program = $this->program($admin, $pillar);
        $program->tpbAllocations()->create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 1000,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.programs.show', $program))
            ->assertOk()
            ->assertSee('Edit Program')
            ->assertDontSee('name="pillar_id"', false)
            ->assertSee('Hapus Program')
            ->assertSee('Kembali ke Status Program')
            ->assertSee('+ Tambah Realisasi Barang / Jasa')
            ->assertSee(route('admin.programs.destroy', $program), false)
            ->assertDontSee('Alokasi Anggaran per TPB')
            ->assertDontSee('Masukkan alokasi rencana dan realisasi secara manual.')
            ->assertDontSee('Tambah TPB')
            ->assertDontSee('Simpan Alokasi TPB')
            ->assertDontSee('Nilai Uang Barang Bekas');

        $this->assertDatabaseHas('program_tpb_allocations', [
            'program_id' => $program->id,
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 1000,
        ]);

        $this->get(route('admin.programs.edit', $program))
            ->assertOk()
            ->assertDontSee('name="pillar_id"', false)
            ->assertSee('CID / NON CID')
            ->assertSee('Bidang Prioritas / Jenis Program TPB')
            ->assertSee('Realisasi (Dana TJSL) (Rp)')
            ->assertSee('Realisasi (Valuasi) (Rp)')
            ->assertDontSee('Nilai Uang Barang Bekas');

        $program->update(['is_program_prioritas' => true]);
        $this->put(route('admin.programs.update', $program), [
            'admin_full_edit' => '1',
            'nama_program' => 'Program Diperbarui',
            'deskripsi_program' => 'Deskripsi diperbarui',
            'tpb_dashboard_id' => $tpb->id,
            'jenis_cid' => 'CID',
            'jenis_program_tpb' => 'Pendidikan',
            'tanggal_program' => '2026-03-10',
            'lokasi_program' => 'Madiun',
            'status' => 'selesai',
            'rencana_anggaran' => '1.000.000',
            'realisasi_bantuan_uang_tunai' => '1.000',
            'nilai_valuasi_program' => '700',
            'nilai_uang_barang_bekas' => '200',
            'catatan_terakhir' => 'Catatan diperbarui',
        ])
            ->assertRedirect(route('admin.programs.show', $program))
            ->assertSessionHas('success', 'Perubahan data program berhasil disimpan.');

        $program->refresh();
        $this->assertSame('Program Diperbarui', $program->nama_program);
        $this->assertSame($pillar->id, $program->pillar_id);
        $this->assertSame($tpb->id, $program->tpb_dashboard_id);
        $this->assertSame('CID', $program->jenis_cid);
        $this->assertTrue($program->is_program_prioritas);
        $this->assertSame('selesai', $program->status);
        $this->assertSame('500.00', $program->nilai_valuasi_program);
        $this->assertSame('200.00', $program->nilai_uang_barang_bekas);
        $this->assertSame('1700.00', $program->nilai_program_realisasi);
        $this->assertDatabaseHas('program_logs', [
            'program_id' => $program->id,
            'from_status' => 'pelaksanaan',
            'to_status' => 'selesai',
        ]);

        $this->post(route('admin.programs.actual-assistance.store', $program), [
            'tipe' => 'barang',
            'nama_item' => 'Paket alat',
            'jumlah' => '2 paket',
            'nominal' => '2.500',
            'tanggal_keluar' => '2026-03-12',
            'keterangan' => 'Realisasi awal',
        ])
            ->assertRedirect(route('admin.programs.show', $program).'#stage-5')
            ->assertSessionHas('success');

        $item = ProgramActualAssistanceItem::query()->where('program_id', $program->id)->firstOrFail();
        $program->refresh();
        $this->assertSame('3700.00', $program->nilai_program_realisasi);

        $this->put(route('admin.programs.actual-assistance.update', [$program, $item]), [
            'tipe' => 'jasa',
            'nama_item' => 'Pelatihan',
            'jumlah' => '1 hari',
            'nominal' => '3.000',
            'tanggal_keluar' => '2026-03-13',
            'keterangan' => 'Realisasi diperbarui',
        ])
            ->assertRedirect(route('admin.programs.show', $program).'#stage-5')
            ->assertSessionHas('success');

        $item->refresh();
        $program->refresh();
        $this->assertSame('jasa', $item->tipe);
        $this->assertSame('4200.00', $program->nilai_program_realisasi);

        $this->delete(route('admin.programs.actual-assistance.destroy', [$program, $item]))
            ->assertRedirect(route('admin.programs.show', $program).'#stage-5')
            ->assertSessionHas('success');

        $program->refresh();
        $this->assertSame('1200.00', $program->nilai_program_realisasi);
        $this->assertDatabaseMissing('program_actual_assistance_items', ['id' => $item->id]);
        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Report Program TJSL');
    }

    public function test_admin_can_delete_a_program_after_confirmation_submission(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $program = $this->program($admin, $pillar);
        $documentPath = "programs/{$program->id}/documents/attachment.pdf";
        Storage::disk('local')->put($documentPath, 'test document');
        $program->documents()->create([
            'document_type' => 'lainnya',
            'kategori_tahap' => 'dokumentasi',
            'nama_dokumen' => 'Lampiran',
            'nama_file_asli' => 'attachment.pdf',
            'file_path' => $documentPath,
            'uploaded_at' => now(),
        ]);
        $item = $program->actualAssistanceItems()->create([
            'tipe' => 'barang',
            'nama_item' => 'Barang pendukung',
            'nominal' => 100,
        ]);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.programs.destroy', $program))
            ->assertRedirect(route('admin.programs.index'))
            ->assertSessionHas('success', 'Program dan seluruh data pendukung terkait berhasil dihapus.');

        $this->assertDatabaseMissing('programs', ['id' => $program->id]);
        $this->assertDatabaseMissing('program_actual_assistance_items', ['id' => $item->id]);
        $this->assertDatabaseMissing('program_documents', ['file_path' => $documentPath]);
        Storage::disk('local')->assertMissing($documentPath);
        $this->get(route('admin.programs.index'))
            ->assertOk()
            ->assertSee('Program dan seluruh data pendukung terkait berhasil dihapus.');
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    private function program(User $admin, Pillar $pillar): Program
    {
        return Program::create([
            'slug' => 'admin-crud-'.uniqid(),
            'pillar_id' => $pillar->id,
            'nama_program' => 'Program Awal',
            'deskripsi_program' => 'Deskripsi awal',
            'sasaran_program' => 'Penerima manfaat',
            'lokasi_program' => 'Madiun',
            'mitra_program' => 'Internal TJSL INKA',
            'tanggal_program' => '2026-03-01',
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 1000,
            'realisasi_bantuan_uang_tunai' => 1000,
            'nilai_valuasi_program' => 500,
            'tujuan_program' => 'Tujuan program',
            'status' => 'pelaksanaan',
            'created_by' => $admin->id,
        ]);
    }
}
