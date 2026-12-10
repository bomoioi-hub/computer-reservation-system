<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_output_is_escaped_against_xss(): void
    {
        $admin = $this->user();
        $evil = Customer::query()->create(['code' => 'XSS', 'name' => '<script>alert("x")</script>']);
        $this->actingAs($admin)->get('/master/customers')->assertOk()
            ->assertDontSee('<script>alert("x")</script>', false)->assertSee('&lt;script&gt;', false);
        $this->actingAs($admin)->get('/customers/'.$evil->id)->assertDontSee('<script>alert("x")</script>', false);
    }

    public function test_sql_injection_in_filters_is_harmless(): void
    {
        $admin = $this->user();
        $this->book($this->schedule());
        $this->actingAs($admin)->get('/bookings?q='.urlencode("' OR 1=1 --").'&status='.urlencode("x' OR '1'='1"))->assertOk();
        $this->actingAs($admin)->get('/master/customers?q='.urlencode('%\'; DROP TABLE users; --'))->assertOk();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_security_headers_present(): void
    {
        $this->get('/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_csrf_protection_enabled_for_web_forms(): void
    {
        // Laravel menonaktifkan CSRF otomatis saat unit test; verifikasi middleware tetap terpasang di grup web.
        $middleware = app('router')->getMiddlewareGroups()['web'];
        $csrf = array_filter($middleware, fn ($m) => str_contains($m, 'ValidateCsrfToken') || str_contains($m, 'PreventRequestForgery'));
        $this->assertNotEmpty($csrf);
    }

    public function test_csv_export_neutralises_formula_injection(): void
    {
        $admin = $this->user();
        $customer = Customer::query()->create(['code' => 'F1', 'name' => '=HYPERLINK("http://evil")']);
        $this->book($this->schedule(), 1, $customer);
        $csv = $this->actingAs($admin)->get('/reports/export?format=csv&type=bookings')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_private_files_not_publicly_accessible(): void
    {
        $this->assertContains($this->get('/storage/../.env')->status(), [403, 404]);
        $this->assertContains($this->get('/branding/..%2F..%2F.env')->status(), [403, 404]);
        $this->assertContains($this->get('/admin/backup/..%2F.env')->status(), [302, 403, 404]);
    }

    public function test_guest_redirected_from_protected_pages(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_backup_command_creates_archive(): void
    {
        Storage::fake('local');
        $this->artisan('crs:backup')->assertSuccessful();
        $this->assertCount(1, Storage::disk('local')->files('backups'));
    }
}
