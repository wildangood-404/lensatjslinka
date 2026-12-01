<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'pumk_admin')->update(['role' => 'admin']);

        Schema::table('program_eksternal', function (Blueprint $table): void {
            $table->foreignId('created_by')->nullable()->change();
            $table->text('deskripsi_kegiatan')->nullable();
            $table->string('no_wa_pic', 30)->nullable();
            $table->string('proposal_file_path')->nullable();
            $table->string('proposal_file_name')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
        });

        DB::table('program_eksternal')
            ->whereIn('status', ['draft', 'pending_kajian', 'pending_tahap2'])
            ->update(['status' => 'menunggu_review']);
        DB::table('program_eksternal')
            ->whereIn('status', ['rejected_kajian', 'ditolak_tahap2'])
            ->update(['status' => 'ditolak']);
    }

    public function down(): void
    {
        Schema::table('program_eksternal', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('program_id');
            $table->dropColumn([
                'deskripsi_kegiatan',
                'no_wa_pic',
                'proposal_file_path',
                'proposal_file_name',
                'alasan_penolakan',
            ]);
        });
    }
};
