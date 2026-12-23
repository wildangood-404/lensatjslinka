<?php

namespace App\Services\AdminTjsl;

use App\Models\Program;
use App\Models\ProgramDocument;
use App\Models\ProgramPhoto;
use App\Services\ProgramRealizationSummary;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

final class ProgramArchiveDownload
{
    private const STAGE_FOLDERS = [
        'proposal' => '01_Tahap_1_Pengajuan_Proposal',
        'survei' => '02_Tahap_2_Verifikasi',
        'pengajuan' => '03_Tahap_3_Pengajuan',
        'pelaksanaan' => '04_Tahap_4_Pelaksanaan',
        'laporan_akhir' => '05_Tahap_5_Pelaporan_Akhir',
        'dokumentasi' => '05_Tahap_5_Pelaporan_Akhir',
    ];

    private const ARCHIVE_LABELS = [
        'bast' => 'BAST',
        'pist' => 'PIST',
        'laporan_akhir' => 'Laporan Kegiatan',
        'dokumentasi_kegiatan' => 'Dokumentasi Kegiatan',
    ];

    private const STATUS_LABELS = [
        'draft' => 'Draft',
        'pending_fase1' => 'Menunggu Review Proposal',
        'rejected_fase1' => 'Proposal Ditolak',
        'approved_fase1' => 'Proposal Disetujui',
        'pending_fase2' => 'Menunggu Review Verifikasi',
        'completed' => 'Selesai',
        'rejected_fase2' => 'BAST Ditolak',
        'menunggu_review_proposal' => 'Menunggu Review Pengajuan Proposal Program',
        'revisi' => 'Revisi Pengajuan Proposal Program',
        'proposal_approve' => 'Pengajuan Proposal Program Disetujui',
        'menunggu_review_survei' => 'Menunggu Review Verifikasi Program',
        'perbaikan' => 'Revisi Verifikasi Program',
        'survei_disetujui' => 'Verifikasi Program Disetujui',
        'tertunda' => 'Tertunda',
        'pelaksanaan' => 'Pelaksanaan',
        'kasbon_disetujui' => 'Kasbon Disetujui',
        'pelaksanaan_program' => 'Pelaksanaan Program',
        'kasbon_ditolak' => 'Kasbon Ditolak',
        'menunggu_review_laporan_akhir' => 'Menunggu Review Laporan Akhir',
        'revisi_laporan_akhir' => 'Revisi Laporan Akhir',
        'selesai' => 'Selesai',
        'berhenti' => 'Berhenti',
        'ditolak' => 'Ditolak',
    ];

    public function download(Program $program): BinaryFileResponse
    {
        if (! class_exists(ZipArchive::class)) {
            abort(503, 'Dukungan ZIP belum tersedia pada server.');
        }

        $program->loadMissing([
            'pillar',
            'programKerjaRka',
            'tpbDashboard',
            'creator',
            'documents',
            'photos',
            'logs.changer',
            'actualAssistanceItems',
        ]);

        $temporaryPath = tempnam(sys_get_temp_dir(), 'program-tjsl-');
        if ($temporaryPath === false) {
            throw new RuntimeException('File sementara untuk arsip program tidak dapat dibuat.');
        }

        $zip = new ZipArchive;
        $openResult = $zip->open($temporaryPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($openResult !== true) {
            $this->removeTemporaryFile($temporaryPath);
            throw new RuntimeException("Arsip ZIP program tidak dapat dibuat (kode {$openResult}).");
        }

        $includedFileCount = 0;
        $missingFiles = [];

        try {
            foreach (array_unique(array_values(self::STAGE_FOLDERS)) as $folder) {
                $this->addDirectory($zip, $folder);
            }
            $this->addDirectory($zip, '06_Arsip_Program_Lampau');

            foreach ($program->documents->sortBy('id') as $document) {
                if ($program->is_historical_import && isset(self::ARCHIVE_LABELS[$document->document_type])) {
                    $this->addDocument(
                        $zip,
                        $document,
                        '06_Arsip_Program_Lampau',
                        $missingFiles,
                        $includedFileCount,
                        self::ARCHIVE_LABELS[$document->document_type],
                    );

                    continue;
                }

                $this->addDocument(
                    $zip,
                    $document,
                    $this->stageFolder($document),
                    $missingFiles,
                    $includedFileCount,
                );
            }

            foreach ($program->photos->sortBy('id') as $photo) {
                $this->addPhoto($zip, $photo, $missingFiles, $includedFileCount);
            }

            $summary = view('admin.programs.download-summary', [
                'program' => $program,
                'realization' => app(ProgramRealizationSummary::class)->forProgram($program),
                'hasRealizationBreakdown' => $program->realisasi_bantuan_uang_tunai !== null
                    || $program->nilai_uang_barang_bekas !== null
                    || $program->nilai_valuasi_program !== null
                    || $program->actualAssistanceItems->isNotEmpty(),
                'statusHistory' => $program->logs->sortBy('created_at'),
                'statusLabels' => self::STATUS_LABELS,
                'includedFileCount' => $includedFileCount,
                'missingFiles' => array_values(array_unique($missingFiles)),
            ])->render();

            if (! $zip->addFromString('00_Ringkasan_Program.html', $summary)) {
                throw new RuntimeException('Ringkasan program gagal dimasukkan ke arsip ZIP.');
            }

            if (! $zip->close()) {
                throw new RuntimeException('Arsip ZIP program gagal disimpan.');
            }
        } catch (Throwable $exception) {
            $zip->close();
            $this->removeTemporaryFile($temporaryPath);
            throw $exception;
        }

        $slug = substr(Str::slug($program->nama_program, '_') ?: 'program', 0, 80);
        $filename = "Program_TJSL_{$program->id}_{$slug}.zip";

        return response()->download($temporaryPath, $filename, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store, max-age=0',
        ])->deleteFileAfterSend(true);
    }

