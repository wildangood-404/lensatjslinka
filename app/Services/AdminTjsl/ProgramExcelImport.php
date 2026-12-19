<?php

namespace App\Services\AdminTjsl;

use App\Models\Pillar;
use App\Models\Program;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

final class ProgramExcelImport
{
    public const TEMPLATE_HEADERS = [
        'Tanggal Program',
        'Pilar',
        'Nama Program',
        'Deskripsi Program',
        'Sasaran Program',
        'Lokasi Program',
        'Mitra Program',
        'Tujuan Program',
        'Rencana Anggaran',
        'Realisasi Anggaran',
        'Status',
        'Prioritas',
    ];

    private const REQUIRED_HEADERS = [
        'tanggal_program',
        'pilar',
        'nama_program',
        'deskripsi_program',
        'sasaran_program',
        'lokasi_program',
    ];

    private const MAX_FILE_SIZE_KB = 10240;

    private const MAX_ROWS = 1000;

    private const COLUMN_HEADERS = [
        'tanggal_program' => 'Tanggal Program',
        'pillar_id' => 'Pilar',
        'pilar' => 'Pilar',
        'nama_program' => 'Nama Program',
        'deskripsi_program' => 'Deskripsi Program',
        'sasaran_program' => 'Sasaran Program',
        'lokasi_program' => 'Lokasi Program',
        'mitra_program' => 'Mitra Program',
        'tujuan_program' => 'Tujuan Program',
        'rencana_anggaran' => 'Rencana Anggaran',
        'realisasi_anggaran' => 'Realisasi Anggaran',
        'status' => 'Status',
        'is_program_prioritas' => 'Prioritas',
    ];

    public function template(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Program TJSL 2026');
        $sheet->fromArray(self::TEMPLATE_HEADERS, null, 'A1');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:L1');

        return $spreadsheet;
    }

