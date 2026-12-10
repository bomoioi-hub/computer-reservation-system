<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InstallationTest extends TestCase
{
    use RefreshDatabase;

    private string $lock;

    protected function setUp(): void
    {
        parent::setUp();
        config(['crs.force_installed' => false, 'crs.installed_lock' => storage_path('framework/testing/installed-'.uniqid().'.lock')]);
        $this->lock = config('crs.installed_lock');
    }

    protected function tearDown(): void
    {
        File::delete($this->lock);
        parent::tearDown();
    }

    public function test_not_installed_app_redirects_to_wizard(): void
    {
        $this->get('/login')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertSee('Installation Wizard')->assertSee('Ekstensi pdo');
        $this->getJson('/api/v1/services')->assertStatus(503);
    }

    public function test_finish_creates_super_admin_and_locks_installer(): void
    {
        $this->post('/install/finish', [
            'app_name' => 'Reservasi Kita', 'company_name' => 'PT Kita', 'name' => 'Pemilik', 'email' => 'owner@test.local',
            'password' => 'KuatSekali123', 'password_confirmation' => 'KuatSekali123',
        ])->assertRedirect('/login');

        $owner = User::query()->where('email', 'owner@test.local')->firstOrFail();
        $this->assertTrue($owner->isSuperAdmin());
        $this->assertFileExists($this->lock);
        $this->get('/install')->assertNotFound();
        $this->post('/install/finish', [])->assertNotFound();
        $this->get('/login')->assertOk()->assertSee('Reservasi Kita');
    }

    public function test_weak_super_admin_password_rejected(): void
    {
        $this->post('/install/finish', ['app_name' => 'A', 'company_name' => 'B', 'name' => 'C', 'email' => 'c@test.local', 'password' => 'lemah', 'password_confirmation' => 'lemah'])
            ->assertSessionHasErrors('password');
        $this->assertFileDoesNotExist($this->lock);
    }

    public function test_install_token_protects_public_wizard(): void
    {
        config(['crs.install_token' => 'rahasia-pemasang']);
        $this->get('/login')->assertStatus(503);
        $this->get('/install')->assertForbidden();
        $this->get('/install?token=salah')->assertForbidden();
        $this->get('/install?token=rahasia-pemasang')->assertOk();
        $this->get('/install')->assertOk(); // token tersimpan di sesi
    }
}
