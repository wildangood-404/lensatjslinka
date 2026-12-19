<?php

namespace App\Services\Pumk;

use App\Models\PumkBriIdentityReview;
use App\Models\PumkBriSnapshotBulanan;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use RuntimeException;
use Throwable;

class PumkBriMonthlySnapshotImportService
{
    public const TEMPLATE_HEADERS = [
        'Kode Unit',
        'BRI Unit',
        'Nama Mitra Binaan',
        'Alamat',
        'Provinsi',
        'Kabupaten/ Kota',
        'Sektor Ekonomi BUMN',
        'Jangka Waktu',
        'Tanggal Realisasi',
        'Tanggal Jatuh Tempo',
        'Jumlah Realisasi (Rp)',
        'Outstanding (Rp)',
        'Kolektabilitas BUMN',
        'Tanggal Lunas',
        'Jenis Usaha',
        'Accrued Interest',
        'Angsuran Bunga yang Diterima Giro',
    ];

    private const MAX_FILE_BYTES = 15 * 1024 * 1024;

    public const MAX_ROWS = 100_000;

    public function __construct(
        private readonly PumkBriWorkbookReader $workbookReader,
        private readonly PumkBriMonthlySnapshotParser $parser,
        private readonly PumkBriSnapshotParser $identityParser,
        private readonly PumkBriSnapshotPeriodWriter $writer,
        private readonly PumkBriFacilityStatusService $facilityStatus,
    ) {}

