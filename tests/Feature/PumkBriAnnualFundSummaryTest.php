<?php

namespace Tests\Feature;

use App\Models\PumkBriAnnualFundSummary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PumkBriAnnualFundSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_annual_fund_summary_is_upserted_with_manually_entered_remaining_funds(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]), 'admin');

        $route = 'pumk-admin.umkm-binaan-bri.pumk-bri.annual-fund.store';
        $this->post(route($route), [
            'tahun' => 2025,
            'total_dana_ditransfer' => '1.000.000.000',
            'angsuran_pokok' => '200.000.000',
            'jasmin' => '20.000.000',
            'penyaluran' => '900.000.000',
            'os' => '250.000.000',
            'sisa_dana_akhir' => '765.432.100',
        ])->assertRedirect(route('pumk-admin.umkm-binaan-bri.pumk-bri.index'));

        $summary = PumkBriAnnualFundSummary::query()->where('tahun', 2025)->firstOrFail();
        $this->assertSame('765432100', (string) $summary->sisa_dana_akhir);

        $this->post(route($route), [
            'tahun' => 2025,
            'total_dana_ditransfer' => '2.000.000.000',
            'angsuran_pokok' => '300.000.000',
            'jasmin' => '50.000.000',
            'penyaluran' => '1.000.000.000',
            'os' => '1.200.000.000',
            'sisa_dana_akhir' => '987.654.321',
        ])->assertRedirect(route('pumk-admin.umkm-binaan-bri.pumk-bri.index'));

        $this->assertSame(1, PumkBriAnnualFundSummary::query()->where('tahun', 2025)->count());
        $this->assertSame('987654321', (string) $summary->fresh()->sisa_dana_akhir);

        $this->get(route('pumk-admin.umkm-binaan-bri.pumk-bri.index'))
            ->assertOk()
            ->assertSee('Perhitungan Dana Tahunan PUMK BRI')
            ->assertSee('Jasmin (Jasa Administrasi)')
            ->assertSee('OS (Outstanding)')
            ->assertSeeInOrder([
                'Tahun',
                'Total Dana Ditransfer',
                'Angsuran Pokok',
                'Jasmin (Jasa Administrasi)',
                'OS (Outstanding)',
                'Sisa Dana Akhir Tahun',
                'Penyaluran',
                'Aksi',
            ])
            ->assertSee('Input data rekap dana tahunan PUMK BRI secara manual.')
            ->assertSee('name="sisa_dana_akhir" type="text"', false)
            ->assertSee('2.000.000.000')
            ->assertSee('Rp 987.654.321')
            ->assertSee('data-year="2025"', false)
            ->assertSee('data-remaining="987.654.321"', false)
            ->assertDontSee('Sisa dana dihitung dari dana transfer', false)
            ->assertDontSee('Sisa Dana Akhir Tahun =', false);
    }
}
