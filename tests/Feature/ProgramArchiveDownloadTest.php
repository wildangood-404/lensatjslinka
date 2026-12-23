<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class ProgramArchiveDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_downloads_program_summary_and_all_stage_and_archive_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = $this->admin();
        $program = $this->program($admin, true);

        $proposalPath = "programs/{$program->id}/documents/proposal.pdf";
        $bastPath = "programs/{$program->id}/documents/bast.pdf";
        $archiveBastPath = "programs/{$program->id}/documents/archive-bast.pdf";
        $reportPath = "programs/{$program->id}/documents/report.pdf";
        $pistPath = "programs/{$program->id}/documents/pist.pdf";
        $activityPath = "programs/{$program->id}/documents/activity.pdf";
        $photoPath = "programs/{$program->id}/photos/photo.jpg";

        foreach ([$proposalPath, $bastPath, $archiveBastPath, $reportPath, $pistPath, $activityPath] as $path) {
            Storage::disk('local')->put($path, 'document');
        }
        Storage::disk('public')->put($photoPath, 'photo');

        $program->documents()->create([
            'document_type' => 'lainnya',
            'kategori_tahap' => 'proposal',
            'nama_dokumen' => 'Proposal',
            'nama_file_asli' => '../../proposal.pdf',
            'file_path' => $proposalPath,
            'uploaded_at' => now(),
        ]);
        $program->documents()->create([
            'document_type' => 'bast',
            'kategori_tahap' => 'proposal',
            'nama_dokumen' => 'BAST Verifikasi',
            'nama_file_asli' => 'bast.pdf',
            'file_path' => $bastPath,
            'uploaded_at' => now(),
        ]);
        $program->documents()->create([
            'document_type' => 'bast',
            'kategori_tahap' => 'pelaksanaan',
            'nama_dokumen' => 'BAST Arsip',
            'nama_file_asli' => 'archive-bast.pdf',
            'file_path' => $archiveBastPath,
            'uploaded_at' => now(),
        ]);
        $program->documents()->create([
            'document_type' => 'laporan_akhir',
            'kategori_tahap' => 'laporan_akhir',
            'nama_dokumen' => 'Laporan Akhir',
            'nama_file_asli' => 'report.pdf',
            'file_path' => $reportPath,
            'uploaded_at' => now(),
        ]);
        $program->documents()->create([
            'document_type' => 'pist',
            'kategori_tahap' => 'laporan_akhir',
            'nama_dokumen' => 'PIST',
            'nama_file_asli' => 'pist.pdf',
            'file_path' => $pistPath,
            'uploaded_at' => now(),
        ]);
        $program->documents()->create([
            'document_type' => 'dokumentasi_kegiatan',
            'kategori_tahap' => 'dokumentasi',
            'nama_dokumen' => 'Dokumentasi Kegiatan',
            'nama_file_asli' => 'activity.pdf',
            'file_path' => $activityPath,
            'uploaded_at' => now(),
        ]);
        $program->photos()->create([
            'file_path' => $photoPath,
            'caption' => 'Foto Verifikasi',
            'is_cover' => true,
            'order' => 1,
        ]);
        ProgramLog::create([
            'program_id' => $program->id,
            'from_status' => 'draft',
            'to_status' => 'selesai',
            'changed_by' => $admin->id,
            'catatan' => 'Riwayat perubahan untuk tes',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.programs.show', $program))
            ->assertOk()
            ->assertSee('Unduh Semua Data')
            ->assertSee(route('admin.programs.download-all', $program), false);

        $response = $this->get(route('admin.programs.download-all', $program))
            ->assertDownload("Program_TJSL_{$program->id}_program_arsip.zip");
        [$entries, $summary] = $this->readArchive($response);

        $this->assertContains('00_Ringkasan_Program.html', $entries);
        $this->assertTrue($this->hasEntryStartingWith($entries, '01_Tahap_1_Pengajuan_Proposal/'));
        $this->assertTrue($this->hasEntryStartingWith($entries, '02_Tahap_2_Verifikasi/'));
        $this->assertTrue($this->hasEntryStartingWith($entries, '03_Tahap_3_Pengajuan/'));
        $this->assertTrue($this->hasEntryStartingWith($entries, '04_Tahap_4_Pelaksanaan/'));
        $this->assertTrue($this->hasEntryStartingWith($entries, '05_Tahap_5_Pelaporan_Akhir/'));
        $this->assertTrue($this->hasEntryStartingWith($entries, '06_Arsip_Program_Lampau/'));
        $this->assertTrue($this->hasEntryStartingWith($entries, '02_Tahap_2_Verifikasi/Foto_Dokumentasi/'));
        $this->assertSame(
            1,
            count(array_filter($entries, fn (string $entry): bool => str_contains($entry, 'proposal.pdf'))),
        );
        foreach ($entries as $entry) {
            $this->assertFalse(str_contains($entry, '../'));
        }
        $this->assertStringContainsString('Program Arsip', $summary);
        $this->assertStringContainsString('Rp 5.000', $summary);
        $this->assertStringContainsString('Rp 1.500', $summary);
        $this->assertStringContainsString('Riwayat perubahan untuk tes', $summary);
        $this->assertStringContainsString('7 berkas disertakan', $summary);
    }

    public function test_admin_can_download_summary_when_program_has_no_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = $this->admin();
        $program = $this->program($admin);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.programs.download-all', $program))
            ->assertDownload("Program_TJSL_{$program->id}_program_arsip.zip");
        [$entries, $summary] = $this->readArchive($response);

        $this->assertContains('00_Ringkasan_Program.html', $entries);
        $this->assertStringContainsString('0 berkas disertakan', $summary);
        $this->assertStringContainsString('ringkasan program tetap disertakan', $summary);
    }

    public function test_missing_stored_files_are_reported_without_blocking_download(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = $this->admin();
        $program = $this->program($admin);
        $program->documents()->create([
            'document_type' => 'lainnya',
            'kategori_tahap' => 'proposal',
            'nama_dokumen' => 'Proposal Lama',
            'nama_file_asli' => 'proposal-lama.pdf',
            'file_path' => "programs/{$program->id}/documents/missing.pdf",
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.programs.download-all', $program))
            ->assertDownload("Program_TJSL_{$program->id}_program_arsip.zip");
        [, $summary] = $this->readArchive($response);

        $this->assertStringContainsString('Berkas berikut tercatat tetapi tidak ditemukan', $summary);
        $this->assertStringContainsString('proposal-lama.pdf', $summary);
        $this->assertStringContainsString('0 berkas disertakan', $summary);
    }

    public function test_regular_bast_document_is_grouped_under_verification(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = $this->admin();
        $program = $this->program($admin);
        $path = "programs/{$program->id}/documents/bast.pdf";
        Storage::disk('local')->put($path, 'bast');
        $program->documents()->create([
            'document_type' => 'bast',
            'kategori_tahap' => 'proposal',
            'nama_dokumen' => 'BAST',
            'nama_file_asli' => 'bast.pdf',
            'file_path' => $path,
            'uploaded_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.programs.download-all', $program))
            ->assertDownload("Program_TJSL_{$program->id}_program_arsip.zip");
        [$entries] = $this->readArchive($response);

        $verificationFiles = array_filter(
            $entries,
            fn (string $entry): bool => str_starts_with($entry, '02_Tahap_2_Verifikasi/')
                && ! str_ends_with($entry, '/'),
        );
        $archiveFiles = array_filter(
            $entries,
            fn (string $entry): bool => str_starts_with($entry, '06_Arsip_Program_Lampau/')
                && ! str_ends_with($entry, '/'),
        );

        $this->assertCount(1, $verificationFiles);
        $this->assertCount(0, $archiveFiles);
    }

    public function test_admin_cannot_download_another_admins_program_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $owner = $this->admin();
        $otherAdmin = $this->admin();
        $program = $this->program($owner);

        $this->actingAs($otherAdmin, 'admin')
            ->get(route('admin.programs.download-all', $program))
            ->assertForbidden();
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    private function program(User $admin, bool $historical = false): Program
    {
        $pillar = Pillar::create([
            'name' => 'Sosial',
            'slug' => 'sosial-'.uniqid(),
            'color_hex' => '#2563eb',
        ]);

        return Program::create([
            'slug' => 'program-arsip-'.uniqid(),
            'pillar_id' => $pillar->id,
            'nama_program' => 'Program Arsip',
            'deskripsi_program' => 'Deskripsi program',
            'sasaran_program' => 'Penerima manfaat',
            'lokasi_program' => 'Madiun',
            'mitra_program' => 'Mitra TJSL',
            'nama_mitra' => 'Mitra TJSL',
            'tanggal_program' => '2026-03-01',
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 1500,
            'realisasi_bantuan_uang_tunai' => 1000,
            'nilai_valuasi_program' => 500,
            'tujuan_program' => 'Tujuan program',
            'status' => $historical ? 'selesai' : 'pelaksanaan',
            'is_historical_import' => $historical,
            'created_by' => $admin->id,
        ]);
    }

    /**
     * @return array{0: array<int, string>, 1: string}
     */
    private function readArchive(TestResponse $response): array
    {
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;

        try {
            $this->assertTrue($zip->open($path) === true);
            $entries = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entries[] = $zip->getNameIndex($index);
            }

            $summary = $zip->getFromName('00_Ringkasan_Program.html');
            $this->assertIsString($summary);

            return [$entries, $summary];
        } finally {
            $zip->close();
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    /**
     * @param  array<int, string>  $entries
     */
    private function hasEntryStartingWith(array $entries, string $prefix): bool
    {
        foreach ($entries as $entry) {
            if (str_starts_with($entry, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
