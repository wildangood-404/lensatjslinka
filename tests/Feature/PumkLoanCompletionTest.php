<?php

namespace Tests\Feature;

use App\Models\PumkActivityLog;
use App\Models\PumkAngsuran;
use App\Models\PumkMitra;
use App\Models\PumkPinjaman;
use App\Models\User;
use App\Services\Pumk\KartuPiutangService;
use App\Services\Pumk\PumkLoanSettlementService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PumkLoanCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_reuses_the_same_current_card_result_and_next_read_sees_a_new_payment(): void
    {
        [$admin, , $loan] = $this->loan(100_000, 0);
        $settlement = app(PumkLoanSettlementService::class);
        $card = app(KartuPiutangService::class)->buat($loan);
        $before = $settlement->preview($loan);
        $this->assertSame($before, $settlement->preview($loan, card: $card['calculation']));

        $this->payment($loan, $admin, 10_000);
        $loan = $loan->fresh();
        $updatedCard = app(KartuPiutangService::class)->buat($loan);
        $after = $settlement->preview($loan);
        $this->assertSame($after, $settlement->preview($loan, card: $updatedCard['calculation']));
        $this->assertNotSame($before['total'], $after['total']);
    }

    public function test_reschedule_versions_preserve_history_and_apply_by_effective_date(): void
    {
        Storage::fake('local');
        [$admin, $mitra, $loan] = $this->loan(100_000, 10_000);
        $loan->update([
            'mulai_angsuran' => '2026-01-01',
            'selesai_angsuran' => '2030-01-01',
            'nilai_angsuran_bulanan' => 1000,
        ]);
        $this->actingAs($admin, 'admin');

        $this->post(route('pumk-admin.mitra.reschedule.store', [$mitra, $loan]), [
            'nomor_spg' => 'SPG-RES-001',
            'tanggal_efektif' => '2026-02-01',
            'mulai_angsuran' => '2026-02-01',
            'selesai_angsuran' => '2030-01-01',
            'nilai_angsuran_bulanan' => 500,
            'surat_reschedule' => UploadedFile::fake()->create('reschedule-1.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $first = $loan->rescheduleVersions()->firstOrFail();
        Storage::disk('local')->assertExists($first->surat_path);
        $this->get(route('pumk-admin.mitra.reschedule.document', [$mitra, $loan, $first]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=reschedule-1.pdf');

        $this->post(route('pumk-admin.mitra.reschedule.store', [$mitra, $loan]), [
            'nomor_spg' => 'SPG-RES-002',
            'tanggal_efektif' => '2026-04-01',
            'mulai_angsuran' => '2026-04-01',
            'selesai_angsuran' => '2030-01-01',
            'nilai_angsuran_bulanan' => 250,
            'surat_reschedule' => UploadedFile::fake()->create('reschedule-2.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $versions = $loan->rescheduleVersions()->get();
        $this->assertSame([1, 2], $versions->pluck('version')->all());
        $this->assertSame('500.00', $versions[0]->nilai_angsuran_bulanan);
        $this->assertSame('250.00', $versions[1]->nilai_angsuran_bulanan);

        $calculator = app(\App\Services\Pumk\PiutangCalculator::class);
        $this->assertSame(1, $calculator->hitungUntukPinjaman($loan, CarbonImmutable::parse('2026-01-15'))['jumlah_jatuh_tempo']);
        $this->assertSame(2, $calculator->hitungUntukPinjaman($loan, CarbonImmutable::parse('2026-03-15'))['jumlah_jatuh_tempo']);
        $this->assertSame(2, $calculator->hitungUntukPinjaman($loan, CarbonImmutable::parse('2026-05-15'))['jumlah_jatuh_tempo']);
    }

    public function test_active_loan_with_remaining_balance_cannot_be_marked_paid(): void
    {
        config()->set('pumk.settlement_tolerance', '10000.00');
        [$admin, $mitra, $pinjaman] = $this->loan(100_000, 10_000);

        $this->actingAs($admin, 'admin')
            ->from(route('pumk-admin.mitra.show', $mitra))
            ->post(route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $pinjaman]))
            ->assertRedirect(route('pumk-admin.mitra.show', $mitra))
            ->assertSessionHasErrors('lunas');

        $this->assertSame(PumkPinjaman::STATUS_AKTIF, $pinjaman->fresh()->status);
        $this->assertTrue($pinjaman->fresh()->is_active);
    }

    public function test_small_positive_balance_requires_a_note_and_keeps_its_original_amount(): void
    {
        config()->set('pumk.settlement_tolerance', '10000.00');
        [$admin, $mitra, $loan] = $this->loan(100_000, 0);
        $this->payment($loan, $admin, 99_000);

        $this->actingAs($admin, 'admin')->post(route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $loan]), [
            'lunas_note' => '   ',
        ])->assertSessionHasErrors('lunas_note');
        $this->assertSame(PumkPinjaman::STATUS_AKTIF, $loan->fresh()->status);

        $this->post(route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $loan]), [
            'lunas_note' => 'Selisih administrasi telah diperiksa.',
            'lunas_total_saldo' => '0.00',
            'lunas_reason' => 'normal',
        ])->assertRedirect();

        $closed = $loan->fresh();
        $this->assertSame(PumkPinjaman::LUNAS_TOLERANSI, $closed->lunas_reason);
        $this->assertSame('1000.00', $closed->lunas_total_saldo);
        $this->assertSame('10000.00', $closed->lunas_tolerance_applied);
        $this->assertSame('1000.00', $closed->sisa_pokok);
        $this->assertDatabaseCount('pumk_angsuran', 1);
        $this->assertDatabaseHas('pumk_activity_logs', ['action' => 'mark_loan_paid']);

        config()->set('pumk.settlement_tolerance', '0.00');
        $this->post(route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $loan]), [
            'lunas_note' => 'Catatan kedua',
        ])->assertRedirect();
        $this->assertSame('Selisih administrasi telah diperiksa.', $loan->fresh()->lunas_note);
        $this->assertSame('10000.00', $loan->fresh()->lunas_tolerance_applied);
        $this->assertSame(1, PumkActivityLog::query()->where('action', 'mark_loan_paid')->count());
    }

    public function test_tolerance_is_inclusive_but_an_amount_above_it_is_rejected(): void
    {
        config()->set('pumk.settlement_tolerance', '10000.00');
        [$admin, $mitra, $loan] = $this->loan(10_000, 0);
        $this->actingAs($admin, 'admin')->post(route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $loan]), [
            'lunas_note' => 'Batas disetujui untuk UAT.',
        ])->assertRedirect();
        $this->assertSame('10000.00', $loan->fresh()->lunas_total_saldo);

        [$otherAdmin, $otherMitra, $otherLoan] = $this->loan(10_000.01, 0);
        $this->actingAs($otherAdmin, 'admin')->post(route('pumk-admin.mitra.pinjaman.lunas', [$otherMitra, $otherLoan]), [
            'lunas_note' => 'Mencoba melebihi batas.',
        ])->assertSessionHasErrors('lunas');
        $this->assertSame(PumkPinjaman::STATUS_AKTIF, $otherLoan->fresh()->status);
        $this->assertNull($otherLoan->fresh()->lunas_total_saldo);
    }

    public function test_negative_balance_requires_note_without_an_extra_confirmation(): void
    {
        config()->set('pumk.settlement_tolerance', '10000.00');
        [$admin, $mitra, $loan] = $this->loan(100_000, 0);
        $this->payment($loan, $admin, 105_000);
        $url = route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $loan]);

        $this->actingAs($admin, 'admin')->post($url, [])->assertSessionHasErrors('lunas_note');
        $this->post($url, [
            'lunas_note' => 'Kelebihan bayar diperiksa.',
        ])->assertRedirect();

        $closed = $loan->fresh();
        $this->assertSame(PumkPinjaman::LUNAS_KELEBIHAN_BAYAR, $closed->lunas_reason);
        $this->assertSame('-5000.00', $closed->lunas_total_saldo);
        $this->assertDatabaseCount('pumk_angsuran', 1);
    }

    public function test_mixed_component_balance_with_zero_total_can_be_closed(): void
    {
        config()->set('pumk.settlement_tolerance', '10000.00');
        [$admin, $mitra, $loan] = $this->loan(100_000, 0);
        PumkAngsuran::create([
            'pinjaman_id' => $loan->id, 'periode' => '2026-01-01',
            'pokok' => 0, 'bunga' => 100_000, 'created_by' => $admin->id,
        ]);

        $this->actingAs($admin, 'admin')->post(route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $loan]), [
            'lunas_note' => 'Perlu pemeriksaan alokasi.',
        ])->assertSessionHasNoErrors();
        $this->assertSame(PumkPinjaman::STATUS_LUNAS, $loan->fresh()->status);
        $this->assertSame('normal', $loan->fresh()->lunas_reason);
        $this->assertSame('0.00', $loan->fresh()->lunas_total_saldo);
    }

    private function payment(PumkPinjaman $loan, User $admin, int $principal): void
    {
        PumkAngsuran::create([
            'pinjaman_id' => $loan->id, 'periode' => '2026-01-01',
            'pokok' => $principal, 'bunga' => 0, 'created_by' => $admin->id,
        ]);
    }

    public function test_paid_loan_is_archived_without_deleting_history_and_remains_downloadable(): void
    {
        [$admin, $mitra, $pinjaman] = $this->loan(100_000, 10_000);
        PumkAngsuran::create([
            'pinjaman_id' => $pinjaman->id,
            'periode' => '2026-01-01',
            'nomor_bukti' => 'BKM/LUNAS/001',
            'pokok' => 100_000,
            'bunga' => 10_000,
            'denda' => 0,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $pinjaman]), ['lunas_note' => 'Pelunasan pengujian'])
            ->assertRedirect(route('pumk-admin.mitra.show', [$mitra, 'pinjaman' => $pinjaman->id]));

        $pinjaman->refresh();
        $this->assertSame(PumkPinjaman::STATUS_LUNAS, $pinjaman->status);
        $this->assertFalse($pinjaman->is_active);
        $this->assertNotNull($pinjaman->lunas_at);
        $this->assertSame($admin->id, $pinjaman->lunas_by);
        $this->assertFalse($mitra->fresh()->is_active);
        $this->assertDatabaseHas('pumk_angsuran', ['nomor_bukti' => 'BKM/LUNAS/001']);
        $this->assertDatabaseHas('pumk_activity_logs', ['action' => 'mark_loan_paid']);
        $this->assertDatabaseHas('pumk_activity_logs', ['action' => 'archive_partner']);

        $this->get(route('pumk-admin.mitra.show', [$mitra, 'pinjaman' => $pinjaman->id]))
            ->assertOk()->assertSee('Pinjaman lunas')->assertSee('BKM/LUNAS/001')
            ->assertDontSee('Tambah Angsuran')
            ->assertDontSee('<button type="button" class="receivable-edit-button"', false);

        $this->get(route('pumk-admin.mitra.kartu.excel', [$mitra, $pinjaman]))->assertOk();
        $this->get(route('pumk-admin.mitra.kartu.pdf', [$mitra, $pinjaman]))->assertOk();
    }

    public function test_partner_stays_active_until_every_loan_is_paid_and_super_admin_can_monitor_archive(): void
    {
        [$admin, $mitra, $first] = $this->loan(0, 0);
        $second = PumkPinjaman::create([
            'mitra_id' => $mitra->id,
            'source_key' => hash('sha256', 'completion-loan-two'),
            'pinjaman_pokok' => 0,
            'pinjaman_bunga' => 0,
            'status' => PumkPinjaman::STATUS_AKTIF,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')->post(route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $first]))->assertRedirect();
        $this->assertTrue($mitra->fresh()->is_active);
        $this->actingAs($admin, 'admin')->post(route('pumk-admin.mitra.pinjaman.lunas', [$mitra, $second]))->assertRedirect();
        $this->assertFalse($mitra->fresh()->is_active);

        $super = User::factory()->create([
            'role' => 'super_admin', 'is_admin' => true, 'is_active' => true, 'must_change_password' => false,
        ]);
        $this->actingAs($super, 'superadmin')
            ->get(route('superadmin.pumk.mitra', ['status' => 'lunas']))
            ->assertOk()->assertSee('Mitra Selesai')->assertSee('Selesai / Arsip');
        $this->get(route('superadmin.pumk.kartu', [$mitra, 'pinjaman' => $second->id]))
            ->assertOk()->assertSee('Lunas / Arsip')->assertDontSee('Tambah Angsuran');
        $this->get(route('superadmin.pumk.kartu.excel', [$mitra, $second]))->assertOk();

        $this->actingAs($admin, 'admin')->put(route('pumk-admin.mitra.update', $mitra), [
            'nama_mitra' => 'Mitra Selesai', 'new_loan' => '1',
            'tanggal_pencairan' => '2027-01-10', 'pinjaman_pokok' => 50_000, 'pinjaman_bunga' => 5_000,
        ])->assertSessionHasErrors('new_loan');
        $this->assertFalse($mitra->fresh()->is_active);
        $this->assertSame(2, $mitra->pinjaman()->count());
        $this->assertSame(0, $mitra->pinjamanAktif()->count());
    }

    /** @return array{User, PumkMitra, PumkPinjaman} */
    private function loan(float $principal, float $interest): array
    {
        $admin = User::factory()->create([
            'role' => 'admin', 'is_admin' => true, 'is_active' => true, 'must_change_password' => false,
        ]);
        $mitra = PumkMitra::create([
            'nama_mitra' => 'Mitra Selesai',
            'source_key' => hash('sha256', 'completion-partner-'.uniqid()),
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $pinjaman = PumkPinjaman::create([
            'mitra_id' => $mitra->id,
            'source_key' => hash('sha256', 'completion-loan-'.uniqid()),
            'pinjaman_pokok' => $principal,
            'pinjaman_bunga' => $interest,
            'mulai_angsuran' => '2026-01-01',
            'selesai_angsuran' => '2026-01-01',
            'status' => PumkPinjaman::STATUS_AKTIF,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        return [$admin, $mitra, $pinjaman];
    }
}
