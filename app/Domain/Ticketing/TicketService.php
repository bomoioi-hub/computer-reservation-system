<?php

namespace App\Domain\Ticketing;

use App\Domain\Reservation\BookingStateMachine;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Reservation\ReservationService;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Domain\Support\NumberGenerator;
use App\Models\Booking;
use App\Models\Ticket;
use App\Models\Voucher;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ticketing Engine: penerbitan tiket/voucher hanya setelah booking terkonfirmasi DAN lunas.
 * Duplikasi dicegah oleh kunci baris booking + unique index (booking_item_id, sequence, generation).
 */
class TicketService
{
    public function __construct(
        private BookingStateMachine $states,
        private NumberGenerator $numbers,
        private ReservationService $reservations,
    ) {}

    public function issue(Booking $booking): Booking
    {
        DB::transaction(function () use ($booking) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status === BookingStatus::Ticketed) {
                return; // idempoten
            }
            if ($booking->status !== BookingStatus::Confirmed) {
                throw new DomainException('Tiket hanya dapat diterbitkan untuk booking yang sudah terkonfirmasi.', 'not_confirmed');
            }
            if (! $booking->isFullyPaid()) {
                throw new DomainException('Tiket tidak dapat diterbitkan: pembayaran belum lunas.', 'not_paid');
            }

            foreach ($booking->items()->with('service')->get() as $item) {
                $generation = (int) max($item->tickets()->max('generation') ?? 0, $item->vouchers()->max('generation') ?? 0) + 1;
                $participants = $item->participants ?? [];

                if ($item->service->fulfillment_type === 'voucher') {
                    Voucher::query()->create([
                        'code' => $this->numbers->make('voucher_number_format', 'vouchers', 'code'),
                        'booking_id' => $booking->id, 'booking_item_id' => $item->id, 'generation' => $generation,
                        'qr_token' => Str::random(48), 'pax' => $item->quantity, 'status' => 'issued',
                        'issued_by' => Auth::id(), 'issued_at' => now(),
                    ]);

                    continue;
                }

                for ($seq = 1; $seq <= $item->quantity; $seq++) {
                    Ticket::query()->create([
                        'number' => $this->numbers->make('ticket_number_format', 'tickets', 'number'),
                        'booking_id' => $booking->id, 'booking_item_id' => $item->id,
                        'sequence' => $seq, 'generation' => $generation,
                        'holder_name' => $participants[$seq - 1]['name'] ?? $booking->customer->name,
                        'qr_token' => Str::random(48), 'status' => 'issued',
                        'issued_by' => Auth::id(), 'issued_at' => now(),
                    ]);
                }
            }

            $this->states->transition($booking, BookingStatus::Ticketed, 'Tiket/voucher diterbitkan');
        });

        AuditLogger::log('ticket.issued', $booking);

        return $booking->fresh(['tickets', 'vouchers']);
    }

    /**
     * Validasi QR di gerbang/loket. Mengembalikan ['type'=>'ticket'|'voucher', 'model'=>..].
     */
    public function validate(string $token): array
    {
        return DB::transaction(function () use ($token) {
            $ticket = Ticket::query()->where('qr_token', $token)->orWhere('number', $token)->lockForUpdate()->first();
            $doc = $ticket ?? Voucher::query()->where('qr_token', $token)->orWhere('code', $token)->lockForUpdate()->first();
            if (! $doc) {
                throw new DomainException('Tiket/voucher tidak ditemukan.', 'ticket_not_found', 404);
            }
            if ($doc->status === 'used') {
                throw new DomainException('Tiket/voucher sudah digunakan pada '.$doc->used_at?->format('d M Y H:i').'.', 'already_used', 409);
            }
            if ($doc->status !== 'issued') {
                throw new DomainException('Tiket/voucher tidak berlaku (status: '.$doc->status.').', 'ticket_invalid', 409);
            }
            $booking = Booking::query()->lockForUpdate()->findOrFail($doc->booking_id);
            if (! in_array($booking->status, [BookingStatus::Ticketed, BookingStatus::CheckedIn], true)) {
                throw new DomainException('Booking tidak dalam status yang dapat digunakan.', 'booking_invalid', 409);
            }

            $attributes = ['status' => 'used', 'used_at' => now()];
            if ($doc instanceof Ticket) {
                $attributes['validated_by'] = Auth::id();
            }
            $doc->update($attributes);

            if ($booking->status === BookingStatus::Ticketed) {
                $this->reservations->checkIn($booking);
            }

            return ['type' => $doc instanceof Ticket ? 'ticket' : 'voucher', 'model' => $doc->fresh()];
        });
    }

    /** Terbitkan ulang satu tiket (mis. nama salah / hilang). Tiket lama berstatus 'reissued'. */
    public function reissue(Ticket $ticket, ?string $holderName = null): Ticket
    {
        $new = DB::transaction(function () use ($ticket, $holderName) {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            if ($ticket->status !== 'issued') {
                throw new DomainException('Hanya tiket aktif yang dapat diterbitkan ulang.', 'ticket_invalid');
            }
            $generation = (int) Ticket::query()->where('booking_item_id', $ticket->booking_item_id)->max('generation') + 1;
            $ticket->update(['status' => 'reissued', 'cancelled_at' => now()]);

            return Ticket::query()->create([
                'number' => $this->numbers->make('ticket_number_format', 'tickets', 'number'),
                'booking_id' => $ticket->booking_id, 'booking_item_id' => $ticket->booking_item_id,
                'sequence' => $ticket->sequence, 'generation' => $generation,
                'holder_name' => $holderName ?: $ticket->holder_name, 'qr_token' => Str::random(48),
                'status' => 'issued', 'reissued_from_id' => $ticket->id, 'issued_by' => Auth::id(), 'issued_at' => now(),
            ]);
        });
        AuditLogger::log('ticket.reissued', $new, ['number' => $ticket->number], ['number' => $new->number]);

        return $new;
    }

    /** Batalkan seluruh tiket & voucher aktif booking. Dipanggil di dalam transaksi pembatalan/reschedule. */
    public function cancelAll(Booking $booking, ?int $itemId = null): int
    {
        $q = fn ($query) => $query->where('booking_id', $booking->id)->where('status', 'issued')
            ->when($itemId, fn ($x) => $x->where('booking_item_id', $itemId));

        return $q(Ticket::query())->update(['status' => 'cancelled', 'cancelled_at' => now()])
            + $q(Voucher::query())->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    }

    public function qrSvg(string $token): string
    {
        $options = new QROptions(['outputType' => 'svg', 'outputBase64' => true, 'eccLevel' => 'M', 'addQuietzone' => true]);

        return (new QRCode($options))->render($token);
    }
}
