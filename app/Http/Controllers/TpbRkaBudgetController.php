<?php

namespace App\Http\Controllers;

use App\Models\TpbRkaBudget;
use App\Models\ProgramKerjaRka;
use App\Services\ProgramKerjaRkaImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TpbRkaBudgetController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
        ]);
        $year = (int) ($filters['tahun'] ?? 2026);
        $programKerjaRows = ProgramKerjaRka::query()
            ->where('tahun', $year)
            ->orderBy('no_tpb')
            ->orderBy('nama_program_kerja')
            ->get();

        return view('admin.programs.tpb-rka', [
            'programKerjaRows' => $programKerjaRows,
            'programKerjaTotalRka' => $programKerjaRows->sum('rka'),
            'year' => $year,
            'years' => TpbRkaBudget::query()->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun')
                ->push(2026)->unique()->sortDesc()->values(),
        ]);
    }

    public function storeProgramKerja(Request $request): RedirectResponse
    {
        $data = $this->validatedProgramKerja($request);
        $year = (int) $data['tahun'];

        ProgramKerjaRka::query()->create($this->prepareProgramKerja($data) + [
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.tpb-rka.index', ['tahun' => $year])
            ->with('success', 'Program Kerja & RKA berhasil ditambahkan.');
    }

    public function templateProgramKerja(ProgramKerjaRkaImport $importer): StreamedResponse
    {
        return response()->streamDownload(function () use ($importer): void {
            $spreadsheet = $importer->template();
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template-program-kerja-rka.xlsx');
    }

    public function importProgramKerja(Request $request, ProgramKerjaRkaImport $importer): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:1900,2100'],
            'import_file' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:10240'],
        ], [
            'tahun.required' => 'Tahun program kerja wajib dipilih.',
            'tahun.integer' => 'Tahun program kerja harus berupa angka.',
            'tahun.between' => 'Tahun program kerja harus antara 1900 dan 2100.',
            'import_file.required' => 'Pilih file Excel atau CSV yang akan diunggah.',
            'import_file.file' => 'File unggahan tidak valid.',
            'import_file.extensions' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'import_file.max' => 'Ukuran file maksimal 10 MB.',
        ]);
        $count = $importer->import($data['import_file'], (int) $data['tahun'], (int) $request->user()->id);

        return redirect()
            ->route('admin.tpb-rka.index', ['tahun' => $data['tahun']])
            ->with('success', "{$count} Program Kerja & RKA berhasil diimpor.");
    }

    public function updateProgramKerja(Request $request, ProgramKerjaRka $programKerjaRka): RedirectResponse
    {
        $data = $this->validatedProgramKerja($request);
        $programKerjaRka->update($this->prepareProgramKerja($data));

        return redirect()
            ->route('admin.tpb-rka.index', ['tahun' => $data['tahun']])
            ->with('success', 'Program Kerja & RKA berhasil diperbarui.');
    }

    public function destroyProgramKerja(ProgramKerjaRka $programKerjaRka): RedirectResponse
    {
        $year = (int) $programKerjaRka->tahun;
        $programKerjaRka->delete();

        return redirect()
            ->route('admin.tpb-rka.index', ['tahun' => $year])
            ->with('success', 'Program Kerja & RKA berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedProgramKerja(Request $request): array
    {
        return $request->validate([
            'tahun' => ['required', 'integer', 'between:1900,2100'],
            'pilar' => ['required', 'string', 'max:255'],
            'no_tpb' => ['required', 'integer', 'between:1,17'],
            'nama_tpb' => ['required', 'string', 'max:255'],
            'nama_program_kerja' => ['required', 'string', 'max:255'],
            'rka' => ['required', 'regex:/^\d{1,16}$/'],
            'jenis_program' => ['required', Rule::in(['CID', 'NON CID', 'PUMK'])],
            'prioritas_bidang' => ['nullable', 'string', 'max:255'],
            'is_csv' => ['required', 'boolean'],
            'is_unggulan' => ['required', 'boolean'],
        ], [
            'tahun.required' => 'Tahun program kerja wajib dipilih.',
            'tahun.integer' => 'Tahun program kerja harus berupa angka.',
            'tahun.between' => 'Tahun program kerja harus antara 1900 dan 2100.',
            'pilar.required' => 'Pilar wajib diisi.',
            'pilar.string' => 'Pilar harus berupa teks.',
            'pilar.max' => 'Pilar maksimal 255 karakter.',
            'no_tpb.required' => 'No. TPB wajib dipilih.',
            'no_tpb.integer' => 'No. TPB tidak valid.',
            'no_tpb.between' => 'No. TPB harus antara 1 dan 17.',
            'nama_tpb.required' => 'Nama TPB wajib diisi.',
            'nama_tpb.string' => 'Nama TPB harus berupa teks.',
            'nama_tpb.max' => 'Nama TPB maksimal 255 karakter.',
            'nama_program_kerja.required' => 'Nama Program Kerja wajib diisi.',
            'nama_program_kerja.string' => 'Nama Program Kerja harus berupa teks.',
            'nama_program_kerja.max' => 'Nama Program Kerja maksimal 255 karakter.',
            'rka.required' => 'RKA wajib diisi.',
            'rka.regex' => 'RKA harus berupa angka bulat tanpa titik, koma, atau simbol mata uang.',
            'jenis_program.required' => 'CID / NON CID / PUMK wajib dipilih.',
            'jenis_program.in' => 'Jenis program harus CID, NON CID, atau PUMK.',
            'prioritas_bidang.string' => 'Prioritas Bidang harus berupa teks.',
            'prioritas_bidang.max' => 'Prioritas Bidang maksimal 255 karakter.',
            'is_csv.required' => 'Status Program CSV wajib dipilih.',
            'is_csv.boolean' => 'Status Program CSV tidak valid.',
            'is_unggulan.required' => 'Status Program Unggulan (SROI) wajib dipilih.',
            'is_unggulan.boolean' => 'Status Program Unggulan (SROI) tidak valid.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareProgramKerja(array $data): array
    {
        return [
            ...$data,
            'pilar' => Str::title(trim($data['pilar'])),
            'nama_tpb' => Str::title(trim($data['nama_tpb'])),
            'nama_program_kerja' => Str::title(trim($data['nama_program_kerja'])),
            'prioritas_bidang' => filled($data['prioritas_bidang'] ?? null)
                ? Str::title(trim($data['prioritas_bidang']))
                : null,
            'is_csv' => (bool) $data['is_csv'],
            'is_unggulan' => (bool) $data['is_unggulan'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:1900,2100'],
            'periode' => ['required', 'in:year,month'],
            'bulan' => ['nullable', 'required_if:periode,month', 'integer', 'between:1,12'],
            'budgets' => ['required', 'array'],
            'budgets.*.tpb_dashboard_id' => ['required', 'integer', 'distinct', 'exists:tpb_dashboard,id'],
            'budgets.*.pagu_anggaran' => ['required', 'numeric', 'min:0'],
        ]);
        // A zero month sentinel stores a full-year budget without changing the existing schema.
        $month = $data['periode'] === 'year' ? 0 : (int) $data['bulan'];

        DB::transaction(function () use ($data, $month): void {
            foreach ($data['budgets'] as $budget) {
                TpbRkaBudget::updateOrCreate(
                    [
                        'tpb_dashboard_id' => $budget['tpb_dashboard_id'],
                        'tahun' => $data['tahun'],
                        'bulan' => $month,
                    ],
                    ['pagu_anggaran' => $budget['pagu_anggaran']],
                );
            }
        });

        $redirectFilters = ['tahun' => $data['tahun'], 'periode' => $data['periode']];
        if ($data['periode'] === 'month') {
            $redirectFilters['bulan'] = $month;
        }

        return redirect()->route('admin.tpb-rka.index', $redirectFilters)
            ->with('success', 'Pagu RKA TPB berhasil disimpan.');
    }
}
