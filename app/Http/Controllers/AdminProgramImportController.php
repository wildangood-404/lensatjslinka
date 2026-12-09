<?php

namespace App\Http\Controllers;

use App\Services\AdminTjsl\ProgramExcelImport;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;
use Throwable;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AdminProgramImportController extends Controller
{
    public function index(): View
    {
        return view('admin.programs.import', [
            'statuses' => Program::WORKFLOW_STATUSES,
        ]);
    }

    public function template(ProgramExcelImport $importer): StreamedResponse
    {
        return response()->streamDownload(function () use ($importer): void {
            $spreadsheet = $importer->template();
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-program-tjsl-2026.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function store(Request $request, ProgramExcelImport $importer): RedirectResponse
    {
        $validated = $request->validate([
            'import_file' => ['required', 'file', 'max:10240', 'extensions:xlsx,xls,csv'],
        ], [
            'import_file.required' => 'Pilih file Excel/CSV yang akan diunggah.',
            'import_file.max' => 'Ukuran file maksimal 10 MB.',
            'import_file.extensions' => 'File harus berformat .xlsx, .xls, atau .csv.',
        ]);

        try {
            $result = $importer->import($validated['import_file'], (int) $request->user()->id);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages([
                'import_file' => 'File Excel/CSV tidak dapat diproses. Periksa format dan coba kembali.',
            ]);
        }

        return redirect()->route('admin.programs.import')->with('import_result', $result);
    }
}
