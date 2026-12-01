<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringUploadAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_tjsl_can_open_monitoring_upload_url(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->get('/admin/monitoring/upload')
            ->assertRedirect(route('login'));

        $this->actingAs($admin, 'admin')
            ->get('/admin/monitoring/upload')
            ->assertOk()
            ->assertSee('Upload Data Monitoring')
            ->assertSee('Sheet yang tidak tersedia akan dilewati')
            ->assertDontSee('Nama sheet dan header yang diterima');
    }

    public function test_super_admin_cannot_open_admin_tjsl_monitoring_upload(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->actingAs($superAdmin, 'web')
            ->get('/admin/monitoring/upload')
            ->assertForbidden();
    }
}
