<?php

namespace App\Services;

use App\Models\Program;
use Illuminate\Support\Collection;

final class ProgramReportTableBuilder
{
    public function build(array $data): array
    {
        $tables = [
            $this->program($data),
            $this->detailProgram($data),
            $this->tpb($data),
            $this->year($data),
            $this->month($data),
            $this->region($data),
            $this->csv($data),
            $this->priority($data),
            ...$this->priorityAreas($data),
            $this->nonPriority($data),
            $this->sroi($data),
        ];
        if ($data['pillarDetail'] !== null) {
            $tables[] = $this->pillarDetail($data);
        }

        return $tables;
    }

    public function statusPrograms(Collection $programs, string $title, string $periodLabel, string $filterSummary): array
    {
        $rows = $programs->map(function (Program $program): array {
            $isExternal = in_array($program->jenis_pengajuan, ['external_stakeholder', 'External (Stakeholder)'], true)
                && filled($program->nama_mitra);
            $visualStatus = filled($program->fase2_rejected_reason) && $program->status === 'approved_fase1'
                ? 'rejected_fase2'
                : $program->status;
            $programDate = $program->updated_at ?? $program->submitted_at;

            return [
                $isExternal ? $program->nama_mitra : 'TJSL',
                $program->nama_program,
                $program->is_program_prioritas ? '★ Program Prioritas' : '—',
                $program->effective_pilar ?: 'Belum ditentukan',
                $this->statusLabel($visualStatus),
                $programDate?->format('H.i d/m/Y') ?? '-',
            ];
        })->all();

        return $this->table(
            'status-program',
            $title,
            ['Mitra / Unit', 'Nama Program', 'Prioritas', 'Pilar', 'Status', 'Pembaruan Terakhir'],
            $rows,
            'TOTAL ('.number_format($programs->count(), 0, ',', '.').' program)',
            6,
            [],
            'Belum ada program dengan filter yang dipilih.',
            'text',
            $periodLabel,
            $filterSummary,
        );
    }

    private function detailProgram(array $data): array
    {
        $detail = $data['programDetailReport'];
        $rows = [];
        $rowTypes = [];
        $rowSpans = [];
        $detailNumber = 0;
        foreach ($detail['groups'] as $group) {
            $programCount = $group['programs']->count();
            foreach ($group['programs'] as $programIndex => $program) {
                $detailNumber++;
                $rows[] = [
                    $detailNumber,
                    $programIndex === 0 ? $group['nama_program_kerja'] : '',
                    $program['nama_program'],
                    $program['cid_non_cid'],
                    $program['pilar'],
                    $program['tpb'],
                    (float) $program['rka'],
                    (float) $program['cash'],
                    (float) $program['valuation'],
                    (float) $program['total'],
                    (float) $program['percentage'] / 100,
                ];
                $rowTypes[] = 'data';
                $rowSpans[] = $programIndex === 0 ? $programCount : 0;
            }
            if ($group['programs']->isNotEmpty()) {
                $rows[] = [
                    'SUBTOTAL — '.$group['nama_program_kerja'],
                    '',
                    '',
                    '',
                    '',
                    '',
                    (float) $group['subtotal']['rka'],
                    (float) $group['subtotal']['cash'],
                    (float) $group['subtotal']['valuation'],
                    (float) $group['subtotal']['total'],
                    (float) $group['subtotal']['percentage'] / 100,
                ];
                $rowTypes[] = 'subtotal';
                $rowSpans[] = 1;
            }
        }
        $grand = $detail['grand_total'];

        return $this->table(
            'detail-program',
            'Report Detail Program',
            [
                ['label' => 'No', 'format' => 'integer'],
                'Nama Program Kerja',
                'Nama Program',
                'CID / NON CID',
                'Pilar',
                'TPB',
                ['label' => 'RKA (Rp)', 'format' => 'currency'],
                ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
                ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
                ['label' => 'Total Realisasi (Rp)', 'format' => 'currency'],
                ['label' => '% Realisasi', 'format' => 'percentage', 'precision' => 2],
            ],
            $rows,
            'GRAND TOTAL',
            6,
            [
                (float) $grand['rka'],
                (float) $grand['cash'],
                (float) $grand['valuation'],
                (float) $grand['total'],
                (float) $grand['percentage'] / 100,
            ],
            'Tidak ada data detail program pada periode dan filter yang dipilih.',
            'Report Detail Program',
            $data['periodLabel'],
            $data['filterSummary'],
            $rowTypes,
            $rowSpans,
        );
    }

