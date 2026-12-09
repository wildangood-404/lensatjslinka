<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\TpbDashboard;
use App\Models\TpbRkaBudget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProgramReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_filters_and_summarizes_recorded_actual_assistance(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $program = $this->program($admin, $pillar, [
            'tanggal_program' => '2026-12-10',
            'jenis_bantuan' => ['uang_tunai', 'barang', 'jasa'],
            'realisasi_bantuan_uang_tunai' => 1250.75,
        ]);
        $program->actualAssistanceItems()->createMany([
            ['tipe' => 'barang', 'nama_item' => 'Paket alat sekolah', 'jumlah' => '10 paket', 'nominal' => 750.50],
            ['tipe' => 'jasa', 'nama_item' => 'Pelatihan literasi', 'jumlah' => '2 hari', 'nominal' => 500],
        ]);
        $this->program($admin, $pillar, [
            'nama_program' => 'Program Legacy',
            'tanggal_program' => '2026-12-11',
            'nominal_uang_tunai' => 3000,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'bulan' => 12,
                'pillar_id' => $pillar->id,
                'status' => 'pelaksanaan',
            ]))
            ->assertOk()
            ->assertSee('Report Program TJSL')
            ->assertSee('Paket alat sekolah')
            ->assertSee('Pelatihan literasi')
            ->assertSee('Program Legacy')
            ->assertSee('Uang Real')
            ->assertSee('Nilai Valuasi')
            ->assertSee('Rp 1.251')
            ->assertSee('Total Anggaran Rencana')
            ->assertSee('Cetak')
            ->assertDontSee('>Atur Pagu RKA TPB</a>')
            ->assertSee('@page{size:A4 portrait;margin:10mm}', false)
            ->assertSee('program-report-table-section', false);
    }

    public function test_legacy_cash_assistance_label_is_normalized_and_actual_decimal_is_saved(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $program = $this->program($admin, $pillar, ['status' => 'pelaksanaan']);
        DB::table('programs')->where('id', $program->id)->update([
            'jenis_bantuan' => json_encode(['Uang', 'barang']),
            'jenis_bantuan_verifikasi' => json_encode(['Uang']),
        ]);
        $program->refresh();
        $this->assertSame(['uang_tunai', 'barang'], $program->jenis_bantuan);
        $this->assertSame(['uang'], $program->jenis_bantuan_verifikasi);

        foreach ([
            ['document_type' => 'laporan_akhir', 'kategori_tahap' => 'laporan_akhir'],
            ['document_type' => 'pist', 'kategori_tahap' => 'laporan_akhir'],
            ['document_type' => 'dokumentasi_kegiatan', 'kategori_tahap' => 'dokumentasi'],
        ] as $document) {
            $program->documents()->create([
                ...$document,
                'nama_dokumen' => 'Dokumen',
                'nama_file_asli' => 'dokumen.pdf',
                'file_path' => 'programs/'.$program->id.'/dokumen.pdf',
                'uploaded_at' => now(),
            ]);
        }

        $this->actingAs($admin, 'admin')
            ->post(route('admin.programs.laporan-akhir.store', $program), [
                'nama_program_laporan' => $program->nama_program,
                'nilai_program_realisasi' => '2500',
                'realisasi_bantuan_uang_tunai' => '1234.56',
                'nilai_uang_barang_bekas' => '200.19',
                'realized_assistance_items' => [
                    'barang' => [
                        ['nama_item' => 'Buku', 'jumlah' => '5', 'nominal' => '300.25'],
                    ],
                    'jasa' => [],
                ],
                'no_dokumen_laporan' => 'LAP-001',
                'nama_dokumen_laporan' => 'Laporan akhir',
            ])
            ->assertRedirect();

        $program->refresh();
        $this->assertSame('1234.56', $program->realisasi_bantuan_uang_tunai);
        $this->assertSame('200.19', $program->nilai_uang_barang_bekas);
        $this->assertSame('300.25', $program->actualAssistanceItems()->firstOrFail()->nominal);
        $this->assertSame('1735.00', $program->nilai_program_realisasi);
        $this->assertSame('1735.00', $program->realisasi_anggaran);
    }

    public function test_tpb_and_priority_filters_report_rka_remaining_and_priority_completion(): void
    {
        $admin = $this->admin();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $tpb = TpbDashboard::create(['nomor_tpb' => 'TPB 4', 'nama_tpb' => 'Pendidikan Berkualitas']);
        $completed = $this->program($admin, $pillar, [
            'nama_program' => 'Program Prioritas Selesai',
            'status' => 'selesai',
            'is_program_prioritas' => true,
        ]);
        $ongoing = $this->program($admin, $pillar, [
            'nama_program' => 'Program Prioritas Berjalan',
            'status' => 'pelaksanaan',
            'is_program_prioritas' => true,
        ]);
        foreach ([[$completed, 3000, 2000], [$ongoing, 1000, 500]] as [$program, $planned, $realized]) {
            $program->tpbAllocations()->create([
                'tpb_dashboard_id' => $tpb->id,
                'tahun' => 2026,
                'rencana_anggaran' => $planned,
                'realisasi_anggaran' => $realized,
            ]);
        }
        TpbRkaBudget::create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 12,
            'pagu_anggaran' => 10000,
        ]);
        TpbRkaBudget::create([
            'tpb_dashboard_id' => $tpb->id,
            'tahun' => 2026,
            'bulan' => 11,
            'pagu_anggaran' => 5000,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'bulan' => 12,
                'tpb_dashboard_id' => $tpb->id,
                'is_program_prioritas' => 1,
            ]))
            ->assertOk()
            ->assertSee('Program Prioritas Selesai')
            ->assertSee('Program Prioritas Berjalan')
            ->assertViewHas('summary', fn (array $summary): bool => $summary['planned_budget'] === 4000.0
                && $summary['realized_budget'] === 2500.0
                && $summary['remaining_budget'] === 7500.0
                && $summary['priority_total'] === 2
                && $summary['priority_completed'] === 1
                && $summary['priority_percent'] === 50.0);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.report-program', [
                'tahun' => 2026,
                'tpb_dashboard_id' => $tpb->id,
                'is_program_prioritas' => 1,
            ]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['rka_budget'] === 15000.0
                && $summary['rka_realized'] === 2500.0
                && $summary['remaining_budget'] === 12500.0);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    private function program(User $admin, Pillar $pillar, array $overrides = []): Program
    {
        return Program::create([
            'slug' => 'report-program-'.uniqid(),
            'pillar_id' => $pillar->id,
            'nama_program' => 'Program Report TJSL',
            'deskripsi_program' => 'Deskripsi',
            'sasaran_program' => 'Sasaran',
            'lokasi_program' => 'Madiun',
            'mitra_program' => 'Mitra',
            'tanggal_program' => '2026-12-01',
            'rencana_anggaran' => 5000,
            'realisasi_anggaran' => 2500,
            'tujuan_program' => 'Tujuan',
            'status' => 'pelaksanaan',
            'created_by' => $admin->id,
            ...$overrides,
        ]);
    }
}
