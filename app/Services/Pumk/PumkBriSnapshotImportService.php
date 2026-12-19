<?php

namespace App\Services\Pumk;

use App\Models\PumkBriIdentityReview;
use App\Models\PumkBriSnapshotBulanan;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class PumkBriSnapshotImportService
{
    public function __construct(
        private readonly PumkBriWorkbookReader $reader,
        private readonly PumkBriSnapshotParser $parser,
        private readonly PumkBriSnapshotPeriodWriter $writer,
        private readonly PumkBriFacilityStatusService $facilityStatus,
    ) {}

    /**
     * @return array<string, array{status:string,bulan:?int,tahun:?int,baris:int,total_saldo:string,pesan:string,imported:int,skipped:int,failed:int,rows:list<array{row:int,identity:string,status:string,column:?string,message:string}>}>
     */
    public function import(string $path, int $defaultYear, bool $force = false): array
    {
        $this->validateYear($defaultYear);
        $sheets = $this->reader->read($path);

        return $this->importSheets($sheets, $defaultYear, $force, false);
    }

    /**
     * Web uploads never replace a period and reject an incompatible workbook before any writes.
     *
     * @return array<string, array{status:string,bulan:?int,tahun:?int,baris:int,total_saldo:string,pesan:string,imported:int,skipped:int,failed:int,rows:list<array{row:int,identity:string,status:string,column:?string,message:string}>}>
     */
    public function importForWebUpload(string $path, int $defaultYear): array
    {
        $this->validateYear($defaultYear);
        $sheets = $this->reader->read($path);
        $compatible = false;
        foreach ($sheets as $sheetName => $rows) {
            if ($this->parser->periodFromSheetName($sheetName, $defaultYear) === null) {
                continue;
            }
            try {
                $this->parser->findHeader($sheetName, $rows);
                $compatible = true;
                break;
            } catch (InvalidArgumentException) {
                // Another monthly sheet may still be compatible; no business data is written here.
            }
        }
        if (! $compatible) {
            throw new InvalidArgumentException('Workbook tidak memiliki sheet Snapshot PUMK BRI dengan header yang sesuai.');
        }

        return $this->importSheets($sheets, $defaultYear, false, true);
    }

    private function validateYear(int $defaultYear): void
    {
        if ($defaultYear < 1900 || $defaultYear > 2100) {
            throw new InvalidArgumentException('Tahun default harus berada pada rentang 1900-2100.');
        }
    }

    /**
     * @param  array<string, array<int, array<string, ?string>>>  $sheets
     * @return array<string, array{status:string,bulan:?int,tahun:?int,baris:int,total_saldo:string,pesan:string,imported:int,skipped:int,failed:int,rows:list<array{row:int,identity:string,status:string,column:?string,message:string}>}>
     */
    private function importSheets(array $sheets, int $defaultYear, bool $force, bool $webUpload): array
    {
        $summary = [];

        foreach ($sheets as $sheetName => $rows) {
            $period = $this->parser->periodFromSheetName($sheetName, $defaultYear);
            if ($period === null) {
                $summary[$sheetName] = $this->result('ignored', null, null, 0, '0.00', 'Dilewati - nama sheet bukan nama bulan.');

                continue;
            }

            [$month, $year] = $period;
            $periodExists = ! $force && PumkBriSnapshotBulanan::query()->where('bulan', $month)->where('tahun', $year)->exists();

            try {
                $parsed = $this->parser->parseSheet($sheetName, $rows);
                if ($periodExists) {
                    $details = array_map(fn (array $record): array => [
                        'row' => $record['source_row'],
                        'identity' => $record['nama_mitra'],
                        'status' => 'Dilewati',
                        'column' => null,
                        'message' => 'Periode ini sudah pernah diimpor; data lama tetap digunakan.',
                    ], $parsed['records']);
                    $summary[$sheetName] = $this->result(
                        'skipped',
                        $month,
                        $year,
                        0,
                        '0.00',
                        'Periode ini sudah pernah diimpor; data lama tetap digunakan.',
                        skipped: count($details),
                        details: $details,
                    );

                    continue;
                }
                $this->writer->persistPeriod($sheetName, $month, $year, $parsed['records'], $force);
                $summary[$sheetName] = $this->result(
                    'imported',
                    $month,
                    $year,
                    count($parsed['records']),
                    $parsed['total'],
                    'Berhasil diimpor.',
                    imported: count($parsed['records']),
                );
            } catch (PumkBriIdentityNeedsReview $exception) {
                foreach ($exception->cases as $case) {
                    PumkBriIdentityReview::query()->updateOrCreate(
                        [
                            'tahun' => $year,
                            'bulan' => $month,
                            'source_sheet' => $sheetName,
                            'source_row' => $case['source_row'],
                        ],
                        [
                            'source_profile' => $case['profile'],
                            'source_fingerprint' => $this->parser->profileFingerprint($case['profile']),
                            'candidate_fasilitas_ids' => $case['candidates'],
                            'reason' => $case['reason'],
                            'status' => 'pending',
                            'resolved_fasilitas_id' => null,
                            'resolved_mitra_id' => null,
                            'resolution_action' => null,
                        ],
                    );
                }
                $summary[$sheetName] = $this->result(
                    'needs_review', $month, $year, 0, '0.00',
                    $exception->getMessage().' Baris: '.implode(', ', array_column($exception->cases, 'source_row')).'.',
                    failed: count($exception->cases),
                    details: array_map(fn (array $case): array => [
                        'row' => $case['source_row'],
                        'identity' => (string) ($case['profile']['nama_mitra'] ?? ''),
                        'status' => 'Gagal',
                        'column' => 'Nama Mitra Binaan',
                        'message' => (string) $case['reason'],
                    ], $exception->cases),
                );
            } catch (PumkBriSnapshotParseException $exception) {
                $summary[$sheetName] = $this->result(
                    'failed',
                    $month,
                    $year,
                    0,
                    '0.00',
                    $exception->getMessage(),
                    failed: count($exception->errors),
                    details: $exception->errors,
                );
            } catch (PumkBriSnapshotWriteException $exception) {
                Log::error('Import snapshot PUMK BRI gagal menyimpan satu baris.', [
                    'exception_type' => $exception::class,
                    'row' => $exception->sourceRow,
                ]);
                $summary[$sheetName] = $this->result(
                    'failed',
                    $month,
                    $year,
                    0,
                    '0.00',
                    'Periode gagal disimpan; perubahan parsial dibatalkan.',
                    failed: 1,
                    details: [[
                        'row' => $exception->sourceRow,
                        'identity' => $exception->identity,
                        'status' => 'Gagal',
                        'column' => $exception->column,
                        'message' => $this->writeErrorMessage($exception),
                    ]],
                );
            } catch (Throwable $exception) {
                if ($webUpload && ! $exception instanceof InvalidArgumentException) {
                    Log::error('Import snapshot PUMK BRI gagal.', ['exception_type' => $exception::class]);
                }
                preg_match('/Baris\s+(\d+)/i', $exception->getMessage(), $rowMatch);
                $rowNumber = isset($rowMatch[1]) ? (int) $rowMatch[1] : 1;
                $column = $this->columnFromError($exception->getMessage());
                $summary[$sheetName] = $this->result(
                    'failed',
                    $month,
                    $year,
                    0,
                    '0.00',
                    $webUpload && ! $exception instanceof InvalidArgumentException
                        ? 'Periode gagal diproses. Periksa log aplikasi.'
                        : $exception->getMessage(),
                    failed: 1,
                    details: [[
                        'row' => $rowNumber,
                        'identity' => '',
                        'status' => 'Gagal',
                        'column' => $column,
                        'message' => $this->humanizeError($exception->getMessage(), $column),
                    ]],
                );
            }
        }

        if (! $webUpload || collect($summary)->contains(fn (array $result): bool => $result['status'] === 'imported')) {
            $this->facilityStatus->sync();
        }

        return $summary;
    }

    /**
     * @param list<array{row:int,identity:string,status:string,column:?string,message:string}> $rows
     * @return array{status:string,bulan:?int,tahun:?int,baris:int,total_saldo:string,pesan:string,imported:int,skipped:int,failed:int,rows:list<array{row:int,identity:string,status:string,column:?string,message:string}>}
     */
    private function result(
        string $status,
        ?int $month,
        ?int $year,
        int $rowCount,
        string $total,
        string $message,
        int $imported = 0,
        int $skipped = 0,
        int $failed = 0,
        array $details = [],
    ): array {
        return [
            'status' => $status,
            'bulan' => $month,
            'tahun' => $year,
            'baris' => $rowCount,
            'total_saldo' => $total,
            'pesan' => $message,
            'imported' => $imported,
            'skipped' => $skipped,
            'failed' => $failed,
            'rows' => $details,
        ];
    }

    private function columnFromError(string $message): ?string
    {
        $text = mb_strtolower($message);
        foreach ([
            'saldo piutang' => 'Saldo Piutang',
            'kolektabilitas' => 'Kolektabilitas',
            'nama mitra' => 'Nama Mitra Binaan',
            'alamat' => 'Alamat',
            'wilayah' => 'Wilayah',
            'sektor usaha' => 'Sektor Usaha',
            'pinjaman' => 'Pinjaman',
            'tenor' => 'Tenor',
            'header' => 'Header',
        ] as $needle => $header) {
            if (str_contains($text, $needle)) {
                return $header;
            }
        }

        return null;
    }

    private function humanizeError(string $message, ?string $column): string
    {
        if (str_contains(mb_strtolower($message), 'sqlstate[22001]') || str_contains(mb_strtolower($message), 'data too long')) {
            return 'Nilai pada kolom '.($column === null ? 'tertentu' : '"'.$column.'"').' melebihi panjang maksimum yang dapat disimpan.';
        }

        return $message;
    }

    private function writeErrorMessage(PumkBriSnapshotWriteException $exception): string
    {
        $previousMessage = mb_strtolower($exception->getPrevious()?->getMessage() ?? '');
        if (str_contains($previousMessage, 'sqlstate[22001]') || str_contains($previousMessage, 'data too long')) {
            return 'Nilai pada kolom '.($exception->column === null ? 'tertentu' : '"'.$exception->column.'"').' melebihi panjang maksimum yang dapat disimpan.';
        }

        return 'Data gagal disimpan karena terjadi kesalahan database. Periksa kembali nilai pada baris ini.';
    }
}