    /**
     * @return array{imported:int,skipped:int,failed:int,rows:list<array{row:int,identity:string,status:string,column:?string,message:string}>}
     */
    public function import(UploadedFile $file, int $userId): array
    {
        $rows = $this->readRows($file);
        $pillars = Pillar::query()->get()->flatMap(fn (Pillar $pillar): array => [
            mb_strtolower(trim($pillar->name)) => $pillar,
            mb_strtolower(trim($pillar->slug)) => $pillar,
        ]);
        $result = ['imported' => 0, 'skipped' => 0, 'failed' => 0, 'rows' => []];

        foreach ($rows as $sourceRow) {
            $data = $this->mapRow($sourceRow['values']);
            $pillar = $pillars->get(mb_strtolower(trim((string) ($sourceRow['values']['pilar'] ?? ''))));
            if ($pillar === null) {
                $this->addRowError($result, $sourceRow['row'], $data['nama_program'], 'Gagal', 'Pilar', 'Pilar tidak dikenal; gunakan nama atau slug pilar yang terdaftar.');
                $result['failed']++;

                continue;
            }

            $data['pillar_id'] = $pillar->id;
            $validator = Validator::make($data, [
                'tanggal_program' => ['required', 'date_format:Y-m-d'],
                'pillar_id' => ['required', 'integer', 'exists:pillars,id'],
                'nama_program' => ['required', 'string', 'max:255'],
                'deskripsi_program' => ['required', 'string', 'max:10000'],
                'sasaran_program' => ['required', 'string', 'max:5000'],
                'lokasi_program' => ['required', 'string', 'max:5000'],
                'mitra_program' => ['nullable', 'string', 'max:255'],
                'tujuan_program' => ['nullable', 'string', 'max:5000'],
                'rencana_anggaran' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
                'realisasi_anggaran' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
                'status' => ['required', 'in:'.implode(',', Program::WORKFLOW_STATUSES)],
                'is_program_prioritas' => ['required', 'boolean'],
            ], [
                'tanggal_program.date_format' => 'Tanggal Program harus berupa tanggal yang valid.',
                'tanggal_program.required' => 'Tanggal Program wajib diisi.',
                'nama_program.required' => 'Nama Program wajib diisi.',
                'deskripsi_program.required' => 'Deskripsi Program wajib diisi.',
                'sasaran_program.required' => 'Sasaran Program wajib diisi.',
                'lokasi_program.required' => 'Lokasi Program wajib diisi.',
                'rencana_anggaran.numeric' => 'Rencana Anggaran harus berupa angka.',
                'rencana_anggaran.min' => 'Rencana Anggaran tidak boleh negatif.',
                'realisasi_anggaran.numeric' => 'Realisasi Anggaran harus berupa angka.',
                'realisasi_anggaran.min' => 'Realisasi Anggaran tidak boleh negatif.',
                'status.in' => 'Status Program tidak dikenal; gunakan salah satu kode status pada panduan.',
                'is_program_prioritas.boolean' => 'Prioritas harus berisi Ya atau Tidak.',
                'required' => 'Kolom :attribute wajib diisi.',
                'string' => 'Kolom :attribute harus berupa teks.',
                'max.string' => 'Kolom :attribute maksimal :max karakter.',
                'numeric' => 'Kolom :attribute harus berupa angka.',
                'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
                'boolean' => 'Kolom :attribute harus berisi Ya/Tidak, true/false, atau 1/0.',
            ], [
                'tanggal_program' => 'Tanggal Program',
                'pillar_id' => 'Pilar',
                'pilar' => 'Pilar',
                'nama_program' => 'Nama Program',
                'deskripsi_program' => 'Deskripsi Program',
                'sasaran_program' => 'Sasaran Program',
                'lokasi_program' => 'Lokasi Program',
                'mitra_program' => 'Mitra Program',
                'tujuan_program' => 'Tujuan Program',
                'rencana_anggaran' => 'Rencana Anggaran',
                'realisasi_anggaran' => 'Realisasi Anggaran',
                'status' => 'Status',
                'is_program_prioritas' => 'Prioritas',
            ]);

            if ($validator->fails()) {
                $columns = array_map(
                    fn (string $attribute): string => $this->columnHeader($attribute),
                    array_keys($validator->errors()->messages()),
                );
                $this->addRowError(
                    $result,
                    $sourceRow['row'],
                    $data['nama_program'],
                    'Gagal',
                    implode(', ', array_unique($columns)),
                    implode(' ', $validator->errors()->all()),
                );
                $result['failed']++;

                continue;
            }

            if (substr($data['tanggal_program'], 0, 4) !== '2026') {
                $this->addRowError($result, $sourceRow['row'], $data['nama_program'], 'Gagal', 'Tanggal Program', 'Tanggal Program harus berada pada tahun 2026.');
                $result['failed']++;

                continue;
            }

            $slugBase = Str::slug($data['nama_program'].'-'.$data['tanggal_program'])
                ?: 'program-tjsl-'.$data['tanggal_program'];
            if (mb_strlen($slugBase) > 200) {
                $this->addRowError(
                    $result,
                    $sourceRow['row'],
                    $data['nama_program'],
                    'Gagal',
                    'Nama Program',
                    'Nama Program terlalu panjang sehingga slug melebihi batas database; maksimal 200 karakter.',
                );
                $result['failed']++;

                continue;
            }

            try {
                $created = DB::transaction(function () use ($data, $pillar, $userId, $slugBase): bool {
                    $duplicate = Program::query()
                        ->whereRaw('LOWER(nama_program) = ?', [mb_strtolower(trim($data['nama_program']))])
                        ->whereDate('tanggal_program', $data['tanggal_program'])
                        ->exists();
                    if ($duplicate) {
                        return false;
                    }

                    $budget = $data['rencana_anggaran'] === null ? 0 : number_format((float) $data['rencana_anggaran'], 2, '.', '');
                    $realized = $data['realisasi_anggaran'] === null
                        ? null
                        : number_format((float) $data['realisasi_anggaran'], 2, '.', '');
                    $slug = $slugBase;
                    while (Program::query()->where('slug', $slug)->exists()) {
                        $slug = mb_substr($slugBase, 0, 191).'-'.Str::lower(Str::random(8));
                    }

                    Program::query()->create([
                        'slug' => $slug,
                        'pillar_id' => $pillar->id,
                        'jenis_kerjasama' => 'non_pks',
                        'tipe_kerjasama' => 'NON PKS',
                        'jenis_pengajuan' => 'proposal_tjsl',
                        'kategori_program' => $pillar->name,
                        'nama_program' => trim($data['nama_program']),
                        'deskripsi_program' => trim($data['deskripsi_program']),
                        'tanggal_program' => $data['tanggal_program'],
                        'sasaran_program' => trim($data['sasaran_program']),
                        'lokasi_program' => trim($data['lokasi_program']),
                        'mitra_program' => filled($data['mitra_program']) ? trim($data['mitra_program']) : 'Internal TJSL INKA',
                        'tujuan_program' => trim((string) $data['tujuan_program']),
                        'rencana_anggaran' => $budget,
                        'realisasi_anggaran' => $realized,
                        'nilai_program_realisasi' => $realized,
                        'jenis_bantuan' => [],
                        'status' => $data['status'],
                        'is_program_prioritas' => $data['is_program_prioritas'],
                        'created_by' => $userId,
                    ]);

                    return true;
                }, 3);

                if ($created) {
                    $result['imported']++;
                } else {
                    $result['skipped']++;
                    $this->addRowError(
                        $result,
                        $sourceRow['row'],
                        $data['nama_program'],
                        'Dilewati',
                        'Nama Program, Tanggal Program',
                        'Duplikat: kombinasi Nama Program dan Tanggal sudah terdaftar.',
                    );
                }
            } catch (Throwable $exception) {
                report($exception);
                $result['failed']++;
                $this->addRowError(
                    $result,
                    $sourceRow['row'],
                    $data['nama_program'],
                    'Gagal',
                    $this->exceptionColumn($exception),
                    $this->exceptionMessage($exception),
                );
            }
        }

        return $result;
    }

