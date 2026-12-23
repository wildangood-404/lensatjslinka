<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MergeLegacyAdminRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PumkAdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_tjsl_can_access_pumk_routes_with_the_shared_admin_guard(): void
    {
        $admin = $this->user('admin', 'admin-tjsl', 'AdminPassword2026');

        $this->post(route('pumk-admin.login.store'), [
            'username' => 'admin-tjsl',
            'password' => 'AdminPassword2026',
        ])->assertRedirect(route('admin.home'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('superadmin');
        $this->get(route('pumk-admin.home'))
            ->assertOk()
            ->assertSeeInOrder([
                'Home',
                'Program TJSL',
                'UMKM Binaan',
                'UMKM Binaan Via BRI',
                'Proposal Eksternal',
            ])
            ->assertDontSee('Berita TJSL INKA')
            ->assertDontSee('/monitoring/tjsl')
            ->assertDontSee('Teras TJSL');
        $this->get(route('pumk-admin.mitra.index'))->assertOk();
        $this->get(route('admin.home'))
            ->assertOk()
            ->assertDontSee('title="Monitoring"')
            ->assertDontSee('Berita TJSL INKA');
    }

    public function test_legacy_pumk_role_is_promoted_to_admin_by_the_migration_seeder(): void
    {
        $legacy = $this->user('pumk_admin', 'legacy-pumk', 'LegacyPassword2026');

        app(MergeLegacyAdminRolesSeeder::class)->run();

        $legacy->refresh();
        $this->assertSame('admin', $legacy->role);
        $this->assertSame('admin', app(\App\Services\Auth\LoginDestination::class)->for($legacy)['guard']);
        $this->assertNull(config('auth.guards.pumk'));
    }

    public function test_non_admin_roles_cannot_access_pumk_management_routes(): void
    {
        $user = $this->user('user', 'public-user', 'PublicPassword2026');

        $this->actingAs($user, 'web')
            ->get(route('pumk-admin.home'))
            ->assertForbidden();
    }

    private function user(string $role, string $username, string $password): User
    {
        return User::factory()->create([
            'name' => $username,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => Hash::make($password),
            'role' => $role,
            'is_admin' => $role !== 'user',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }
}
