<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table): void {
            $table->decimal('nilai_valuasi_program', 18, 2)->nullable();
            $table->boolean('is_historical_import')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table): void {
            $table->dropIndex(['is_historical_import']);
            $table->dropColumn(['nilai_valuasi_program', 'is_historical_import']);
        });
    }
};