    /**
     * @return list<array{row:int,values:array<string,mixed>}>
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

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheetByName('Program TJSL 2026') ?? $spreadsheet->getActiveSheet();
            $rows = $this->extractRows($sheet);
            $spreadsheet->disconnectWorksheets();

            return $rows;
        } catch (Throwable $exception) {
            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'import_file' => 'File Excel/CSV tidak dapat dibaca. Gunakan template Program TJSL 2026.',
            ]);
        }
    }

    /**
     * @return list<array{row:int,values:array<string,mixed>}>
     */
    private function extractRows(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        if ($highestRow < 1 || $highestColumn < 1 || $highestColumn > count(self::TEMPLATE_HEADERS)) {
            throw ValidationException::withMessages(['import_file' => 'Struktur worksheet tidak sesuai template.']);
        }
        if ($highestRow > self::MAX_ROWS + 1) {
            throw ValidationException::withMessages(['import_file' => 'Maksimal 1.000 baris program dapat diimpor sekaligus.']);
        }

        $headers = [];
        for ($column = 1; $column <= $highestColumn; $column++) {
            $coordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column).'1';
            $headers[] = $this->normalizeHeader((string) $sheet->getCell($coordinate)->getValue());
        }
        $namedHeaders = array_values(array_filter($headers, static fn (string $header): bool => $header !== ''));
        if (count(array_unique($namedHeaders)) !== count($namedHeaders)) {
            throw ValidationException::withMessages(['import_file' => 'File memiliki header kolom yang duplikat.']);
        }
        $missingHeaders = array_values(array_diff(self::REQUIRED_HEADERS, $headers));
        if ($missingHeaders !== []) {
            throw ValidationException::withMessages([
                'import_file' => 'Header template tidak lengkap. Kolom wajib: '.implode(', ', $missingHeaders).'.',
            ]);
        }

