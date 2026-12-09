<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Services\AdminTjsl\HistoricalProgramExcelImport;
use App\Services\AdminTjsl\ProgramPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminHistoricalProgramImportController extends Controller
{
    public function __construct(private readonly ProgramPages $pages) {}

    public function index(Request $request): View
    {
        return view('admin.programs.import-lampau', [
            'routePrefix' => $this->routePrefix($request),
            'result' => $request->session()->get('historical_import_result'),
        ]);
    }

    public function template(HistoricalProgramExcelImport $import): StreamedResponse
    {
        $spreadsheet = $import->template();

        return response()->streamDownload(static function () use ($spreadsheet): void {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-program-lampau.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function store(Request $request, HistoricalProgramExcelImport $import): RedirectResponse
    {
        $validated = $request->validate([
            'import_file' => ['required', 'file', 'max:10240'],
        ]);
        $result = $import->import($validated['import_file'], (int) $request->user()->getAuthIdentifier());

        return redirect()
            ->route($this->routePrefix($request).'.programs.import-lampau')
            ->with('historical_import_result', $result);
    }

    public function storeArchiveDocuments(Request $request, Program $program): RedirectResponse
    {
        $routePrefix = $this->routePrefix($request);
        if ($routePrefix === 'admin') {
            $this->pages->authorizeOwner($request, $program);
        }
        abort_unless(
            $program->is_historical_import && in_array($program->status, ['selesai', 'berhenti'], true),
            403,
        );

        $validated = $request->validate([
            'archive_documents' => ['nullable', 'array'],
            'archive_documents.bast' => ['nullable', 'file', 'max:10240'],
            'archive_documents.pist' => ['nullable', 'file', 'max:10240'],
            'archive_documents.laporan_akhir' => ['nullable', 'file', 'max:10240'],
            'archive_documents.dokumentasi_kegiatan' => ['nullable', 'file', 'max:10240'],
            'archive_names' => ['nullable', 'array'],
            'archive_names.*' => ['nullable', 'string', 'max:255'],
        ]);
        $files = array_filter($request->file('archive_documents', []));
        if ($files === []) {
            throw ValidationException::withMessages([
                'archive_documents' => 'Pilih setidaknya satu dokumen arsip untuk diunggah.',
            ]);
        }

        $categories = [
            'bast' => ['bast', 'pelaksanaan'],
            'pist' => ['pist', 'laporan_akhir'],
            'laporan_akhir' => ['laporan_akhir', 'laporan_akhir'],
            'dokumentasi_kegiatan' => ['dokumentasi_kegiatan', 'dokumentasi'],
        ];
        $storedPaths = [];
        try {
            DB::transaction(function () use ($program, $files, $validated, $categories, &$storedPaths): void {
                foreach ($files as $type => $file) {
                    if (! isset($categories[$type])) {
                        continue;
                    }

                    $path = $file->store("programs/{$program->id}/documents", 'local');
                    if (! is_string($path)) {
                        throw new RuntimeException('Dokumen arsip gagal disimpan.');
                    }
                    $storedPaths[] = $path;
                    [$documentType, $stage] = $categories[$type];
                    $originalName = Str::limit($file->getClientOriginalName(), 255, '');
                    $program->documents()->create([
                        'document_type' => $documentType,
                        'kategori_tahap' => $stage,
                        'nama_dokumen' => $validated['archive_names'][$type] ?? $originalName,
                        'nama_file_asli' => $originalName,
                        'file_path' => $path,
                        'uploaded_at' => now(),
                    ]);
                }
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return redirect()
            ->route($routePrefix.'.programs.show', $program)
            ->with('success', 'Dokumen arsip program lampau berhasil diunggah tanpa mengubah status program.');
    }

    private function routePrefix(Request $request): string
    {
        return $request->routeIs('superadmin.*') ? 'superadmin' : 'admin';
    }
}