    /** @return array{status:string,bulan:int,tahun:int,baris:int,total_saldo:string,pesan:string,imported:int,valid:int,warning:int,warning_rows:list<array>,skipped:int,failed:int,rows:list<array{row:int,identity:string,status:string,column:?string,message:string}>} */
    public function import(string $path, string $extension, int $month, int $year): array
    {
        if ($month < 1 || $month > 12 || $year < 1900 || $year > 2100) {
            throw new InvalidArgumentException('Periode laporan tidak valid.');
        }

        $size = is_file($path) ? filesize($path) : false;
        if ($size === false || $size <= 0 || $size > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('Ukuran file tidak valid atau melebihi 15 MB.');
        }

        $rows = $this->readRows($path, strtolower($extension));
        if (count($rows) > self::MAX_ROWS + 20) {
            throw new InvalidArgumentException('Jumlah baris data melebihi batas 100.000 baris.');
        }

        $parsed = $this->parser->parse($rows);
        $recordsByRow = collect($parsed['records'])->keyBy('source_row');
        $sheetName = sprintf('%04d-%02d', $year, $month);
        if ($parsed['records'] === []) {
            return [
                'status' => 'failed',
                'bulan' => $month,
                'tahun' => $year,
                'baris' => 0,
                'total_saldo' => '0.00',
                'pesan' => 'Snapshot tidak diperbarui karena tidak ada baris valid untuk disimpan.',
                'imported' => 0,
                'valid' => 0,
                'warning' => 0,
                'warning_rows' => [],
                'skipped' => 0,
                'failed' => count($parsed['errors']),
                'rows' => $parsed['errors'],
            ];
        }

        $writeErrors = [];
        $skippedRows = [];
        try {
            $writeResult = $this->writer->persistPeriod($sheetName, $month, $year, $parsed['records'], true);
            $writeErrors = $writeResult['writeErrors'];
            $skippedRows = $writeResult['skippedRows'];
        } catch (PumkBriIdentityNeedsReview $exception) {
            foreach ($exception->cases as $case) {
                $profile = $case['profile'];
                PumkBriIdentityReview::query()->updateOrCreate(
                    [
                        'tahun' => $year,
                        'bulan' => $month,
                        'source_sheet' => $sheetName,
                        'source_row' => $case['source_row'],
                    ],
                    [
                        'source_profile' => $profile,
                        'source_fingerprint' => $this->identityParser->profileFingerprint($profile),
                        'candidate_fasilitas_ids' => $case['candidates'],
                        'reason' => $case['reason'],
                        'status' => 'pending',
                        'resolved_fasilitas_id' => null,
                        'resolved_mitra_id' => null,
                        'resolution_action' => null,
                    ],
                );
            }

            return [
                'status' => 'needs_review',
                'bulan' => $month,
                'tahun' => $year,
                'baris' => 0,
                'total_saldo' => '0.00',
                'pesan' => $exception->getMessage().' Baris: '.implode(', ', array_column($exception->cases, 'source_row')).'.',
                'imported' => 0,
                'valid' => 0,
                'warning' => 0,
                'warning_rows' => [],
                'skipped' => 0,
                'failed' => count($exception->cases) + count($parsed['errors']),
                'rows' => array_merge($parsed['errors'], array_map(fn (array $case): array => [
                    'row' => $case['source_row'],
                    'identity' => (string) ($case['profile']['nama_mitra'] ?? ''),
                    'status' => 'Gagal',
                    'column' => $this->sourceHeaderForColumn(
                        $recordsByRow->get($case['source_row'], []),
                        'Nama Mitra Binaan',
                    ),
                    'message' => (string) $case['reason'],
                ], $exception->cases)),
            ];
        } catch (PumkBriSnapshotWriteException $exception) {
            report($exception);

            $rows = array_merge($parsed['errors'], [[
                'row' => $exception->sourceRow,
                'identity' => $exception->identity,
                'status' => 'Gagal',
                'column' => $this->sourceHeaderForColumn(
                    $recordsByRow->get($exception->sourceRow, []),
                    $exception->column,
                ),
                'message' => $this->writeErrorMessage($exception),
            ]]);

            return [
                'status' => 'failed',
                'bulan' => $month,
                'tahun' => $year,
                'baris' => 0,
                'total_saldo' => '0.00',
                'pesan' => 'Snapshot tidak diperbarui karena satu baris gagal disimpan.',
                'imported' => 0,
                'valid' => 0,
                'warning' => 0,
                'warning_rows' => [],
                'skipped' => 0,
                'failed' => count($rows),
                'rows' => $rows,
            ];
        }

        $this->facilityStatus->sync();
        $failedWriteRows = array_fill_keys(array_map(
            fn (PumkBriSnapshotWriteException $exception): int => $exception->sourceRow,
            $writeErrors,
        ), true);
        $skippedSourceRows = array_fill_keys(array_column($skippedRows, 'row'), true);
        $persistedRecords = array_values(array_filter(
            $parsed['records'],
            fn (array $record): bool => ! isset($failedWriteRows[$record['source_row']])
                && ! isset($skippedSourceRows[$record['source_row']]),
        ));
        $errors = array_merge($parsed['errors'], $skippedRows, array_map(fn (PumkBriSnapshotWriteException $exception): array => [
                'row' => $exception->sourceRow,
                'identity' => $exception->identity,
                'status' => 'Gagal',
                'column' => $this->sourceHeaderForColumn(
                    $recordsByRow->get($exception->sourceRow, []),
                    $exception->column,
                ),
                'message' => $this->writeErrorMessage($exception),
            ], $writeErrors));
        $total = '0.00';
        foreach ($persistedRecords as $record) {
            $total = bcadd($total, (string) $record['saldo_piutang'], 2);
        }
        $imported = count($persistedRecords);
        $failed = count($parsed['errors']) + count($writeErrors);
        $hasIssues = $failed > 0 || $skippedRows !== [];
        $messages = [];
        if ($imported > 0 && $failed > 0) {
            $messages[] = 'Baris valid berhasil disimpan.';
        } elseif ($imported === 0 && $failed > 0) {
            $messages[] = 'Tidak ada baris yang berhasil disimpan.';
        }
        if ($skippedRows !== []) {
            $messages[] = count($skippedRows).' baris duplikat dilewati.';
        }
        if ($failed > 0) {
            $messages[] = 'Periksa detail kegagalan dan perbaiki file.';
        }

        return [
            'status' => $hasIssues ? ($imported > 0 ? 'imported_with_issues' : 'failed') : 'imported',
            'bulan' => $month,
            'tahun' => $year,
            'baris' => $imported,
            'total_saldo' => $total,
            'pesan' => $hasIssues ? implode(' ', $messages) : 'Periode berhasil diperbarui.',
            'imported' => $imported,
            'valid' => $imported,
            'warning' => 0,
            'warning_rows' => [],
            'skipped' => count($skippedRows),
            'failed' => $failed,
            'rows' => $errors,
        ];
    }

    private function writeErrorMessage(PumkBriSnapshotWriteException $exception): string
    {
        $previousMessage = mb_strtolower($exception->getPrevious()?->getMessage() ?? '');
        if (str_contains($previousMessage, 'sqlstate[22001]') || str_contains($previousMessage, 'data too long')) {
            return 'Nilai pada kolom '.($exception->column ?? 'tertentu').' melebihi batas database; periksa panjang data.';
        }

        $message = preg_split('/\s+\(Connection: /', trim($exception->getPrevious()?->getMessage() ?? ''), 2)[0] ?? '';

        return 'Data gagal disimpan. Detail sistem: '.\Illuminate\Support\Str::limit(
            $message !== '' ? $message : 'Terjadi kesalahan database saat menyimpan data.',
            300,
        );
    }

