<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class LensaResetDummy extends Command
{
    protected $signature = 'lensa:reset-dummy
        {--force : Apply the reset after reviewing the dry-run summary}
        {--confirm= : Must exactly match the active database name}';

    protected $description = 'Clear LENSA transaction/demo records and uploads while preserving accounts and reference data';

    private const TRANSACTION_TABLES = [
        'program_actual_assistance_items',
        'program_assistance_items',
        'program_documents',
        'program_photos',
        'program_pillar_histories',
        'program_tpb_allocations',
        'program_tujuan',
        'program_verification_vendors',
        'program_logs',
        'program_eksternal',
        'status_logs',
        'programs',
        'bantuan_csr_detail_photos',
        'bantuan_csr_details',
        'bantuan_csr_documents',
        'bantuan_csr_photos',
        'bantuan_csr_targets',
        'bantuan_csr',
        'tpb_rka_budgets',
        'notifications',
        'news_items',
        'teras_paket',
        'teras_produk',
        'pumk_bri_identity_reviews',
        'pumk_bri_snapshot_bulanan',
        'pumk_bri_fasilitas',
        'pumk_bri_mitra',
        'pumk_bri_realizations',
        'pumk_bri_periods',
        'pumk_bri_annual_fund_summaries',
        'pumk_bri_penyaluran_bulanan',
        'pumk_bri_rka_tahunan',
        'pumk_bri_ringkasan',
        'pumk_bri_sektor',
        'pumk_bri_kualitas',
        'pumk_bri_saldo_bulanan',
        'pumk_snapshot_bulanan',
        'pumk_angsuran',
        'pumk_saldo_awal',
        'pumk_classification_history',
        'pumk_loan_closures',
        'pumk_mitra_dokumen',
        'pumk_pinjaman_dokumen',
        'pumk_activity_logs',
        'pumk_monitoring_positions',
        'pumk_monitoring_reports',
        'pumk_reschedule_versions',
        'pumk_import_rows',
        'pumk_import_batches',
        'pumk_histori_tahun',
        'umkm_monitorings',
        'pumk_pinjaman',
        'pumk_mitra',
    ];

    private const UPLOAD_DIRECTORIES = [
        'public' => ['news', 'programs', 'bantuan-csr', 'teras'],
        'local' => [
            'programs',
            'program-eksternal',
            'program-documents',
            'bantuan-csr',
            'pumk/mitra',
            'pumk/pinjaman',
            'pumk/angsuran',
            'pumk-reschedules',
            'pumk-bri',
            'umkm-monitorings',
        ],
    ];

    private const PROTECTED_TABLES = [
        'users',
        'roles',
        'permissions',
        'model_has_roles',
        'model_has_permissions',
        'pillars',
        'tpb_dashboard',
        'pumk_wilayah',
        'pumk_sektor_usaha',
        'wilayah_operasional',
        'bidang_prioritas',
    ];

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('Perintah ini hanya dapat dijalankan pada environment local atau testing.');

            return self::FAILURE;
        }

        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            $this->error('Driver database tidak didukung untuk reset terkontrol: '.$driver);

            return self::FAILURE;
        }

        $databaseName = (string) config('database.connections.'.config('database.default').'.database');
        if ($databaseName === '') {
            $this->error('Nama database aktif tidak tersedia; reset dibatalkan.');

            return self::FAILURE;
        }

        $tableCounts = $this->transactionTableCounts();
        if ($tableCounts === []) {
            $this->error('Tidak ada tabel transaksi yang dikenali pada database aktif; reset dibatalkan.');

            return self::FAILURE;
        }

        $protectedCounts = $this->protectedTableCounts();
        $files = $this->uploadFiles();

        $this->line('Target database: '.$databaseName.' ('.config('database.default').'/'.$driver.')');
        $this->table(
            ['Tabel transaksi', 'Baris yang akan dihapus'],
            array_map(fn (string $table, int $count): array => [$table, $count], array_keys($tableCounts), array_values($tableCounts)),
        );
        $this->line('Total baris transaksi: '.array_sum($tableCounts));
        $this->line('File upload publik yang akan dihapus: '.count($files['public']));
        $this->line('File upload lokal/private yang akan dihapus: '.count($files['local']));
        $this->line('Tabel akun/master yang dipertahankan: '.implode(', ', array_keys($protectedCounts)));

        if (! $this->option('force')) {
            $this->comment('Dry run saja. Jalankan ulang dengan --force --confirm='.$databaseName.' untuk menerapkan reset.');

            return self::SUCCESS;
        }

        if ((string) $this->option('confirm') !== $databaseName) {
            $this->error('Konfirmasi tidak cocok. Gunakan --confirm='.$databaseName.' untuk mengizinkan penghapusan.');

            return self::FAILURE;
        }

        $this->deleteTransactionRows($tableCounts, $driver);
        $this->resetAutoIncrements(array_keys($tableCounts), $driver);
        $deletedFiles = $this->deleteUploadFiles($files);
        if ($deletedFiles === null) {
            return self::FAILURE;
        }

        $remainingRows = array_filter($this->transactionTableCounts(), fn (int $count): bool => $count > 0);
        if ($remainingRows !== []) {
            $this->error('Reset database belum bersih: '.json_encode($remainingRows, JSON_UNESCAPED_UNICODE));

            return self::FAILURE;
        }

        $remainingFiles = $this->uploadFiles();
        if ($remainingFiles['public'] !== [] || $remainingFiles['local'] !== []) {
            $this->error('Reset penyimpanan belum bersih: masih ada file upload pada direktori transaksi.');

            return self::FAILURE;
        }

        if ($this->protectedTableCounts() !== $protectedCounts) {
            $this->error('Jumlah baris pada tabel akun/master berubah; periksa database sebelum melanjutkan.');

            return self::FAILURE;
        }

        $this->info('Reset selesai: '.array_sum($tableCounts).' baris transaksi dan '.$deletedFiles.' file upload dihapus.');
        $this->info('Verifikasi: seluruh tabel transaksi yang dikenali kosong; akun serta data master tidak berubah.');

        return self::SUCCESS;
    }

    private function transactionTableCounts(): array
    {
        $counts = [];
        foreach (self::TRANSACTION_TABLES as $table) {
            if (Schema::hasTable($table)) {
                $counts[$table] = DB::table($table)->count();
            }
        }

        return $counts;
    }

    private function protectedTableCounts(): array
    {
        $counts = [];
        foreach (self::PROTECTED_TABLES as $table) {
            if (Schema::hasTable($table)) {
                $counts[$table] = DB::table($table)->count();
            }
        }

        return $counts;
    }

    private function uploadFiles(): array
    {
        $files = ['public' => [], 'local' => []];
        foreach (self::UPLOAD_DIRECTORIES as $disk => $directories) {
            foreach ($directories as $directory) {
                foreach (Storage::disk($disk)->allFiles($directory) as $path) {
                    if (basename($path) !== '.gitignore') {
                        $files[$disk][$path] = $path;
                    }
                }
            }

            $files[$disk] = array_values($files[$disk]);
        }

        return $files;
    }

    private function deleteTransactionRows(array $tableCounts, string $driver): void
    {
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        } else {
            DB::statement('PRAGMA foreign_keys = OFF');
        }

        try {
            DB::transaction(function () use ($tableCounts): void {
                foreach ($tableCounts as $table => $count) {
                    if ($count > 0) {
                        DB::table($table)->delete();
                    }
                }
            });
        } finally {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            } else {
                DB::statement('PRAGMA foreign_keys = ON');
            }
        }
    }

    private function resetAutoIncrements(array $tables, string $driver): void
    {
        foreach ($tables as $table) {
            if ($driver === 'sqlite') {
                DB::statement('DELETE FROM sqlite_sequence WHERE name = ?', [$table]);

                continue;
            }

            DB::statement('ALTER TABLE `'.$table.'` AUTO_INCREMENT = 1');
        }
    }

    private function deleteUploadFiles(array $files): ?int
    {
        $deleted = 0;
        foreach ($files as $disk => $paths) {
            if ($paths === []) {
                continue;
            }

            if (! Storage::disk($disk)->delete($paths)) {
                $this->error('Sebagian file pada disk '.$disk.' gagal dihapus.');

                return null;
            }

            $deleted += count($paths);
        }

        return $deleted;
    }
}
