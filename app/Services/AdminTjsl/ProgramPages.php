<?php

namespace App\Services\AdminTjsl;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramTpbAllocation;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Support\TjslSubmissionStatusFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

final class ProgramPages
{
    public function __construct(private readonly ProgramWorkflow $workflow) {}

    public function index(Request $request): View
    {
        $statusFilter = TjslSubmissionStatusFilter::selectedProgram($request, true);
        $selectedPillar = $request->filled('pillar')
            ? Pillar::where('slug', $request->query('pillar'))->first()
            : null;

        $programsQuery = Program::with('pillar')
            ->where('created_by', $request->user()->id)
            ->where('is_archived', false)
            ->when($selectedPillar, fn ($query) => $query->where('pillar_id', $selectedPillar->id));
        $programs = TjslSubmissionStatusFilter::apply($programsQuery, $statusFilter, true)->latest()->get();

        return view('admin.programs.index', [
            'programs' => $programs,
            'selectedPillar' => $selectedPillar,
            'statusFilter' => $statusFilter,
            'statusOptions' => TjslSubmissionStatusFilter::programOptions(true),
        ]);
    }

    public function create(): View
    {
        $program = new Program;
        $program->fill(['jenis_kerjasama' => 'pks', 'tipe_kerjasama' => 'PKS']);

        return view('admin.programs.form', [
            'program' => $program,
            'pillars' => Pillar::all(),
            'editable' => true,
            'legacyForm' => false,
        ]);
    }

    public function createCooperationForm(string $jenisKerjasama): View
    {
        $jenisKerjasama = str_replace('-', '_', $jenisKerjasama);
        abort_unless(in_array($jenisKerjasama, Program::COOPERATION_TYPES, true), 404);

        $program = new Program;
        $program->fill(['jenis_kerjasama' => $jenisKerjasama]);

        return view('admin.programs.form', [
            'program' => $program,
            'pillars' => Pillar::all(),
            'editable' => true,
            'legacyForm' => true,
        ]);
    }

    public function show(Request $request, Program $program): View
    {
        $this->workflow->own($request, $program);
        $program->load('pillar', 'documents', 'photos', 'tujuan', 'assistanceItems', 'actualAssistanceItems', 'verificationVendors', 'logs.changer', 'tpbAllocations');
        $tpbOptions = TpbDashboard::query()->orderBy('nomor_tpb')->get();
        $budgetDate = Carbon::parse($program->tanggal_pelaksanaan ?? $program->tanggal_program ?? $program->created_at ?? now());
        $budgetYear = (int) $budgetDate->format('Y');
        $budgetMonth = (int) $budgetDate->format('n');
        $budgetPeriodStart = $budgetDate->copy()->startOfMonth()->startOfDay();
        $budgetPeriodEnd = $budgetDate->copy()->endOfMonth()->endOfDay();
        $tpbBudgets = TpbRkaBudget::query()->forPeriod($budgetYear, $budgetMonth)->get()->keyBy('tpb_dashboard_id');
        $tpbRealizations = ProgramTpbAllocation::query()
            ->where('tahun', $budgetYear)
            ->whereNotNull('realisasi_anggaran')
            ->whereHas('program', function (Builder $query) use ($budgetPeriodStart, $budgetPeriodEnd): void {
                $query->where(function (Builder $dates) use ($budgetPeriodStart, $budgetPeriodEnd): void {
                    $dates->whereBetween('tanggal_pelaksanaan', [$budgetPeriodStart->toDateString(), $budgetPeriodEnd->toDateString()])
                        ->orWhere(function (Builder $fallbackExecutionDate) use ($budgetPeriodStart, $budgetPeriodEnd): void {
                            $fallbackExecutionDate->whereNull('tanggal_pelaksanaan')
                                ->where(function (Builder $plannedDate) use ($budgetPeriodStart, $budgetPeriodEnd): void {
                                    $plannedDate->whereBetween('tanggal_program', [$budgetPeriodStart->toDateString(), $budgetPeriodEnd->toDateString()])
                                        ->orWhere(function (Builder $fallbackProgramDate) use ($budgetPeriodStart, $budgetPeriodEnd): void {
                                            $fallbackProgramDate->whereNull('tanggal_program')
                                                ->whereBetween('created_at', [$budgetPeriodStart, $budgetPeriodEnd]);
                                        });
                                });
                        });
                });
            })
            ->selectRaw('tpb_dashboard_id, SUM(realisasi_anggaran) AS total')
            ->groupBy('tpb_dashboard_id')
            ->pluck('total', 'tpb_dashboard_id');
        $tpbBudgetData = $tpbOptions->mapWithKeys(fn (TpbDashboard $tpb): array => [
            $tpb->id => [
                'pagu' => (float) ($tpbBudgets->get($tpb->id)?->pagu_anggaran ?? 0),
                'realisasi' => (float) $tpbRealizations->get($tpb->id, 0),
            ],
        ]);

        return view('admin.programs.form', [
            'program' => $program,
            'pillars' => Pillar::all(),
            'tpbOptions' => $tpbOptions,
            'tpbBudgetYear' => $budgetYear,
            'tpbBudgetMonth' => $budgetMonth,
            'tpbBudgetData' => $tpbBudgetData,
            'editable' => $program->canBeEdited(),
        ]);
    }

    public function phaseTwo(Request $request, Program $program): View
    {
        $this->workflow->own($request, $program);
        abort_unless(
            ! $program->is_archived
            && in_array($program->status, ['approved_fase1', 'pending_fase2', 'completed'], true),
            403,
        );

        return view('admin.programs.phase-two', [
            'program' => $program->load('documents', 'photos'),
            'bastDocument' => $program->documents->firstWhere('document_type', 'bast'),
            'editable' => $program->canUploadBast(),
        ]);
    }

    public function authorizeOwner(Request $request, Program $program): void
    {
        $this->workflow->own($request, $program);
    }
}
