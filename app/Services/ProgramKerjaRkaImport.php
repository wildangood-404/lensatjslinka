<?php

namespace App\Services;

use App\Models\ProgramKerjaRka;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

final class ProgramKerjaRkaImport
{
    public const HEADERS = [
        'Pilar',
        'No. TPB',
        'Nama TPB',
        'Nama Program Kerja',
        'RKA (Nominal Rp.)',
        'CID / NON CID / PUMK',
        'Prioritas Bidang',
        'Program CSV',
        'Program Unggulan (SROI)',
    ];

    private const MAX_FILE_SIZE_KB = 10240;

    private const MAX_ROWS = 1000;

    public function template(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Program Kerja RKA');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:I1');

        return $spreadsheet;
    }

    public function import(UploadedFile $file, int $year, int $userId): int
    {
        $rows = $this->readRows($file);
        $records = [];

        foreach ($rows as $sourceRow) {
            $values = $sourceRow['values'];
            $payload = [
                'pilar' => trim((string) ($values[0] ?? '')),
                'no_tpb' => $this->normalizeTpbNumber($values[1] ?? null),
                'nama_tpb' => trim((string) ($values[2] ?? '')),
                'nama_program_kerja' => trim((string) ($values[3] ?? '')),
                'rka' => $this->normalizeRka($values[4] ?? null),
                'jenis_program' => $this->normalizeProgramType($values[5] ?? null),
                'prioritas_bidang' => trim((string) ($values[6] ?? '')),
                'is_csv' => $this->normalizeBoolean($values[7] ?? null),
                'is_unggulan' => $this->normalizeBoolean($values[8] ?? null),
            ];
            $validator = Validator::make($payload, [
                'pilar' => ['required', 'string', 'max:255'],
                'no_tpb' => ['required', 'integer', 'between:1,17'],
                'nama_tpb' => ['required', 'string', 'max:255'],
                'nama_program_kerja' => ['required', 'string', 'max:255'],
                'rka' => ['required', 'regex:/^\d{1,16}$/'],
                'jenis_program' => ['required', 'in:CID,NON CID,PUMK'],
                'prioritas_bidang' => ['nullable', 'string', 'max:255'],
                'is_csv' => ['required', 'boolean'],
                'is_unggulan' => ['required', 'boolean'],
            ], [
                'pilar.required' => 'Pilar wajib diisi.',
                'pilar.max' => 'Pilar maksimal 255 karakter.',
                'no_tpb.required' => 'No. TPB wajib diisi.',
                'no_tpb.integer' => 'No. TPB harus berupa angka bulat.',
                'no_tpb.between' => 'No. TPB harus antara 1 dan 17.',
                'nama_tpb.required' => 'Nama TPB wajib diisi.',
                'nama_tpb.max' => 'Nama TPB maksimal 255 karakter.',
                'nama_program_kerja.required' => 'Nama Program Kerja wajib diisi.',
                'nama_program_kerja.max' => 'Nama Program Kerja maksimal 255 karakter.',
                'rka.required' => 'RKA wajib diisi.',
                'rka.regex' => 'RKA harus berupa angka bulat tanpa titik, koma, atau simbol mata uang.',
                'jenis_program.required' => 'CID / NON CID / PUMK wajib diisi.',
                'jenis_program.in' => 'Jenis program harus CID, NON CID, atau PUMK.',
                'prioritas_bidang.max' => 'Prioritas Bidang maksimal 255 karakter.',
                'is_csv.required' => 'Program CSV harus berisi Ya atau Tidak.',
                'is_csv.boolean' => 'Program CSV harus berisi Ya atau Tidak.',
                'is_unggulan.required' => 'Program Unggulan (SROI) harus berisi Ya atau Tidak.',
                'is_unggulan.boolean' => 'Program Unggulan (SROI) harus berisi Ya atau Tidak.',
            ]);

            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    'import_file' => 'Baris '.$sourceRow['row'].': '.implode(' ', $validator->errors()->all()),
                ]);
            }

            $validated = $validator->validated();
            $records[] = [
                'tahun' => $year,
                'pilar' => Str::title($validated['pilar']),
                'no_tpb' => (int) $validated['no_tpb'],
                'nama_tpb' => Str::title($validated['nama_tpb']),
                'nama_program_kerja' => Str::title($validated['nama_program_kerja']),
                'rka' => $validated['rka'],
                'jenis_program' => $validated['jenis_program'],
                'prioritas_bidang' => filled($validated['prioritas_bidang'])
                    ? Str::title($validated['prioritas_bidang'])
                    : null,
                'is_csv' => (bool) $validated['is_csv'],
                'is_unggulan' => (bool) $validated['is_unggulan'],
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::transaction(function () use ($records): void {
            ProgramKerjaRka::query()->insert($records);
        });

        return count($records);
    }

    /**
     * @return list<array{row:int,values:list<mixed>}>
     */
    private function readRows(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'xls', 'csv'], true) || $file->getSize() > self::MAX_FILE_SIZE_KB * 1024) {
            throw ValidationException::withMessages([
                'import_file' => 'Unggah file .xlsx, .xls, atau .csv maksimal 10 MB.',
            ]);
        }

        $path = $file->getRealPath();
        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages(['import_file' => 'File unggahan tidak dapat dibaca.']);
        }

        $spreadsheet = null;
        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            if ($reader instanceof Csv) {
                $reader->setDelimiter($this->csvDelimiter($path));
                $reader->setInputEncoding('UTF-8');
            }
            $spreadsheet = $reader->load($path);
            $rows = $this->extractRows($spreadsheet->getActiveSheet());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages([
                'import_file' => 'File Excel/CSV tidak dapat dibaca. Gunakan template Program Kerja & RKA.',
            ]);
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }

        return $rows;
    }

    /**
     * @return list<array{row:int,values:list<mixed>}>
     */
    private function extractRows(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        if ($highestRow < 1 || $highestColumn !== count(self::HEADERS)) {
            throw ValidationException::withMessages([
                'import_file' => 'Template harus memiliki tepat 9 kolom dengan urutan header yang disediakan.',
            ]);
        }
        if ($highestRow > self::MAX_ROWS + 1) {
            throw ValidationException::withMessages(['import_file' => 'Maksimal 1.000 baris dapat diimpor sekaligus.']);
        }

        $sourceHeaders = $sheet->rangeToArray('A1:I1', null, true, false, false)[0] ?? [];
        $headers = array_map(fn ($header): string => $this->normalizeHeader($header), $sourceHeaders);
        $expectedHeaders = array_map(fn (string $header): string => $this->normalizeHeader($header), self::HEADERS);
        if ($headers !== $expectedHeaders) {
            throw ValidationException::withMessages([
                'import_file' => 'Urutan kolom tidak sesuai. Download Template untuk memastikan 9 kolom sudah benar.',
            ]);
        }
        if ($highestRow === 1) {
            throw ValidationException::withMessages([
                'import_file' => 'File tidak berisi baris program kerja untuk diimpor.',
            ]);
        }

        $rows = $sheet->rangeToArray('A2:I'.$highestRow, null, true, false, false);
        $result = [];
        foreach ($rows as $index => $values) {
            if (collect($values)->every(fn ($value): bool => $value === null || trim((string) $value) === '')) {
                continue;
            }
            $result[] = ['row' => $index + 2, 'values' => array_values($values)];
        }

        if ($result === []) {
            throw ValidationException::withMessages(['import_file' => 'File tidak berisi baris program kerja untuk diimpor.']);
        }

        return $result;
    }

    private function normalizeHeader(mixed $value): string
    {
        $header = trim((string) $value);

        return mb_strtolower(preg_replace('/^\xEF\xBB\xBF/', '', $header));
    }

    private function normalizeTpbNumber(mixed $value): mixed
    {
        $value = trim((string) ($value ?? ''));
        if (preg_match('/^(?:TPB\s*)?(\d{1,2})$/i', $value, $matches)) {
            return (int) $matches[1];
        }

        return $value;
    }

    private function normalizeRka(mixed $value): mixed
    {
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value) && is_finite($value) && floor($value) === $value) {
            return sprintf('%.0f', $value);
        }

        return trim((string) ($value ?? ''));
    }

    private function normalizeProgramType(mixed $value): string
    {
        return strtoupper(str_replace('-', ' ', trim((string) $value)));
    }

    private function normalizeBoolean(mixed $value): mixed
    {
        $normalized = mb_strtolower(trim((string) ($value ?? '')));

        return match ($normalized) {
            'ya', 'yes', 'true', '1' => '1',
            'tidak', 'no', 'false', '0' => '0',
            default => $normalized,
        };
    }

    private function csvDelimiter(string $path): string
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['import_file' => 'File CSV tidak dapat dibaca.']);
        }

        try {
            $firstLine = fgets($handle);
        } finally {
            fclose($handle);
        }

        if ($firstLine === false) {
            throw ValidationException::withMessages(['import_file' => 'File CSV kosong.']);
        }

        $delimiters = [',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")];
        arsort($delimiters);

        return (string) array_key_first($delimiters);
    }
}
