<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table): void {
            $table->foreignId('tpb_dashboard_id')
                ->nullable()
                ->after('no_tpb')
                ->constrained('tpb_dashboard')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('tpb_dashboard_id');
        });
    }
};
