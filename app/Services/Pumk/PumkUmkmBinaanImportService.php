<?php

namespace App\Services\Pumk;

use App\Models\PumkMitra;
use App\Models\PumkPinjaman;
use App\Services\Monitoring\MonitoringXlsxReader;
use App\Services\Monitoring\PumkClassificationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class PumkUmkmBinaanImportService
{
    private const HEADERS = [
        'umkm_binaan',
        'alamat',
        'wilayah',
        'pemilik',
        'kontak',
        'sektor',
        'pencairan',
        'tahun',
        'kolektibilitas',
        'sisa_pinjaman_(pokok_&_bunga)',
        'sisa_pinjaman_pokok',
        'sisa_pinjaman_bunga',
        'denda',
        'status',
    ];

    private const COLUMN_HEADERS = [
        'nama_mitra' => 'UMKM Binaan',
        'alamat_ktp_lengkap' => 'Alamat',
        'alamat_ktp_kabupaten_kota' => 'Wilayah',
        'nama_pemilik' => 'Pemilik',
        'no_telepon' => 'Kontak',
        'sektor_usaha' => 'Sektor',
        'tanggal_pencairan' => 'Pencairan',
        'pinjaman_pokok' => 'Pencairan',
        'tahun_pencairan' => 'Tahun',
        'kolektibilitas' => 'Kolektibilitas',
        'total_sisa' => 'Sisa Pinjaman (Pokok & Bunga)',
        'sisa_pokok' => 'Sisa Pinjaman Pokok',
        'sisa_bunga' => 'Sisa Pinjaman Bunga',
        'denda' => 'Denda',
        'status_pinjaman' => 'Status',
        'reopen_note' => 'Status',
    ];

    public function __construct(
        private readonly MonitoringXlsxReader $xlsxReader,
        private readonly PumkImportValueParser $values,
        private readonly PumkMitraInput $input,
        private readonly PumkLoanSnapshotService $snapshots,
        private readonly PumkClassificationService $classifications,
        private readonly PumkLoanSettlementService $settlement,
        private readonly PumkActivityLogger $activity,
    ) {}

    /** @return array{imported:int,valid:int,warning:int,warning_rows:list<array{row:int,identity:string,column:?string,message:string}>,skipped:int,failed:int,rows:list<array{row:int,identity:string,status:string,column:?string,message:string}>} */
    public function import(UploadedFile $file, string $sourceCategory = 'reguler', bool $updateExisting = false): array
    {
        $rows = $this->readRows($file);
        $result = [
            'imported' => 0,
            'valid' => 0,
            'warning' => 0,
            'warning_rows' => [],
            'skipped' => 0,
            'failed' => 0,
            'rows' => [],
        ];

        foreach ($rows as $sourceRow) {
            $data = $this->mapRow($sourceRow['values'], $sourceRow['date_columns'] ?? []);
            $nameKey = mb_strtolower(trim((string) ($data['nama_mitra'] ?? '')));
            $validator = Validator::make($data, [
                'nama_mitra' => ['required', 'string', 'max:255'],
                'alamat_ktp_lengkap' => ['nullable', 'string', 'max:3000'],
                'alamat_ktp_kabupaten_kota' => ['nullable', 'string', 'max:255'],
                'nama_pemilik' => ['nullable', 'string', 'max:255'],
                'no_telepon' => ['nullable', 'string', 'max:64'],
                'sektor_usaha' => ['nullable', 'string', 'max:255'],
                'tanggal_pencairan' => ['nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:2200-12-31'],
                'pinjaman_pokok' => ['nullable', 'numeric', 'min:0'],
                'tahun_pencairan' => ['nullable', 'integer', 'digits:4', 'between:1900,2200'],
                'kolektibilitas' => ['nullable', 'in:lancar,kurang_lancar,diragukan,macet,bermasalah'],
                'total_sisa' => ['nullable', 'numeric'],
                'sisa_pokok' => ['nullable', 'numeric'],
                'sisa_bunga' => ['nullable', 'numeric'],
                'denda' => ['nullable', 'numeric'],
                'status_pinjaman' => ['nullable', 'in:aktif,lunas,reschedule,bermasalah'],
            ], [
                'required' => 'Kolom :attribute wajib diisi.',
                'string' => 'Kolom :attribute harus berupa teks.',
                'max.string' => 'Kolom :attribute maksimal :max karakter.',
                'numeric' => 'Kolom :attribute harus berupa angka.',
                'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
                'digits' => 'Kolom :attribute harus berisi :digits digit.',
                'between' => 'Kolom :attribute harus berada pada rentang :min sampai :max.',
                'min.numeric' => 'Kolom :attribute tidak boleh negatif.',
                'in' => 'Nilai kolom :attribute tidak sesuai pilihan yang diperbolehkan.',
                'pinjaman_pokok.numeric' => 'Kolom Pencairan harus berupa nominal angka atau tanggal valid (YYYY-MM-DD/serial tanggal Excel).',
                'tanggal_pencairan.after' => 'Tanggal pada kolom Pencairan harus setelah tahun 1900.',
                'tanggal_pencairan.before_or_equal' => 'Tanggal pada kolom Pencairan tidak boleh melewati tahun 2200.',
            ], self::COLUMN_HEADERS);
            if ($validator->fails()) {
                $result['failed']++;
                $columns = array_map(
                    fn (string $attribute): string => $this->columnHeader($attribute),
                    array_keys($validator->errors()->messages()),
                );
                $this->addMessage(
                    $result,
                    $sourceRow['row'],
                    $data['nama_mitra'],
                    'Gagal',
                    implode(', ', array_unique($columns)),
                    implode(' ', $validator->errors()->all()),
                );

                continue;
            }

            $rowWarnings = $this->negativeValueWarnings($data);
            $wasUpdated = false;
            try {
                DB::transaction(function () use ($data, $sourceRow, $nameKey, $sourceCategory, $updateExisting, &$rowWarnings, &$wasUpdated): void {
                    $mitras = PumkMitra::query()
                        ->where('kategori_binaan', $sourceCategory)
                        ->whereRaw('LOWER(TRIM(nama_mitra)) = ?', [$nameKey])
                        ->lockForUpdate()
                        ->get();
                    $mitraIds = $mitras->modelKeys();
                    $loans = PumkPinjaman::query()
                        ->whereIn('mitra_id', $mitraIds)
                        ->lockForUpdate()
                        ->get();
                    $year = $this->importYear($data);
                    $yearLoans = $loans
                        ->filter(fn (PumkPinjaman $loan): bool => $this->sameLoanYear(
                            $loan,
                            $year,
                            $data['tanggal_pencairan'] ?? null,
                        ))
                        ->values();
                    $existingLoan = null;

                    if ($updateExisting && $yearLoans->isNotEmpty()) {
                        $sameDateLoans = filled($data['tanggal_pencairan'] ?? null)
                            ? $yearLoans->filter(fn (PumkPinjaman $loan): bool => $loan->tanggal_pencairan?->toDateString() === $data['tanggal_pencairan'])->values()
                            : $yearLoans;
                        $updateCandidates = $sameDateLoans->isNotEmpty() ? $sameDateLoans : $yearLoans;
                        $sameStatusLoans = $updateCandidates
                            ->filter(fn (PumkPinjaman $loan): bool => $this->sameLoanStatus(
                                $loan,
                                (string) $data['status_pinjaman'],
                            ))
                            ->values();

                        if ($sameStatusLoans->count() === 1) {
                            $existingLoan = $sameStatusLoans->first();
                        } elseif ($sameStatusLoans->isEmpty() && $updateCandidates->count() === 1) {
                            $existingLoan = $updateCandidates->first();
                        } else {
                            throw ValidationException::withMessages([
                                'status_pinjaman' => 'Mode Update tidak dapat menentukan riwayat yang tepat karena ada lebih dari satu pinjaman dengan nama dan tahun tersebut. Periksa data riwayat terlebih dahulu.',
                            ]);
                        }
                    } elseif (! $updateExisting) {
                        $duplicatePeriods = $loans
                            ->filter(fn (PumkPinjaman $loan): bool => $this->sameDuplicatePeriod(
                                $loan,
                                $year,
                                $data['tanggal_pencairan'] ?? null,
                            ))
                            ->values();
                        $duplicate = $duplicatePeriods->first(
                            fn (PumkPinjaman $loan): bool => $this->sameLoanStatus(
                                $loan,
                                (string) $data['status_pinjaman'],
                            ),
                        );
                        if ($duplicate !== null) {
                            throw ValidationException::withMessages([
                                'duplicate' => $this->duplicateMessage($data),
                            ]);
                        }
                    }

                    $mitra = $existingLoan !== null
                        ? $mitras->firstWhere('id', $existingLoan->mitra_id)
                        : $mitras->first();
                    $profile = $this->input->mitraPayload($data);
                    if ($mitra === null) {
                        $mitra = PumkMitra::query()->create($profile + [
                            'kategori_binaan' => $sourceCategory,
                            'source_key' => hash('sha256', 'umkm-import|'.auth('admin')->id().'|'.$sourceRow['row'].'|'.Str::uuid()),
                            'created_by' => auth('admin')->id(),
                            'is_active' => true,
                        ]);
                    } else {
                        $mitra->fill($updateExisting
                            ? $profile
                            : array_filter($profile, fn (mixed $value): bool => $value !== null));
                        $mitra->save();
                    }

                    $loanPayload = $this->input->pinjamanPayload($data);
                    if ($existingLoan !== null) {
                        $loan = $mitra->pinjaman()->updateOrCreate(
                            ['id' => $existingLoan->id],
                            $loanPayload,
                        );
                        $wasUpdated = true;
                    } else {
                        $loan = $mitra->pinjaman()->create($loanPayload + [
                            'source_key' => hash('sha256', 'umkm-import-loan|'.$mitra->id.'|'.Str::uuid()),
                            'created_by' => auth('admin')->id(),
                            'status' => PumkPinjaman::STATUS_AKTIF,
                            'is_active' => true,
                        ]);
                    }
                    $this->snapshots->saveImported($loan, $data);
                    $effective = CarbonImmutable::now('Asia/Jakarta');
                    $sourceRef = 'umkm-import:'.Str::uuid();
                    $this->classifications->record($mitra, null, 'sektor', $mitra->sektor_sumber, $effective, 'import', $sourceRef, auth('admin')->id());
                    $this->classifications->record($mitra, null, 'wilayah', $mitra->wilayah_sumber, $effective, 'import', $sourceRef, auth('admin')->id());
                    $this->classifications->record(null, $loan, 'kolektibilitas', $loan->kolektibilitas, $effective, 'import', $sourceRef, auth('admin')->id());
                    if (($data['status_pinjaman'] ?? 'aktif') === 'lunas') {
                        $decision = $this->settlement->preview($loan);
                        $sourceTotal = $this->sourceOutstandingTotal($data);
                        $sourceExceedsTolerance = $sourceTotal !== null
                            && bccomp($sourceTotal, (string) $decision['tolerance'], 2) > 0;
                        if ($loan->status === PumkPinjaman::STATUS_LUNAS) {
                            if (! $decision['known'] || ! $decision['eligible'] || $sourceExceedsTolerance) {
                                $rowWarnings[] = $this->historicalPaidWarning($decision, $data);
                            }
                        } elseif ($decision['known'] && $decision['eligible'] && ! $sourceExceedsTolerance) {
                            $this->settlement->settle(
                                $mitra->id,
                                $loan->id,
                                'Ditandai lunas saat impor UMKM binaan.',
                                (int) auth('admin')->id(),
                            );
                        } else {
                            if ($loan->status !== PumkPinjaman::STATUS_AKTIF || ! $loan->is_active) {
                                throw ValidationException::withMessages([
                                    'status_pinjaman' => 'Status operasional pinjaman tidak memungkinkan perubahan menjadi Lunas melalui impor. Periksa riwayat penutupan pinjaman.',
                                ]);
                            }
                            $warning = $this->historicalPaidWarning($decision, $data);
                            $rowWarnings[] = $warning;
                            $this->settlement->markHistoricalImportAsPaid(
                                $mitra,
                                $loan,
                                $warning['message'],
                                (int) auth('admin')->id(),
                            );
                        }
                    } elseif ($wasUpdated && $loan->status === PumkPinjaman::STATUS_LUNAS) {
                        $this->settlement->reopen(
                            $mitra->id,
                            $loan->id,
                            'Status diperbarui melalui impor Excel UMKM Binaan.',
                            (int) auth('admin')->id(),
                        );
                    }
                    $this->activity->record(
                        $wasUpdated ? 'update_umkm_binaan_import' : 'import_umkm_binaan',
                        'pumk_internal',
                        $wasUpdated ? 'Memperbarui riwayat UMKM binaan dari Excel/CSV.' : 'Mengimpor data UMKM binaan dari Excel/CSV.',
                        $loan,
                        metadata: [
                            'row' => $sourceRow['row'],
                        ],
                    );

                }, 3);

                $result['imported']++;
                if ($rowWarnings === []) {
                    $result['valid']++;
                } else {
                    $result['warning']++;
                    $result['warning_rows'][] = [
                        'row' => $sourceRow['row'],
                        'identity' => $data['nama_mitra'],
                        'column' => implode(', ', array_unique(array_column($rowWarnings, 'column'))),
                        'message' => implode(' ', array_column($rowWarnings, 'message')),
                    ];
                }
            } catch (ValidationException $exception) {
                if (isset($exception->errors()['duplicate'])) {
                    $result['skipped']++;
                    $this->addMessage(
                        $result,
                        $sourceRow['row'],
                        $data['nama_mitra'],
                        'Dilewati',
                        $this->duplicateColumns($data),
                        $exception->errors()['duplicate'][0],
                    );
                } else {
                    $result['failed']++;
                    $this->addMessage(
                        $result,
                        $sourceRow['row'],
                        $data['nama_mitra'],
                        'Gagal',
                        $this->columnFromValidation($exception),
                        implode(' ', $exception->validator->errors()->all()),
                    );
                }
            } catch (Throwable $exception) {
                report($exception);
                $result['failed']++;
                $result['rows'][] = [
                    'row' => $sourceRow['row'],
                    'identity' => $data['nama_mitra'],
                    'status' => 'Gagal',
                    'column' => $this->columnFromException($exception),
                    'message' => $this->exceptionMessage($exception),
                ];
            }
        }

        return $result;
    }

    /** @param array<string, mixed> $data */
    private function importYear(array $data): ?int
    {
        if (filled($data['tanggal_pencairan'] ?? null)) {
            return (int) substr((string) $data['tanggal_pencairan'], 0, 4);
        }

        return is_numeric($data['tahun_pencairan'] ?? null)
            ? (int) $data['tahun_pencairan']
            : null;
    }

    private function sameLoanYear(PumkPinjaman $loan, ?int $year, ?string $date): bool
    {
        $storedDate = $loan->tanggal_pencairan?->toDateString();
        $storedYear = $loan->tahun_pencairan ?? $loan->tanggal_pencairan?->year;

        if ($year !== null) {
            return $storedYear !== null && (int) $storedYear === $year;
        }

        if ($date !== null) {
            return $storedDate === $date;
        }

        return $storedYear === null && $storedDate === null;
    }

    private function sameDuplicatePeriod(PumkPinjaman $loan, ?int $year, ?string $date): bool
    {
        $storedDate = $loan->tanggal_pencairan?->toDateString();
        if ($date !== null && $storedDate !== null) {
            return $storedDate === $date;
        }

        return $this->sameLoanYear($loan, $year, $date);
    }

    private function sameLoanStatus(PumkPinjaman $loan, string $status): bool
    {
        $storedStatus = $loan->status_pinjaman ?: $loan->status;

        return mb_strtolower(trim((string) $storedStatus)) === mb_strtolower(trim($status));
    }

    /** @param array<string, mixed> $data */
    private function duplicateMessage(array $data): string
    {
        $year = $this->importYear($data);
        $date = $data['tanggal_pencairan'] ?? null;
        $period = $year !== null
            ? 'Tahun '.$year.($date !== null ? ' (Pencairan '.$date.')' : '')
            : ($date !== null ? 'Tanggal Pencairan '.$date : 'Tahun belum diisi');
        $status = ucfirst(mb_strtolower((string) ($data['status_pinjaman'] ?? 'aktif')));

        return 'Duplikat: kombinasi Nama Usaha "'.$data['nama_mitra'].'", '.$period.', dan Status "'.$status.'" sudah terdaftar.';
    }

    /** @param array<string, mixed> $data */
    private function duplicateColumns(array $data): string
    {
        return implode(', ', [
            'UMKM Binaan',
            filled($data['tanggal_pencairan'] ?? null) ? 'Pencairan' : 'Tahun',
            'Status',
        ]);
    }

    /**
     * @return list<array{row:int,values:array<string,?string>,date_columns?:list<string>}>
     */
    private function readRows(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'csv'], true) || $file->getSize() > 10 * 1024 * 1024) {
            throw ValidationException::withMessages(['import_file' => 'Unggah file .xlsx atau .csv maksimal 10 MB.']);
        }

        if ($extension === 'xlsx') {
            try {
                $workbook = $this->xlsxReader->read(
                    $file->getRealPath(),
                    ['UMKM Binaan', 'UMKM BINAAN eks_LUNAS', 'Sheet1'],
                    true,
                );
            } catch (RuntimeException $exception) {
                throw ValidationException::withMessages(['import_file' => $exception->getMessage()]);
            }
            $sheet = $workbook['UMKM Binaan']
                ?? $workbook['UMKM BINAAN eks_LUNAS']
                ?? $workbook['Sheet1']
                ?? null;
            if ($sheet === null) {
                throw ValidationException::withMessages(['import_file' => 'Worksheet harus bernama "UMKM Binaan", "UMKM BINAAN eks_LUNAS", atau "Sheet1".']);
            }
            $headers = $sheet['headers'];
            $rows = $sheet['rows'];
        } else {
            [$headers, $rows] = $this->readCsv($file->getRealPath());
        }

        $missingHeaders = array_values(array_diff(self::HEADERS, $headers));
        if ($missingHeaders !== []) {
            throw ValidationException::withMessages([
                'import_file' => 'Header template tidak lengkap. Kolom yang wajib ada: '.implode(', ', $missingHeaders).'.',
            ]);
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['import_file' => 'File tidak berisi baris data untuk diimpor.']);
        }
        if (count($rows) > 5000) {
            throw ValidationException::withMessages(['import_file' => 'Maksimal 5.000 baris data dapat diimpor sekaligus.']);
        }

        return $rows;
    }

    /**
     * @return array{list<string>,list<array{row:int,values:array<string,?string>}>}
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['import_file' => 'File CSV tidak dapat dibaca.']);
        }

        try {
            $rawHeaders = fgetcsv($handle);
            if (! is_array($rawHeaders)) {
                throw ValidationException::withMessages(['import_file' => 'File CSV kosong atau tidak memiliki header.']);
            }
            $headers = array_map(fn ($header): string => $this->normalizeHeader((string) $header), $rawHeaders);
            $namedHeaders = array_values(array_filter($headers, fn (string $header): bool => $header !== ''));
            if (count(array_unique($namedHeaders)) !== count($namedHeaders)) {
                throw ValidationException::withMessages(['import_file' => 'File CSV memiliki header kolom yang duplikat.']);
            }
            $rows = [];
            $rowNumber = 1;
            while (($rawValues = fgetcsv($handle)) !== false) {
                $rowNumber++;
                if ($rowNumber > 5001) {
                    throw ValidationException::withMessages(['import_file' => 'Maksimal 5.000 baris data dapat diimpor sekaligus.']);
                }
                $values = [];
                foreach ($headers as $index => $header) {
                    $values[$header] = isset($rawValues[$index]) ? trim((string) $rawValues[$index]) : null;
                }
                if (collect($values)->contains(fn ($value): bool => trim((string) $value) !== '')) {
                    $rows[] = ['row' => $rowNumber, 'values' => $values];
                }
            }

            return [$headers, $rows];
        } finally {
            fclose($handle);
        }
    }

    /** @param array<string,?string> $values
     * @param  list<string>  $dateColumns
     * @return array<string,mixed>
     */
    private function mapRow(array $values, array $dateColumns = []): array
    {
        $collectibility = $this->enumValue($values['kolektibilitas'] ?? null, [
            'lancar' => 'lancar',
            'kurang lancar' => 'kurang_lancar',
            'diragukan' => 'diragukan',
            'macet' => 'macet',
            'bermasalah' => 'bermasalah',
        ]);
        $status = $this->enumValue($values['status'] ?? null, [
            'aktif' => 'aktif',
            'lunas' => 'lunas',
            'reschedule' => 'reschedule',
            'bermasalah' => 'bermasalah',
        ]);
        $pencairan = $this->pencairan(
            $values['pencairan'] ?? null,
            in_array('pencairan', $dateColumns, true),
        );

        return [
            'nama_mitra' => trim((string) ($values['umkm_binaan'] ?? '')),
            'alamat_ktp_lengkap' => $this->nullableString($values['alamat'] ?? null),
            'alamat_ktp_kabupaten_kota' => $this->nullableString($values['wilayah'] ?? null),
            'alamat_domisili_berbeda_ktp' => '0',
            'alamat_usaha_sama_ktp' => '1',
            'nama_pemilik' => $this->nullableString($values['pemilik'] ?? null),
            'no_telepon' => $this->nullableString($values['kontak'] ?? null),
            'sektor_usaha' => $this->nullableString($values['sektor'] ?? null),
            'tanggal_pencairan' => $pencairan['date'],
            'pinjaman_pokok' => $pencairan['amount'],
            'tahun_pencairan' => $this->nullableString($values['tahun'] ?? null),
            'kolektibilitas' => $collectibility,
            'total_sisa' => $this->amount($values['sisa_pinjaman_(pokok_&_bunga)'] ?? null),
            'sisa_pokok' => $this->amount($values['sisa_pinjaman_pokok'] ?? null),
            'sisa_bunga' => $this->amount($values['sisa_pinjaman_bunga'] ?? null),
            'denda' => $this->amount($values['denda'] ?? null) ?? '0.00',
            'status_pinjaman' => $status ?? 'aktif',
            'financial_snapshot' => '1',
        ];
    }

    private function amount(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^[+-]?\d{1,3}(?:\.\d{3})+$/D', $value) === 1) {
            $value = str_replace('.', '', $value);
        } elseif (preg_match('/^[+-]?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?$/D', $value) !== 1) {
            return $value;
        }

        return $this->values->sourceMoney($value) ?? $value;
    }

    /** @return array{amount:?string,date:?string} */
    private function pencairan(?string $value, bool $dateFormatted): array
    {
        $value = trim((string) $value);
        if ($value === '') {
            return ['amount' => null, 'date' => null];
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1) {
            $date = $this->isoDate($value);

            return $date === null
                ? ['amount' => $value, 'date' => null]
                : ['amount' => null, 'date' => $date];
        }

        if ($dateFormatted && is_numeric($value)) {
            $date = $this->values->excelDate($value, false);
            if ($date !== null && $date->year > 1900 && $date->year <= 2200) {
                return ['amount' => null, 'date' => $date->toDateString()];
            }

            return ['amount' => 'Tanggal Pencairan Excel tidak valid.', 'date' => null];
        }

        return ['amount' => $this->amount($value), 'date' => null];
    }

    private function isoDate(string $value): ?string
    {
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }

        return $date !== false && $date->format('Y-m-d') === $value
            ? $date->toDateString()
            : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{column:string,message:string}>
     */
    private function negativeValueWarnings(array $data): array
    {
        $warnings = [];
        foreach ([
            'denda' => 'Denda',
            'sisa_pokok' => 'Sisa Pinjaman Pokok',
            'sisa_bunga' => 'Sisa Pinjaman Bunga',
        ] as $field => $column) {
            $value = $data[$field] ?? null;
            if (is_numeric($value) && bccomp((string) $value, '0', 2) < 0) {
                $warnings[] = [
                    'column' => $column,
                    'message' => "{$column} bernilai negatif (".$this->formatAmount((string) $value).') sebagai koreksi akuntansi; perlu pemeriksaan audit.',
                ];
            }
        }

        return $warnings;
    }

    /** @param array<string, mixed> $decision
     *  @param array<string, mixed> $data
     * @return array{column:string,message:string}
     */
    private function historicalPaidWarning(array $decision, array $data): array
    {
        $total = $this->sourceOutstandingTotal($data);
        $total ??= $decision['known'] ? (string) $decision['total'] : null;
        if ($total !== null && bccomp($total, (string) $decision['tolerance'], 2) > 0) {
            return [
                'column' => 'Status, Sisa Pinjaman (Pokok & Bunga)',
                'message' => 'Perlu Rekonsiliasi: status Lunas dengan sisa pinjaman '.$this->formatAmount($total).' melebihi toleransi '.$this->formatAmount((string) $decision['tolerance']).'. Data disimpan tanpa mengubah saldo dan tanpa mengarang tanggal pelunasan.',
            ];
        }

        if (! $decision['known']) {
            return [
                'column' => 'Status, Sisa Pinjaman Pokok, Sisa Pinjaman Bunga',
                'message' => 'Perlu Rekonsiliasi: status Lunas dari file historis dipertahankan, tetapi saldo pokok/bunga belum lengkap untuk pemeriksaan toleransi. Data disimpan tanpa mengubah saldo dan tanpa mengarang tanggal pelunasan.',
            ];
        }

        return [
            'column' => 'Status, Sisa Pinjaman (Pokok & Bunga)',
            'message' => 'Perlu Rekonsiliasi: status Lunas dari file historis tidak dapat ditutup melalui aturan pelunasan saat ini. Saldo perhitungan sebesar '.$this->formatAmount((string) $decision['total']).' dipertahankan tanpa perubahan.',
        ];
    }

    /** @param array<string, mixed> $data */
    private function sourceOutstandingTotal(array $data): ?string
    {
        if (is_numeric($data['total_sisa'] ?? null)) {
            return (string) $data['total_sisa'];
        }

        if (is_numeric($data['sisa_pokok'] ?? null) && is_numeric($data['sisa_bunga'] ?? null)) {
            return bcadd((string) $data['sisa_pokok'], (string) $data['sisa_bunga'], 2);
        }

        return null;
    }

    private function formatAmount(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '+-');
        [$integer, $fraction] = array_pad(explode('.', $value, 2), 2, '00');
        $integer = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $integer) ?? $integer;
        $fraction = rtrim(str_pad($fraction, 2, '0'), '0');

        return 'Rp '.($negative ? '-' : '').$integer.($fraction === '' ? '' : ','.$fraction);
    }

    /** @param array<string,string> $mapping */
    private function enumValue(?string $value, array $mapping): ?string
    {
        $normalized = mb_strtolower(trim((string) $value));

        return $mapping[$normalized] ?? ($normalized === '' ? null : $normalized);
    }

    private function nullableString(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeHeader(string $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', trim($value)) ?? '';

        return strtolower(preg_replace('/\s+/u', '_', $value) ?? $value);
    }

    private function columnHeader(string $attribute): string
    {
        $attribute = preg_replace('/\.\d+$/', '', $attribute) ?? $attribute;

        return self::COLUMN_HEADERS[$attribute] ?? $attribute;
    }

    private function columnFromValidation(ValidationException $exception): ?string
    {
        $attributes = array_keys($exception->validator->errors()->messages());
        $columns = array_unique(array_map(fn (string $attribute): string => $this->columnHeader($attribute), $attributes));

        return $columns === [] ? null : implode(', ', $columns);
    }

    private function columnFromException(Throwable $exception): ?string
    {
        $message = mb_strtolower($exception->getMessage());
        foreach (self::COLUMN_HEADERS as $field => $header) {
            if (str_contains($message, $field)) {
                return $header;
            }
        }

        return null;
    }

    private function exceptionMessage(Throwable $exception): string
    {
        $rawMessage = mb_strtolower($exception->getMessage());
        if (str_contains($rawMessage, 'sqlstate[22001]') || str_contains($rawMessage, 'data too long')) {
            $column = $this->columnFromException($exception);

            return 'Data pada kolom '.($column ?? 'tertentu').' melebihi batas panjang database. Periksa panjang data pada baris ini.';
        }

        $message = preg_split('/\s+\(Connection: /', trim($exception->getMessage()), 2)[0] ?? $exception->getMessage();

        return 'Data gagal disimpan. Detail sistem: '.Str::limit($message, 300);
    }

    /** @param array{imported:int,skipped:int,failed:int,rows:list<array{row:int,identity:string,status:string,column:?string,message:string}>} $result */
    private function addMessage(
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
