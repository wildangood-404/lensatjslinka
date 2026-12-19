<?php

namespace App\Services\PublicPages;

use App\Models\NewsItem;
use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramKerjaRka;
use App\Models\PumkBriPeriod;
use App\Models\PumkBriRealization;
use App\Models\PumkMitra;
use App\Models\PumkPinjaman;
use App\Models\ProgramTpbAllocation;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Services\ProgramRealizationSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class HomeShowcaseData
{
    private const QUALITY = [
        'lancar' => ['label' => 'Lancar', 'color' => '#16a34a'],
        'kurang_lancar' => ['label' => 'Kurang Lancar', 'color' => '#eab308'],
        'diragukan' => ['label' => 'Diragukan', 'color' => '#f97316'],
        'macet' => ['label' => 'Macet', 'color' => '#dc2626'],
        'bermasalah' => ['label' => 'Bermasalah', 'color' => '#7f1d1d'],
    ];

    public function build(array $filters = []): array
    {
        return [
            'news' => NewsItem::query()
                ->published()
                ->latest('id')
                ->limit(6)
                ->get()
                ->map(fn (NewsItem $item): array => [
                    'title' => $item->title,
                    'caption' => $item->caption ?: Str::limit((string) $item->content, 180),
                    'content' => $item->content ?: $item->caption,
                    'category' => $item->source,
                    'published_date' => $item->published_date,
                    'image_url' => $item->image_url,
                ])
                ->values(),
            'programs' => $this->programData($filters),
            'dashboardFilters' => [
                'tahun' => $filters['tahun'] ?? now()->year,
                'bulan' => $filters['bulan'] ?? '',
                'tpb_dashboard_id' => $filters['tpb_dashboard_id'] ?? '',
                'is_program_prioritas' => $filters['is_program_prioritas'] ?? '',
            ],
            'programYears' => Program::query()->get(['tanggal_program', 'created_at'])
                ->map(fn (Program $program): int => (int) Carbon::parse($program->tanggal_program ?? $program->created_at)->format('Y'))
                ->toBase()->unique()->sortDesc()->values(),
            'tpbOptions' => TpbDashboard::query()->orderBy('nomor_tpb')->get(['id', 'nomor_tpb', 'nama_tpb']),
            'programMonths' => [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ],
            'regular' => $this->umkmData('reguler'),
            'bri' => $this->briData(),
        ];
    }

    private function programData(array $filters): array
    {
        $year = isset($filters['tahun']) && $filters['tahun'] !== '' ? (int) $filters['tahun'] : null;
        $budgetYear = $year ?? now()->year;
        $month = isset($filters['bulan']) && $filters['bulan'] !== '' ? (int) $filters['bulan'] : null;
        $tpbId = isset($filters['tpb_dashboard_id']) && $filters['tpb_dashboard_id'] !== ''
            ? (int) $filters['tpb_dashboard_id']
            : null;
        $priorityFilter = $filters['is_program_prioritas'] ?? null;
        $tpbNumber = null;
        if ($tpbId) {
            $tpbNumberLabel = TpbDashboard::query()->whereKey($tpbId)->value('nomor_tpb');
            $tpbNumber = preg_match('/\d+/', (string) $tpbNumberLabel, $matches) === 1
                ? (int) $matches[0]
                : null;
        }
        $periodStart = Carbon::create($budgetYear, $month ?? 1, 1)->startOfDay();
        $periodEnd = $month === null
            ? $periodStart->copy()->endOfYear()->endOfDay()
            : $periodStart->copy()->endOfMonth()->endOfDay();

        $publicPrograms = Program::query()
            ->where('is_archived', false)
            ->whereIn('status', Program::PUBLIC_STATUSES)
            ->when($year !== null, fn (Builder $query) => $query->where(function (Builder $dateQuery) use ($periodStart, $periodEnd): void {
                $dateQuery->whereBetween('tanggal_program', [$periodStart->toDateString(), $periodEnd->toDateString()])
                    ->orWhere(function (Builder $fallback) use ($periodStart, $periodEnd): void {
                        $fallback->whereNull('tanggal_program')->whereBetween('created_at', [$periodStart, $periodEnd]);
                    });
            }))
            ->when($tpbId, fn (Builder $query) => $query->whereHas('tpbAllocations', fn (Builder $allocations) => $allocations
                ->where('tpb_dashboard_id', $tpbId)->where('tahun', $budgetYear)))
            ->when($priorityFilter !== null && $priorityFilter !== '', fn (Builder $query) => $query->where('is_program_prioritas', (bool) $priorityFilter));

        $pillarCounts = (clone $publicPrograms)
            ->selectRaw('pillar_id, COUNT(*) AS total')
            ->groupBy('pillar_id')
            ->pluck('total', 'pillar_id');

        $pillarColors = [
            'Sosial' => '#2563eb',
            'Ekonomi' => '#f59e0b',
            'Lingkungan' => '#16a34a',
            'Hukum & Tata Kelola' => '#dc2626',
        ];
        $pillars = Pillar::query()->orderBy('id')->get()->keyBy('name');
        $pillarsById = $pillars->keyBy('id');
        $programRecords = (clone $publicPrograms)
            ->with(['actualAssistanceItems', 'tpbAllocations', 'programKerjaRka'])
            ->get();
        $financialRows = $programRecords->map(fn (Program $program): array => [
            'program' => $program,
            'date' => Carbon::parse($program->tanggal_program ?? $program->created_at),
            'realization' => app(ProgramRealizationSummary::class)->forProgram($program),
            'allocation_realized' => (float) $program->tpbAllocations
                ->where('tahun', $budgetYear)
                ->when($tpbId, fn ($allocations) => $allocations->where('tpb_dashboard_id', $tpbId))
                ->sum('realisasi_anggaran'),
        ]);
        $yearStart = Carbon::create($budgetYear, 1, 1)->startOfDay();
        $yearEnd = $yearStart->copy()->endOfYear()->endOfDay();
        $yearPrograms = Program::query()
            ->where('is_archived', false)
            ->whereIn('status', Program::PUBLIC_STATUSES)
            ->where(function (Builder $dateQuery) use ($yearStart, $yearEnd): void {
                $dateQuery->whereBetween('tanggal_program', [$yearStart->toDateString(), $yearEnd->toDateString()])
                    ->orWhere(function (Builder $fallback) use ($yearStart, $yearEnd): void {
                        $fallback->whereNull('tanggal_program')->whereBetween('created_at', [$yearStart, $yearEnd]);
                    });
            })
            ->when($tpbId, fn (Builder $query) => $query->whereHas('tpbAllocations', fn (Builder $allocations) => $allocations
                ->where('tpb_dashboard_id', $tpbId)->where('tahun', $budgetYear)))
            ->when($priorityFilter !== null && $priorityFilter !== '', fn (Builder $query) => $query->where('is_program_prioritas', (bool) $priorityFilter))
            ->with(['actualAssistanceItems', 'tpbAllocations'])
            ->get()
            ->map(fn (Program $program): array => [
                'date' => Carbon::parse($program->tanggal_program ?? $program->created_at),
                'realization' => app(ProgramRealizationSummary::class)->forProgram($program),
                'allocation_realized' => (float) $program->tpbAllocations
                    ->where('tahun', $budgetYear)
                    ->when($tpbId, fn ($allocations) => $allocations->where('tpb_dashboard_id', $tpbId))
                    ->sum('realisasi_anggaran'),
            ]);
        $monthlyRealization = collect(range(1, 12))->map(function (int $month) use ($yearPrograms, $budgetYear): array {
            $rows = $yearPrograms->filter(fn (array $row): bool => (int) $row['date']->format('n') === $month);
            $splitRealization = (float) $rows->sum(fn (array $row): float => (float) $row['realization']['cash_real'])
                + (float) $rows->sum(fn (array $row): float => (float) $row['realization']['valuation_total']);
            $totalRealization = (float) $rows->sum(fn (array $row): float => max(
                (float) $row['realization']['total_realization'],
                (float) $row['allocation_realized'],
            ));

            return [
                'month' => $month,
                'label' => Carbon::create($budgetYear, $month, 1)->locale('id')->translatedFormat('M'),
                'cash_real' => (float) $rows->sum(fn (array $row): float => (float) $row['realization']['cash_real']),
                'valuation' => (float) $rows->sum(fn (array $row): float => (float) $row['realization']['valuation_total']),
                'other_realization' => max(0, $totalRealization - $splitRealization),
            ];
        })->values();
        $tpbOptions = TpbDashboard::query()->orderBy('nomor_tpb')->get(['id', 'nomor_tpb', 'nama_tpb']);
        $tpbRealization = $financialRows
            ->flatMap(function (array $row) use ($budgetYear, $tpbId): array {
                return $row['program']->tpbAllocations
                    ->where('tahun', $budgetYear)
                    ->when($tpbId, fn ($allocations) => $allocations->where('tpb_dashboard_id', $tpbId))
                    ->map(fn (ProgramTpbAllocation $allocation): array => [
                        'tpb_dashboard_id' => $allocation->tpb_dashboard_id,
                        'planned_budget' => (float) $allocation->rencana_anggaran,
                        'realized_budget' => (float) $allocation->realisasi_anggaran,
                    ])->all();
            })
            ->groupBy('tpb_dashboard_id')
            ->map(fn ($rows, $id): array => [
                'id' => (int) $id,
                'planned_budget' => (float) $rows->sum('planned_budget'),
                'realized_budget' => (float) $rows->sum('realized_budget'),
            ]);
        $programKerjaQuery = ProgramKerjaRka::query()->where('tahun', $budgetYear);
        if ($tpbId) {
            $tpbNumber === null
                ? $programKerjaQuery->whereRaw('1 = 0')
                : $programKerjaQuery->where('no_tpb', $tpbNumber);
        }
        if ($priorityFilter !== null && $priorityFilter !== '') {
            $programKerjaQuery->where(function (Builder $priorities) use ($priorityFilter): void {
                if ((bool) $priorityFilter) {
                    $priorities->whereNotNull('prioritas_bidang')->whereRaw("TRIM(prioritas_bidang) <> ''");
                } else {
                    $priorities->whereNull('prioritas_bidang')->orWhereRaw("TRIM(prioritas_bidang) = ''");
                }
            });
        }
        $programKerjaByPillar = $programKerjaQuery->get()
            ->groupBy(fn (ProgramKerjaRka $row): string => Str::lower(trim($row->pilar)));

        $pillarData = collect(array_keys($pillarColors))
            ->map(function (string $name) use ($pillarColors, $pillars, $pillarsById, $pillarCounts, $financialRows, $budgetYear, $tpbId, $programKerjaByPillar): array {
                $pillar = $pillars->get($name);
                $pillarRows = $financialRows->filter(function (array $row) use ($pillar, $name, $pillarsById): bool {
                    $programWorkPillar = $row['program']->programKerjaRka?->pilar;
                    $programPillar = filled($programWorkPillar)
                        ? $programWorkPillar
                        : $pillarsById->get($row['program']->pillar_id)?->name;

                    return Str::lower(trim((string) $programPillar)) === Str::lower($name);
                });
                $programKerjaRows = $programKerjaByPillar->get(Str::lower($name), collect());
                $pillarAllocations = $pillarRows->flatMap(function (array $row) use ($budgetYear, $tpbId) {
                    return $row['program']->tpbAllocations
                        ->where('tahun', $budgetYear)
                        ->when($tpbId, fn ($allocations) => $allocations->where('tpb_dashboard_id', $tpbId));
                });
                $cashReal = (float) $pillarRows->sum(fn (array $row): float => (float) $row['realization']['cash_real']);
                $valuation = (float) $pillarRows->sum(fn (array $row): float => (float) $row['realization']['valuation_total']);
                $realizedTotal = $cashReal + $valuation;
                $rkaBudget = (float) $programKerjaRows->sum(fn (ProgramKerjaRka $row): float => (float) $row->rka);

                return [
                    'id' => $pillar?->id,
                    'label' => $name,
                    'color' => $pillar?->color_hex ?: $pillarColors[$name],
                    'total' => (int) ($pillar ? $pillarCounts->get($pillar->id, 0) : 0),
                    'program_kerja_count' => $programKerjaRows->count(),
                    'rka_budget' => $rkaBudget,
                    'realized_total' => $realizedTotal,
                    'achievement_percentage' => $rkaBudget > 0 ? round($realizedTotal / $rkaBudget * 100, 1) : 0,
                    'planned_budget' => $tpbId
                        ? (float) $pillarAllocations->sum('rencana_anggaran')
                        : (float) $pillarRows->sum(fn (array $row): float => (float) $row['program']->rencana_anggaran),
                    'realized_budget' => $tpbId
                        ? (float) $pillarAllocations->sum('realisasi_anggaran')
                        : (float) $pillarRows->sum(fn (array $row): float => max(
                            (float) $row['realization']['total_realization'],
                            (float) $row['allocation_realized'],
                        )),
                    'cash_real' => $cashReal,
                    'valuation_total' => $valuation,
                ];
            });

        $statusLabels = [
            'pending_fase1' => 'Menunggu Persetujuan Fase 1',
            'approved_fase1' => 'Disetujui Fase 1',
            'pending_fase2' => 'Menunggu Fase 2',
            'completed' => 'Selesai',
            'menunggu_review_proposal' => 'Menunggu Review Proposal',
            'revisi' => 'Revisi Proposal',
            'proposal_approve' => 'Proposal Disetujui',
            'menunggu_review_survei' => 'Menunggu Review Survei',
            'perbaikan' => 'Perbaikan',
            'survei_disetujui' => 'Survei Disetujui',
            'tertunda' => 'Tertunda',
            'pelaksanaan' => 'Dilaksanakan',
            'kasbon_disetujui' => 'Kasbon Disetujui',
            'kasbon_ditolak' => 'Kasbon Ditolak',
            'menunggu_review_laporan_akhir' => 'Menunggu Review Laporan Akhir',
            'revisi_laporan_akhir' => 'Revisi Laporan Akhir',
            'selesai' => 'Selesai',
            'berhenti' => 'Berhenti',
            'ditolak' => 'Ditolak',
        ];
        $statusCounts = (clone $publicPrograms)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $priorities = (clone $publicPrograms)->where('is_program_prioritas', true);
        $priorityTotal = (int) (clone $priorities)->count();
        $priorityCompleted = (int) (clone $priorities)->whereIn('status', ['selesai', 'completed'])->count();
        $allocations = ProgramTpbAllocation::query()
            ->where('tahun', $budgetYear)
            ->whereHas('program', function (Builder $query) use ($year, $periodStart, $periodEnd): void {
                $query->where('is_archived', false)->whereIn('status', Program::PUBLIC_STATUSES)
                    ->when($year !== null, fn (Builder $dateQuery) => $dateQuery->where(function (Builder $periodQuery) use ($periodStart, $periodEnd): void {
                        $periodQuery->whereBetween('tanggal_program', [$periodStart->toDateString(), $periodEnd->toDateString()])
                            ->orWhere(function (Builder $fallback) use ($periodStart, $periodEnd): void {
                                $fallback->whereNull('tanggal_program')->whereBetween('created_at', [$periodStart, $periodEnd]);
                            });
                    }));
            })
            ->when($tpbId, fn (Builder $query) => $query->where('tpb_dashboard_id', $tpbId));
        $allocationBudget = (float) (clone $allocations)->sum('rencana_anggaran');
        $allocationRealized = (float) (clone $allocations)->sum('realisasi_anggaran');
        $selectedPrograms = (clone $publicPrograms);
        $plannedBudget = $tpbId
            ? $allocationBudget
            : (float) $selectedPrograms->sum('rencana_anggaran');
        $realizedBudget = $tpbId
            ? $allocationRealized
            : (float) $financialRows->sum(fn (array $row): float => max(
                (float) $row['realization']['total_realization'],
                (float) $row['allocation_realized'],
            ));

        $budgetQuery = TpbRkaBudget::query()->forPeriod($budgetYear, $month)->when($tpbId, fn (Builder $query) => $query->where('tpb_dashboard_id', $tpbId));
        $rkaBudget = (float) (clone $budgetQuery)->sum('pagu_anggaran');
        $rkaRealized = (float) ProgramTpbAllocation::query()
            ->where('tahun', $budgetYear)
            ->whereNotNull('realisasi_anggaran')
            ->when($tpbId, fn (Builder $query) => $query->where('tpb_dashboard_id', $tpbId))
            ->whereHas('program', function (Builder $query) use ($periodStart, $periodEnd): void {
                $query->where(function (Builder $dates) use ($periodStart, $periodEnd): void {
                    $dates->whereBetween('tanggal_program', [$periodStart->toDateString(), $periodEnd->toDateString()])
                        ->orWhere(function (Builder $fallback) use ($periodStart, $periodEnd): void {
                            $fallback->whereNull('tanggal_program')->whereBetween('created_at', [$periodStart, $periodEnd]);
                        });
                });
            })
            ->sum('realisasi_anggaran');

        return [
            'total' => (int) (clone $publicPrograms)->count(),
            'summary' => [
                'planned_budget' => $plannedBudget,
                'realized_budget' => $realizedBudget,
                'cash_real' => (float) $financialRows->sum(fn (array $row): float => (float) $row['realization']['cash_real']),
                'valuation_total' => (float) $financialRows->sum(fn (array $row): float => (float) $row['realization']['valuation_total']),
                'total_realization' => (float) $financialRows->sum(fn (array $row): float => max(
                    (float) $row['realization']['total_realization'],
                    (float) $row['allocation_realized'],
                )),
                'rka_budget' => $rkaBudget,
                'rka_realized' => $rkaRealized,
                'remaining_budget' => $rkaBudget - $rkaRealized,
                'priority_total' => $priorityTotal,
                'priority_completed' => $priorityCompleted,
                'priority_percent' => $priorityTotal > 0 ? round($priorityCompleted / $priorityTotal * 100, 1) : 0,
            ],
            'pillars' => $pillarData->values(),
            'monthly_realization' => $monthlyRealization,
            'tpb_realization' => $tpbOptions
                ->map(fn (TpbDashboard $tpb): array => [
                    'id' => $tpb->id,
                    'label' => trim((string) $tpb->nomor_tpb) ?: 'TPB '.$tpb->id,
                    'name' => trim((string) $tpb->nama_tpb),
                    'planned_budget' => (float) ($tpbRealization->get($tpb->id)['planned_budget'] ?? 0),
                    'realized_budget' => (float) ($tpbRealization->get($tpb->id)['realized_budget'] ?? 0),
                ])
                ->filter(fn (array $tpb): bool => ! $tpbId || $tpb['id'] === $tpbId)
                ->values(),
            'details' => $financialRows
                ->sortByDesc(fn (array $row): int => $row['date']->getTimestamp())
                ->map(fn (array $row): array => [
                    'name' => $row['program']->nama_program,
                    'date' => $row['date']->format('d-m-Y'),
                    'pillar' => $pillarsById->get($row['program']->pillar_id)?->name ?? 'Belum dipilih',
                    'priority' => (bool) $row['program']->is_program_prioritas,
                    'cash_real' => (float) $row['realization']['cash_real'],
                    'valuation' => (float) $row['realization']['valuation_total'],
                    'total_realization' => max(
                        (float) $row['realization']['total_realization'],
                        (float) $row['allocation_realized'],
                    ),
                    'other_realization' => max(
                        0,
                        max(
                            (float) $row['realization']['total_realization'],
                            (float) $row['allocation_realized'],
                        ) - (float) $row['realization']['cash_real'] - (float) $row['realization']['valuation_total'],
                    ),
                ])
                ->values(),
            'statuses' => collect($statusLabels)
                ->map(fn (string $label, string $key): array => [
                    'label' => $label,
                    'total' => (int) $statusCounts->get($key, 0),
                ])
                ->filter(fn (array $status): bool => $status['total'] > 0)
                ->groupBy('label')
                ->map(fn ($statuses): array => [
                    'label' => $statuses->first()['label'],
                    'total' => (int) $statuses->sum('total'),
                ])
                ->values(),
        ];
    }

    private function umkmData(string $category): array
    {
        $mitra = PumkMitra::query()->where('kategori_binaan', $category);
        $loans = PumkPinjaman::query()->whereHas(
            'mitra',
            fn ($query) => $query->where('kategori_binaan', $category),
        );

        return [
            'total_mitra' => (int) (clone $mitra)->count(),
            'total_penyaluran' => (float) (clone $loans)->sum('pinjaman_pokok'),
            'regions' => $this->mitraBreakdown($category, 'region'),
            'sectors' => $this->mitraBreakdown($category, 'sector'),
            'quality' => $this->qualityData($category),
        ];
    }

    private function briData(): array
    {
        $periods = PumkBriPeriod::query()
            ->withSum('realisasi', 'nominal')
            ->orderByDesc('periode_tahun')
            ->limit(8)
            ->get()
            ->map(fn (PumkBriPeriod $period): array => [
                'year' => (string) $period->periode_tahun,
                'rka' => (float) $period->anggaran_rka,
                'realization' => (float) ($period->realisasi_sum_nominal ?? 0),
            ])
            ->reverse()
            ->values();

        return [
            'total_mitra' => (int) PumkMitra::query()->where('kategori_binaan', 'bri')->count(),
            'total_rka' => (float) PumkBriPeriod::query()->sum('anggaran_rka'),
            'total_realization' => (float) PumkBriRealization::query()->sum('nominal'),
            'periods' => $periods,
            'quality' => $this->qualityData('bri'),
        ];
    }

    private function mitraBreakdown(string $category, string $dimension): array
    {
        $label = $dimension === 'region'
            ? "COALESCE(NULLIF(mitra.kabupaten_kota, ''), NULLIF(wilayah.nama, ''), NULLIF(mitra.wilayah_sumber, ''), NULLIF(mitra.provinsi, ''), 'Belum terdata')"
            : "COALESCE(NULLIF(sektor.nama, ''), NULLIF(mitra.sektor_sumber, ''), 'Belum terdata')";

        $query = DB::table('pumk_mitra as mitra')
            ->where('mitra.kategori_binaan', $category);

        if ($dimension === 'region') {
            $query->leftJoin('pumk_wilayah as wilayah', 'wilayah.id', '=', 'mitra.wilayah_id');
        } else {
            $query->leftJoin('pumk_sektor_usaha as sektor', 'sektor.id', '=', 'mitra.sektor_usaha_id');
        }

        return $query
            ->selectRaw("{$label} AS label, COUNT(*) AS total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->limit(6)
            ->get()
            ->map(fn (object $row): array => [
                'label' => (string) $row->label,
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function qualityData(string $category): array
    {
        $counts = PumkPinjaman::query()
            ->where('is_active', true)
            ->where('status', PumkPinjaman::STATUS_AKTIF)
            ->whereHas('mitra', fn ($query) => $query->where('kategori_binaan', $category))
            ->selectRaw('kolektibilitas, COUNT(*) AS total')
            ->groupBy('kolektibilitas')
            ->pluck('total', 'kolektibilitas');

        return collect(self::QUALITY)
            ->map(fn (array $item, string $key): array => [
                'key' => $key,
                'label' => $item['label'],
                'color' => $item['color'],
                'total' => (int) $counts->get($key, 0),
            ])
            ->values()
            ->all();
    }
}
