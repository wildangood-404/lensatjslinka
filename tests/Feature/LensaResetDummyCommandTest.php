<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LensaResetDummyCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_is_dry_run_by_default_and_force_preserves_accounts_and_reference_data(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = User::factory()->create();
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        $newsCountBefore = DB::table('news_items')->count();
        $userCount = DB::table('users')->count();
        $pillarCount = DB::table('pillars')->count();
        $tpbCount = DB::table('tpb_dashboard')->count();
        $tpbId = DB::table('tpb_dashboard')->insertGetId([
            'nomor_tpb' => 'TPB 1',
            'nama_tpb' => 'Tanpa Kemiskinan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tpb_rka_budgets')->insert([
            'tpb_dashboard_id' => $tpbId,
            'tahun' => 2026,
            'bulan' => 12,
            'pagu_anggaran' => 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('news_items')->insert([
            'title' => 'Berita dummy',
            'source' => 'LENSA',
            'published_date' => '2026-12-01',
            'image_path' => 'news/dummy.jpg',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Storage::disk('public')->put('news/dummy.jpg', 'dummy');
        Storage::disk('local')->put('programs/1/documents/dummy.pdf', 'dummy');
        Storage::disk('public')->put('avatars/account.jpg', 'keep');

        $this->assertSame(Command::SUCCESS, Artisan::call('lensa:reset-dummy'));
        $this->assertSame($newsCountBefore + 1, DB::table('news_items')->count());
        $this->assertSame(1, DB::table('tpb_rka_budgets')->count());
        Storage::disk('public')->assertExists('news/dummy.jpg');

        $this->assertSame(Command::SUCCESS, Artisan::call('lensa:reset-dummy', [
            '--force' => true,
            '--confirm' => config('database.connections.'.config('database.default').'.database'),
        ]));

        $this->assertSame(0, DB::table('news_items')->count());
        $this->assertSame(0, DB::table('tpb_rka_budgets')->count());
        $this->assertSame($userCount, DB::table('users')->count());
        $this->assertSame($pillarCount, DB::table('pillars')->count());
        $this->assertSame($tpbCount + 1, DB::table('tpb_dashboard')->count());
        $this->assertSame(1, DB::table('news_items')->insertGetId([
            'title' => 'Berita real',
            'source' => 'LENSA',
            'published_date' => '2026-12-02',
            'image_path' => 'news/real.jpg',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]));
        Storage::disk('public')->assertMissing('news/dummy.jpg');
        Storage::disk('local')->assertMissing('programs/1/documents/dummy.pdf');
        Storage::disk('public')->assertExists('avatars/account.jpg');
    }
}
