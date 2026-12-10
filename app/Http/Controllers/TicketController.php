<?php

namespace App\Http\Controllers;

use App\Domain\Support\DomainException;
use App\Domain\Ticketing\TicketService;
use App\Models\Booking;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $tickets = Ticket::query()->with(['booking.customer', 'item.schedule.service'])
            ->whereIn('booking_id', Booking::query()->visibleTo($request->user())->select('id'))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', '%'.$request->q.'%')->orWhere('holder_name', 'like', '%'.$request->q.'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('tickets.index', compact('tickets'));
    }

    public function issue(Booking $booking, TicketService $tickets)
    {
        $this->authorizeBooking($booking);
        $tickets->issue($booking);

        return back()->with('success', 'Tiket/voucher berhasil diterbitkan.');
    }

    public function pdf(Booking $booking, TicketService $tickets)
    {
        $this->authorizeBooking($booking);
        $booking->load(['customer', 'tickets.item.schedule.service.location', 'vouchers.item.schedule.service.location']);
        $docs = $booking->tickets->where('status', 'issued')->concat($booking->vouchers->where('status', 'issued'));
        if ($docs->isEmpty()) {
            throw new DomainException('Belum ada tiket/voucher aktif untuk booking ini.', 'no_tickets');
        }

        $pdf = Pdf::loadView('tickets.pdf', [
            'booking' => $booking,
            'docs' => $docs->map(fn ($d) => ['doc' => $d, 'qr' => $tickets->qrSvg($d->qr_token)]),
        ])->setPaper('a4');

        return $pdf->download('tiket-'.$booking->reference.'.pdf');
    }

    public function validateForm()
    {
        return view('tickets.validate');
    }

    public function validateToken(Request $request, TicketService $tickets)
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:100']]);
        try {
            $result = $tickets->validate(trim($data['token']));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage())->with('validation_failed', true);
        }
        $doc = $result['model'];

        return back()->with('success', 'VALID — '.($result['type'] === 'ticket' ? 'Tiket '.$doc->number.' a.n. '.$doc->holder_name : 'Voucher '.$doc->code.' ('.$doc->pax.' pax)').' berhasil divalidasi.');
    }

    public function reissue(Request $request, Ticket $ticket, TicketService $tickets)
    {
        $this->authorizeBooking($ticket->booking);
        $data = $request->validate(['holder_name' => ['nullable', 'string', 'max:120']]);
        $new = $tickets->reissue($ticket, $data['holder_name'] ?? null);

        return back()->with('success', 'Tiket diterbitkan ulang: '.$new->number);
    }
}
