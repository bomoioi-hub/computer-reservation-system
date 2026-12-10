<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Ticketing\TicketService;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function issue(Booking $booking, TicketService $tickets)
    {
        $this->authorizeBooking($booking);
        $booking = $tickets->issue($booking);

        return response()->json(['data' => [
            'booking' => $booking->reference, 'status' => $booking->status->value,
            'tickets' => $booking->tickets->where('status', 'issued')->map->only(['number', 'holder_name', 'qr_token', 'status'])->values(),
            'vouchers' => $booking->vouchers->where('status', 'issued')->map->only(['code', 'pax', 'qr_token', 'status'])->values(),
        ]], 201);
    }

    public function show(Ticket $ticket)
    {
        $this->authorizeBooking($ticket->booking);

        return response()->json(['data' => $ticket->only(['number', 'holder_name', 'status', 'issued_at', 'used_at']) + ['booking' => $ticket->booking->reference]]);
    }

    public function validateToken(Request $request, TicketService $tickets)
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:100']]);
        $result = $tickets->validate($data['token']);

        return response()->json(['data' => ['valid' => true, 'type' => $result['type'], 'status' => $result['model']->status, 'used_at' => $result['model']->used_at]]);
    }
}
