<?php

namespace App\Services;

use App\Models\Program;
use App\Models\ProgramKerjaRka;
use App\Models\Pillar;
use App\Models\TpbDashboard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

final class ProgramKerjaRkaSummary
{
    /**
     * @return Collection<int, ProgramKerjaRka>
     */
    public function all(): Collection
    {
        $programKerjaRows = ProgramKerjaRka::query()
            ->orderBy('tahun')
            ->orderBy('no_tpb')
            ->orderBy('nama_program_kerja')
            ->get();

        if ($programKerjaRows->isEmpty()) {
            return $programKerjaRows;
        }

        $realizationSummary = app(ProgramRealizationSummary::class);
        $programsByProgramKerja = Program::query()
            ->whereIn('program_kerja_id', $programKerjaRows->modelKeys())
            ->with('actualAssistanceItems')
            ->get()
            ->groupBy('program_kerja_id');

        foreach ($programKerjaRows as $programKerja) {
            $total = $programsByProgramKerja->get($programKerja->id, collect())->reduce(
                fn (string $sum, Program $program): string => bcadd(
                    $sum,
                    $realizationSummary->forProgram($program)['total_realization'],
                    2,
                ),
                '0.00',
            );
            $programKerja->setAttribute('total_realisasi_terpakai', $total);
        }

        return $programKerjaRows;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{rows:Collection<int,array<string,mixed>>,summary:array<string,int|float>}
     */
    public function forReport(int $selectedYear, ?int $selectedMonth, array $filters = []): array
    {
        $query = ProgramKerjaRka::query()->where('tahun', $selectedYear);

        if (isset($filters['pillar_id'])) {
            $pillarName = Pillar::query()->whereKey($filters['pillar_id'])->value('name');
            $query->whereRaw('LOWER(TRIM(pilar)) = ?', [mb_strtolower(trim((string) $pillarName))]);
        }

        if (isset($filters['tpb_dashboard_id'])) {
            $tpbNumberLabel = TpbDashboard::query()->whereKey($filters['tpb_dashboard_id'])->value('nomor_tpb');
            $tpbNumber = preg_match('/\d+/', (string) $tpbNumberLabel, $matches) === 1
                ? (int) $matches[0]
                : null;
            $tpbNumber === null
                ? $query->whereRaw('1 = 0')
                : $query->where('no_tpb', $tpbNumber);
        }

        if (isset($filters['is_program_prioritas'])) {
            $query->where(function (Builder $priorities) use ($filters): void {
                if ((bool) $filters['is_program_prioritas']) {
                    $priorities->whereNotNull('prioritas_bidang')->whereRaw("TRIM(prioritas_bidang) <> ''");
                } else {
                    $priorities->whereNull('prioritas_bidang')->orWhereRaw("TRIM(prioritas_bidang) = ''");
                }
            });
        }

        $programKerjaRows = $query
            ->with(['programs' => function (HasMany $programs) use ($selectedMonth, $filters): void {
                $programs->with('actualAssistanceItems')
                    ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']));

                if ($selectedMonth !== null) {
                    $programs->where(function (Builder $dates) use ($selectedMonth): void {
                        $dates->whereNotNull('tanggal_program')->whereMonth('tanggal_program', $selectedMonth)
                            ->orWhere(function (Builder $fallback) use ($selectedMonth): void {
                                $fallback->whereNull('tanggal_program')->whereMonth('created_at', $selectedMonth);
                            });
                    });
                }
            }])
            ->orderBy('no_tpb')
            ->orderBy('nama_program_kerja')
            ->get();

        $realizationSummary = app(ProgramRealizationSummary::class);
        $rows = $programKerjaRows->map(function (ProgramKerjaRka $programKerja) use ($realizationSummary): array {
            $programDates = $programKerja->programs
                ->map(fn (Program $program): ?string => ($program->tanggal_pelaksanaan ?? $program->tanggal_program)?->format('Y-m-d'))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->map(fn (string $date): string => Carbon::parse($date)->format('d/m/Y'));
            $programDate = $programDates->count() > 1
                ? $programDates->first().' – '.$programDates->last()
                : ($programDates->first() ?? '-');
            $realization = $programKerja->programs->reduce(
                function (array $totals, Program $program) use ($realizationSummary): array {
                    $programTotals = $realizationSummary->forProgram($program);

                    return [
                        'cash_amount' => bcadd($totals['cash_amount'], $programTotals['cash_real'], 2),
                        'valuation_amount' => bcadd($totals['valuation_amount'], $programTotals['valuation_total'], 2),
                        'total_realization' => bcadd($totals['total_realization'], $programTotals['total_realization'], 2),
                    ];
                },
                ['cash_amount' => '0.00', 'valuation_amount' => '0.00', 'total_realization' => '0.00'],
            );

            return [
                'program_kerja' => $programKerja,
                'program_date' => $programDate,
                'planned_budget' => (float) $programKerja->rka,
                'cash_amount' => (float) $realization['cash_amount'],
                'valuation_amount' => (float) $realization['valuation_amount'],
                'total_realization' => (float) $realization['total_realization'],
            ];
        });

        return [
            'rows' => $rows,
            'summary' => [
                'program_count' => $rows->count(),
                'planned_budget' => (float) $rows->sum('planned_budget'),
                'cash_total' => (float) $rows->sum('cash_amount'),
                'valuation_total' => (float) $rows->sum('valuation_amount'),
                'actual_realization_total' => (float) $rows->sum('total_realization'),
                'performed_program_count' => $rows->filter(
                    fn (array $row): bool => $row['total_realization'] > 0,
                )->count(),
                'not_performed_program_count' => $rows->filter(
                    fn (array $row): bool => $row['total_realization'] === 0.0,
                )->count(),
            ],
        ];
    }
}
