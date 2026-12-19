<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_kerja_rka', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('tahun')->index();
            $table->string('pilar');
            $table->unsignedTinyInteger('no_tpb');
            $table->string('nama_tpb');
            $table->string('nama_program_kerja');
            $table->decimal('rka', 18, 2);
            $table->string('jenis_program', 20);
            $table->string('prioritas_bidang')->nullable();
            $table->boolean('is_csv')->default(false);
            $table->boolean('is_unggulan')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tahun', 'no_tpb']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_kerja_rka');
    }
};
