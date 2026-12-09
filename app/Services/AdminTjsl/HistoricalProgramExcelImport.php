<?php

namespace App\Services\AdminTjsl;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\TpbDashboard;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

final class HistoricalProgramExcelImport
{
    public const TEMPLATE_HEADERS = [
        'Nama Program',
        'Deskripsi Program',
        'Tanggal Program',
        'Tipe Kerja Sama',
        'Jenis Pengajuan',
        'Kategori / Pilar',
        'TPB',
        'Program Prioritas',
        'Jenis Bantuan',
        'Rincian Barang / Jasa',
        'Nilai Uang Real (Rp)',
        'Nilai Valuasi (Rp)',
        'Nilai Barang Bekas (Rp)',
        'Nama Penerima Bantuan',
        'Nomor Rekening Penerima',
        'Status Akhir Program',
    ];

    private const MAX_FILE_SIZE_KB = 10240;

    private const MAX_ROWS = 1000;

    public function template(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input Program Lampau');
        $sheet->fromArray(self::TEMPLATE_HEADERS, null, 'A1');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:P1');
        $sheet->getStyle('A1:P1')->getFont()->setBold(true);
        $sheet->getStyle('C2:C1001')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('N2:O1001')->getNumberFormat()->setFormatCode('@');
        foreach ([
            'A' => 28, 'B' => 40, 'C' => 16, 'D' => 18, 'E' => 28, 'F' => 24,
            'G' => 18, 'H' => 18, 'I' => 30, 'J' => 40, 'K' => 22, 'L' => 22,
            'M' => 24, 'N' => 28, 'O' => 26, 'P' => 28,
        ] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        return $spreadsheet;
    }

    /**
     * @return array{imported:int,skipped:int,failed:int,rows:list<array{row:int,message:string}>}
     */
    public function import(UploadedFile $file, int $userId): array
    {
        $sourceRows = $this->readRows($file);
        $pillars = [];
        foreach (Pillar::query()->get() as $pillar) {
            $pillars[mb_strtolower(trim((string) $pillar->name))] = $pillar;
            $pillars[mb_strtolower(trim((string) $pillar->slug))] = $pillar;
        }
        $tpbs = [];
        foreach (TpbDashboard::query()->get() as $tpb) {
            $tpbs[mb_strtolower(trim((string) $tpb->nomor_tpb))] = $tpb;
            $tpbs[mb_strtolower(trim((string) $tpb->nama_tpb))] = $tpb;
        }
        $result = ['imported' => 0, 'skipped' => 0, 'failed' => 0, 'rows' => []];

        foreach ($sourceRows as $sourceRow) {
            $data = $this->mapRow($sourceRow['values']);
            $pillar = $pillars[mb_strtolower(trim((string) ($sourceRow['values']['kategori_pilar'] ?? '')))] ?? null;
            if ($pillar === null) {
                $this->addRowMessage($result, $sourceRow['row'], 'Kategori / Pilar tidak dikenal; gunakan nama atau slug pilar yang terdaftar.');
                $result['failed']++;

                continue;
            }

            $tpb = $data['tpb'] === null
                ? null
                : ($tpbs[mb_strtolower(trim($data['tpb']))] ?? null);
            if ($data['tpb'] !== null && $tpb === null) {
                $this->addRowMessage($result, $sourceRow['row'], 'TPB tidak ditemukan; gunakan kode atau nama TPB yang terdaftar.');
                $result['failed']++;

                continue;
            }

            $validation = Validator::make($data, [
                'nama_program' => ['required', 'string', 'max:255'],
                'deskripsi_program' => ['required', 'string', 'max:10000'],
                'tanggal_program' => ['required', 'date_format:Y-m-d'],
                'jenis_kerjasama' => ['required', 'in:pks,non_pks'],
                'jenis_pengajuan' => ['required', 'in:proposal_tjsl,external_stakeholder'],
                'is_program_prioritas' => ['required', 'boolean'],
                'jenis_bantuan' => ['required', 'array', 'min:1'],
                'jenis_bantuan.*' => ['required', 'in:uang_tunai,barang,jasa'],
                'nilai_uang_real' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
                'nilai_valuasi' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
                'nilai_barang_bekas' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
                'nama_penerima' => ['nullable', 'string', 'max:255'],
                'nomor_rekening' => ['nullable', 'string', 'max:100'],
                'status' => ['required', 'in:selesai,berhenti'],
            ], [
                'nama_program.required' => 'Nama Program wajib diisi.',
                'deskripsi_program.required' => 'Deskripsi Program wajib diisi.',
                'tanggal_program.date_format' => 'Tanggal Program harus menggunakan format YYYY-MM-DD.',
                'jenis_kerjasama.in' => 'Tipe Kerja Sama harus PKS atau NON PKS.',
                'jenis_pengajuan.in' => 'Jenis Pengajuan harus Proposal TJSL atau External (Stakeholder).',
                'jenis_bantuan.*.in' => 'Jenis Bantuan hanya boleh Bantuan Uang Tunai, Barang, atau Jasa.',
                'nilai_uang_real.numeric' => 'Nilai Uang Real harus berupa angka.',
                'nilai_valuasi.numeric' => 'Nilai Valuasi harus berupa angka.',
                'nilai_barang_bekas.numeric' => 'Nilai Barang Bekas harus berupa angka.',
                'status.in' => 'Status Akhir Program harus Selesai / Dilaksanakan atau Berhenti.',
            ]);

            if ($validation->fails()) {
                $this->addRowMessage($result, $sourceRow['row'], implode(' ', $validation->errors()->all()));
                $result['failed']++;

                continue;
            }

            $types = $data['jenis_bantuan'];
            $cashValue = $data['nilai_uang_real'];
            $valuation = $data['nilai_valuasi'];
            $usedGoodsValue = $data['nilai_barang_bekas'];
            $hasCash = in_array('uang_tunai', $types, true);
            $hasNonCash = count(array_intersect($types, ['barang', 'jasa'])) > 0;
            if ($hasCash && $cashValue === null) {
                $this->addRowMessage($result, $sourceRow['row'], 'Nilai Uang Real wajib diisi jika Jenis Bantuan mencakup Bantuan Uang Tunai.');
                $result['failed']++;

                continue;
            }
            if (! $hasCash && $cashValue !== null && (float) $cashValue > 0) {
                $this->addRowMessage($result, $sourceRow['row'], 'Nilai Uang Real hanya dapat diisi jika Jenis Bantuan mencakup Bantuan Uang Tunai.');
                $result['failed']++;

                continue;
            }
            if ($hasNonCash && $valuation === null) {
                $this->addRowMessage($result, $sourceRow['row'], 'Nilai Valuasi wajib diisi jika Jenis Bantuan mencakup Barang atau Jasa.');
                $result['failed']++;

                continue;
            }
            if (! $hasNonCash && $valuation !== null && (float) $valuation > 0) {
                $this->addRowMessage($result, $sourceRow['row'], 'Nilai Valuasi hanya dapat diisi jika Jenis Bantuan mencakup Barang atau Jasa.');
                $result['failed']++;

                continue;
            }
            if ($usedGoodsValue !== null && (float) $usedGoodsValue > 0 && ! in_array('barang', $types, true)) {
                $this->addRowMessage($result, $sourceRow['row'], 'Nilai Barang Bekas hanya dapat diisi jika Jenis Bantuan mencakup Barang.');
                $result['failed']++;

                continue;
            }

            $assistanceDetails = $this->mapAssistanceDetails($data['rincian'], $types);
            if ($assistanceDetails === false) {
                $this->addRowMessage($result, $sourceRow['row'], 'Jika Barang dan Jasa dipilih sekaligus, awali setiap rincian dengan "Barang:" atau "Jasa:".');
                $result['failed']++;

                continue;
            }

            try {
                $created = DB::transaction(function () use ($data, $pillar, $tpb, $userId, $types, $assistanceDetails): bool {
                    $duplicate = Program::query()
                        ->whereRaw('LOWER(nama_program) = ?', [mb_strtolower(trim($data['nama_program']))])
                        ->whereDate('tanggal_program', $data['tanggal_program'])
                        ->exists();
                    if ($duplicate) {
                        return false;
                    }

                    $cashValue = $data['nilai_uang_real'] ?? '0.00';
                    $valuation = $data['nilai_valuasi'] ?? '0.00';
                    $usedGoodsValue = $data['nilai_barang_bekas'] ?? '0.00';
                    $totalRealization = bcadd(bcadd($cashValue, $valuation, 2), $usedGoodsValue, 2);
                    $slugBase = Str::slug($data['nama_program'].'-'.$data['tanggal_program'])
                        ?: 'program-tjsl-'.$data['tanggal_program'];
                    $slug = $slugBase;
                    while (Program::query()->where('slug', $slug)->exists()) {
                        $slug = $slugBase.'-'.Str::lower(Str::random(8));
                    }
                    $details = trim((string) $data['rincian']);
                    $program = Program::query()->create([
                        'slug' => $slug,
                        'pillar_id' => $pillar->id,
                        'jenis_kerjasama' => $data['jenis_kerjasama'],
                        'tipe_kerjasama' => $data['jenis_kerjasama'] === 'pks' ? 'PKS' : 'NON PKS',
                        'jenis_pengajuan' => $data['jenis_pengajuan'],
                        'kategori_program' => $pillar->name,
                        'pilar_verifikasi' => $pillar->name,
                        'nama_program' => trim($data['nama_program']),
                        'deskripsi_program' => trim($data['deskripsi_program']),
                        'tanggal_program' => $data['tanggal_program'],
                        'sasaran_program' => 'Tidak dicatat pada data historis',
                        'lokasi_program' => 'Tidak dicatat pada data historis',
                        'mitra_program' => 'Tidak dicatat pada data historis',
                        'tujuan_program' => trim($data['deskripsi_program']),
                        'no_tpb' => $data['tpb'],
                        'tpb_dashboard_id' => $tpb?->id,
                        'jenis_bantuan' => $types,
                        'jenis_bantuan_verifikasi' => array_map(
                            fn (string $type): string => $type === 'uang_tunai' ? 'uang' : $type,
                            $types,
                        ),
                        'nominal_uang_tunai' => in_array('uang_tunai', $types, true) ? $cashValue : null,
                        'realisasi_bantuan_uang_tunai' => in_array('uang_tunai', $types, true) ? $cashValue : null,
                        'nilai_valuasi_program' => count(array_intersect($types, ['barang', 'jasa'])) > 0 ? $valuation : null,
                        'nilai_uang_barang_bekas' => $data['nilai_barang_bekas'],
                        'realisasi_anggaran' => $totalRealization,
                        'nilai_program_realisasi' => $totalRealization,
                        'nama_program_laporan' => trim($data['nama_program']),
                        'nama_pemilik_rekening' => $data['nama_penerima'],
                        'nomor_rekening' => $data['nomor_rekening'],
                        'detail_jasa' => $details !== '' ? $details : null,
                        'kebutuhan_program' => $details !== '' ? $details : trim($data['deskripsi_program']),
                        'is_program_prioritas' => $data['is_program_prioritas'],
                        'is_historical_import' => true,
                        'status' => $data['status'],
                        'created_by' => $userId,
                    ]);

                    foreach ($assistanceDetails as $detail) {
                        $program->assistanceItems()->create([
                            'tipe' => $detail['type'],
                            'nama_item' => $detail['name'],
                        ]);
                    }
                    if ($tpb !== null) {
                        $program->tpbAllocations()->create([
                            'tpb_dashboard_id' => $tpb->id,
                            'tahun' => (int) substr($data['tanggal_program'], 0, 4),
                            'rencana_anggaran' => 0,
                            'realisasi_anggaran' => $totalRealization,
                        ]);
                    }
                    $program->logs()->create([
                        'from_status' => null,
                        'to_status' => $data['status'],
                        'changed_by' => $userId,
                        'catatan' => 'Program dicatat melalui Input Program Lampau.',
                    ]);

                    return true;
                }, 3);

                if ($created) {
                    $result['imported']++;
                } else {
                    $result['skipped']++;
                    $this->addRowMessage($result, $sourceRow['row'], 'Program dengan nama dan tanggal tersebut sudah ada; baris dilewati.');
                }
            } catch (Throwable $exception) {
                report($exception);
                $result['failed']++;
                $this->addRowMessage($result, $sourceRow['row'], 'Program tidak dapat disimpan karena terjadi kesalahan data atau proses.');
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
        if (! in_array($extension, ['xlsx', 'xls'], true) || $file->getSize() > self::MAX_FILE_SIZE_KB * 1024) {
            throw ValidationException::withMessages([
                'import_file' => 'Unggah file .xlsx atau .xls maksimal 10 MB.',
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
            $sheet = $spreadsheet->getSheetByName('Input Program Lampau') ?? $spreadsheet->getActiveSheet();
            $rows = $this->extractRows($sheet);
            $spreadsheet->disconnectWorksheets();

            return $rows;
        } catch (Throwable $exception) {
            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'import_file' => 'File Excel tidak dapat dibaca. Gunakan template Input Program Lampau.',
            ]);
        }
    }

    /**
     * @return list<array{row:int,values:array<string,mixed>}>
     */
    private function extractRows(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        if ($highestRow < 1 || $highestColumn < 1 || $highestColumn > count(self::TEMPLATE_HEADERS)) {
            throw ValidationException::withMessages(['import_file' => 'Struktur worksheet tidak sesuai template.']);
        }
        if ($highestRow > self::MAX_ROWS + 1) {
            throw ValidationException::withMessages(['import_file' => 'Maksimal 1.000 baris program dapat diimpor sekaligus.']);
        }

        $headers = [];
        for ($column = 1; $column <= $highestColumn; $column++) {
            $coordinate = Coordinate::stringFromColumnIndex($column).'1';
            $headers[] = $this->normalizeHeader((string) $sheet->getCell($coordinate)->getValue());
        }
        $namedHeaders = array_values(array_filter($headers, static fn (string $header): bool => $header !== ''));
        if (count(array_unique($namedHeaders)) !== count($namedHeaders)) {
            throw ValidationException::withMessages(['import_file' => 'File memiliki header kolom yang duplikat.']);
        }
        $requiredHeaders = array_map(fn (string $header): string => $this->normalizeHeader($header), self::TEMPLATE_HEADERS);
        if (array_diff($requiredHeaders, $headers) !== []) {
            throw ValidationException::withMessages([
                'import_file' => 'Header template tidak lengkap. Gunakan template Input Program Lampau.',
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

                $coordinate = Coordinate::stringFromColumnIndex($index + 1).$rowNumber;
                $cell = $sheet->getCell($coordinate);
                $value = $cell->getValue();
                if ($header === 'tanggal_program' && is_numeric($value) && ExcelDate::isDateTime($cell)) {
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
        return [
            'nama_program' => trim((string) ($values['nama_program'] ?? '')),
            'deskripsi_program' => trim((string) ($values['deskripsi_program'] ?? '')),
            'tanggal_program' => $this->normalizeDate($values['tanggal_program'] ?? null),
            'jenis_kerjasama' => $this->normalizeCooperationType($values['tipe_kerja_sama'] ?? null),
            'jenis_pengajuan' => $this->normalizeSubmissionType($values['jenis_pengajuan'] ?? null),
            'tpb' => $this->nullableString($values['tpb'] ?? null),
            'is_program_prioritas' => $this->normalizeBoolean($values['program_prioritas'] ?? null),
            'jenis_bantuan' => $this->normalizeAssistanceTypes($values['jenis_bantuan'] ?? null),
            'rincian' => $this->nullableString($values['rincian_barang_jasa'] ?? null),
            'nilai_uang_real' => $this->normalizeAmount($values['nilai_uang_real_rp'] ?? null),
            'nilai_valuasi' => $this->normalizeAmount($values['nilai_valuasi_rp'] ?? null),
            'nilai_barang_bekas' => $this->normalizeAmount($values['nilai_barang_bekas_rp'] ?? null),
            'nama_penerima' => $this->nullableString($values['nama_penerima_bantuan'] ?? null),
            'nomor_rekening' => $this->nullableString($values['nomor_rekening_penerima'] ?? null),
            'status' => $this->normalizeFinalStatus($values['status_akhir_program'] ?? null),
        ];
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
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

        return $value === '' ? null : $value;
    }

    private function normalizeCooperationType(mixed $value): ?string
    {
        $normalized = mb_strtolower(trim((string) $value));
        if ($normalized === 'pks') {
            return 'pks';
        }
        if (in_array($normalized, ['non pks', 'non-pks', 'non_pks'], true)) {
            return 'non_pks';
        }

        return $normalized === '' ? null : $normalized;
    }

    private function normalizeSubmissionType(mixed $value): ?string
    {
        $normalized = mb_strtolower(trim((string) $value));
        if ($normalized === 'proposal tjsl') {
            return 'proposal_tjsl';
        }
        if (in_array($normalized, ['external', 'external stakeholder', 'external (stakeholder)'], true)) {
            return 'external_stakeholder';
        }

        return $normalized === '' ? null : $normalized;
    }

    /** @return list<string> */
    private function normalizeAssistanceTypes(mixed $value): array
    {
        $parts = preg_split('/[,;|]+/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($parts)
            ->map(function (string $part): string {
                $normalized = mb_strtolower(trim($part));

                return match ($normalized) {
                    'uang', 'tunai', 'uang tunai', 'bantuan uang tunai', 'bantuan_uang_tunai' => 'uang_tunai',
                    default => $normalized,
                };
            })
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeFinalStatus(mixed $value): ?string
    {
        $normalized = mb_strtolower(trim((string) $value));
        $normalized = preg_replace('/\s+/', ' ', str_replace(['/', '_', '-'], ' ', $normalized)) ?? '';

        return match ($normalized) {
            'selesai', 'dilaksanakan', 'selesai dilaksanakan' => 'selesai',
            'berhenti' => 'berhenti',
            default => $normalized === '' ? null : $normalized,
        };
    }

    private function normalizeBoolean(mixed $value): mixed
    {
        $normalized = mb_strtolower(trim((string) $value));
        if (in_array($normalized, ['ya', 'yes', 'true', '1'], true)) {
            return true;
        }
        if (in_array($normalized, ['tidak', 'no', 'false', '0'], true)) {
            return false;
        }

        return $value;
    }

    private function normalizeAmount(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (string) $value;
        }

        $originalValue = trim((string) $value);
        $value = preg_replace('/[^0-9,.\-]/u', '', (string) $value) ?? '';
        if ($value === '' || $value === '-') {
            return $originalValue;
        }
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

    /**
     * @param list<string> $types
     * @return list<array{type:string,name:string}>|false
     */
    private function mapAssistanceDetails(?string $details, array $types): array|false
    {
        if ($details === null || trim($details) === '') {
            return [];
        }

        $nonCashTypes = array_values(array_intersect($types, ['barang', 'jasa']));
        if ($nonCashTypes === []) {
            return [];
        }

        $lines = preg_split('/[\r\n|]+/', trim($details), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $result = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (preg_match('/^(Barang|Jasa)\s*:\s*(.+)$/i', $line, $matches) === 1) {
                $type = mb_strtolower($matches[1]) === 'barang' ? 'barang' : 'jasa';
                $name = trim($matches[2]);
                if (! in_array($type, $nonCashTypes, true)) {
                    return false;
                }
            } else {
                if (count($nonCashTypes) > 1) {
                    return false;
                }
                $type = $nonCashTypes[0];
                $name = $line;
            }

            if ($name !== '') {
                $result[] = ['type' => $type, 'name' => Str::limit($name, 255, '')];
            }
        }

        return $result;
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

    /** @param array{imported:int,skipped:int,failed:int,rows:list<array{row:int,message:string}>} $result */
    private function addRowMessage(array &$result, int $row, string $message): void
    {
        $result['rows'][] = ['row' => $row, 'message' => $message];
    }
}
