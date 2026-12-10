<?php

namespace Tests\Feature;

use App\Domain\Support\SettingsService;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private function general(array $override = []): array
    {
        return $override + [
            'app_name' => 'Garuda Reservasi', 'company_name' => 'PT Uji Coba', 'currency' => 'IDR', 'timezone' => 'Asia/Jakarta',
            'date_format' => 'd M Y', 'language' => 'id', 'reservation_number_format' => 'GR{Y}-{RAND:5}',
            'ticket_number_format' => 'T{Y}-{RAND:6}', 'invoice_number_format' => 'INV/{Y}/{SEQ:4}',
        ];
    }

    public function test_super_admin_changes_identity_without_code_and_it_is_audited(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->put('/admin/settings/general', $this->general())->assertSessionHas('success');
        $this->assertSame('Garuda Reservasi', app(SettingsService::class)->appName());
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.general.updated']);
        $this->actingAs($admin)->get('/dashboard')->assertSee('Garuda Reservasi')->assertSee('PT Uji Coba');
    }

    public function test_reservation_number_follows_configured_format(): void
    {
        app(SettingsService::class)->set(['reservation_number_format' => 'GR{Y}-{RAND:5}']);
        $booking = $this->book($this->schedule());
        $this->assertMatchesRegularExpression('/^GR'.date('Y').'-[A-Z2-9]{5}$/', $booking->reference);
    }

    public function test_logo_upload_preview_replace_delete(): void
    {
        Storage::fake('local');
        $admin = $this->user();
        $this->actingAs($admin)->post('/admin/branding/logo/logo_main', ['file' => UploadedFile::fake()->image('logo.png', 200, 60)])->assertSessionHas('success');
        $path = app(SettingsService::class)->appearance('logo_main');
        Storage::disk('local')->assertExists($path);
        $this->get('/branding/'.basename($path))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->actingAs($admin)->post('/admin/branding/logo/logo_main', ['file' => UploadedFile::fake()->image('logo2.jpg')]);
        Storage::disk('local')->assertMissing($path); // file lama dibersihkan saat diganti

        $this->actingAs($admin)->delete('/admin/branding/logo/logo_main');
        $this->assertSame('', (string) app(SettingsService::class)->appearance('logo_main'));
    }

    public function test_svg_logo_is_sanitized_and_served_sandboxed(): void
    {
        Storage::fake('local');
        $admin = $this->user();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><rect width="10" height="10" fill="red"/><a href="javascript:alert(3)"><text>x</text></a></svg>';
        $file = UploadedFile::fake()->createWithContent('logo.svg', $svg);
        $this->actingAs($admin)->post('/admin/branding/logo/favicon', ['file' => $file])->assertSessionHas('success');
        $stored = Storage::disk('local')->get(app(SettingsService::class)->appearance('favicon'));
        $this->assertStringNotContainsString('script', $stored);
        $this->assertStringNotContainsString('onload', $stored);
        $this->assertStringNotContainsString('javascript:', $stored);
        $this->assertStringContainsString('<rect', $stored);
        $this->get('/branding/'.basename(app(SettingsService::class)->appearance('favicon')))->assertHeader('Content-Security-Policy');
    }

    public function test_invalid_logo_files_are_rejected(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->post('/admin/branding/logo/logo_main', ['file' => UploadedFile::fake()->create('shell.php', 1, 'application/x-php')])->assertSessionHasErrors('file');
        $this->actingAs($admin)->post('/admin/branding/logo/logo_main', ['file' => UploadedFile::fake()->image('big.png')->size(5000)])->assertSessionHasErrors('file');
        $this->actingAs($admin)->post('/admin/branding/logo/unknown_key', ['file' => UploadedFile::fake()->image('a.png')])->assertNotFound();
    }

    public function test_appearance_is_applied_dynamically(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->put('/admin/branding/appearance', [
            'primary_color' => '#0f766e', 'secondary_color' => '#64748b', 'sidebar_color' => '#111827', 'header_color' => '#ffffff',
            'theme' => 'dark', 'font_family' => 'Poppins', 'sidebar_style' => 'dark', 'login_layout' => 'centered', 'login_headline' => 'Halo',
        ])->assertSessionHas('success');
        $this->actingAs($admin)->get('/dashboard')->assertSee('--crs-primary: #0f766e', false)->assertSee('data-bs-theme="dark"', false)->assertSee('Poppins');
        $this->put('/admin/branding/appearance', ['primary_color' => 'red;}body{display:none'])->assertSessionHasErrors('primary_color');
    }

    public function test_secrets_are_encrypted_at_rest_and_masked_in_audit(): void
    {
        $admin = $this->user();
        app(SettingsService::class)->set(['mail_password' => 'S3cret-SMTP!']);
        $raw = SystemSetting::query()->where('key', 'mail_password')->value('value');
        $this->assertNotSame('S3cret-SMTP!', $raw);
        $this->assertSame('S3cret-SMTP!', app(SettingsService::class)->get('mail_password'));

        $this->actingAs($admin)->put('/admin/settings/system', [
            'booking_expiration_minutes' => 30, 'cancellation_fee_percent' => 10, 'reschedule_fee' => 0, 'tax_percent' => 0,
            'login_max_attempts' => 5, 'password_min_length' => 8, 'payment_gateway_mode' => 'sandbox', 'api_rate_limit_per_minute' => 60,
            'backup_retention_days' => 14, 'payment_methods_enabled' => ['cash'], 'payment_callback_secret' => 'callback-secret-0123456789',
        ])->assertSessionHas('success');
        $log = AuditLog::query()->where('action', 'settings.system.updated')->latest('id')->first();
        $this->assertSame('********', $log->new_values['payment_callback_secret']);
        $this->assertSame('30', app(SettingsService::class)->get('booking_expiration_minutes'));
    }

    public function test_maintenance_mode_blocks_everyone_but_super_admin(): void
    {
        app(SettingsService::class)->set(['maintenance_mode' => '1']);
        $this->actingAs($this->user(Role::MANAGER))->get('/dashboard')->assertStatus(503);
        $this->actingAs($this->user())->get('/dashboard')->assertOk();
    }
}
