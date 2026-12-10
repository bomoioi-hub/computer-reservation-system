<?php

namespace App\Domain\Reservation;

use App\Domain\Inventory\InventoryService;
use App\Domain\Pricing\PricingEngine;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Domain\Support\Money;
use App\Domain\Support\NumberGenerator;
use App\Domain\Support\SettingsService;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Reservation Engine generik: pembuatan booking, konfirmasi, kedaluwarsa, check-in, dan penyelesaian.
 * Tidak mengetahui detail industri (pesawat/hotel/bus); domain extension memakai engine ini melalui kontrak.
 */
class ReservationService
{
    public function __construct(
        private InventoryService $inventory,
        private PricingEngine $pricing,
        private BookingStateMachine $states,
        private NumberGenerator $numbers,
        private SettingsService $settings,
        private NotificationService $notifications,
    ) {}

    /**
     * @param array{customer_id:int, items: list<array{schedule_id:int, quantity:int, participants?:array}>,
     *              promo_code?:?string, agent_id?:?int, branch_id?:?int, channel?:string, notes?:?string} $data
     */
    public function create(array $data, ?string $idempotencyKey = null): Booking
    {
        if ($idempotencyKey && ($existing = Booking::query()->where('idempotency_key', $idempotencyKey)->first())) {
            return $existing; // Idempotensi: permintaan ulang mengembalikan booking yang sama.
        }

        $items = collect($data['items'] ?? [])->filter(fn ($i) => (int) ($i['quantity'] ?? 0) > 0)->values();
        if ($items->isEmpty()) {
            throw new DomainException('Booking minimal berisi satu layanan.', 'empty_booking');
        }
        $customer = Customer::query()->findOrFail($data['customer_id']);
        if ($customer->status !== 'active') {
            throw new DomainException('Status pelanggan tidak aktif.', 'customer_inactive');
        }

        $booking = DB::transaction(function () use ($data, $items, $customer, $idempotencyKey) {
            // Kunci inventori berurutan berdasarkan schedule_id untuk mencegah deadlock.
            $locked = [];
            foreach ($items->pluck('schedule_id')->unique()->sort()->values() as $scheduleId) {
                $locked[$scheduleId] = $this->inventory->lock((int) $scheduleId);
            }

            $lines = [];
            $totals = ['subtotal' => '0', 'discount' => '0', 'fee' => '0', 'tax' => '0', 'total' => '0'];
            foreach ($items as $item) {
                $schedule = Schedule::query()->with('service')->findOrFail($item['schedule_id']);
                $qty = (int) $item['quantity'];
                $this->assertBookable($schedule, $qty);
                $quote = $this->pricing->quote($schedule, $qty, $data['promo_code'] ?? null, $locked[$schedule->id]);
                foreach (['subtotal', 'discount', 'fee', 'tax', 'total'] as $k) {
                    $totals[$k] = Money::add($totals[$k], $quote->{$k});
                }
                $lines[] = compact('schedule', 'qty', 'quote') + ['participants' => $item['participants'] ?? null];
            }

            $booking = Booking::query()->create([
                'reference' => $this->numbers->make('reservation_number_format', 'bookings', 'reference'),
                'customer_id' => $customer->id,
                'agent_id' => $data['agent_id'] ?? null,
                'branch_id' => $data['branch_id'] ?? $lines[0]['schedule']->service->branch_id,
                'created_by' => Auth::id(),
                'channel' => $data['channel'] ?? 'web',
                'status' => BookingStatus::Draft,
                'currency' => (string) $this->settings->get('currency', 'IDR'),
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount'],
                'fee_total' => $totals['fee'],
                'tax_total' => $totals['tax'],
                'grand_total' => $totals['total'],
                'promo_code' => $data['promo_code'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'notes' => $data['notes'] ?? null,
                'pricing_snapshot' => [
                    'currency' => (string) $this->settings->get('currency', 'IDR'),
                    'totals' => $totals,
                    'items' => array_map(fn ($l) => ['schedule_id' => $l['schedule']->id] + $l['quote']->toArray(), $lines),
                ],
            ]);
            $this->states->initial($booking, 'Booking dibuat');

            foreach ($lines as $line) {
                $booking->items()->create([
                    'service_id' => $line['schedule']->service_id,
                    'schedule_id' => $line['schedule']->id,
                    'quantity' => $line['qty'],
                    'unit_price' => $line['quote']->unitPrice,
                    'line_total' => $line['quote']->total,
                    'price_breakdown' => $line['quote']->toArray(),
                    'participants' => $line['participants'],
                    'inventory_state' => 'held',
                ]);
                $this->inventory->hold($locked[$line['schedule']->id], $line['qty'], $booking->id);
            }

            $booking->expires_at = now()->addMinutes(max(1, $this->settings->int('booking_expiration_minutes', 60)));
            $this->states->transition($booking, BookingStatus::PendingPayment, 'Menunggu pembayaran');

            return $booking;
        });

        AuditLogger::log('booking.created', $booking, [], ['reference' => $booking->reference, 'total' => $booking->grand_total]);
        $this->notifications->bookingCreated($booking);

        $fresh = $booking->fresh(['items', 'customer']);
        $fresh->wasRecentlyCreated = true;

        return $fresh;
    }

    /** Dipanggil oleh PaymentService ketika total terbayar sudah mencukupi. Harus di dalam transaksi. */
    public function confirmPaid(Booking $booking, string $reason = 'Pembayaran lunas'): void
    {
        if ($booking->status === BookingStatus::Confirmed || ! $booking->isFullyPaid()) {
            return;
        }

        foreach ($booking->items()->where('inventory_state', 'held')->get() as $item) {
            $this->inventory->confirm($this->inventory->lock($item->schedule_id), $item->quantity, $booking->id);
            $item->update(['inventory_state' => 'reserved']);
        }
        $this->states->transition($booking, BookingStatus::Confirmed, $reason);

        if ($booking->agent_id && ($agent = Agent::query()->find($booking->agent_id))) {
            Commission::query()->firstOrCreate(['booking_id' => $booking->id], [
                'agent_id' => $agent->id,
                'base_amount' => Money::sub($booking->grand_total, $booking->tax_total),
                'rate' => $agent->commission_rate,
                'amount' => Money::percent(Money::sub($booking->grand_total, $booking->tax_total), $agent->commission_rate),
                'status' => 'pending',
            ]);
        }
    }

    /** Booking yang lewat batas waktu bayar dikembalikan kapasitasnya. Mengembalikan jumlah booking yang kedaluwarsa. */
    public function expireDue(): int
    {
        $count = 0;
        $ids = Booking::query()->where('status', BookingStatus::PendingPayment->value)
            ->whereNotNull('expires_at')->where('expires_at', '<=', now())->pluck('id');

        foreach ($ids as $id) {
            $expired = DB::transaction(function () use ($id) {
                $booking = Booking::query()->lockForUpdate()->find($id);
                // Periksa ulang setelah dikunci: pembayaran bisa masuk bersamaan.
                if (! $booking || $booking->status !== BookingStatus::PendingPayment || $booking->expires_at?->isFuture()) {
                    return false;
                }
                $this->releaseInventory($booking, 'Booking kedaluwarsa');
                $booking->payments()->where('status', 'pending')->update(['status' => 'cancelled']);
                $this->states->transition($booking, BookingStatus::Expired, 'Melewati batas waktu pembayaran', null);

                return true;
            });
            $count += $expired ? 1 : 0;
        }

        return $count;
    }

    /** Lepas seluruh kapasitas booking (held atau reserved). Harus di dalam transaksi. */
    public function releaseInventory(Booking $booking, string $notes): void
    {
        foreach ($booking->items()->orderBy('schedule_id')->get() as $item) {
            $inv = $this->inventory->lock($item->schedule_id);
            match ($item->inventory_state) {
                'held' => $this->inventory->releaseHold($inv, $item->quantity, $booking->id, $notes),
                'reserved' => $this->inventory->releaseReserved($inv, $item->quantity, $booking->id, $notes),
                default => null,
            };
            if (in_array($item->inventory_state, ['held', 'reserved'], true)) {
                $item->update(['inventory_state' => 'released']);
            }
        }
    }

    public function checkIn(Booking $booking, ?User $user = null): void
    {
        DB::transaction(function () use ($booking) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($booking->status === BookingStatus::CheckedIn) {
                return;
            }
            foreach ($booking->items()->where('inventory_state', 'reserved')->orderBy('schedule_id')->get() as $item) {
                $this->inventory->markUsed($this->inventory->lock($item->schedule_id), $item->quantity, $booking->id);
                $item->update(['inventory_state' => 'used']);
            }
            $this->states->transition($booking, BookingStatus::CheckedIn, 'Check-in / tiket divalidasi');
        });
    }

    public function complete(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $this->states->transition($booking, BookingStatus::Completed, 'Layanan selesai');
        });
        AuditLogger::log('booking.completed', $booking);
    }

    private function assertBookable(Schedule $schedule, int $qty): void
    {
        $service = $schedule->service;
        if (! $service->isActive()) {
            throw new DomainException("Layanan {$service->name} tidak aktif.", 'service_inactive');
        }
        if (! $schedule->isBookable()) {
            throw new DomainException('Jadwal tidak tersedia untuk dipesan.', 'schedule_closed');
        }
        if ($qty > $service->max_per_booking) {
            throw new DomainException("Maksimal {$service->max_per_booking} per booking untuk layanan ini.", 'max_per_booking');
        }
    }
}
