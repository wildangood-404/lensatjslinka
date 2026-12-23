<?php

namespace App\Http\Controllers;

use App\Exports\ReportTablesExcelExport;
use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramActualAssistanceItem;
use App\Models\ProgramDocument;
use App\Models\ProgramKerjaRka;
use App\Models\ProgramTpbAllocation;
use App\Models\StatusLog;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Services\AdminTjsl\ProgramArchiveDownload;
use App\Services\AdminTjsl\ProgramChanges;
use App\Services\AdminTjsl\ProgramDocuments;
use App\Services\AdminTjsl\ProgramPages;
use App\Services\AdminTjsl\ProgramWorkflow;
use App\Services\ProgramRealizationSummary;
use App\Services\ProgramReportTableBuilder;
use App\Services\SubmissionNotificationService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminProgramController extends Controller
{
    public function __construct(
        private readonly ProgramPages $pages,
        private readonly ProgramChanges $changes,
        private readonly ProgramDocuments $documents,
    ) {}

    public function index(Request $request): View
    {
        return $this->pages->index($request);
    }

    public function exportStatusPdf(Request $request): \Illuminate\Http\Response
    {
        return $this->downloadStatusPrograms($request, 'pdf');
    }

    public function exportStatusExcel(Request $request): StreamedResponse
    {
        return $this->downloadStatusPrograms($request, 'excel');
    }

    private function downloadStatusPrograms(Request $request, string $format): \Illuminate\Http\Response|StreamedResponse
    {
        $data = $this->pages->indexData($request);
        $statusLabel = $data['statusOptions'][$data['statusFilter']] ?? $data['statusFilter'];
        $pillarLabel = $data['selectedPillar']?->name ?? 'Semua Pilar';
        $table = app(ProgramReportTableBuilder::class)->statusPrograms(
            $data['programs'],
            'Status Program',
            'Status: '.$statusLabel,
            'Pilar: '.$pillarLabel,
        );
        $extension = $format === 'excel' ? 'xlsx' : 'pdf';
        $filename = 'status-program-'.Str::slug($data['statusFilter']).'.'.$extension;

        if ($format === 'excel') {
            $spreadsheet = (new ReportTablesExcelExport([$table]))->spreadsheet();

            return response()->streamDownload(static function () use ($spreadsheet): void {
                (new Xlsx($spreadsheet))->save('php://output');
                $spreadsheet->disconnectWorksheets();
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('admin.report-program.pdf.tables', [
            'tables' => [$table],
            'documentTitle' => 'Status Program',
        ])->render(), 'UTF-8');
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function create(): View
    {
        return $this->pages->create();
    }

    public function createCooperationForm(string $jenisKerjasama): View
    {
        return $this->pages->createCooperationForm($jenisKerjasama);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->changes->store($request);
    }

    public function show(Request $request, Program $program): View
    {
        return $this->pages->show($request, $program);
    }

    public function downloadAll(Request $request, Program $program, ProgramArchiveDownload $download): BinaryFileResponse
    {
        $this->pages->authorizeOwner($request, $program);

        return $download->download($program);
    }

    public function edit(Request $request, Program $program): View
    {
        $this->pages->authorizeOwner($request, $program);
        $program->load('actualAssistanceItems');

        return view('admin.programs.edit-details', [
            'program' => $program,
            'tpbs' => TpbDashboard::query()->orderBy('nomor_tpb')->get(),
            'financials' => app(ProgramRealizationSummary::class)->forProgram($program),
            'hasRealizationBreakdown' => $program->realisasi_bantuan_uang_tunai !== null
                || $program->nilai_uang_barang_bekas !== null
                || $program->nilai_valuasi_program !== null
                || $program->actualAssistanceItems->isNotEmpty(),
        ]);
    }

    public function phaseTwo(Request $request, Program $program): View
    {
        return $this->pages->phaseTwo($request, $program);
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        if ($request->boolean('admin_full_edit')) {
            return $this->updateDetails($request, $program);
        }

        return $this->changes->update($request, $program);
    }

    public function destroy(Request $request, Program $program): RedirectResponse
    {
        $this->pages->authorizeOwner($request, $program);
        $documentPaths = $program->documents()->pluck('file_path')->filter()->all();
        $photoPaths = $program->photos()->pluck('file_path')
            ->concat($program->tujuan()->pluck('foto_path'))
            ->filter()
            ->all();

        DB::transaction(function () use ($program, $documentPaths, $photoPaths): void {
            if ($documentPaths !== []) {
                abort_unless(
                    Storage::disk('local')->delete($documentPaths),
                    500,
                    'Berkas program gagal dibersihkan. Program tidak dihapus.',
                );
            }
            if ($photoPaths !== []) {
                abort_unless(
                    Storage::disk('public')->delete($photoPaths),
                    500,
                    'Foto program gagal dibersihkan. Program tidak dihapus.',
                );
            }

            StatusLog::query()
                ->where('related_type', 'program')
                ->where('related_id', $program->id)
                ->delete();
            $program->delete();
        });

        return redirect()
            ->route('admin.programs.index')
            ->with('success', 'Program dan seluruh data pendukung terkait berhasil dihapus.');
    }

    public function storeActualAssistanceItem(Request $request, Program $program): RedirectResponse
    {
        $this->pages->authorizeOwner($request, $program);
        $this->normalizeCurrencyInputs($request, ['nominal']);
        $data = $request->validate([
            'tipe' => ['required', Rule::in(['barang', 'jasa'])],
            'nama_item' => ['required', 'string', 'max:255'],
            'jumlah' => ['nullable', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'tanggal_keluar' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], $this->actualAssistanceMessages());

        DB::transaction(function () use ($program, $data): void {
            $program->actualAssistanceItems()->create($data);
            $this->refreshRealizationTotals($program, true);
        });

        return redirect()
            ->route('admin.programs.show', $program)
            ->withFragment('stage-5')
            ->with('success', 'Rincian realisasi berhasil ditambahkan dan total program diperbarui.');
    }

    public function updateActualAssistanceItem(
        Request $request,
        Program $program,
        ProgramActualAssistanceItem $item,
    ): RedirectResponse {
        $this->pages->authorizeOwner($request, $program);
        $scopedItem = $program->actualAssistanceItems()->whereKey($item->getKey())->firstOrFail();
        $this->normalizeCurrencyInputs($request, ['nominal']);
        $data = $request->validate([
            'tipe' => ['required', Rule::in(['barang', 'jasa'])],
            'nama_item' => ['required', 'string', 'max:255'],
            'jumlah' => ['nullable', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'tanggal_keluar' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], $this->actualAssistanceMessages());

        DB::transaction(function () use ($program, $scopedItem, $data): void {
            $scopedItem->update($data);
            $this->refreshRealizationTotals($program, true);
        });

        return redirect()
            ->route('admin.programs.show', $program)
            ->withFragment('stage-5')
            ->with('success', 'Rincian realisasi berhasil diperbarui dan total program dihitung ulang.');
    }

    public function destroyActualAssistanceItem(
        Request $request,
        Program $program,
        ProgramActualAssistanceItem $item,
    ): RedirectResponse {
        $this->pages->authorizeOwner($request, $program);
        $scopedItem = $program->actualAssistanceItems()->whereKey($item->getKey())->firstOrFail();

        DB::transaction(function () use ($program, $scopedItem): void {
            $scopedItem->delete();
            $this->refreshRealizationTotals($program, true);
        });

        return redirect()
            ->route('admin.programs.show', $program)
            ->withFragment('stage-5')
            ->with('success', 'Rincian realisasi berhasil dihapus dan total program dihitung ulang.');
    }

    public function cancel(Request $request, Program $program): RedirectResponse
    {
        return $this->changes->cancel($request, $program);
    }

    public function uploadBast(Request $request, Program $program): RedirectResponse
    {
        return $this->documents->uploadBast($request, $program);
    }

    public function storeTahap2(Request $request, Program $program): RedirectResponse
    {
        $this->pages->authorizeOwner($request, $program);
        abort_unless(in_array($program->status, ['proposal_approve', 'perbaikan'], true), 403);

        if (is_string($request->input('sisa_anggaran'))
            && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $request->input('sisa_anggaran'))) {
            $request->merge(['sisa_anggaran' => preg_replace('/\D/', '', $request->input('sisa_anggaran'))]);
        }
        $vendorsInput = $request->input('vendors');
        $serviceVendorsInput = $request->input('service_vendors');
        foreach (['vendors' => $vendorsInput, 'service_vendors' => $serviceVendorsInput] as $field => $rows) {
            if (! is_array($rows)) {
                continue;
            }

            foreach ($rows as $index => $vendor) {
                if (isset($vendor['harga']) && is_string($vendor['harga'])) {
                    $rows[$index]['harga'] = preg_replace('/\D/', '', $vendor['harga']);
                }
            }
            $request->merge([$field => $rows]);
        }

        $assistanceTypes = $request->input('jenis_bantuan_verifikasi', []);
        $hasMoney = is_array($assistanceTypes) && in_array('uang', $assistanceTypes, true);
        $hasGoods = is_array($assistanceTypes) && in_array('barang', $assistanceTypes, true);
        $hasService = is_array($assistanceTypes) && in_array('jasa', $assistanceTypes, true);
        $isProcurement = $hasGoods && $request->input('jalur_pengadaan_barang') === 'proses_pengadaan';
        $requiresGoodsVendors = $isProcurement && $request->input('sub_jalur_pengadaan') === 'non_logistik';
        $isUsedGoods = $hasGoods && $request->input('jalur_pengadaan_barang') === 'barang_bekas';
        $requiresServiceVendors = $hasService && $request->input('kategori_jasa') === 'non_logistik';
        $data = $request->validate([
            'program_kerja_id' => ['required', 'integer', 'exists:program_kerja_rka,id'],
            'kebutuhan_program' => ['required', 'string'],
            'lokasi_program' => ['required', 'string', 'max:255'],
            'sasaran_program' => ['required', 'string', 'max:255'],
            'tanggal_pelaksanaan' => ['required', 'date'],
            'keterangan_verifikasi' => ['nullable', 'string'],
            'jenis_bantuan_verifikasi' => ['required', 'array', 'min:1'],
            'jenis_bantuan_verifikasi.*' => ['required', Rule::in(['uang', 'barang', 'jasa'])],
            'sumber_pencairan' => [Rule::requiredIf($hasMoney), 'nullable', Rule::in(['kas_bon', 'dana_sharing', 'lainnya'])],
            'sumber_pencairan_lainnya' => [Rule::requiredIf($hasMoney && $request->input('sumber_pencairan') === 'lainnya'), 'nullable', 'string', 'max:255'],
            'nama_pemilik_rekening' => [Rule::requiredIf($hasMoney), 'nullable', 'string', 'max:255'],
            'nomor_rekening' => [Rule::requiredIf($hasMoney), 'nullable', 'string', 'max:100'],
            'nama_bank' => [Rule::requiredIf($hasMoney), 'nullable', 'string', 'max:255'],
            'jalur_pengadaan_barang' => [Rule::requiredIf($hasGoods), 'nullable', Rule::in(['proses_pengadaan', 'barang_bekas'])],
            'sub_jalur_pengadaan' => [Rule::requiredIf($isProcurement), 'nullable', Rule::in(['logistik', 'non_logistik'])],
            'vendors' => [Rule::requiredIf($requiresGoodsVendors), 'nullable', 'array', 'min:1'],
            'vendors.*.nama_vendor' => [Rule::requiredIf($requiresGoodsVendors), 'nullable', 'string', 'max:255'],
            'vendors.*.rincian_barang' => [Rule::requiredIf($requiresGoodsVendors), 'nullable', 'string', 'max:255'],
            'vendors.*.harga' => [Rule::requiredIf($requiresGoodsVendors), 'nullable', 'numeric', 'min:0'],
            'sumber_barang' => [Rule::requiredIf($isUsedGoods), 'nullable', 'string', 'max:255'],
            'deskripsi_barang' => [Rule::requiredIf($isUsedGoods), 'nullable', 'string'],
            'kategori_jasa' => [Rule::requiredIf($hasService), 'nullable', Rule::in(['logistik', 'non_logistik', 'lainnya'])],
            'keterangan_jasa_verifikasi' => [Rule::requiredIf($hasService), 'nullable', 'string', 'max:255'],
            'service_vendors' => [Rule::requiredIf($requiresServiceVendors), 'nullable', 'array', 'min:1'],
            'service_vendors.*.nama_vendor' => [Rule::requiredIf($requiresServiceVendors), 'nullable', 'string', 'max:255'],
            'service_vendors.*.rincian_jasa' => [Rule::requiredIf($requiresServiceVendors), 'nullable', 'string', 'max:255'],
            'service_vendors.*.harga' => [Rule::requiredIf($requiresServiceVendors), 'nullable', 'numeric', 'min:0'],
            'survey_documents.*.nama' => ['nullable', 'string', 'max:255'],
            'survey_documents.*.file' => ['nullable', 'file', 'max:10240'],
            'phase2_documentation' => ['nullable', 'array', 'max:30'],
            'phase2_documentation.*' => ['file', 'max:10240'],
        ]);
        $hasSurvey = $program->documents()->where('kategori_tahap', 'survei')
            ->where('document_type', 'kelengkapan_survei')->exists();
        if (! $hasSurvey && ! $request->hasFile('survey_documents.kelengkapan_survei.file')) {
            return back()->withErrors([
                'survey_documents.kelengkapan_survei.file' => 'Dokumen Verifikasi Program wajib diunggah.',
            ])->withInput();
        }

        $from = $program->status;
        $vendors = $requiresGoodsVendors
            ? collect($data['vendors'] ?? [])->map(fn (array $vendor) => [
                ...$vendor,
                'tipe' => 'barang',
                'rincian_jasa' => null,
            ])->all()
            : [];
        $serviceVendors = $requiresServiceVendors
            ? collect($data['service_vendors'] ?? [])->map(fn (array $vendor) => [
                'tipe' => 'jasa',
                'nama_vendor' => $vendor['nama_vendor'],
                'rincian_barang' => '',
                'rincian_jasa' => $vendor['rincian_jasa'],
                'harga' => $vendor['harga'],
            ])->all()
            : [];
        unset($data['vendors'], $data['service_vendors'], $data['survey_documents'], $data['phase2_documentation']);
        $programKerja = ProgramKerjaRka::query()->findOrFail($data['program_kerja_id']);
        $linkedPrograms = $programKerja->programs()->with('actualAssistanceItems')->get();
        $realizationSummary = app(ProgramRealizationSummary::class);
        $totalRealization = $linkedPrograms->reduce(
            fn (string $total, Program $linkedProgram): string => bcadd(
                $total,
                $realizationSummary->forProgram($linkedProgram)['total_realization'],
                2,
            ),
            '0.00',
        );
        $programRealization = $realizationSummary->forProgram($program)['total_realization'];
        $pillar = Pillar::query()->get()->first(
            fn (Pillar $candidate): bool => mb_strtolower(trim($candidate->name)) === mb_strtolower(trim($programKerja->pilar)),
        );
        $tpb = TpbDashboard::query()->get()->first(
            fn (TpbDashboard $candidate): bool => preg_match('/\d+/', (string) $candidate->nomor_tpb, $matches) === 1
                && (int) $matches[0] === (int) $programKerja->no_tpb,
        );
        $data['program_kerja_id'] = $programKerja->id;
        $data['jenis_cid'] = $programKerja->jenis_program;
        $data['kesesuaian_rka'] = $programKerja->jenis_program;
        $data['pillar_id'] = $pillar?->id;
        $data['kategori_program'] = $programKerja->pilar;
        $data['pilar_verifikasi'] = $programKerja->pilar;
        $data['tpb_dashboard_id'] = $tpb?->id;
        $data['no_tpb'] = 'TPB '.$programKerja->no_tpb.' — '.$programKerja->nama_tpb;
        $data['jenis_program_tpb'] = $programKerja->prioritas_bidang;
        $data['is_program_prioritas'] = filled($programKerja->prioritas_bidang);
        $data['sisa_anggaran'] = bcsub((string) $programKerja->rka, $totalRealization, 2);
        if (! $hasMoney) {
            $data = array_merge($data, [
                'sumber_pencairan' => null,
                'sumber_pencairan_lainnya' => null,
                'nama_pemilik_rekening' => null,
                'nomor_rekening' => null,
                'nama_bank' => null,
            ]);
        }
        if (! $hasGoods) {
            $data = array_merge($data, [
                'jalur_pengadaan_barang' => null,
                'sub_jalur_pengadaan' => null,
                'sumber_barang' => null,
                'deskripsi_barang' => null,
            ]);
        } elseif (! $isProcurement) {
            $data['sub_jalur_pengadaan'] = null;
        }
        if ($hasGoods && ! $isUsedGoods) {
            $data['sumber_barang'] = null;
            $data['deskripsi_barang'] = null;
        }
        if (! $hasService) {
            $data['kategori_jasa'] = null;
            $data['keterangan_jasa_verifikasi'] = null;
        }
        if ($hasMoney && $data['sumber_pencairan'] !== 'lainnya') {
            $data['sumber_pencairan_lainnya'] = null;
        }

        DB::transaction(function () use ($request, $program, $from, $data, $vendors, $serviceVendors, $tpb, $programRealization): void {
            $this->changes->storeStageDocuments($request, $program, 'survei', 'survey_documents');
            foreach ($request->file('phase2_documentation', []) as $file) {
                $program->documents()->create([
                    'document_type' => 'dokumentasi_verifikasi',
                    'kategori_tahap' => 'survei',
                    'nama_dokumen' => $file->getClientOriginalName(),
                    'nama_file_asli' => $file->getClientOriginalName(),
                    'file_path' => $file->store("programs/{$program->id}/documents", 'local'),
                    'uploaded_at' => now(),
                ]);
            }
            $program->update([
                ...$data,
                'status' => 'menunggu_review_survei',
                'catatan_terakhir' => null,
            ]);
            if ($tpb) {
                $program->tpbAllocations()->updateOrCreate(
                    [
                        'tpb_dashboard_id' => $tpb->id,
                        'tahun' => (int) Carbon::parse($data['tanggal_pelaksanaan'])->format('Y'),
                    ],
                    [
                        'rencana_anggaran' => $program->rencana_anggaran ?? 0,
                        'realisasi_anggaran' => $programRealization,
                    ],
                );
            }
            $program->verificationVendors()->delete();
            foreach ([...$vendors, ...$serviceVendors] as $vendor) {
                $program->verificationVendors()->create($vendor);
            }
            app(ProgramWorkflow::class)->log(
                $program,
                $from,
                $program->status,
                $request->user()->id,
            );
        });
        app(SubmissionNotificationService::class)->programWorkflowSubmitted($program, 'survei');

        return back()->with('success', 'Verifikasi Program berhasil diajukan kepada Super Admin.');
    }

    public function updatePengajuan(Request $request, Program $program): RedirectResponse
    {
        $this->pages->authorizeOwner($request, $program);
        abort_unless(
            ! $program->is_archived
            && in_array($program->status, ['survei_disetujui', 'tertunda', 'pelaksanaan'], true),
            403,
        );
        $data = $request->validate([
            'jalur_pengajuan' => ['required', 'array', 'min:1'],
            'jalur_pengajuan.*' => [
                'required',
                Rule::in(['uang_tunai_kas_bon', 'barang_pengadaan_logistik', 'barang_bekas_jasa']),
            ],
        ]);

        $program->update(['jalur_pengajuan' => array_values(array_unique($data['jalur_pengajuan']))]);

        return redirect()
            ->route('admin.programs.show', $program)
            ->withFragment('stage-4')
            ->with('success', 'Tahap Pengajuan tersimpan. Tahap Pelaksanaan Program kini dapat diisi.');
    }

    public function updatePelaksanaan(Request $request, Program $program): RedirectResponse
    {
        $this->pages->authorizeOwner($request, $program);
        abort_unless(
            ! $program->is_archived
            && in_array($program->status, ['survei_disetujui', 'tertunda', 'pelaksanaan'], true),
            403,
        );
        abort_unless(is_array($program->jalur_pengajuan) && $program->jalur_pengajuan !== [], 403);

        $data = $request->validate([
            'status_operasional' => ['required', Rule::in(['tertunda', 'pelaksanaan'])],
            'catatan_operasional' => ['nullable', 'string', 'max:5000'],
        ]);
        $from = $program->status;
        $to = $data['status_operasional'];
        $note = $to === 'tertunda' ? ($data['catatan_operasional'] ?? null) : null;

        DB::transaction(function () use ($request, $program, $from, $to, $note): void {
            $program->update([
                'status' => $to,
                'status_operasional' => $to,
                'catatan_operasional' => $note,
            ]);
            if ($from !== $to) {
                app(ProgramWorkflow::class)->log(
                    $program,
                    $from,
                    $to,
                    $request->user()->id,
                    $note,
                );
            }
        });

        return redirect()
            ->route('admin.programs.show', $program)
            ->withFragment($to === 'pelaksanaan' ? 'stage-5' : 'stage-4')
            ->with('success', $to === 'pelaksanaan'
                ? 'Status pelaksanaan diperbarui. Tahap Pelaporan Akhir kini dapat diisi.'
                : 'Status pelaksanaan diperbarui menjadi Tertunda.');
    }

    public function updateKasbon(Request $request, Program $program): RedirectResponse
    {
        $this->pages->authorizeOwner($request, $program);
        abort_unless($program->status === 'survei_disetujui', 403);

        $decision = $request->input('kasbon_status');
        if ($decision === 'disetujui' && is_string($request->input('realisasi_anggaran'))) {
            $request->merge([
                'realisasi_anggaran' => preg_replace('/\D/', '', $request->input('realisasi_anggaran')),
            ]);
        }
        $data = $request->validate([
            'kasbon_status' => ['required', 'in:disetujui,ditolak'],
            'realisasi_anggaran' => ['required_if:kasbon_status,disetujui', 'nullable', 'numeric', 'min:0'],
            'catatan_penolakan' => ['required_if:kasbon_status,ditolak', 'nullable', 'string', 'min:5'],
        ]);

        $from = $program->status;
        $to = $data['kasbon_status'] === 'disetujui' ? 'kasbon_disetujui' : 'kasbon_ditolak';
        DB::transaction(function () use ($request, $program, $from, $to, $data): void {
            $program->update([
                'status' => $to,
                'realisasi_anggaran' => $data['realisasi_anggaran'] ?? $program->realisasi_anggaran,
                'catatan_terakhir' => $data['catatan_penolakan'] ?? null,
            ]);
            app(ProgramWorkflow::class)->log(
                $program,
                $from,
                $to,
                $request->user()->id,
                $data['catatan_penolakan'] ?? null,
            );
        });

        return back()->with('success', $to === 'kasbon_disetujui'
            ? 'Kasbon disetujui. Form Laporan Akhir kini dapat diisi.'
            : 'Kasbon ditolak dan program dinyatakan selesai.');
    }

    public function storeLaporanAkhir(Request $request, Program $program): RedirectResponse
    {
        $this->pages->authorizeOwner($request, $program);
        abort_unless(in_array($program->status, ['pelaksanaan', 'kasbon_disetujui', 'revisi_laporan_akhir'], true), 403);

        if (is_string($request->input('nilai_program_realisasi'))
            && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $request->input('nilai_program_realisasi'))) {
            $request->merge([
                'nilai_program_realisasi' => preg_replace('/\D/', '', $request->input('nilai_program_realisasi')),
            ]);
        }
        $data = $request->validate([
            'nama_program_laporan' => ['required', 'string', 'max:255'],
            'nilai_program_realisasi' => ['nullable', 'numeric', 'min:0'],
            'realisasi_bantuan_uang_tunai' => ['nullable', 'numeric', 'min:0'],
            'nilai_uang_barang_bekas' => ['nullable', 'numeric', 'min:0'],
            'realized_assistance_items' => ['nullable', 'array'],
            'realized_assistance_items.barang' => ['nullable', 'array'],
            'realized_assistance_items.barang.*.nama_item' => ['required', 'string', 'max:255'],
            'realized_assistance_items.barang.*.jumlah' => ['nullable', 'string', 'max:100'],
            'realized_assistance_items.barang.*.nominal' => ['required', 'numeric', 'min:0'],
            'realized_assistance_items.barang.*.tanggal_keluar' => ['nullable', 'date'],
            'realized_assistance_items.barang.*.keterangan' => ['nullable', 'string', 'max:1000'],
            'realized_assistance_items.jasa' => ['nullable', 'array'],
            'realized_assistance_items.jasa.*.nama_item' => ['required', 'string', 'max:255'],
            'realized_assistance_items.jasa.*.jumlah' => ['nullable', 'string', 'max:100'],
            'realized_assistance_items.jasa.*.nominal' => ['required', 'numeric', 'min:0'],
            'realized_assistance_items.jasa.*.tanggal_keluar' => ['nullable', 'date'],
            'realized_assistance_items.jasa.*.keterangan' => ['nullable', 'string', 'max:1000'],
            'no_dokumen_laporan' => ['required', 'string', 'max:255'],
            'nama_dokumen_laporan' => ['required', 'string', 'max:255'],
            'report_documents.pist.nama' => ['nullable', 'string', 'max:255'],
            'report_documents.pist.file' => ['nullable', 'file', 'max:10240'],
            'report_documents.*.nama' => ['nullable', 'string', 'max:255'],
            'report_documents.*.file' => ['nullable', 'file', 'max:10240'],
            'documentation_documents.*.nama' => ['nullable', 'string', 'max:255'],
            'documentation_documents.*.file' => ['nullable', 'file', 'max:10240'],
            'activity_photos' => ['nullable', 'array', 'max:30'],
            'activity_photos.*' => ['image', 'max:10240'],
        ]);
        $hasReport = $program->documents()->where('kategori_tahap', 'laporan_akhir')
            ->where('document_type', 'laporan_akhir')->exists();
        $hasDocumentation = $program->documents()->where('kategori_tahap', 'dokumentasi')
            ->where('document_type', 'dokumentasi_kegiatan')->exists();
        $hasPist = $program->documents()->where('kategori_tahap', 'laporan_akhir')
            ->where('document_type', 'pist')->exists();
        if ((! $hasReport && ! $request->hasFile('report_documents.laporan_akhir.file'))
            || (! $hasDocumentation && ! $request->hasFile('documentation_documents.dokumentasi_kegiatan.file'))
            || (! $hasPist && ! $request->hasFile('report_documents.pist.file'))) {
            return back()->withErrors([
                'report_documents.pist.file' => 'Dokumen PIST, Laporan Akhir, dan Dokumentasi Kegiatan wajib tersedia.',
            ])->withInput();
        }

        $from = $program->status;
        $metadata = $request->only([
            'nama_program_laporan',
            'nilai_program_realisasi',
            'no_dokumen_laporan',
            'nama_dokumen_laporan',
        ]);
        $realizedAssistanceItems = $data['realized_assistance_items'] ?? [];
        DB::transaction(function () use ($request, $program, $from, $metadata, $data, $realizedAssistanceItems): void {
            $this->changes->storeStageDocuments($request, $program, 'laporan_akhir', 'report_documents');
            $this->changes->storeStageDocuments($request, $program, 'dokumentasi', 'documentation_documents');
            foreach ($request->file('activity_photos', []) as $photo) {
                $program->documents()->create([
                    'document_type' => 'foto_kegiatan',
                    'kategori_tahap' => 'dokumentasi',
                    'nama_dokumen' => $photo->getClientOriginalName(),
                    'nama_file_asli' => $photo->getClientOriginalName(),
                    'file_path' => $photo->store("programs/{$program->id}/documents", 'local'),
                    'uploaded_at' => now(),
                ]);
            }
            $program->update([
                ...$metadata,
                'realisasi_bantuan_uang_tunai' => $data['realisasi_bantuan_uang_tunai'] ?? null,
                'nilai_uang_barang_bekas' => $data['nilai_uang_barang_bekas'] ?? null,
                'status' => 'menunggu_review_laporan_akhir',
                'catatan_terakhir' => null,
            ]);
            $program->actualAssistanceItems()->delete();
            foreach (['barang', 'jasa'] as $type) {
                foreach ($realizedAssistanceItems[$type] ?? [] as $item) {
                    $program->actualAssistanceItems()->create([
                        ...$item,
                        'tipe' => $type,
                    ]);
                }
            }
            $realization = app(\App\Services\ProgramRealizationSummary::class)
                ->forProgram($program->load('actualAssistanceItems'));
            $program->update([
                'nilai_program_realisasi' => $realization['total_realization'],
                'realisasi_anggaran' => $realization['total_realization'],
            ]);
            if ($program->tpb_dashboard_id && $program->tanggal_pelaksanaan) {
                $program->tpbAllocations()->updateOrCreate(
                    [
                        'tpb_dashboard_id' => $program->tpb_dashboard_id,
                        'tahun' => (int) $program->tanggal_pelaksanaan->format('Y'),
                    ],
                    [
                        'rencana_anggaran' => $program->tpbAllocations()
                            ->where('tpb_dashboard_id', $program->tpb_dashboard_id)
                            ->where('tahun', (int) $program->tanggal_pelaksanaan->format('Y'))
                            ->value('rencana_anggaran') ?? $program->rencana_anggaran ?? 0,
                        'realisasi_anggaran' => $realization['total_realization'],
                    ],
                );
            }
            app(ProgramWorkflow::class)->log(
                $program,
                $from,
                $program->status,
                $request->user()->id,
            );
        });
        app(SubmissionNotificationService::class)->programWorkflowSubmitted($program, 'laporan_akhir');

        return back()->with('success', 'Laporan Akhir dan dokumentasi berhasil diajukan.');
    }

    public function downloadDocument(Request $request, ProgramDocument $document)
    {
        return $this->documents->downloadDocument($request, $document);
    }

    public function viewDocument(Request $request, ProgramDocument $document)
    {
        return $this->documents->viewDocument($request, $document);
    }

    public function destroyDocument(Request $request, ProgramDocument $document): RedirectResponse
    {
        return $this->documents->destroyDocument($request, $document);
    }

    private function updateDetails(Request $request, Program $program): RedirectResponse
    {
        $this->pages->authorizeOwner($request, $program);
        $this->normalizeCurrencyInputs($request, [
            'rencana_anggaran',
            'realisasi_bantuan_uang_tunai',
            'nilai_valuasi_program',
            'nilai_uang_barang_bekas',
        ]);
        $data = $request->validate([
            'nama_program' => ['required', 'string', 'max:255'],
            'deskripsi_program' => ['required', 'string', 'max:5000'],
            'pillar_id' => ['nullable', 'integer', 'exists:pillars,id'],
            'tpb_dashboard_id' => ['nullable', 'integer', 'exists:tpb_dashboard,id'],
            'jenis_cid' => ['required', Rule::in(['CID', 'NON CID'])],
            'is_program_prioritas' => ['sometimes', 'nullable', 'boolean'],
            'jenis_program_tpb' => ['nullable', 'string', 'max:255'],
            'tanggal_program' => ['nullable', 'date'],
            'lokasi_program' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_unique([...Program::WORKFLOW_STATUSES, ...Program::PUBLIC_STATUSES]))],
            'rencana_anggaran' => ['required', 'numeric', 'min:0'],
            'realisasi_bantuan_uang_tunai' => ['nullable', 'numeric', 'min:0'],
            'nilai_valuasi_program' => ['nullable', 'numeric', 'min:0'],
            'nilai_uang_barang_bekas' => ['nullable', 'numeric', 'min:0'],
            'catatan_terakhir' => ['nullable', 'string', 'max:5000'],
        ], [
            'nama_program.required' => 'Nama program wajib diisi.',
            'nama_program.string' => 'Nama program harus berupa teks.',
            'nama_program.max' => 'Nama program maksimal 255 karakter.',
            'deskripsi_program.required' => 'Deskripsi program wajib diisi.',
            'deskripsi_program.string' => 'Deskripsi program harus berupa teks.',
            'deskripsi_program.max' => 'Deskripsi program maksimal 5.000 karakter.',
            'pillar_id.integer' => 'Pilar program yang dipilih tidak valid.',
            'pillar_id.exists' => 'Pilar yang dipilih tidak tersedia.',
            'tpb_dashboard_id.integer' => 'TPB yang dipilih tidak valid.',
            'tpb_dashboard_id.exists' => 'TPB yang dipilih tidak tersedia.',
            'jenis_cid.required' => 'Jenis CID / NON CID wajib dipilih.',
            'jenis_cid.in' => 'Jenis CID / NON CID tidak valid.',
            'is_program_prioritas.boolean' => 'Status prioritas program tidak valid.',
            'jenis_program_tpb.string' => 'Bidang prioritas harus berupa teks.',
            'jenis_program_tpb.max' => 'Bidang prioritas maksimal 255 karakter.',
            'status.required' => 'Status program wajib dipilih.',
            'status.in' => 'Status program tidak valid.',
            'tanggal_program.date' => 'Tanggal program harus berupa tanggal yang valid.',
            'lokasi_program.string' => 'Wilayah / lokasi harus berupa teks.',
            'lokasi_program.max' => 'Wilayah / lokasi maksimal 255 karakter.',
            'rencana_anggaran.required' => 'RKA / anggaran rencana wajib diisi.',
            'rencana_anggaran.numeric' => 'RKA / anggaran rencana harus berupa angka.',
            'rencana_anggaran.min' => 'RKA / anggaran rencana tidak boleh kurang dari nol.',
            'realisasi_bantuan_uang_tunai.numeric' => 'Realisasi (Dana TJSL) harus berupa angka.',
            'realisasi_bantuan_uang_tunai.min' => 'Realisasi (Dana TJSL) tidak boleh kurang dari nol.',
            'nilai_valuasi_program.numeric' => 'Realisasi (Valuasi) harus berupa angka.',
            'nilai_valuasi_program.min' => 'Realisasi (Valuasi) tidak boleh kurang dari nol.',
            'nilai_uang_barang_bekas.numeric' => 'Nilai historis valuasi harus berupa angka.',
            'nilai_uang_barang_bekas.min' => 'Nilai historis valuasi tidak boleh kurang dari nol.',
            'catatan_terakhir.string' => 'Catatan harus berupa teks.',
            'catatan_terakhir.max' => 'Catatan maksimal 5.000 karakter.',
        ]);
        if (($data['nilai_valuasi_program'] ?? null) !== null) {
            $valuationTotal = bcadd((string) $data['nilai_valuasi_program'], '0', 2);
            $legacyUsedGoodsValue = filled($data['nilai_uang_barang_bekas'] ?? null)
                ? (string) $data['nilai_uang_barang_bekas']
                : '0';
            $usedGoodsValue = bcadd($legacyUsedGoodsValue, '0', 2);
            if (bccomp($valuationTotal, $usedGoodsValue, 2) < 0) {
                $usedGoodsValue = $valuationTotal;
            }
            $data['nilai_valuasi_program'] = bcsub($valuationTotal, $usedGoodsValue, 2);
            $data['nilai_uang_barang_bekas'] = $usedGoodsValue;
        }
        $pillarId = $data['pillar_id'] ?? $program->pillar_id;
        $pillar = $pillarId ? Pillar::findOrFail($pillarId) : null;
        $tpb = isset($data['tpb_dashboard_id'])
            ? TpbDashboard::findOrFail($data['tpb_dashboard_id'])
            : null;
        $fromStatus = $program->status;

        DB::transaction(function () use ($request, $program, $data, $pillar, $pillarId, $tpb, $fromStatus): void {
            $program->update([
                ...$data,
                'pillar_id' => $pillarId,
                'kategori_program' => $pillar?->name ?? $program->kategori_program,
                'pilar_verifikasi' => $pillar?->name ?? $program->pilar_verifikasi,
                'no_tpb' => $tpb?->nomor_tpb,
                'is_program_prioritas' => (bool) ($data['is_program_prioritas'] ?? $program->is_program_prioritas ?? false),
            ]);
            $this->refreshRealizationTotals($program);

            if ($fromStatus !== $program->status) {
                app(ProgramWorkflow::class)->log(
                    $program,
                    $fromStatus,
                    $program->status,
                    $request->user()->id,
                    'Status diperbarui melalui Edit Program.',
                );
            }
        });

        return redirect()
            ->route('admin.programs.show', $program)
            ->with('success', 'Perubahan data program berhasil disimpan.');
    }

    private function normalizeCurrencyInputs(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            $value = $request->input($field);
            if (is_string($value) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $value)) {
                $request->merge([$field => preg_replace('/\D/', '', $value)]);
            }
        }
    }

    private function actualAssistanceMessages(): array
    {
        return [
            'tipe.required' => 'Jenis realisasi wajib dipilih.',
            'tipe.in' => 'Jenis realisasi harus berupa barang atau jasa.',
            'nama_item.required' => 'Nama rincian realisasi wajib diisi.',
            'nama_item.string' => 'Nama rincian realisasi harus berupa teks.',
            'nama_item.max' => 'Nama rincian realisasi maksimal 255 karakter.',
            'jumlah.string' => 'Jumlah realisasi harus berupa teks.',
            'jumlah.max' => 'Jumlah realisasi maksimal 100 karakter.',
            'nominal.required' => 'Nilai realisasi wajib diisi.',
            'nominal.numeric' => 'Nilai realisasi harus berupa angka.',
            'nominal.min' => 'Nilai realisasi tidak boleh kurang dari nol.',
            'tanggal_keluar.date' => 'Tanggal keluar harus berupa tanggal yang valid.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max' => 'Keterangan maksimal 1.000 karakter.',
        ];
    }

    private function refreshRealizationTotals(Program $program, bool $sumItemsAsValuation = false): void
    {
        if ($sumItemsAsValuation) {
            $program->update([
                'nilai_valuasi_program' => $program->actualAssistanceItems()->sum('nominal'),
            ]);
        }

        $program->unsetRelation('actualAssistanceItems');
        $program->load('actualAssistanceItems');
        $realization = app(ProgramRealizationSummary::class)->forProgram($program);
        $program->update([
            'nilai_program_realisasi' => $realization['total_realization'],
            'realisasi_anggaran' => $realization['total_realization'],
        ]);

        $budgetDate = $program->tanggal_pelaksanaan ?? $program->tanggal_program;
        if (! $program->tpb_dashboard_id || ! $budgetDate) {
            return;
        }

        $year = (int) Carbon::parse($budgetDate)->format('Y');
        $existingPlan = $program->tpbAllocations()
            ->where('tpb_dashboard_id', $program->tpb_dashboard_id)
            ->where('tahun', $year)
            ->value('rencana_anggaran');
        $program->tpbAllocations()->updateOrCreate(
            [
                'tpb_dashboard_id' => $program->tpb_dashboard_id,
                'tahun' => $year,
            ],
            [
                'rencana_anggaran' => $existingPlan ?? $program->rencana_anggaran ?? 0,
                'realisasi_anggaran' => $realization['total_realization'],
            ],
        );
    }
}
