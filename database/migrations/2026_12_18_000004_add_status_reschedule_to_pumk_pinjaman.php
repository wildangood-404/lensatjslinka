<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pumk_pinjaman', function (Blueprint $table): void {
            $table->string('status_reschedule', 32)->nullable()->index()->after('status_pinjaman');
        });
    }

    public function down(): void
    {
        Schema::table('pumk_pinjaman', function (Blueprint $table): void {
            $table->dropColumn('status_reschedule');
        });
    }
};
