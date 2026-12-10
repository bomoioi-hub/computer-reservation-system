<?php

namespace Tests\Feature;

use App\Domain\Payment\PaymentService;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Support\DomainException;
use App\Domain\Ticketing\TicketService;
use App\Models\Role;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private function paidBooking(int $qty = 2, array $service = [])
    {
        $schedule = $this->schedule(10, $service);
        $booking = $this->book($schedule, $qty);
        app(PaymentService::class)->create($booking, 'cash');

        return [$booking->fresh(), $schedule];
    }

    public function test_ticket_cannot_be_issued_before_payment(): void
    {
        $booking = $this->book($this->schedule());
        $this->expectException(DomainException::class);
        app(TicketService::class)->issue($booking);
    }

    public function test_issue_one_ticket_per_pax_and_no_duplicates(): void
    {
        [$booking] = $this->paidBooking(3);
        $svc = app(TicketService::class);
        $svc->issue($booking);
        $svc->issue($booking->fresh()); // idempoten
        $this->assertSame(3, Ticket::query()->where('booking_id', $booking->id)->count());
        $this->assertSame(BookingStatus::Ticketed, $booking->fresh()->status);
    }

    public function test_voucher_service_issues_single_voucher(): void
    {
        [$booking] = $this->paidBooking(4, ['fulfillment_type' => 'voucher']);
        $booking = app(TicketService::class)->issue($booking);
        $this->assertCount(1, $booking->vouchers);
        $this->assertSame(4, $booking->vouchers->first()->pax);
    }

    public function test_qr_validation_once_checks_in_and_marks_used_capacity(): void
    {
        [$booking, $schedule] = $this->paidBooking(2);
        $booking = app(TicketService::class)->issue($booking);
        $officer = $this->user(Role::TICKETING_OFFICER);
        $token = $booking->tickets->first()->qr_token;

        $this->actingAs($officer)->post('/tickets/validate', ['token' => $token])->assertSessionHas('success');
        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);
        $this->assertSame(2, $this->inventoryOf($schedule)->used_capacity);
        $this->actingAs($officer)->post('/tickets/validate', ['token' => $token])->assertSessionHas('error');
        $this->actingAs($officer)->post('/tickets/validate', ['token' => 'tidak-ada'])->assertSessionHas('error');
    }

    public function test_reissue_invalidates_old_ticket(): void
    {
        [$booking] = $this->paidBooking(1);
        $old = app(TicketService::class)->issue($booking)->tickets->first();
        $new = app(TicketService::class)->reissue($old, 'Nama Baru');
        $this->assertSame('reissued', $old->fresh()->status);
        $this->assertSame('Nama Baru', $new->holder_name);
        $this->expectException(DomainException::class);
        app(TicketService::class)->validate($old->qr_token);
    }

    public function test_pdf_download(): void
    {
        [$booking] = $this->paidBooking(1);
        app(TicketService::class)->issue($booking);
        $res = $this->actingAs($this->user())->get("/bookings/{$booking->reference}/tickets.pdf");
        $res->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $res->getContent());
    }
}
