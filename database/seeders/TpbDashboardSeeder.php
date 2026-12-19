<?php

namespace Database\Seeders;

use App\Models\TpbDashboard;
use Illuminate\Database\Seeder;

class TpbDashboardSeeder extends Seeder
{
    public function run(): void
    {
        $tpb = [
            ['nomor_tpb' => 'TPB 1', 'nama_tpb' => 'Tanpa Kemiskinan', 'rencana_anggaran' => 28, 'realisasi_anggaran' => 19],
            ['nomor_tpb' => 'TPB 2', 'nama_tpb' => 'Tanpa Kelaparan', 'rencana_anggaran' => 75, 'realisasi_anggaran' => 52],
            ['nomor_tpb' => 'TPB 3', 'nama_tpb' => 'Kehidupan Sehat & Sejahtera', 'rencana_anggaran' => 95, 'realisasi_anggaran' => 63],
            ['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas', 'rencana_anggaran' => 18, 'realisasi_anggaran' => 11],
            ['nomor_tpb' => 'TPB 5', 'nama_tpb' => 'Kesetaraan Gender', 'rencana_anggaran' => 42, 'realisasi_anggaran' => 28],
            ['nomor_tpb' => 'TPB 6', 'nama_tpb' => 'Air Bersih dan Sanitasi Layak', 'rencana_anggaran' => 58, 'realisasi_anggaran' => 39],
            ['nomor_tpb' => 'TPB 7', 'nama_tpb' => 'Energi Bersih dan Terjangkau', 'rencana_anggaran' => 35, 'realisasi_anggaran' => 22],
            ['nomor_tpb' => 'TPB 8', 'nama_tpb' => 'Pekerjaan Layak & Pertumbuhan Ekonomi', 'rencana_anggaran' => null, 'realisasi_anggaran' => null],
            ['nomor_tpb' => 'TPB 9', 'nama_tpb' => 'Industri, Inovasi, dan Infrastruktur', 'rencana_anggaran' => null, 'realisasi_anggaran' => null],
            ['nomor_tpb' => 'TPB 11', 'nama_tpb' => 'Kota dan Permukiman Berkelanjutan', 'rencana_anggaran' => null, 'realisasi_anggaran' => null],
            ['nomor_tpb' => 'TPB 13', 'nama_tpb' => 'Penanganan Perubahan Iklim', 'rencana_anggaran' => null, 'realisasi_anggaran' => null],
            ['nomor_tpb' => 'TPB 14', 'nama_tpb' => 'Ekosistem Lautan', 'rencana_anggaran' => null, 'realisasi_anggaran' => null],
            ['nomor_tpb' => 'TPB 15', 'nama_tpb' => 'Ekosistem Daratan', 'rencana_anggaran' => null, 'realisasi_anggaran' => null],
            ['nomor_tpb' => 'TPB 16', 'nama_tpb' => 'Perdamaian, Keadilan & Kelembagaan yang Tangguh', 'rencana_anggaran' => null, 'realisasi_anggaran' => null],
        ];

        foreach ($tpb as $item) {
            TpbDashboard::query()->updateOrCreate(
                ['nomor_tpb' => $item['nomor_tpb']],
                [
                    'nama_tpb' => $item['nama_tpb'],
                    'rencana_anggaran' => $item['rencana_anggaran'],
                    'realisasi_anggaran' => $item['realisasi_anggaran'],
                ],
            );
        }
    }
}