    private function program(array $data): array
    {
        $rows = $data['programKerjaReportRows']->values()->map(function (array $row, int $index): array {
            $programKerja = $row['program_kerja'];
            $plannedBudget = (float) $row['planned_budget'];
            $totalRealization = (float) $row['total_realization'];

            return [
                $index + 1,
                $row['program_date'],
                $programKerja->nama_program_kerja,
                $programKerja->jenis_program ?: '—',
                $programKerja->pilar ?: '—',
                'TPB '.$programKerja->no_tpb,
                $plannedBudget,
                (float) $row['cash_amount'],
                (float) $row['valuation_amount'],
                $totalRealization,
                $plannedBudget > 0 ? $totalRealization / $plannedBudget : 0,
            ];
        })->all();
        $summary = $data['programKerjaReportSummary'];

        return $this->table(
            'program',
            'Report Program TJSL',
            [
                ['label' => 'No', 'format' => 'integer'],
                'Tanggal Program',
                'Nama Program Kerja',
                'CID / NON CID',
                'Pilar',
                'TPB',
                ['label' => 'RKA (Rp)', 'format' => 'currency'],
                ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
                ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
                ['label' => 'Total Realisasi (Rp)', 'format' => 'currency'],
                ['label' => '% Realisasi', 'format' => 'percentage'],
            ],
            $rows,
            'TOTAL ('.number_format((int) $summary['program_count'], 0, ',', '.').' program kerja)',
            6,
            [
                (float) $summary['planned_budget'],
                (float) $summary['cash_total'],
                (float) $summary['valuation_total'],
                (float) $summary['actual_realization_total'],
                (float) $summary['planned_budget'] > 0
                    ? (float) $summary['actual_realization_total'] / (float) $summary['planned_budget']
                    : 0,
            ],
            'Tidak ada program pada periode dan filter yang dipilih.',
            'Report Program TJSL',
            $data['periodLabel'],
            $data['filterSummary'],
        );
    }

    private function pillarDetail(array $data): array
    {
        $rows = $data['pillarDetailRows']->values()->map(function (array $row, int $index): array {
            $program = $row['program'];
            $tpbNames = $row['tpb_allocations']
                ->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)
                ->filter()
                ->unique()
                ->implode(', ');

            return [
                $index + 1,
                $row['date'],
                $program->programKerjaRka?->nama_program_kerja ?: '-',
                $program->nama_program,
                $tpbNames ?: '—',
                $row['priority_label'],
                $row['status_label'],
                (float) $row['cash_amount'],
                (float) $row['valuation_amount'],
                (float) $row['total_realization'],
            ];
        })->all();
        $summary = $data['pillarDetailSummary'];

