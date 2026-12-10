<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Refund\CancellationService;
use App\Domain\Refund\RefundService;
use App\Domain\Refund\RescheduleService;
use App\Domain\Reservation\ReservationService;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::query()->visibleTo($request->user())->with(['customer', 'items.service', 'items.schedule'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')->paginate(min(100, (int) $request->input('per_page', 20)));

        return BookingResource::collection($bookings);
    }

    /**
     * POST /api/v1/bookings — header `Idempotency-Key` WAJIB agar retry tidak membuat booking ganda.
     */
    public function store(Request $request, ReservationService $reservations)
    {
        $key = $request->header('Idempotency-Key');
        if (! $key || strlen($key) > 100) {
            return response()->json(['error' => ['code' => 'idempotency_key_required', 'message' => 'Header Idempotency-Key wajib (maks 100 karakter).']], 400);
        }
        $user = $request->user();
        $data = $request->validate([
            'customer_id' => [$user->customer ? 'nullable' : 'required', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.schedule_id' => ['required', 'exists:schedules,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.participants' => ['nullable', 'array'],
            'items.*.participants.*.name' => ['nullable', 'string', 'max:120'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $customerId = ($user->customer && ! $user->can('customers.view')) ? $user->customer->id : ($data['customer_id'] ?? $user->customer?->id);

        $booking = $reservations->create([
            'customer_id' => $customerId, 'agent_id' => $user->agent?->id, 'branch_id' => $user->branch_id,
            'channel' => 'api', 'items' => $data['items'], 'promo_code' => $data['promo_code'] ?? null, 'notes' => $data['notes'] ?? null,
        ], 'api:'.$user->id.':'.$key);

        return (new BookingResource($booking->load(['customer', 'items.service', 'items.schedule'])))->response()->setStatusCode($booking->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Booking $booking)
    {
        $this->authorizeBooking($booking);

        return new BookingResource($booking->load(['customer', 'items.service', 'items.schedule', 'payments', 'tickets', 'vouchers', 'histories', 'refunds']));
    }

    public function cancel(Request $request, Booking $booking, CancellationService $service)
    {
        $this->authorizeBooking($booking);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $cancellation = $service->cancel($booking, $data['reason']);

        return response()->json(['data' => ['reference' => $booking->reference, 'status' => 'cancelled', 'refundable_amount' => $cancellation->refundable_amount]]);
    }

    public function reschedule(Request $request, Booking $booking, RescheduleService $service)
    {
        $this->authorizeBooking($booking);
        $data = $request->validate([
            'booking_item_id' => ['required', Rule::exists('booking_items', 'id')->where('booking_id', $booking->id)],
            'schedule_id' => ['required', 'exists:schedules,id'], 'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $record = $service->reschedule($booking, BookingItem::query()->findOrFail($data['booking_item_id']), Schedule::query()->findOrFail($data['schedule_id']), $data['reason'] ?? null);

        return response()->json(['data' => ['reschedule_id' => $record->id, 'fee' => $record->fee, 'booking' => new BookingResource($booking->fresh(['items.schedule', 'items.service', 'customer']))]]);
    }

    public function refund(Request $request, Booking $booking, RefundService $service)
    {
        $this->authorizeBooking($booking);
        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:1'], 'reason' => ['nullable', 'string', 'max:255']]);
        $refund = $service->request($booking, isset($data['amount']) ? (string) $data['amount'] : null, $data['reason'] ?? null);

        return response()->json(['data' => $refund->only(['reference', 'status', 'amount_requested'])], 201);
    }
}
