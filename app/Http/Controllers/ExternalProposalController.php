<?php

namespace App\Http\Controllers;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramDocument;
use App\Models\ProgramEksternal;
use App\Models\ProgramLog;
use App\Services\SubmissionNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use ZipArchive;

class ExternalProposalController extends Controller
{
    public function create(): View
    {
        return view('pages.external-proposals.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $assistanceTypes = $request->input('jenis_bantuan', []);
        $assistanceTypes = is_array($assistanceTypes) ? $assistanceTypes : [];
        $data = $request->validate([
            'asal_proposal' => ['required', 'string', 'max:255'],
            'program' => ['required', 'string', 'max:255'],
            'deskripsi_kegiatan' => ['required', 'string', 'max:10000'],
            'contact_person' => ['required', 'string', 'max:255'],
            'no_wa_pic' => ['required', 'string', 'max:30'],
            'proposal_file' => ['required', 'file', 'mimes:pdf,docx', 'max:10240'],
            'survei_file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'jenis_bantuan' => ['required', 'array', 'min:1'],
            'jenis_bantuan.*' => ['required', Rule::in(['uang_tunai', 'barang', 'jasa'])],
            'nominal_uang_tunai' => [Rule::requiredIf(in_array('uang_tunai', $assistanceTypes, true)), 'nullable', 'numeric', 'min:0'],
            'nama_penerima' => [Rule::requiredIf(in_array('uang_tunai', $assistanceTypes, true)), 'nullable', 'string', 'max:255'],
            'nama_bank_penerima' => [Rule::requiredIf(in_array('uang_tunai', $assistanceTypes, true)), 'nullable', 'string', 'max:255'],
            'nomor_rekening_penerima' => [Rule::requiredIf(in_array('uang_tunai', $assistanceTypes, true)), 'nullable', 'string', 'max:255'],
            'rincian_barang' => [Rule::requiredIf(in_array('barang', $assistanceTypes, true)), 'nullable', 'string', 'max:10000'],
            'rincian_jasa' => [Rule::requiredIf(in_array('jasa', $assistanceTypes, true)), 'nullable', 'string', 'max:10000'],
        ]);

        $file = $request->file('proposal_file');
        $survey = $request->file('survei_file');
        $path = $file->store('program-eksternal/proposals', 'local');
        $surveyPath = $survey->store('program-eksternal/surveys', 'local');
        try {
            ProgramEksternal::create([
                'status' => ProgramEksternal::STATUS_WAITING,
                'tanggal_diterima' => today(),
                'asal_proposal' => $data['asal_proposal'],
                'program' => $data['program'],
                'deskripsi_kegiatan' => $data['deskripsi_kegiatan'],
                'contact_person' => $data['contact_person'],
                'no_wa_pic' => $data['no_wa_pic'],
                'jenis_bantuan' => $data['jenis_bantuan'],
                'nominal_uang_tunai' => $data['nominal_uang_tunai'] ?? null,
                'nama_penerima' => $data['nama_penerima'] ?? null,
                'nama_bank_penerima' => $data['nama_bank_penerima'] ?? null,
                'nomor_rekening_penerima' => $data['nomor_rekening_penerima'] ?? null,
                'rincian_bantuan' => [
                    'barang' => $this->linesToItems($data['rincian_barang'] ?? ''),
                    'jasa' => $this->linesToItems($data['rincian_jasa'] ?? ''),
                ],
                'proposal_file_path' => $path,
                'proposal_file_name' => $file->getClientOriginalName(),
                'survei_file_path' => $surveyPath,
                'survei_file_name' => $survey->getClientOriginalName(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete([$path, $surveyPath]);
            throw $exception;
        }

        return redirect()->route('external-proposals.create')
            ->with('success', 'Proposal berhasil diajukan dan menunggu review Admin TJSL.');
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['semua', ProgramEksternal::STATUS_WAITING, ProgramEksternal::STATUS_ACCEPTED, ProgramEksternal::STATUS_REJECTED])],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $proposals = ProgramEksternal::query()
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('asal_proposal', 'like', '%'.$search.'%')
                        ->orWhere('program', 'like', '%'.$search.'%');
                });
            })
            ->when(($filters['status'] ?? 'semua') !== 'semua', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['bulan'] ?? null, fn ($query, int $month) => $query->whereMonth('tanggal_diterima', $month))
            ->when($filters['tahun'] ?? null, fn ($query, int $year) => $query->whereYear('tanggal_diterima', $year))
            ->latest('tanggal_diterima')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.external-proposals.index', [
            'proposals' => $proposals,
            'filters' => array_merge(['status' => 'semua'], $filters),
        ]);
    }

    public function show(ProgramEksternal $proposal): View
    {
        return view('admin.external-proposals.show', [
            'proposal' => $proposal->load('programTjsl'),
        ]);
    }

    public function preview(ProgramEksternal $proposal)
    {
        $disk = Storage::disk('local');
        abort_unless($proposal->proposal_file_path && $disk->exists($proposal->proposal_file_path), 404);

        if (strtolower(pathinfo($proposal->proposal_file_name, PATHINFO_EXTENSION)) === 'pdf') {
            return response()->file($disk->path($proposal->proposal_file_path), [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="proposal.pdf"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort_unless(class_exists(ZipArchive::class), 501, 'Preview DOCX belum tersedia di server. Silakan unduh file.');
        $archive = new ZipArchive;
        abort_unless($archive->open($disk->path($proposal->proposal_file_path)) === true, 422, 'File DOCX tidak dapat dibaca.');
        $documentXml = $archive->getFromName('word/document.xml');
        $archive->close();
        abort_unless(is_string($documentXml), 422, 'Isi dokumen DOCX tidak ditemukan.');

        preg_match_all('/<w:p(?:\s[^>]*)?>(.*?)<\/w:p>/s', $documentXml, $paragraphMatches);
        $paragraphs = array_values(array_filter(array_map(function (string $paragraph): string {
            preg_match_all('/<w:t(?:\s[^>]*)?>(.*?)<\/w:t>/s', $paragraph, $textMatches);

            return html_entity_decode(implode('', $textMatches[1] ?? []), ENT_QUOTES | ENT_XML1, 'UTF-8');
        }, $paragraphMatches[1] ?? []), fn (string $paragraph): bool => trim($paragraph) !== ''));

        return view('admin.external-proposals.docx-preview', ['paragraphs' => $paragraphs]);
    }

    public function download(ProgramEksternal $proposal)
    {
        abort_unless($proposal->proposal_file_path && Storage::disk('local')->exists($proposal->proposal_file_path), 404);
        $filename = trim(str_replace(
            ['/', '\\', '"', "\r", "\n"],
            '-',
            $proposal->proposal_file_name ?: basename($proposal->proposal_file_path),
        ));

        return Storage::disk('local')->download(
            $proposal->proposal_file_path,
            $filename !== '' ? $filename : 'proposal',
        );
    }

    public function downloadSurvey(ProgramEksternal $proposal)
    {
        abort_unless($proposal->survei_file_path && Storage::disk('local')->exists($proposal->survei_file_path), 404);
        $filename = trim(str_replace(
            ['/', '\\', '"', "\r", "\n"],
            '-',
            $proposal->survei_file_name ?: basename($proposal->survei_file_path),
        ));

        return Storage::disk('local')->download(
            $proposal->survei_file_path,
            $filename !== '' ? $filename : 'dokumen-survei',
        );
    }

    public function accept(Request $request, ProgramEksternal $proposal): RedirectResponse
    {
        $programFilePath = null;
        $surveyFilePath = null;
        try {
            $program = DB::transaction(function () use ($request, $proposal, &$programFilePath, &$surveyFilePath): Program {
                $proposal = ProgramEksternal::query()->lockForUpdate()->findOrFail($proposal->id);
                abort_unless($proposal->status === ProgramEksternal::STATUS_WAITING, 409);

                $sourcePath = $proposal->proposal_file_path;
                abort_unless($sourcePath && Storage::disk('local')->exists($sourcePath), 422, 'File proposal tidak tersedia.');
                $extension = strtolower(pathinfo($proposal->proposal_file_name ?: $sourcePath, PATHINFO_EXTENSION));
                abort_unless(in_array($extension, ['pdf', 'docx'], true), 422, 'Format file proposal tidak dapat diteruskan.');

                $pillar = $proposal->pillar_id
                    ? Pillar::find($proposal->pillar_id)
                    : Pillar::query()->orderBy('id')->first();
                abort_unless($pillar, 422, 'Pilar TJSL belum tersedia untuk membuat pengajuan program.');

                $name = $proposal->program ?: 'Proposal Eksternal '.$proposal->id;
                $description = $proposal->deskripsi_kegiatan ?: $proposal->kebutuhan ?: $name;
                $program = Program::create([
                    'slug' => $this->uniqueSlug($name, $proposal->id),
                    'pillar_id' => $pillar->id,
                    'jenis_kerjasama' => 'pks',
                    'tipe_kerjasama' => 'PKS',
                    'jenis_pengajuan' => 'external_stakeholder',
                    'nama_mitra' => $proposal->asal_proposal,
                    'no_surat' => $proposal->no_surat_pengantar,
                    'tanggal_surat' => $proposal->tanggal_diterima,
                    'kategori_program' => $pillar->name,
                    'nama_program' => $name,
                    'deskripsi_program' => $description,
                    'sasaran_program' => 'Belum ditentukan',
                    'lokasi_program' => 'Belum ditentukan',
                    'mitra_program' => $proposal->asal_proposal,
                    'rencana_anggaran' => $proposal->nominal_uang_tunai ?? 0,
                    'realisasi_anggaran' => 0,
                    'tujuan_program' => $description,
                    'status' => 'menunggu_review_proposal',
                    'created_by' => $request->user()->id,
                    'submitted_at' => now(),
                    'pic_nama' => $proposal->contact_person,
                    'pic_telepon' => $proposal->no_wa_pic,
                    'jenis_bantuan' => $proposal->jenis_bantuan ?? [],
                    'nominal_uang_tunai' => $proposal->nominal_uang_tunai,
                    'nama_pemilik_rekening' => $proposal->nama_penerima,
                    'nomor_rekening' => $proposal->nomor_rekening_penerima,
                    'nama_bank' => $proposal->nama_bank_penerima,
                ]);
                foreach (['barang', 'jasa'] as $type) {
                    foreach ($proposal->rincian_bantuan[$type] ?? [] as $item) {
                        $program->assistanceItems()->create([
                            'tipe' => $type,
                            'nama_item' => $item['nama_item'],
                            'keterangan' => $item['keterangan'] ?? null,
                        ]);
                    }
                }

                $programFilePath = 'program-documents/external-proposal-'.$proposal->id.'-'.Str::uuid().'.'.$extension;
                if (! Storage::disk('local')->copy($sourcePath, $programFilePath)) {
                    throw new RuntimeException('File proposal eksternal gagal disalin ke pengajuan Program TJSL.');
                }

                ProgramDocument::create([
                    'program_id' => $program->id,
                    'document_type' => 'proposal_pengajuan_program',
                    'kategori_tahap' => 'proposal',
                    'nama_dokumen' => 'Proposal '.$name,
                    'nama_file_asli' => $proposal->proposal_file_name,
                    'file_path' => $programFilePath,
                    'uploaded_at' => now(),
                ]);
                if ($proposal->survei_file_path && Storage::disk('local')->exists($proposal->survei_file_path)) {
                    $surveyExtension = strtolower(pathinfo($proposal->survei_file_name ?: $proposal->survei_file_path, PATHINFO_EXTENSION));
                    $surveyFilePath = 'program-documents/external-survey-'.$proposal->id.'-'.Str::uuid().'.'.$surveyExtension;
                    if (! Storage::disk('local')->copy($proposal->survei_file_path, $surveyFilePath)) {
                        throw new RuntimeException('Dokumen survei awal eksternal gagal disalin ke pengajuan Program TJSL.');
                    }
                    ProgramDocument::create([
                        'program_id' => $program->id,
                        'document_type' => 'kelengkapan_survei',
                        'kategori_tahap' => 'proposal',
                        'nama_dokumen' => 'Dokumen Survei Awal',
                        'nama_file_asli' => $proposal->survei_file_name,
                        'file_path' => $surveyFilePath,
                        'uploaded_at' => now(),
                    ]);
                }
                ProgramLog::create([
                    'program_id' => $program->id,
                    'from_status' => null,
                    'to_status' => 'menunggu_review_proposal',
                    'changed_by' => $request->user()->id,
                    'catatan' => 'Diteruskan dari Proposal Eksternal.',
                ]);
                $proposal->update([
                    'status' => ProgramEksternal::STATUS_ACCEPTED,
                    'program_id' => $program->id,
                    'alasan_penolakan' => null,
                ]);

                return $program;
            });
        } catch (\Throwable $exception) {
            if ($programFilePath !== null) {
                Storage::disk('local')->delete($programFilePath);
            }
            if ($surveyFilePath !== null) {
                Storage::disk('local')->delete($surveyFilePath);
            }

            throw $exception;
        }

        app(SubmissionNotificationService::class)->programWorkflowSubmitted($program, 'proposal');

        return redirect()->route('admin.external-proposals.show', $proposal)
            ->with('success', 'Proposal diterima dan diteruskan ke Program TJSL untuk review Super Admin.');
    }

    public function reject(Request $request, ProgramEksternal $proposal): RedirectResponse
    {
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($proposal, $data): void {
            $proposal = ProgramEksternal::query()->lockForUpdate()->findOrFail($proposal->id);
            abort_unless($proposal->status === ProgramEksternal::STATUS_WAITING, 409);
            $proposal->update([
                'status' => ProgramEksternal::STATUS_REJECTED,
                'alasan_penolakan' => $data['alasan_penolakan'],
            ]);
        });

        return redirect()->route('admin.external-proposals.show', $proposal)
            ->with('success', 'Proposal ditolak dan tersimpan sebagai arsip.');
    }

    private function uniqueSlug(string $name, int $proposalId): string
    {
        $base = Str::slug($name) ?: 'proposal-eksternal';
        $slug = $base.'-eksternal-'.$proposalId;
        $suffix = 2;

        while (Program::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @return array<int, array{nama_item: string}>
     */
    private function linesToItems(string $lines): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $lines) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->map(fn (string $line): array => ['nama_item' => $line])
            ->values()
            ->all();
    }
}
