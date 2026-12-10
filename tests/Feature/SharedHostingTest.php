<?php

namespace Tests\Feature;

use App\Domain\Reservation\BookingStatus;
use App\Domain\Support\SettingsService;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SharedHostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_cron_expires_overdue_bookings_on_traffic(): void
    {
        config(['crs.web_cron' => true]);
        app(SettingsService::class)->set(['booking_expiration_minutes' => '5']);
        $booking = $this->book($this->schedule(3), 2);
        $this->travel(10)->minutes();
        $this->get('/login');
        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
    }

    public function test_media_route_serves_public_images_without_symlink(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('a.png')->store('services', 'public');
        $this->get('/media/'.$path)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/media/../.env')->assertNotFound();
        $this->actingAs($this->user(Role::MANAGER))->get('/media/services/nope.png')->assertNotFound();
    }
}