        $rows = [];
        for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
            $values = [];
            $hasData = false;
            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }

                $coordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1).$rowNumber;
                $cell = $sheet->getCell($coordinate);
                $value = $cell->getValue();
                if ($header === 'tanggal_program' && is_numeric($value) && $cell->getStyle()->getNumberFormat()->isDateTimeFormatCode()) {
                    $value = ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
                }
                if ($value !== null && trim((string) $value) !== '') {
                    $hasData = true;
                }
                $values[$header] = $value;
            }

            if ($hasData) {
                $rows[] = ['row' => $rowNumber, 'values' => $values];
            }
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['import_file' => 'File tidak berisi baris program untuk diimpor.']);
        }

        return $rows;
    }

    /** @param array<string,mixed> $values
     * @return array<string,mixed>
     */
    private function mapRow(array $values): array
    {
        $date = $this->normalizeDate($values['tanggal_program'] ?? null);
        $status = mb_strtolower(trim((string) ($values['status'] ?? '')));
        $status = $status === '' ? 'draft' : str_replace([' ', '-'], '_', $status);
        $priority = $this->normalizeBoolean($values['prioritas'] ?? null);

        return [
            'tanggal_program' => $date,
            'nama_program' => trim((string) ($values['nama_program'] ?? '')),
            'deskripsi_program' => trim((string) ($values['deskripsi_program'] ?? '')),
            'sasaran_program' => trim((string) ($values['sasaran_program'] ?? '')),
            'lokasi_program' => trim((string) ($values['lokasi_program'] ?? '')),
            'mitra_program' => $this->nullableString($values['mitra_program'] ?? null),
            'tujuan_program' => $this->nullableString($values['tujuan_program'] ?? null),
            'rencana_anggaran' => $this->normalizeAmount($values['rencana_anggaran'] ?? null),
            'realisasi_anggaran' => $this->normalizeAmount($values['realisasi_anggaran'] ?? null),
            'status' => $status,
            'is_program_prioritas' => $priority,
        ];
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_numeric($value) && (float) $value > 10000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        $value = trim((string) $value);
        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y', '!Y/m/d'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date->format('Y-m-d');
            }
        }

        return $value === '' ? null : $value;
    }

    private function normalizeAmount(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (string) $value;
        }

        $value = preg_replace('/[^0-9,.\-]/u', '', (string) $value) ?? '';
        if (str_contains($value, ',') && str_contains($value, '.')) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif (str_contains($value, ',')) {
            $value = preg_match('/,\d{3}(?:,|$)/', $value) === 1
                ? str_replace(',', '', $value)
                : str_replace(',', '.', $value);
        } elseif (preg_match('/\.\d{3}(?:\.|$)/', $value) === 1) {
            $value = str_replace('.', '', $value);
        }

        return $value;
    }

    private function normalizeBoolean(mixed $value): mixed
    {
        $normalized = mb_strtolower(trim((string) $value));
        if (in_array($normalized, ['ya', 'yes', 'true', '1', 'y'], true)) {
            return true;
        }
        if (in_array($normalized, ['', 'tidak', 'no', 'false', '0', 'n'], true)) {
            return false;
        }

        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeHeader(string $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', trim($value)) ?? '';

        return trim(preg_replace('/[^a-z0-9]+/i', '_', mb_strtolower($value)) ?? '', '_');
    }

    private function columnHeader(string $attribute): string
    {
        $attribute = preg_replace('/\.\d+$/', '', $attribute) ?? $attribute;

        return self::COLUMN_HEADERS[$attribute] ?? $attribute;
    }

    private function exceptionColumn(Throwable $exception): ?string
    {
        $message = mb_strtolower($exception->getMessage());
        foreach (self::COLUMN_HEADERS as $field => $header) {
            if (str_contains($message, $field)) {
                return $header;
            }
        }

        return str_contains($message, 'slug') ? 'Nama Program' : null;
    }

    private function exceptionMessage(Throwable $exception): string
    {
        $message = mb_strtolower($exception->getMessage());
        if (str_contains($message, 'sqlstate[22001]') || str_contains($message, 'data too long')) {
            if (str_contains($message, 'slug')) {
                return 'Nama Program terlalu panjang sehingga slug melebihi batas database; maksimal 200 karakter.';
            }

            return 'Nilai pada salah satu kolom melebihi batas panjang database. Periksa panjang data pada baris ini.';
        }

        return 'Data gagal disimpan. Detail sistem: '.Str::limit(
            preg_split('/\s+\(Connection: /', trim($exception->getMessage()), 2)[0] ?? $exception->getMessage(),
            300,
        );
    }

    /** @param array{imported:int,skipped:int,failed:int,rows:list<array{row:int,identity:string,status:string,column:?string,message:string}>} $result */
    private function addRowError(
        array &$result,
        int $row,
        string $identity,
        string $status,
        ?string $column,
        string $message,
    ): void {
        $result['rows'][] = [
            'row' => $row,
            'identity' => $identity,
            'status' => $status,
            'column' => $column,
            'message' => $message,
        ];
    }
}