        return $this->table(
            'pillar-detail',
            'Report Pilar · '.$data['pillarDetail']->name,
            [
                ['label' => 'No', 'format' => 'integer'],
                'Tanggal Program',
                'Nama Program Kerja',
                'Nama Program',
                'TPB',
                'Prioritas',
                'Status',
                ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
                ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
                ['label' => 'Total Realisasi (Rp)', 'format' => 'currency'],
            ],
            $rows,
            'TOTAL',
            7,
            [
                (float) $summary['cash_total'],
                (float) $summary['valuation_total'],
                (float) $summary['total_realization'],
            ],
            'Tidak ada program pada pilar dan filter yang dipilih.',
            'Pilar - '.$data['pillarDetail']->name,
            $data['periodLabel'],
            $data['filterSummary'],
        );
    }

    private function tpb(array $data): array
    {
        $rows = $data['tpbReportRows']->values()->map(fn (array $row, int $index): array => [
            $index + 1,
            $row['nomor'].($row['nomor'] !== '' ? ' — ' : '').$row['name'],
            (int) $row['program_count'],
            (float) $row['planned_budget'],
            (float) $row['cash_total'],
            (float) $row['valuation_total'],
            (float) $row['total_realization'],
            (float) $row['absorption_percent'] / 100,
        ])->all();
        $summary = $data['tpbReportTotals'];

        return $this->table('tpb', 'Report Per TPB', [
            ['label' => 'No', 'format' => 'integer'],
            'TPB',
            ['label' => 'Jumlah Program', 'format' => 'integer'],
            ['label' => 'RKA (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
            ['label' => 'Total Realisasi (Rp)', 'format' => 'currency'],
            ['label' => '% Serapan', 'format' => 'percentage'],
        ], $rows, 'TOTAL', 2, [
            (int) $summary['program_count'],
            (float) $summary['planned_budget'],
            (float) $summary['cash_total'],
            (float) $summary['valuation_total'],
            (float) $summary['total_realization'],
            (float) $summary['absorption_percent'] / 100,
        ], 'Tidak ada alokasi TPB pada periode dan filter yang dipilih.', 'Report Per TPB', $data['periodLabel'], $data['filterSummary']);
    }

    private function year(array $data): array
    {
        $rows = $data['yearReportRows']->values()->map(function (array $row, int $index) use ($data): array {
            return [
                $index + 1,
                $row['year'].($row['year'] === $data['selectedYear'] ? ' · Tahun terpilih' : ''),
                (int) $row['program_count'],
                (float) $row['planned_budget'],
                (float) $row['cash_total'],
                (float) $row['valuation_total'],
                (float) $row['total_realization'],
            ];
        })->all();
        $summary = $data['yearReportTotals'];

        return $this->table('year', 'Report Per Tahun', [
            ['label' => 'No', 'format' => 'integer'],
            'Tahun',
            ['label' => 'Jumlah Program', 'format' => 'integer'],
            ['label' => 'RKA (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
            ['label' => 'Total Realisasi (Rp)', 'format' => 'currency'],
        ], $rows, 'TOTAL', 2, [
            (int) $summary['program_count'],
            (float) $summary['planned_budget'],
            (float) $summary['cash_total'],
            (float) $summary['valuation_total'],
            (float) $summary['total_realization'],
        ], 'Tidak ada data program untuk perbandingan tahun.', 'Report Per Tahun', $data['periodLabel'], $data['filterSummary']);
    }

    private function month(array $data): array
    {
        $rows = $data['monthlyReportRows']->values()->map(fn (array $row, int $index): array => [
            $index + 1,
            $row['name'],
            (int) $row['program_count'],
            (float) $row['cash_total'],
            (float) $row['valuation_total'],
            (float) $row['total_realization'],
        ])->all();
        $summary = $data['summary'];

        return $this->table('month', 'Report Per Bulan', [
            ['label' => 'No', 'format' => 'integer'],
            'Bulan',
            ['label' => 'Jumlah Program', 'format' => 'integer'],
            ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
            ['label' => 'Total Realisasi (Rp)', 'format' => 'currency'],
        ], $rows, 'TOTAL', 2, [
            (int) $summary['program_count'],
            (float) $summary['cash_total'],
            (float) $summary['valuation_total'],
            (float) $summary['actual_realization_total'],
        ], null, 'Report Per Bulan · '.$data['selectedYear'], $data['periodLabel'], $data['filterSummary']);
    }

    private function region(array $data): array
    {
        $rows = $data['regionReportRows']->values()->map(fn (array $row, int $index): array => [
            $index + 1,
            $row['name'],
            (int) $row['program_count'],
            (float) $row['cash_total'],
            (float) $row['valuation_total'],
            (float) $row['total_realization'],
            (float) $row['contribution_percent'] / 100,
        ])->all();
        $summary = $data['summary'];

        return $this->table('region', 'Report Per Wilayah', [
            ['label' => 'No', 'format' => 'integer'],
            'Wilayah',
            ['label' => 'Jumlah Program', 'format' => 'integer'],
            ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
            ['label' => 'Total Realisasi (Rp)', 'format' => 'currency'],
            ['label' => '% Kontribusi', 'format' => 'percentage'],
        ], $rows, 'TOTAL', 2, [
            (int) $summary['program_count'],
            (float) $summary['cash_total'],
            (float) $summary['valuation_total'],
            (float) $summary['actual_realization_total'],
            $summary['actual_realization_total'] > 0 ? 1 : 0,
        ], 'Tidak ada data wilayah pada periode dan filter yang dipilih.', 'Report Per Wilayah', $data['periodLabel'], $data['filterSummary']);
    }

    private function csv(array $data): array
    {
        $rows = $data['csvReportRows']->values()->map(fn (array $row, int $index): array => [
            $index + 1,
            $row['program']->nama_program,
            $row['program']->jenis_cid ?: '—',
            $row['program']->pillar?->name ?? '—',
            $this->tpbNames($row['tpb_allocations']),
            (float) $row['planned_budget'],
            (float) $row['cash_amount'],
            (float) $row['valuation_amount'],
        ])->all();
        $summary = $data['csvReportSummary'];

        return $this->table('strategy-csv', 'Program CSV '.$data['selectedYear'], [
            ['label' => 'No', 'format' => 'integer'],
            'Nama Program',
            'CID / NON CID',
            'Pilar',
            'TPB',
            ['label' => 'RKA (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
        ], $rows, 'TOTAL', 5, [
            (float) $summary['planned_budget'],
            (float) $summary['cash_total'],
            (float) $summary['valuation_total'],
        ], 'Belum ada program yang ditandai CSV pada data dan filter terpilih.', 'Program CSV '.$data['selectedYear'], $data['periodLabel'], $data['filterSummary']);
    }

    private function priority(array $data): array
    {
        $areas = collect($data['priorityAreaReports']);
        $rows = $data['priorityReportRows']->values()->map(function (array $row, int $index) use ($areas): array {
            $program = $row['program'];
            $areaNames = $areas->filter(fn (array $area): bool => $area['rows']->contains(
                fn (array $areaRow): bool => $areaRow['program']->id === $program->id,
            ))->pluck('title')->implode(', ');

            return [
                $index + 1,
                $program->nama_program,
                $program->jenis_cid ?: '—',
                $program->pillar?->name ?? '—',
                $areaNames ?: 'Prioritas umum',
                $this->tpbNames($row['tpb_allocations']),
                (float) $row['planned_budget'],
                (float) $row['cash_amount'],
                (float) $row['valuation_amount'],
            ];
        })->all();
        $summary = $data['priorityReportSummary'];

        return $this->table('strategy-priority', 'Program Prioritas '.$data['selectedYear'], [
            ['label' => 'No', 'format' => 'integer'],
            'Nama Program',
            'CID / NON CID',
            'Pilar',
            'Bidang Prioritas',
            'TPB',
            ['label' => 'RKA (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
        ], $rows, 'TOTAL', 6, [
            (float) $summary['planned_budget'],
            (float) $summary['cash_total'],
            (float) $summary['valuation_total'],
        ], 'Tidak ada program prioritas pada periode dan filter terpilih.', 'Program Prioritas '.$data['selectedYear'], $data['periodLabel'], $data['filterSummary']);
    }

    private function priorityAreas(array $data): array
    {
        $tables = [];

        foreach ($data['priorityAreaReports'] as $slug => $area) {
            $rows = $area['rows']->values()->map(fn (array $row, int $index): array => [
                $index + 1,
                $row['program']->nama_program,
                $row['program']->jenis_cid ?: '—',
                $row['program']->pillar?->name ?? '—',
                $this->tpbNames($row['tpb_allocations']),
                (float) $row['planned_budget'],
                (float) $row['cash_amount'],
                (float) $row['valuation_amount'],
            ])->all();
            $summary = $area['summary'];
            $tables[] = $this->table('strategy-'.$slug, $area['title'], [
                ['label' => 'No', 'format' => 'integer'],
                'Nama Program',
                'CID / NON CID',
                'Pilar',
                'TPB',
                ['label' => 'RKA (Rp)', 'format' => 'currency'],
                ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
                ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
            ], $rows, 'TOTAL', 5, [
                (float) $summary['planned_budget'],
                (float) $summary['cash_total'],
                (float) $summary['valuation_total'],
            ], 'Tidak ada program pada kriteria prioritas bidang ini.', $area['title'], $data['periodLabel'], $data['filterSummary']);
        }

        return $tables;
    }

    private function nonPriority(array $data): array
    {
        $rows = $data['nonPriorityRows']->values()->map(fn (array $row, int $index): array => [
            $index + 1,
            $row['program']->nama_program,
            $row['program']->jenis_cid ?: '—',
            $row['program']->pillar?->name ?? '—',
            $this->tpbNames($row['tpb_allocations']),
            (float) $row['planned_budget'],
            (float) $row['cash_amount'],
            (float) $row['valuation_amount'],
        ])->all();
        $summary = $data['nonPrioritySummary'];

        return $this->table('strategy-non-priority', 'Program Non-Prioritas', [
            ['label' => 'No', 'format' => 'integer'],
            'Nama Program',
            'CID / NON CID',
            'Pilar',
            'TPB',
            ['label' => 'RKA (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Dana TJSL) (Rp)', 'format' => 'currency'],
            ['label' => 'Realisasi (Valuasi) (Rp)', 'format' => 'currency'],
        ], $rows, 'TOTAL', 5, [
            (float) $summary['planned_budget'],
            (float) $summary['cash_total'],
            (float) $summary['valuation_total'],
        ], 'Tidak ada program non-prioritas pada periode dan filter terpilih.', 'Program Non-Prioritas', $data['periodLabel'], $data['filterSummary']);
    }

    private function sroi(array $data): array
    {
        $rows = $data['sroiReportRows']->values()->map(function (array $row, int $index): array {
            $status = $row['sroi_status_label'];
            if ($row['sroi_ratio'] !== null) {
                $status .= ' · '.number_format((float) $row['sroi_ratio'], 2, ',', '.').':1';
            }

            return [
                $index + 1,
                $row['program']->nama_program,
                $row['program']->pillar?->name ?? '—',
                $this->tpbNames($row['tpb_allocations']),
                (float) $row['total_realization'],
                $status,
                $row['impact_note'],
            ];
        })->all();
        $summary = $data['sroiReportSummary'];

        return $this->table('sroi', 'Program Unggulan '.$data['selectedYear'].' · SROI', [
            ['label' => 'No', 'format' => 'integer'],
            'Nama Program',
            'Pilar',
            'TPB',
            ['label' => 'Total Realisasi (Rp)', 'format' => 'currency'],
            'Status / Rasio SROI',
            'Catatan Dampak',
        ], $rows, 'TOTAL', 4, [
            (float) $summary['total_realization'],
            null,
            null,
        ], 'Belum ada program unggulan/SROI yang sesuai filter aktif.', 'Program Unggulan SROI', $data['periodLabel'], $data['filterSummary']);
    }

    private function tpbNames(Collection $allocations): string
    {
        return $allocations->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)
            ->filter()
            ->unique()
            ->values()
            ->implode(', ') ?: '—';
    }

    private function statusLabel(string $status): string
    {
        return [
            'draft' => 'Draft',
            'pending_fase1' => 'Waiting',
            'rejected_fase1' => 'Rejected',
            'approved_fase1' => 'Approved',
            'pending_fase2' => 'Waiting Fase 2',
            'completed' => 'Completed',
            'rejected_fase2' => 'BAST Ditolak',
            'menunggu_review_proposal' => 'Menunggu Review Pengajuan Proposal Program',
            'revisi' => 'Revisi Pengajuan Proposal Program',
            'proposal_approve' => 'Pengajuan Proposal Program Disetujui',
            'menunggu_review_survei' => 'Menunggu Review Verifikasi Program',
            'perbaikan' => 'Revisi Verifikasi Program',
            'survei_disetujui' => 'Verifikasi Program Disetujui',
            'tertunda' => 'Tertunda',
            'pelaksanaan' => 'Pelaksanaan',
            'kasbon_disetujui' => 'Kasbon Disetujui',
            'pelaksanaan_program' => 'Pelaksanaan Program',
            'kasbon_ditolak' => 'Kasbon Ditolak',
            'menunggu_review_laporan_akhir' => 'Menunggu Review Laporan Akhir',
            'revisi_laporan_akhir' => 'Revisi Laporan Akhir',
            'selesai' => 'Selesai',
            'berhenti' => 'Berhenti',
            'ditolak' => 'Ditolak',
        ][$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    private function table(
        string $type,
        string $title,
        array $columns,
        array $rows,
        string $totalLabel,
        int $totalLabelSpan,
        array $totalValues,
        ?string $emptyMessage,
        string $sheetName,
        string $periodLabel,
        string $filterSummary,
        array $rowTypes = [],
        array $rowSpans = [],
    ): array {
        $columns = array_map(fn ($column): array => is_array($column)
            ? $column + ['format' => 'text']
            : ['label' => $column, 'format' => 'text'], $columns);

        return [
            'type' => $type,
            'title' => $title,
            'sheetName' => $sheetName,
            'columns' => $columns,
            'rows' => $rows,
            'totalLabel' => $totalLabel,
            'totalLabelSpan' => $totalLabelSpan,
            'totalValues' => $totalValues,
            'emptyMessage' => $emptyMessage,
            'periodLabel' => $periodLabel,
            'filterSummary' => $filterSummary,
            'rowTypes' => $rowTypes,
            'rowSpans' => $rowSpans,
        ];
    }
}
