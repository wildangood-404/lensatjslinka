<?php

namespace App\Services\AdminTjsl;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramKerjaRka;
use App\Models\TpbDashboard;
use App\Services\Excel\ImportTemplateFormatter;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

final class HistoricalProgramExcelImport
{
    public const TEMPLATE_HEADERS = [
        'Nama Program',
        'Program Kerja',
        'Tanggal Pelaksanaan',
        'Penerima',
        'Wilayah',
        'Bantuan Uang',
        'Jumlah Uang (Rp)',
        'Barang',
        'Nama Barang',
        'Jasa',
        'Nama Jasa',
        'Realisasi (Dana TJSL) (Rp)',
        'Realisasi (Dana Valuasi) (Rp)',
        'Status Program',
    ];

    private const MAX_FILE_SIZE_KB = 10240;

    private const MAX_ROWS = 1000;

    private const COLUMN_LABELS = [
        'nama_program' => 'Nama Program',
        'program_kerja' => 'Program Kerja',
        'tanggal_program' => 'Tanggal Pelaksanaan',
        'penerima' => 'Penerima',
        'wilayah' => 'Wilayah',
        'bantuan_uang' => 'Bantuan Uang',
        'jumlah_uang_rp' => 'Jumlah Uang (Rp)',
        'barang' => 'Barang',
        'nama_barang' => 'Nama Barang',
        'jasa' => 'Jasa',
        'nama_jasa' => 'Nama Jasa',
        'nilai_uang_real' => 'Realisasi (Dana TJSL) (Rp)',
        'nilai_valuasi' => 'Realisasi (Dana Valuasi) (Rp)',
        'nilai_barang_bekas' => 'Nilai Barang Bekas (Rp)',
        'status' => 'Status Program',
    ];

