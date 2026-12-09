<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table): void {
            $table->decimal('realisasi_bantuan_uang_tunai', 18, 2)->nullable();
        });

        Schema::create('program_actual_assistance_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->enum('tipe', ['barang', 'jasa']);
            $table->string('nama_item');
            $table->string('jumlah')->nullable();
            $table->decimal('nominal', 18, 2)->default(0);
            $table->date('tanggal_keluar')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_actual_assistance_items');

        Schema::table('programs', function (Blueprint $table): void {
            $table->dropColumn('realisasi_bantuan_uang_tunai');
        });
    }
};
