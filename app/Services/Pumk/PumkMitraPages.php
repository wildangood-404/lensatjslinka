<?php

namespace App\Services\Pumk;

use App\Models\PumkMitra;
use App\Models\PumkPinjaman;
use App\Models\PumkPinjamanDokumen;
use App\Models\PumkSektorUsaha;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PumkMitraPages
{
    public function index(Request $request, PumkCollectibilitySummaryService $collectibilitySummary, string $sourceCategory = 'reguler'): View|RedirectResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'wilayah' => ['nullable', 'string', 'max:255'],
            'sektor' => ['nullable', 'integer', 'exists:pumk_sektor_usaha,id'],
            'kolektibilitas' => ['nullable', Rule::in($this->collectibilityValues())],
            'status_reschedule' => ['nullable', Rule::in(array_keys(PumkRescheduleStatus::options()))],
            'status' => ['nullable', Rule::in(['aktif', 'lunas', 'semua'])],
        ]);
        $statusFilter = $filters['status'] ?? 'aktif';
        $selectedCollectibility = $filters['kolektibilitas'] ?? null;
        if ($sourceCategory === 'reguler' && $selectedCollectibility === 'lunas' && $statusFilter !== 'semua') {
            return redirect()->route($request->route()->getName(), [...$filters, 'status' => 'semua']);
        }

        $selectedRescheduleStatus = $filters['status_reschedule'] ?? null;
        $selectedRecap = $selectedCollectibility !== null
            ? $collectibilitySummary->matchingLoanIdsWithSummary($filters, $selectedCollectibility, $sourceCategory, $selectedRescheduleStatus)
            : null;
        $matchingLoanIds = $selectedRecap['ids'] ?? null;
        $applyLoanFilters = function ($query) use ($statusFilter, $matchingLoanIds, $selectedRescheduleStatus): void {
            $query
                ->with(['saldoAwal', 'angsuran', 'closures', 'classificationHistory', 'rescheduleVersions'])
                ->when($statusFilter === 'aktif', fn (Builder $loan) => $loan->where('status', PumkPinjaman::STATUS_AKTIF)->where('is_active', true))
                ->when($statusFilter === 'lunas', fn (Builder $loan) => $loan->where('status', PumkPinjaman::STATUS_LUNAS))
                ->when($matchingLoanIds !== null, fn (Builder $loan) => $loan->whereIn('id', $matchingLoanIds))
                ->when($selectedRescheduleStatus !== null, fn (Builder $loan) => PumkRescheduleStatus::constrainQuery($loan, $selectedRescheduleStatus))
                ->latest('tanggal_pencairan')
                ->latest('id');
        };

        $mitraQuery = PumkMitra::query()
            ->where('kategori_binaan', $sourceCategory)
            ->withExists('pinjamanAktif')
            ->with([
                'wilayah:id,nama',
                'sektorUsaha:id,nama',
                'pinjaman' => $applyLoanFilters,
            ])
            ->when($statusFilter === 'aktif', fn ($query) => $query->whereHas('pinjamanAktif'))
            ->when($statusFilter === 'lunas', fn ($query) => $query
                ->whereDoesntHave('pinjamanAktif')
                ->whereHas('pinjaman', fn ($loan) => $loan->where('status', PumkPinjaman::STATUS_LUNAS)))
            ->when(filled($filters['q'] ?? null), function ($query) use ($filters): void {
                $keyword = trim((string) $filters['q']);
                $query->where('nama_mitra', 'like', '%'.$keyword.'%');
            })
            ->when(filled($filters['wilayah'] ?? null), function ($query) use ($filters): void {
                $location = trim((string) $filters['wilayah']);
                $query->where(function ($locationQuery) use ($location): void {
                    $locationQuery
                        ->where('kabupaten_kota', 'like', '%'.$location.'%')
                        ->orWhere('provinsi', 'like', '%'.$location.'%')
                        ->orWhere('wilayah_sumber', 'like', '%'.$location.'%')
                        ->when(ctype_digit($location), fn ($query) => $query->orWhere('wilayah_id', (int) $location))
                        ->orWhereHas('wilayah', fn ($region) => $region->where('nama', 'like', '%'.$location.'%'));
                });
            })
            ->when(filled($filters['sektor'] ?? null), fn ($query) => $query->where('sektor_usaha_id', $filters['sektor']))
            ->when($matchingLoanIds !== null, function ($query) use ($matchingLoanIds, $statusFilter): void {
                $query->whereHas('pinjaman', fn ($pinjaman) => $pinjaman
                    ->whereIn('id', $matchingLoanIds)
                    ->when($statusFilter === 'aktif', fn ($loan) => $loan->where('status', PumkPinjaman::STATUS_AKTIF)->where('is_active', true))
                    ->when($statusFilter === 'lunas', fn ($loan) => $loan->where('status', PumkPinjaman::STATUS_LUNAS)));
            })
            ->when($selectedRescheduleStatus !== null, fn ($query) => $query->whereHas('pinjaman', $applyLoanFilters))
            ->orderBy('nama_mitra');

        $mitraList = $mitraQuery->paginate(15)->withQueryString();
        foreach ($mitraList as $mitra) {
            foreach ($mitra->pinjaman as $pinjaman) {
                $position = $collectibilitySummary->positionForLoan($pinjaman);
                $pinjaman->setAttribute('rekap_category', $collectibilitySummary->categoryForLoan($pinjaman, $position));
                $pinjaman->setAttribute('rekap_balance', $position['balance']);
                $pinjaman->setAttribute(
                    'reschedule_category',
                    PumkRescheduleStatus::statusForLoan($pinjaman, $mitra->nama_mitra),
                );
            }
        }

        return view('pumk-admin.mitra.index', [
            'mitraList' => $mitraList,
            'collectibilitySummary' => $selectedRecap['summary'] ?? null,
            'selectedCollectibility' => $selectedCollectibility,
            'selectedRescheduleStatus' => $selectedRescheduleStatus,
            'rescheduleStatusOptions' => PumkRescheduleStatus::options(),
            'sektorList' => PumkSektorUsaha::query()->where('is_active', true)->orderBy('nama')->get(['id', 'nama']),
            'collectibilityOptions' => $this->collectibilityOptions(),
            'statusFilter' => $statusFilter,
            'sourceCategory' => $sourceCategory,
        ]);
    }

    public function create(string $sourceCategory = 'reguler'): View
    {
        return view('pumk-admin.mitra.form', $this->formData(new PumkMitra, new PumkPinjaman, $sourceCategory));
    }

    public function show(Request $request, PumkMitra $mitra, KartuPiutangService $kartuPiutang, PumkLoanSettlementService $settlement, string $sourceCategory = 'reguler'): View
    {
        abort_unless($mitra->kategori_binaan === $sourceCategory, 404);
        $mitra->load([
            'wilayah:id,nama',
            'sektorUsaha:id,nama',
            'pinjaman' => fn ($query) => $query
                ->with([
                    'saldoAwal',
                    'angsuran' => fn ($angsuran) => $angsuran->oldest('periode'),
                    'dokumenKontrak',
                    'rescheduleVersions',
                ])
                ->latest('tanggal_pencairan')
                ->latest('id'),
        ]);

        /** @var PumkPinjaman|null $pinjaman */
        $requestedLoanId = $request->integer('pinjaman');
        $pinjaman = $requestedLoanId
            ? $mitra->pinjaman->firstWhere('id', $requestedLoanId)
            : ($mitra->pinjaman->firstWhere('status', PumkPinjaman::STATUS_AKTIF) ?? $mitra->pinjaman->first());
        abort_if($requestedLoanId && ! $pinjaman, 404);
        $tahun = PumkYearFilter::requestedYear($request) ?? 'terbaru';
        $kartu = $pinjaman ? $kartuPiutang->buat($pinjaman, tahun: $tahun) : null;
        $calculation = $kartu['calculation'] ?? null;
        $settlementPreview = $pinjaman?->status === PumkPinjaman::STATUS_AKTIF && $pinjaman->is_active
            ? $settlement->preview($pinjaman, card: $calculation)
            : null;
        $pinjamanList = $mitra->pinjaman;

        $mitraRoutePrefix = $sourceCategory === 'bri' ? 'pumk-admin.umkm-binaan-bri' : 'pumk-admin.mitra';
        $cardRouteName = $sourceCategory === 'bri' ? 'pumk-admin.umkm-binaan-bri.card' : 'pumk-admin.mitra.show';
        $listRouteName = $sourceCategory === 'bri' ? 'pumk-admin.umkm-binaan-bri.index' : 'pumk-admin.umkm-binaan.index';
        $editRouteName = $sourceCategory === 'bri' ? 'pumk-admin.umkm-binaan-bri.edit' : 'pumk-admin.mitra.edit';
        $installmentStoreRouteName = $sourceCategory === 'bri' ? 'pumk-admin.umkm-binaan-bri.installment.store' : 'pumk-admin.mitra.angsuran.store';
        $installmentUpdateRouteName = $sourceCategory === 'bri' ? 'pumk-admin.umkm-binaan-bri.installment.update' : 'pumk-admin.mitra.angsuran.update';

        return view('pumk-admin.mitra.show', compact(
            'mitra', 'pinjaman', 'pinjamanList', 'kartu', 'calculation', 'settlementPreview',
            'sourceCategory', 'mitraRoutePrefix', 'cardRouteName', 'listRouteName', 'editRouteName',
            'installmentStoreRouteName', 'installmentUpdateRouteName',
        ));
    }

    public function edit(Request $request, PumkMitra $mitra, string $sourceCategory = 'reguler'): View
    {
        abort_unless($mitra->kategori_binaan === $sourceCategory, 404);
        $request->validate(['new_loan' => ['prohibited']]);
        $mitra->load([
            'dokumenPendukung',
            'pinjaman' => fn ($query) => $query->with('dokumenKontrak')->latest('id'),
        ]);
        $id = $request->integer('pinjaman');
        $pinjaman = $id
            ? $mitra->pinjaman->firstWhere('id', $id)
            : ($mitra->pinjaman->first(fn ($loan) => $loan->status === PumkPinjaman::STATUS_AKTIF && $loan->is_active)
                ?? $mitra->pinjaman->first());
        abort_if(! $pinjaman, 404, 'Pinjaman tidak ditemukan.');

        return view('pumk-admin.mitra.form', $this->formData($mitra, $pinjaman, $sourceCategory));
    }

    private function formData(PumkMitra $mitra, PumkPinjaman $pinjaman, string $sourceCategory): array
    {
        $pinjaman->loadMissing('rescheduleVersions');

        return [
            'mitra' => $mitra,
            'pinjaman' => $pinjaman,
            'sourceCategory' => $sourceCategory,
            'selectedRescheduleStatus' => PumkRescheduleStatus::statusForLoan($pinjaman, $mitra->nama_mitra),
            'rescheduleStatusOptions' => PumkRescheduleStatus::options(),
            'sektorList' => PumkSektorUsaha::query()->where('is_active', true)->orderBy('nama')->get(['id', 'nama']),
            'documentTypes' => PumkPinjamanDokumen::TYPES,
            'contractDocuments' => $pinjaman->exists
                ? $pinjaman->dokumenKontrak->keyBy('jenis_dokumen')
                : collect(),
        ];
    }

    private function collectibilityValues(): array
    {
        return array_keys($this->collectibilityOptions());
    }

    private function collectibilityOptions(): array
    {
        return [
            'lancar' => 'Lancar',
            'kurang_lancar' => 'Kurang Lancar',
            'diragukan' => 'Diragukan',
            'macet' => 'Macet',
            'bermasalah' => 'Bermasalah',
            'lunas' => 'Lunas',
        ];
    }
}
