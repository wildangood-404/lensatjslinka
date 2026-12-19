<?php

namespace App\Services;

use App\Models\Program;
use App\Models\ProgramKerjaRka;
use Illuminate\Database\Eloquent\Collection;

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
}
