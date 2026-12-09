<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tpb_rka_budgets', 'bulan')) {
            Schema::table('tpb_rka_budgets', function (Blueprint $table): void {
                $table->unsignedTinyInteger('bulan')->default((int) now()->month)->after('tahun');
            });
        }

        Schema::table('tpb_rka_budgets', function (Blueprint $table): void {
            $table->unique(
                ['tpb_dashboard_id', 'tahun', 'bulan'],
                'tpb_rka_budgets_tpb_year_month_unique',
            );
        });

        Schema::table('tpb_rka_budgets', function (Blueprint $table): void {
            $table->dropUnique('tpb_rka_budgets_tpb_year_unique');
        });
    }

    public function down(): void
    {
        $annualBudgets = DB::table('tpb_rka_budgets')
            ->select('tpb_dashboard_id', 'tahun')
            ->selectRaw('SUM(pagu_anggaran) AS annual_pagu')
            ->groupBy('tpb_dashboard_id', 'tahun')
            ->get();

        foreach ($annualBudgets as $annualBudget) {
            $recordIds = DB::table('tpb_rka_budgets')
                ->where('tpb_dashboard_id', $annualBudget->tpb_dashboard_id)
                ->where('tahun', $annualBudget->tahun)
                ->orderBy('id')
                ->pluck('id');

            if ($recordIds->isEmpty()) {
                continue;
            }

            DB::table('tpb_rka_budgets')
                ->where('id', $recordIds->first())
                ->update(['pagu_anggaran' => $annualBudget->annual_pagu]);

            if ($recordIds->count() > 1) {
                DB::table('tpb_rka_budgets')->whereIn('id', $recordIds->skip(1))->delete();
            }
        }

        Schema::table('tpb_rka_budgets', function (Blueprint $table): void {
            $table->dropUnique('tpb_rka_budgets_tpb_year_month_unique');
            $table->dropColumn('bulan');
            $table->unique(['tpb_dashboard_id', 'tahun'], 'tpb_rka_budgets_tpb_year_unique');
        });
    }
};