    /** @param array<string,mixed> $record */
    private function sourceHeaderForColumn(array $record, ?string $column): ?string
    {
        if ($column === null) {
            return null;
        }

        $headerKeys = [
            'Nama Mitra Binaan' => 'nama_mitra_binaan',
            'Kode Unit' => 'kode_unit',
            'BRI Unit' => 'bri_unit',
            'Alamat' => 'alamat',
            'Provinsi' => 'provinsi',
            'Kabupaten/ Kota' => 'kabupaten_kota',
            'Sektor Ekonomi BUMN' => 'sektor_ekonomi_bumn',
            'Jangka Waktu' => 'jangka_waktu',
            'Tanggal Realisasi' => 'tanggal_realisasi',
            'Tanggal Jatuh Tempo' => 'tanggal_jatuh_tempo',
            'Jumlah Realisasi (Rp)' => 'jumlah_realisasi_rp',
            'Outstanding (Rp)' => 'outstanding_rp',
            'Kolektabilitas BUMN' => 'kolektibilitas_bumn',
            'Tanggal Lunas' => 'tanggal_lunas',
            'Jenis Usaha' => 'jenis_usaha',
            'Accrued Interest' => 'accrued_interest',
            'Angsuran Bunga yang Diterima Giro' => 'angsuran_bunga_yang_diterima_giro',
            'Reschedule Ke (opsional)' => 'jumlah_reschedule',
        ];
        $headerKey = $headerKeys[$column] ?? null;

        return $headerKey === null
            ? $column
            : ($record['source_headers'][$headerKey] ?? $column);
    }

    /** @return array<int|string, array<string, string|null>> */
    private function readRows(string $path, string $extension): array
    {
        return match ($extension) {
            'xlsx' => $this->readXlsx($path),
            'xls' => $this->readXls($path),
            'csv' => $this->readCsv($path),
            default => throw new InvalidArgumentException('Format file harus .xlsx, .xls, atau .csv.'),
        };
    }

    /** @return array<string, array<int, string|null>> */
    private function readXlsx(string $path): array
    {
        try {
            $sheets = $this->workbookReader->read($path);
        } catch (RuntimeException $exception) {
            throw new InvalidArgumentException($exception->getMessage(), 0, $exception);
        }

        if ($sheets === []) {
            throw new InvalidArgumentException('Workbook tidak memiliki worksheet.');
        }

        foreach ($sheets as $name => $rows) {
            if (mb_strtolower(trim((string) $name)) === 'laporan bri') {
                return $rows;
            }
        }

        foreach ($sheets as $name => $rows) {
            if (mb_strtolower(trim((string) $name)) !== 'panduan' && $this->hasCellData($rows)) {
                return $rows;
            }
        }

        throw new InvalidArgumentException('Worksheet Laporan BRI tidak ditemukan; worksheet Panduan dilewati.');
    }

    /** @return array<int, array<string, string|null>> */
    private function readXls(string $path): array
    {
        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $reader->setReadFilter(new class implements IReadFilter
            {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= PumkBriMonthlySnapshotImportService::MAX_ROWS + 20
                        && in_array($columnAddress, range('A', 'R'), true);
                }
            });
            $spreadsheet = $reader->load($path);
            $sheets = [];
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $sheets[$sheet->getTitle()] = $sheet->toArray(null, true, true, true);
            }
            $spreadsheet->disconnectWorksheets();

            foreach ($sheets as $name => $rows) {
                if (mb_strtolower(trim((string) $name)) === 'laporan bri') {
                    return $rows;
                }
            }

            foreach ($sheets as $name => $rows) {
                if (mb_strtolower(trim((string) $name)) !== 'panduan' && $this->hasCellData($rows)) {
                    return $rows;
                }
            }

            throw new InvalidArgumentException('Worksheet Laporan BRI tidak ditemukan; worksheet Panduan dilewati.');
        } catch (Throwable $exception) {
            if ($exception instanceof InvalidArgumentException) {
                throw $exception;
            }
            Log::warning('Workbook XLS UMKM BRI tidak dapat dibaca.', ['exception_type' => $exception::class]);
            throw new InvalidArgumentException('File .xls tidak dapat dibaca atau strukturnya tidak sesuai.', 0, $exception);
        }
    }

    /** @param array<int|string, array<string, mixed>> $rows */
    private function hasCellData(array $rows): bool
    {
        foreach ($rows as $cells) {
            foreach ($cells as $value) {
                if (trim((string) $value) !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return array<int, array<string, string|null>> */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('File CSV tidak dapat dibaca.');
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                throw new InvalidArgumentException('File CSV kosong.');
            }
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);
            $rows = [];
            $rowNumber = 0;
            while (($values = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                $rowNumber++;
                if ($rowNumber > self::MAX_ROWS + 20) {
                    throw new InvalidArgumentException('Jumlah baris data melebihi batas 100.000 baris.');
                }
                if ($rowNumber === 1 && isset($values[0])) {
                    $values[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $values[0]);
                }

                $row = [];
                foreach (array_slice($values, 0, 18) as $index => $value) {
                    $row[$this->columnName($index + 1)] = $value === null ? null : (string) $value;
                }
                $rows[$rowNumber] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)).$name;
            $number = intdiv($number, 26);
        }

        return $name;
    }
}
