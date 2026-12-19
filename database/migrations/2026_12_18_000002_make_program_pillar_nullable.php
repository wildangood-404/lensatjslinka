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
            $table->foreignId('pillar_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('programs')->whereNull('pillar_id')->exists()) {
            throw new \RuntimeException('Cannot make programs.pillar_id required while unassigned programs exist.');
        }

        Schema::table('programs', function (Blueprint $table): void {
            $table->foreignId('pillar_id')->nullable(false)->change();
        });
    }
};