    public function template(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input Program Lampau');
        $sheet->fromArray(self::TEMPLATE_HEADERS, null, 'A1');
        ImportTemplateFormatter::styleDataSheet($sheet);
        $sheet->getDataValidation('B2:B1001')
            ->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(false)
            ->setShowInputMessage(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle('Program Kerja tidak valid')
            ->setError('Pilih Program Kerja dari daftar referensi.')
            ->setPromptTitle('Program Kerja')
            ->setPrompt('Pilih Program Kerja & RKA yang sesuai.')
            ->setFormula1('=ProgramKerjaOptions');
        foreach (['F2:F1001', 'H2:H1001', 'J2:J1001'] as $range) {
            $sheet->getDataValidation($range)
                ->setType(DataValidation::TYPE_LIST)
                ->setErrorStyle(DataValidation::STYLE_STOP)
                ->setAllowBlank(false)
                ->setShowErrorMessage(true)
                ->setErrorTitle('Pilihan tidak valid')
                ->setError('Pilih Ya atau Tidak dari daftar.')
                ->setFormula1('"Ya,Tidak"');
        }
        $sheet->getDataValidation('N2:N1001')
            ->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(false)
            ->setShowErrorMessage(true)
            ->setErrorTitle('Status Program tidak valid')
            ->setError('Pilih status akhir program dari daftar.')
            ->setFormula1('"Selesai / Dilaksanakan,Berhenti"');
        $sheet->getStyle('C2:C1001')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('G2:G1001')->getNumberFormat()->setFormatCode('0.##');
        $sheet->getStyle('L2:M1001')->getNumberFormat()->setFormatCode('0.##');
        ImportTemplateFormatter::addGuideSheet($spreadsheet, [
            ['Format file', 'Gunakan .xlsx atau .xls, maksimal 10 MB dan 1.000 baris. Jangan mengubah urutan atau nama header pada baris pertama.'],
            ['Program Kerja', 'Pilih program dari dropdown atau salin format [Nama Program Kerja] [TPB n] dari sheet Daftar Program Kerja. Pilar, TPB, CID / NON CID / PUMK, dan prioritas diambil otomatis dari data Program Kerja & RKA.'],
            ['Urutan 14 kolom', '1. Nama Program; 2. Program Kerja; 3. Tanggal Pelaksanaan; 4. Penerima; 5. Wilayah; 6. Bantuan Uang; 7. Jumlah Uang (Rp); 8. Barang; 9. Nama Barang; 10. Jasa; 11. Nama Jasa; 12. Realisasi (Dana TJSL) (Rp); 13. Realisasi (Dana Valuasi) (Rp); 14. Status Program.'],
            ['Kolom wajib', 'Nama Program, Program Kerja, Tanggal Pelaksanaan, Penerima, Wilayah, Bantuan Uang, Barang, Jasa, dan Status Program. Bantuan Uang, Barang, dan Jasa wajib dipilih Ya atau Tidak.'],
            ['Kolom opsional dan bersyarat', 'Jumlah Uang (Rp) wajib diisi jika Bantuan Uang = Ya; kosongkan atau isi 0 jika Tidak. Nama Barang wajib diisi jika Barang = Ya; Nama Jasa wajib diisi jika Jasa = Ya.'],
            ['Wilayah', 'Isi nama wilayah secara konsisten, contoh: Kota Madiun, Kab. Madiun, Banyuwangi.'],
            ['Tanggal dan nominal', 'Tanggal Pelaksanaan menggunakan YYYY-MM-DD, contoh 2025-03-15. Jumlah Uang dan kedua kolom Realisasi harus berupa angka murni tanpa simbol Rp atau pemisah ribuan; kolom Realisasi yang kosong dihitung 0. Jumlah Uang adalah nominal bantuan tunai, sedangkan Realisasi (Dana TJSL) adalah total dana TJSL yang direalisasikan dan dihitung di grafik serta report.'],
            ['Nama Barang dan Nama Jasa', 'Jika beberapa item, pisahkan dengan koma. Contoh barang: Laptop, Printer, Meja Kerja. Contoh jasa: Pelatihan Digital Marketing, Pendampingan Sertifikasi.'],
            ['Status Program', 'Pilih Selesai / Dilaksanakan atau Berhenti.'],
            ['Contoh pengisian', 'Program Sehat Historis | Program Kerja Kesehatan [TPB 3] | 2025-03-15 | Sekolah Penerima | Kota Madiun | Ya | 1000000 | Ya | Laptop, Printer | Ya | Pelatihan Digital Marketing | 1000000 | 520000 | Selesai / Dilaksanakan'],
        ]);
        $programKerjaSheet = $spreadsheet->createSheet();
        $programKerjaSheet->setTitle('Daftar Program Kerja');
        $programKerjaSheet->fromArray([
            'Program Kerja',
            'Tahun',
            'Pilar',
            'TPB',
            'CID / NON CID / PUMK',
            'Prioritas Bidang',
        ], null, 'A1');
        $programKerjaRows = ProgramKerjaRka::query()
            ->orderBy('tahun')
            ->orderBy('no_tpb')
            ->orderBy('nama_program_kerja')
            ->get();
        foreach ($programKerjaRows as $index => $programKerja) {
            $programKerjaSheet->fromArray([
                $this->programKerjaOption($programKerja),
                $programKerja->tahun,
                $programKerja->pilar,
                'TPB '.$programKerja->no_tpb.' — '.$programKerja->nama_tpb,
                $programKerja->jenis_program,
                $programKerja->prioritas_bidang,
            ], null, 'A'.($index + 2));
        }
        $programKerjaSheet->freezePane('A2');
        ImportTemplateFormatter::styleDataSheet($programKerjaSheet);
        $spreadsheet->addNamedRange(new NamedRange(
            'ProgramKerjaOptions',
            $programKerjaSheet,
            '$A$2:$A$'.max(2, $programKerjaRows->count() + 1),
        ));

        return $spreadsheet;
    }

    /**
     * @return array{imported:int,skipped:int,failed:int,rows:list<array{row:int,program:string,status:string,column:?string,message:string}>}
     */
    public function import(UploadedFile $file, int $userId): array
    {
        $sourceRows = $this->readRows($file);
        $pillars = [];
        foreach (Pillar::query()->get() as $pillar) {
            $pillars[mb_strtolower(trim((string) $pillar->name))] = $pillar;
            $pillars[mb_strtolower(trim((string) $pillar->slug))] = $pillar;
        }
        $tpbCodes = [];
        foreach (TpbDashboard::query()->get() as $tpb) {
            $number = $this->normalizeTpbNumber((string) $tpb->nomor_tpb);
            if ($number !== null) {
                $isCanonicalCode = preg_match('/^TPB\s+[1-9]\d*$/i', trim((string) $tpb->nomor_tpb)) === 1;
                if (! isset($tpbCodes[$number]) || $isCanonicalCode) {
                    $tpbCodes[$number] = $tpb;
                }
            }

        }
        $programKerjaRows = ProgramKerjaRka::query()
            ->orderBy('tahun')
            ->orderBy('no_tpb')
            ->orderBy('nama_program_kerja')
            ->get();
        $result = ['imported' => 0, 'skipped' => 0, 'failed' => 0, 'rows' => []];

        foreach ($sourceRows as $sourceRow) {
            $data = $this->mapRow($sourceRow['values']);

            $validation = Validator::make($data, [
                'nama_program' => ['required', 'string', 'max:255'],
                'program_kerja' => ['required', 'string', 'max:600'],
                'tanggal_program' => ['required', 'date_format:Y-m-d'],
                'penerima' => ['required', 'string', 'max:255'],
                'wilayah' => ['required', 'string', 'max:255'],
                'bantuan_uang' => ['required', 'in:ya,tidak'],
                'jumlah_uang' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
                'barang' => ['required', 'in:ya,tidak'],
                'nama_barang' => ['nullable', 'string', 'max:10000'],
                'jasa' => ['required', 'in:ya,tidak'],
                'nama_jasa' => ['nullable', 'string', 'max:10000'],
                'nilai_uang_real' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
                'nilai_valuasi' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
                'nilai_barang_bekas' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999.99'],
                'status' => ['required', 'in:selesai,berhenti'],
            ], [
                'required' => 'Kolom :attribute wajib diisi.',
                'string' => 'Kolom :attribute harus berupa teks.',
                'max.string' => 'Kolom :attribute maksimal :max karakter.',
                'date_format' => 'Kolom :attribute harus menggunakan format YYYY-MM-DD.',
                'in' => 'Kolom :attribute memiliki nilai yang tidak valid.',
                'bantuan_uang.in' => 'Bantuan Uang harus dipilih Ya atau Tidak.',
                'barang.in' => 'Barang harus dipilih Ya atau Tidak.',
                'jasa.in' => 'Jasa harus dipilih Ya atau Tidak.',
                'status.in' => 'Status Program harus Selesai / Dilaksanakan atau Berhenti.',
                'array' => 'Kolom :attribute memiliki format yang tidak valid.',
                'numeric' => 'Kolom :attribute harus berupa angka.',
                'min.numeric' => 'Kolom :attribute tidak boleh kurang dari :min.',
                'max.numeric' => 'Kolom :attribute tidak boleh lebih dari :max.',
            ], self::COLUMN_LABELS);

            if ($validation->fails()) {
                $columns = array_map(
                    fn (string $attribute): string => $this->columnLabel($attribute),
                    array_keys($validation->errors()->messages()),
                );
                $this->addRowMessage(
                    $result,
                    $sourceRow['row'],
                    $data['nama_program'],
                    'Gagal',
                    implode(', ', array_unique($columns)),
                    implode(' ', $validation->errors()->all()),
                );
                $result['failed']++;

                continue;
            }

            $programKerjaMatch = $this->matchProgramKerja(
                $data['program_kerja'],
                $data['tanggal_program'],
                $programKerjaRows,
            );
            $programKerja = $programKerjaMatch['program_kerja'];
            if ($programKerja === null) {
                $this->addRowMessage(
                    $result,
                    $sourceRow['row'],
                    $data['nama_program'],
                    'Gagal',
                    'Program Kerja',
                    $programKerjaMatch['message'],
                );
                $result['failed']++;

                continue;
            }

            $pillar = $pillars[mb_strtolower(trim((string) $programKerja->pilar))] ?? null;
            if ($pillar === null) {
                $this->addRowMessage(
                    $result,
                    $sourceRow['row'],
                    $data['nama_program'],
                    'Gagal',
                    'Program Kerja',
                    'Pilar "'.$programKerja->pilar.'" pada Program Kerja & RKA tidak ditemukan di master Pilar.',
                );
                $result['failed']++;

                continue;
            }

            $tpb = $tpbCodes[(int) $programKerja->no_tpb] ?? null;
            $data['jenis_cid'] = $programKerja->jenis_program;
            $data['is_program_prioritas'] = filled($programKerja->prioritas_bidang);
            $goodsNames = $this->splitAssistanceNames($data['nama_barang']);
            $serviceNames = $this->splitAssistanceNames($data['nama_jasa']);
            $usedGoodsValue = $data['nilai_barang_bekas'];
            if ($usedGoodsValue !== null && (float) $usedGoodsValue > 0 && $data['barang'] !== 'ya') {
                $this->addRowMessage($result, $sourceRow['row'], $data['nama_program'], 'Gagal', 'Realisasi (Dana Valuasi) (Rp)', 'Nilai Barang Bekas hanya dapat diisi jika Barang = Ya.');
                $result['failed']++;

                continue;
            }
            if ($data['bantuan_uang'] === 'ya' && $data['jumlah_uang'] === null) {
                $this->addRowMessage($result, $sourceRow['row'], $data['nama_program'], 'Gagal', 'Jumlah Uang (Rp)', 'Jumlah Uang (Rp) wajib diisi jika Bantuan Uang = Ya.');
                $result['failed']++;

                continue;
            }
            if ($data['bantuan_uang'] === 'tidak' && $data['jumlah_uang'] !== null && (float) $data['jumlah_uang'] > 0) {
                $this->addRowMessage($result, $sourceRow['row'], $data['nama_program'], 'Gagal', 'Jumlah Uang (Rp)', 'Kosongkan Jumlah Uang (Rp) atau isi 0 jika Bantuan Uang = Tidak.');
                $result['failed']++;

                continue;
            }
            if ($data['barang'] === 'ya' && $goodsNames === []) {
                $this->addRowMessage($result, $sourceRow['row'], $data['nama_program'], 'Gagal', 'Nama Barang', 'Nama Barang wajib diisi jika Barang = Ya. Pisahkan beberapa barang dengan koma.');
                $result['failed']++;

                continue;
            }
            if ($data['barang'] === 'tidak' && $goodsNames !== []) {
                $this->addRowMessage($result, $sourceRow['row'], $data['nama_program'], 'Gagal', 'Nama Barang', 'Nama Barang hanya boleh diisi jika Barang = Ya.');
                $result['failed']++;

                continue;
            }
            if ($data['jasa'] === 'ya' && $serviceNames === []) {
                $this->addRowMessage($result, $sourceRow['row'], $data['nama_program'], 'Gagal', 'Nama Jasa', 'Nama Jasa wajib diisi jika Jasa = Ya. Pisahkan beberapa jasa dengan koma.');
                $result['failed']++;

                continue;
            }
            if ($data['jasa'] === 'tidak' && $serviceNames !== []) {
                $this->addRowMessage($result, $sourceRow['row'], $data['nama_program'], 'Gagal', 'Nama Jasa', 'Nama Jasa hanya boleh diisi jika Jasa = Ya.');
                $result['failed']++;

                continue;
            }

            $types = [];
            if ($data['bantuan_uang'] === 'ya') {
                $types[] = 'uang_tunai';
            }
            if ($data['barang'] === 'ya') {
                $types[] = 'barang';
            }
            if ($data['jasa'] === 'ya') {
                $types[] = 'jasa';
            }
            $assistanceDetails = $this->mapAssistanceDetails($goodsNames, $serviceNames);
            $details = implode("\n", array_filter([
                $goodsNames !== [] ? 'Barang: '.implode(', ', $goodsNames) : null,
                $serviceNames !== [] ? 'Jasa: '.implode(', ', $serviceNames) : null,
            ]));
            $historicalDescription = 'Data historis yang diimpor melalui Input Program Lampau.';

            try {
                $created = DB::transaction(function () use ($data, $pillar, $programKerja, $tpb, $userId, $types, $assistanceDetails, $details, $historicalDescription): bool {
                    $cashValue = $data['nilai_uang_real'] ?? '0.00';
                    $valuation = $data['nilai_valuasi'] ?? '0.00';
                    $usedGoodsValue = $data['nilai_barang_bekas'] ?? '0.00';
                    $totalRealization = bcadd(bcadd($cashValue, $valuation, 2), $usedGoodsValue, 2);
                    $duplicate = Program::query()
                        ->whereRaw('LOWER(nama_program) = ?', [mb_strtolower(trim($data['nama_program']))])
                        ->whereDate('tanggal_program', $data['tanggal_program'])
                        ->whereRaw(
                            'CAST(COALESCE(nilai_program_realisasi, realisasi_anggaran, 0) AS DECIMAL(18, 2)) = CAST(? AS DECIMAL(18, 2))',
                            [$totalRealization],
                        )
                        ->exists();
                    if ($duplicate) {
                        return false;
                    }

                    $slugBase = Str::slug($data['nama_program'].'-'.$data['tanggal_program'])
                        ?: 'program-tjsl-'.$data['tanggal_program'];
                    $slug = $slugBase;
                    while (Program::query()->where('slug', $slug)->exists()) {
                        $slug = $slugBase.'-'.Str::lower(Str::random(8));
                    }
                    $program = Program::query()->create([
                        'slug' => $slug,
                        'pillar_id' => $pillar->id,
                        'program_kerja_id' => $programKerja->id,
                        'jenis_cid' => $data['jenis_cid'],
                        'kesesuaian_rka' => $programKerja->jenis_program,
                        'kategori_program' => $programKerja->pilar,
                        'pilar_verifikasi' => $programKerja->pilar,
                        'nama_program' => trim($data['nama_program']),
                        'deskripsi_program' => $historicalDescription,
                        'tanggal_program' => $data['tanggal_program'],
                        'sasaran_program' => trim($data['penerima']),
                        'lokasi_program' => trim($data['wilayah']),
                        'mitra_program' => 'Tidak dicatat pada data historis',
                        'tujuan_program' => $historicalDescription,
                        'no_tpb' => 'TPB '.$programKerja->no_tpb.' — '.$programKerja->nama_tpb,
                        'tpb_dashboard_id' => $tpb?->id,
                        'jenis_program_tpb' => $programKerja->prioritas_bidang,
                        'jenis_bantuan' => $types,
                        'jenis_bantuan_verifikasi' => array_map(
                            fn (string $type): string => $type === 'uang_tunai' ? 'uang' : $type,
                            $types,
                        ),
                        'nominal_uang_tunai' => in_array('uang_tunai', $types, true) ? $data['jumlah_uang'] : null,
                        'realisasi_bantuan_uang_tunai' => $cashValue,
                        'nilai_valuasi_program' => $valuation,
                        'nilai_uang_barang_bekas' => $data['nilai_barang_bekas'],
                        'realisasi_anggaran' => $totalRealization,
                        'nilai_program_realisasi' => $totalRealization,
                        'nama_program_laporan' => trim($data['nama_program']),
                        'detail_jasa' => $details !== '' ? $details : null,
                        'kebutuhan_program' => $details !== '' ? $details : $historicalDescription,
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
                    $this->addRowMessage(
                        $result,
                        $sourceRow['row'],
                        $data['nama_program'],
                        'Dilewati',
                        'Nama Program, Tanggal Pelaksanaan, Nominal Total',
                        'Duplikat: kombinasi Nama Program, Tanggal Pelaksanaan, dan Nominal Total sudah ada di database.',
                    );
                }
            } catch (Throwable $exception) {
                report($exception);
                $result['failed']++;
                $this->addRowMessage(
                    $result,
                    $sourceRow['row'],
                    $data['nama_program'],
                    'Gagal',
                    $this->columnFromException($exception),
                    'Gagal menyimpan baris ke database. Detail sistem: '.$this->exceptionMessage($exception),
                );
            }
        }

        return $result;
    }

    private function programKerjaOption(ProgramKerjaRka $programKerja): string
    {
        return trim($programKerja->nama_program_kerja).' [TPB '.$programKerja->no_tpb.']';
    }

    /**
     * @param iterable<ProgramKerjaRka> $programKerjaRows
     * @return array{program_kerja:?ProgramKerjaRka,message:string}
     */
    private function matchProgramKerja(string $value, ?string $date, iterable $programKerjaRows): array
    {
        $input = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
        if ($input === '') {
            return ['program_kerja' => null, 'message' => 'Kolom Program Kerja wajib dipilih.'];
        }

        $name = $input;
        $tpbNumber = null;
        if (preg_match('/^(.*?)\s*\[\s*TPB\s*(\d+)\s*\]\s*$/iu', $input, $matches) === 1) {
            $name = trim($matches[1]);
            $tpbNumber = (int) $matches[2];
        } elseif (preg_match('/^TPB\s*(\d+)\s*[—-]\s*(.+)$/iu', $input, $matches) === 1) {
            $tpbNumber = (int) $matches[1];
            $name = trim($matches[2]);
        }

        $normalizedName = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name) ?? $name));
        $matches = [];
        foreach ($programKerjaRows as $programKerja) {
            $candidateName = mb_strtolower(trim(preg_replace(
                '/\s+/u',
                ' ',
                (string) $programKerja->nama_program_kerja,
            ) ?? (string) $programKerja->nama_program_kerja));
            if ($candidateName !== $normalizedName) {
                continue;
            }
            if ($tpbNumber !== null && (int) $programKerja->no_tpb !== $tpbNumber) {
                continue;
            }

            $matches[] = $programKerja;
        }

        if ($matches === []) {
            return [
                'program_kerja' => null,
                'message' => 'Program Kerja "'.$input.'" tidak ditemukan di Program Kerja & RKA. Pilih nilai dari sheet Daftar Program Kerja.',
            ];
        }

        if (count($matches) > 1 && $date !== null) {
            $yearMatches = array_values(array_filter(
                $matches,
                fn (ProgramKerjaRka $programKerja): bool => (int) $programKerja->tahun === (int) substr($date, 0, 4),
            ));
            if ($yearMatches !== []) {
                $matches = $yearMatches;
            }
        }

        if (count($matches) !== 1) {
            return [
                'program_kerja' => null,
                'message' => 'Program Kerja "'.$input.'" cocok dengan lebih dari satu data. Gunakan format [Nama Program Kerja] [TPB n] dan pastikan tahun program sesuai.',
            ];
        }

        return ['program_kerja' => $matches[0], 'message' => ''];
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
        if ($highestRow < 1 || $highestColumn < 1 || $highestColumn > count(self::TEMPLATE_HEADERS) + 5) {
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
        $requiredHeaders = array_map(
            fn (string $header): string => $this->normalizeHeader($header),
            [
                'Nama Program',
                'Program Kerja',
                'Tanggal Pelaksanaan',
                'Penerima',
                'Wilayah',
                'Bantuan Uang',
                'Barang',
                'Jasa',
                'Status Program',
            ],
        );
        if (array_diff($requiredHeaders, $headers) !== []) {
            throw ValidationException::withMessages([
                'import_file' => 'Header wajib belum lengkap. Gunakan template Input Program Lampau yang terbaru dan pastikan kolom Program Kerja tersedia.',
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
            'program_kerja' => trim((string) ($values['program_kerja'] ?? '')),
            'tanggal_program' => $this->normalizeDate($values['tanggal_pelaksanaan'] ?? null),
            'penerima' => trim((string) ($values['penerima'] ?? '')),
            'wilayah' => trim((string) ($values['wilayah'] ?? '')),
            'bantuan_uang' => $this->normalizeYesNo($values['bantuan_uang'] ?? null),
            'jumlah_uang' => $this->normalizeAmount($values['jumlah_uang_rp'] ?? null),
            'barang' => $this->normalizeYesNo($values['barang'] ?? null),
            'nama_barang' => $this->nullableString($values['nama_barang'] ?? null),
            'jasa' => $this->normalizeYesNo($values['jasa'] ?? null),
            'nama_jasa' => $this->nullableString($values['nama_jasa'] ?? null),
            'nilai_uang_real' => $this->normalizeAmount(
                $values['realisasi_dana_tjsl_rp']
                    ?? $values['realisasi_dana_tjsl']
                    ?? $values['nilai_uang_real_rp']
                    ?? $values['uang_real']
                    ?? null,
            ),
            'nilai_valuasi' => $this->normalizeAmount(
                $values['realisasi_dana_valuasi_rp']
                    ?? $values['realisasi_valuasi_rp']
                    ?? $values['realisasi_valuasi']
                    ?? $values['nilai_valuasi_rp']
                    ?? $values['nilai_valuasi']
                    ?? null,
            ),
            'nilai_barang_bekas' => $this->normalizeAmount(
                $values['nilai_barang_bekas_rp'] ?? $values['nilai_barang_bekas'] ?? null,
            ),
            'status' => $this->normalizeFinalStatus($values['status_program'] ?? null),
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

    private function normalizeYesNo(mixed $value): ?string
    {
        $normalized = mb_strtolower(trim((string) $value));

        return $normalized === '' ? null : $normalized;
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

    /** @return list<string> */
    private function splitAssistanceNames(?string $names): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', (string) $names)),
            static fn (string $name): bool => $name !== '',
        ));
    }

    /**
     * @param list<string> $goodsNames
     * @param list<string> $serviceNames
     * @return list<array{type:string,name:string}>
     */
    private function mapAssistanceDetails(array $goodsNames, array $serviceNames): array
    {
        $details = [];
        foreach (['barang' => $goodsNames, 'jasa' => $serviceNames] as $type => $names) {
            foreach ($names as $name) {
                $details[] = ['type' => $type, 'name' => Str::limit($name, 255, '')];
            }
        }

        return $details;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeTpbNumber(string $value): ?int
    {
        if (preg_match('/^(?:TPB[\s-]*)?0*(\d+)$/i', trim($value), $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    private function columnLabel(string $attribute): string
    {
        $attribute = preg_replace('/\.\d+$/', '', $attribute) ?? $attribute;

        return self::COLUMN_LABELS[$attribute] ?? $attribute;
    }

    private function columnFromException(Throwable $exception): ?string
    {
        $message = mb_strtolower($exception->getMessage());
        foreach (self::COLUMN_LABELS as $field => $label) {
            if (str_contains($message, $field)) {
                return $label;
            }
        }

        return null;
    }

    private function exceptionMessage(Throwable $exception): string
    {
        $message = trim($exception->getMessage());
        $message = preg_split('/\s+\(Connection: /', $message, 2)[0] ?? $message;
        $message = preg_replace('/\s+/', ' ', $message) ?? $message;

        return Str::limit($message !== '' ? $message : 'Detail error tidak tersedia.', 350);
    }

    private function normalizeHeader(string $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', trim($value)) ?? '';
        $normalized = trim(preg_replace('/[^a-z0-9]+/i', '_', mb_strtolower($value)) ?? '', '_');

        return $normalized === 'jenis_program_cid_non_cid' ? 'jenis_cid' : $normalized;
    }

    /** @param array{imported:int,skipped:int,failed:int,rows:list<array{row:int,program:string,status:string,column:?string,message:string}>} $result */
    private function addRowMessage(
        array &$result,
        int $row,
        string $program,
        string $status,
        ?string $column,
        string $message,
    ): void
    {
        $result['rows'][] = [
            'row' => $row,
            'identity' => $program,
            'status' => $status,
            'column' => $column,
            'message' => $message,
        ];
    }
}
