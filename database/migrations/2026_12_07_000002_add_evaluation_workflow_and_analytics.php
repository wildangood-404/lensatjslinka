<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table): void {
            $table->boolean('is_program_prioritas')->default(false)->index();
        });

        Schema::table('program_assistance_items', function (Blueprint $table): void {
            $table->string('nomor_kontrak')->nullable();
        });

        Schema::table('program_eksternal', function (Blueprint $table): void {
            $table->json('jenis_bantuan')->nullable();
            $table->decimal('nominal_uang_tunai', 18, 2)->nullable();
            $table->string('nama_penerima')->nullable();
            $table->string('nama_bank_penerima')->nullable();
            $table->string('nomor_rekening_penerima')->nullable();
            $table->json('rincian_bantuan')->nullable();
            $table->string('survei_file_path', 500)->nullable();
            $table->string('survei_file_name')->nullable();
        });

        Schema::create('program_tpb_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tpb_dashboard_id')->constrained('tpb_dashboard')->restrictOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->decimal('rencana_anggaran', 18, 2)->default(0);
            $table->decimal('realisasi_anggaran', 18, 2)->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'tpb_dashboard_id', 'tahun'], 'program_tpb_allocations_program_tpb_year_unique');
            $table->index(['tpb_dashboard_id', 'tahun'], 'program_tpb_allocations_tpb_year_index');
        });

        Schema::create('tpb_rka_budgets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tpb_dashboard_id')->constrained('tpb_dashboard')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->decimal('pagu_anggaran', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['tpb_dashboard_id', 'tahun'], 'tpb_rka_budgets_tpb_year_unique');
        });

        Schema::create('program_pillar_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_pillar_id')->nullable()->constrained('pillars')->nullOnDelete();
            $table->foreignId('to_pillar_id')->constrained('pillars')->restrictOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['program_id', 'created_at'], 'program_pillar_history_program_created_index');
        });

        Schema::create('pumk_reschedule_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pinjaman_id')->constrained('pumk_pinjaman')->cascadeOnDelete();
            $table->unsignedTinyInteger('version');
            $table->string('nomor_spg')->nullable();
            $table->string('surat_path', 500);
            $table->string('surat_nama_asli', 255);
            $table->string('surat_mime', 100);
            $table->unsignedBigInteger('surat_size');
            $table->date('tanggal_efektif');
            $table->date('mulai_angsuran');
            $table->date('selesai_angsuran');
            $table->decimal('nilai_angsuran_bulanan', 18, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['pinjaman_id', 'version'], 'pumk_reschedule_loan_version_unique');
        });

        Schema::table('umkm_monitorings', function (Blueprint $table): void {
            $table->date('tanggal_kunjungan')->nullable()->after('periode_tahun');
        });
        DB::table('umkm_monitorings')->whereNull('tanggal_kunjungan')->update([
            'tanggal_kunjungan' => DB::raw('DATE(created_at)'),
        ]);

        Schema::table('pumk_bri_snapshot_bulanan', function (Blueprint $table): void {
            $table->unsignedTinyInteger('jumlah_reschedule')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('pumk_bri_snapshot_bulanan', function (Blueprint $table): void {
            $table->dropColumn('jumlah_reschedule');
        });

        Schema::table('umkm_monitorings', function (Blueprint $table): void {
            $table->dropColumn('tanggal_kunjungan');
        });

        Schema::dropIfExists('pumk_reschedule_versions');
        Schema::dropIfExists('program_pillar_histories');
        Schema::dropIfExists('tpb_rka_budgets');
        Schema::dropIfExists('program_tpb_allocations');

        Schema::table('program_eksternal', function (Blueprint $table): void {
            $table->dropColumn([
                'jenis_bantuan',
                'nominal_uang_tunai',
                'nama_penerima',
                'nama_bank_penerima',
                'nomor_rekening_penerima',
                'rincian_bantuan',
                'survei_file_path',
                'survei_file_name',
            ]);
        });

        Schema::table('program_assistance_items', function (Blueprint $table): void {
            $table->dropColumn('nomor_kontrak');
        });

        Schema::table('programs', function (Blueprint $table): void {
            $table->dropIndex(['is_program_prioritas']);
            $table->dropColumn('is_program_prioritas');
        });
    }
};
