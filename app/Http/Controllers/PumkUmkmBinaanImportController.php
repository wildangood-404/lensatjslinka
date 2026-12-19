<?php

namespace App\Http\Controllers;

use App\Services\Pumk\PumkUmkmBinaanImportService;
use App\Services\Excel\ImportTemplateFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PumkUmkmBinaanImportController extends Controller
{
    private const HEADERS = [
        'UMKM Binaan',
        'Alamat',
        'Wilayah',
        'Pemilik',
        'Kontak',
        'Sektor',
        'Pencairan',
        'Tahun',
        'Kolektibilitas',
        'Sisa Pinjaman (Pokok & Bunga)',
        'Sisa Pinjaman Pokok',
        'Sisa Pinjaman Bunga',
        'Denda',
        'Status',
    ];

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('UMKM Binaan');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        ImportTemplateFormatter::styleDataSheet($sheet);
        ImportTemplateFormatter::addGuideSheet($spreadsheet, [
            ['Format file', 'Gunakan template .xlsx atau file .csv, maksimal 10 MB dan 5.000 baris. Jangan mengubah, menghapus, atau memindahkan header baris pertama.'],
            ['Angka nominal', 'Isi angka murni tanpa pemisah ribuan, koma desimal, atau simbol Rp. Contoh: 10000000.'],
            ['Pencairan', 'Isi nominal pencairan sebagai angka, atau tanggal dengan format YYYY-MM-DD. Serial tanggal Excel juga diterima jika sel diformat sebagai tanggal; untuk tanggal, nominal pencairan dibiarkan kosong.'],
            ['Tahun', 'Isi tahun dengan 4 digit, antara 1900 dan 2200. Contoh: 2025.'],
            ['Kolektibilitas', 'Lancar, Kurang Lancar, Diragukan, Macet, atau Bermasalah.'],
            ['Status', 'Aktif, Lunas, Reschedule, atau Bermasalah.'],
            ['Contoh pengisian', 'Contoh UMKM | Jl. Mawar No. 1 | Kota Madiun | Budi Santoso | 08123456789 | Perdagangan | 10000000 | 2025 | Lancar | 7500000 | 5000000 | 2500000 | 0 | Aktif'],
            ['Tips', 'Kolom UMKM Binaan wajib diisi. Riwayat dengan nama, tahun, dan status yang sama akan dilewati. Centang opsi Update untuk memperbarui riwayat yang cocok berdasarkan nama dan tahun.'],
        ]);

        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'template-umkm-binaan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function import(Request $request, PumkUmkmBinaanImportService $importer): RedirectResponse
    {
        $sourceCategory = $request->routeIs('pumk-admin.umkm-binaan-bri.*') ? 'bri' : 'reguler';
        $data = $request->validate([
            'import_file' => ['required', 'file', 'max:10240'],
            'update_existing' => ['nullable', 'boolean'],
        ]);
        $result = $importer->import(
            $data['import_file'],
            $sourceCategory,
            $sourceCategory === 'reguler' && (bool) ($data['update_existing'] ?? false),
        );

        return redirect()->route($sourceCategory === 'bri' ? 'pumk-admin.umkm-binaan-bri.create' : 'pumk-admin.mitra.create')
            ->with('import_result', $result);
    }

}
