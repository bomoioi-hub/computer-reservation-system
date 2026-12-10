<?php

namespace App\Domain\Refund;

use App\Domain\Inventory\InventoryService;
use App\Domain\Reservation\BookingStateMachine;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Support\AuditLogger;
use App\Domain\Support\DomainException;
use App\Domain\Support\Money;
use App\Domain\Support\SettingsService;
use App\Domain\Ticketing\TicketService;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Reschedule;
use App\Models\Schedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Reschedule ke jadwal lain pada layanan yang sama dengan kebijakan "harga terkunci":
 * harga satuan mengikuti snapshot saat booking. Biaya reschedule (jika diatur) menambah tagihan.
 * Bila booking sudah bertiket, tiket lama dibatalkan dan booking kembali ke Confirmed untuk diterbitkan ulang.
 */
class RescheduleService
{
    private const ALLOWED = [BookingStatus::PendingPayment, BookingStatus::Confirmed, BookingStatus::Ticketed];

    public function __construct(
        private InventoryService $inventory,
        private BookingStateMachine $states,
        private TicketService $tickets,
        private SettingsService $settings,
    ) {}

    public function reschedule(Booking $booking, BookingItem $item, Schedule $target, ?string $reason = null): Reschedule
    {
        $record = DB::transaction(function () use ($booking, $item, $target, $reason) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $item = BookingItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($item->booking_id !== $booking->id) {
                throw new DomainException('Item tidak termasuk dalam booking ini.', 'invalid_item');
            }
            if (! in_array($booking->status, self::ALLOWED, true)) {
                throw new DomainException('Booking dengan status '.$booking->status->label().' tidak dapat di-reschedule.', 'not_reschedulable');
            }
            if ($target->id === $item->schedule_id) {
                throw new DomainException('Jadwal tujuan sama dengan jadwal saat ini.', 'same_schedule');
            }
            if ($target->service_id !== $item->service_id) {
                throw new DomainException('Reschedule hanya dapat dilakukan ke jadwal pada layanan yang sama.', 'different_service');
            }
            if (! $target->isBookable()) {
                throw new DomainException('Jadwal tujuan tidak tersedia.', 'schedule_closed');
            }

            // Kunci kedua inventori berurutan untuk mencegah deadlock.
            $ids = [$item->schedule_id, $target->id];
            sort($ids);
            $locks = [];
            foreach ($ids as $id) {
                $locks[$id] = $this->inventory->lock($id);
            }
            $from = $locks[$item->schedule_id];
            $to = $locks[$target->id];

            if ($item->inventory_state === 'held') {
                $this->inventory->hold($to, $item->quantity, $booking->id);
                $this->inventory->releaseHold($from, $item->quantity, $booking->id, 'Reschedule');
            } elseif ($item->inventory_state === 'reserved') {
                $this->inventory->reserveDirect($to, $item->quantity, $booking->id);
                $this->inventory->releaseReserved($from, $item->quantity, $booking->id, 'Reschedule');
            } else {
                throw new DomainException('Kapasitas item ini sudah digunakan atau dilepas.', 'invalid_item_state');
            }

            $fee = Money::add($this->settings->get('reschedule_fee', 0));
            $record = Reschedule::query()->create([
                'booking_id' => $booking->id, 'booking_item_id' => $item->id,
                'from_schedule_id' => $item->schedule_id, 'to_schedule_id' => $target->id,
                'fee' => $fee, 'reason' => $reason, 'status' => 'completed', 'processed_by' => Auth::id(),
            ]);
            $item->update(['schedule_id' => $target->id]);

            if (Money::cmp($fee, '0') > 0) {
                $booking->fee_total = Money::add($booking->fee_total, $fee);
                $booking->grand_total = Money::add($booking->grand_total, $fee);
                $booking->save();
            }

            if ($booking->status === BookingStatus::Ticketed) {
                $this->tickets->cancelAll($booking, $item->id);
                $this->states->transition($booking, BookingStatus::Confirmed, 'Reschedule: tiket perlu diterbitkan ulang');
            }

            return $record;
        });

        AuditLogger::log('booking.rescheduled', $booking, ['schedule_id' => $record->from_schedule_id], ['schedule_id' => $record->to_schedule_id]);

        return $record;
    }
}