    private function addDirectory(ZipArchive $zip, string $folder): void
    {
        if (! $zip->addEmptyDir($folder)) {
            throw new RuntimeException("Folder {$folder} gagal ditambahkan ke arsip ZIP.");
        }
    }

    /**
     * @param  array<int, string>  $missingFiles
     */
    private function addDocument(
        ZipArchive $zip,
        ProgramDocument $document,
        string $folder,
        array &$missingFiles,
        int &$includedFileCount,
        ?string $label = null,
    ): void {
        $this->addStoredFile(
            $zip,
            'local',
            $document->file_path,
            $folder,
            $document->id,
            $label ?: $document->nama_dokumen,
            $document->nama_file_asli ?: basename(str_replace('\\', '/', $document->file_path)),
            $missingFiles,
            $includedFileCount,
        );
    }

    /**
     * @param  array<int, string>  $missingFiles
     */
    private function addPhoto(
        ZipArchive $zip,
        ProgramPhoto $photo,
        array &$missingFiles,
        int &$includedFileCount,
    ): void {
        $this->addStoredFile(
            $zip,
            'public',
            $photo->file_path,
            '02_Tahap_2_Verifikasi/Foto_Dokumentasi',
            $photo->id,
            $photo->caption ?: 'Foto Verifikasi',
            basename(str_replace('\\', '/', $photo->file_path)),
            $missingFiles,
            $includedFileCount,
        );
    }

    /**
     * @param  array<int, string>  $missingFiles
     */
    private function addStoredFile(
        ZipArchive $zip,
        string $diskName,
        string $path,
        string $folder,
        int $id,
        string $label,
        string $originalName,
        array &$missingFiles,
        int &$includedFileCount,
    ): void {
        $relativePath = $this->safeStoragePath($path);
        $disk = Storage::disk($diskName);

        if (! $disk->exists($relativePath)) {
            $missingFiles[] = trim($label.' ('.$originalName.')');

            return;
        }

        $entryName = $folder.'/'.$id.'_'.$this->safeEntryFilename($label, $originalName);
        if (! $zip->addFile($disk->path($relativePath), $entryName)) {
            throw new RuntimeException("Berkas {$label} gagal dimasukkan ke arsip ZIP.");
        }

        $includedFileCount++;
    }

    private function stageFolder(ProgramDocument $document): string
    {
        if ($document->document_type === 'bast' && in_array($document->kategori_tahap, ['proposal', 'laporan_akhir'], true)) {
            return self::STAGE_FOLDERS['survei'];
        }

        if (isset(self::STAGE_FOLDERS[$document->kategori_tahap])) {
            return self::STAGE_FOLDERS[$document->kategori_tahap];
        }

        if (in_array($document->document_type, [
            'proposal_pengajuan_program',
            'surat_penawaran_balasan',
            'bukti_penjajakan',
            'kajian_kelayakan',
            'kajian_mitigasi_risiko',
            'perjanjian_kerja_sama',
        ], true)) {
            return self::STAGE_FOLDERS['proposal'];
        }

        if (in_array($document->document_type, ['bast', 'kelengkapan_survei', 'dokumentasi_verifikasi'], true)) {
            return self::STAGE_FOLDERS['survei'];
        }

        if (in_array($document->document_type, [
            'laporan_akhir',
            'pist',
            'dokumentasi_kegiatan',
            'foto_kegiatan',
        ], true)) {
            return self::STAGE_FOLDERS['laporan_akhir'];
        }

        return self::STAGE_FOLDERS['laporan_akhir'].'/Dokumen_Tahap_Tidak_Dikenal';
    }

    private function safeStoragePath(string $path): string
    {
        $normalized = str_replace('\\', '/', $path);
        if (
            $normalized === ''
            || str_starts_with($normalized, '/')
            || preg_match('/^[A-Za-z]:/', $normalized) === 1
            || str_contains($normalized, "\0")
            || preg_match('~(^|/)\.\.?($|/)~', $normalized) === 1
        ) {
            throw new RuntimeException('Path berkas program tidak valid.');
        }

        return $normalized;
    }

    private function safeEntryFilename(string $label, string $originalName): string
    {
        $originalName = basename(str_replace('\\', '/', $originalName));
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $filename = pathinfo($originalName, PATHINFO_FILENAME);
        $safeLabel = $this->safeSegment($label);
        $safeFilename = substr($this->safeSegment($filename), 0, 80);
        $safeExtension = $extension === '' ? '' : '.'.substr($this->safeSegment($extension), 0, 12);

        return $safeLabel.'_'.$safeFilename.$safeExtension;
    }

    private function safeSegment(string $value): string
    {
        $value = Str::ascii($value);
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $value);
        $safe = trim((string) $safe, '._-');

        return $safe === '' ? 'berkas' : $safe;
    }

    private function removeTemporaryFile(string $path): void
    {
        if (is_file($path) && ! unlink($path)) {
            throw new RuntimeException('File sementara arsip program gagal dihapus.');
        }
    }
}
