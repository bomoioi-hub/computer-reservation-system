<?php

namespace App\Http\Controllers;

use App\Domain\Payment\PaymentGatewayManager;
use App\Domain\Pricing\PricingEngine;
use App\Domain\Refund\CancellationService;
use App\Domain\Refund\RefundService;
use App\Domain\Refund\RescheduleService;
use App\Domain\Reservation\BookingStatus;
use App\Domain\Reservation\ReservationService;
use App\Domain\Support\SettingsService;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $bookings = Booking::query()->visibleTo($user)->with(['customer', 'items.service'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', '%'.$request->q.'%')
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$request->q.'%'))))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->latest('id')->paginate(20)->withQueryString();

        return view('bookings.index', ['bookings' => $bookings, 'statuses' => BookingStatus::cases()]);
    }

    /** Langkah 1–3 siklus: cari layanan, cek ketersediaan, pilih. */
    public function create(Request $request)
    {
        $schedules = Schedule::query()->with(['service.category', 'inventory', 'location'])
            ->where('status', 'open')->where('starts_at', '>', now())
            ->whereHas('service', fn ($q) => $q->where('status', 'active')
                ->when($request->filled('category'), fn ($x) => $x->where('service_category_id', $request->category))
                ->when($request->filled('service'), fn ($x) => $x->where('id', $request->service)))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('starts_at', $request->date))
            ->orderBy('starts_at')->limit(60)->get()
            ->filter(fn ($s) => $s->inventory && $s->inventory->available() >= max(1, (int) $request->input('qty', 1)));

        $user = $request->user();

        return view('bookings.create', [
            'schedules' => $schedules,
            'categories' => ServiceCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'services' => Service::query()->where('status', 'active')->orderBy('name')->get(),
            'selected' => $request->filled('schedule') ? Schedule::query()->with(['service', 'inventory'])->find($request->schedule) : null,
            'customers' => $user->customer && ! $user->can('customers.view') ? collect([$user->customer]) : Customer::query()->where('status', 'active')->orderBy('name')->limit(500)->get(),
            'agents' => $user->can('agents.view') ? Agent::query()->where('status', 'active')->orderBy('name')->get() : collect(),
        ]);
    }

    /** Langkah 4: hitung harga (AJAX). */
    public function quote(Request $request, PricingEngine $pricing)
    {
        $data = $request->validate([
            'schedule_id' => ['required', 'exists:schedules,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ]);
        $schedule = Schedule::query()->with(['service', 'inventory'])->findOrFail($data['schedule_id']);

        return response()->json($pricing->quote($schedule, (int) $data['quantity'], $data['promo_code'] ?? null)->toArray()
            + ['available' => $schedule->inventory?->available() ?? 0]);
    }

    /** Langkah 5–7: data pelanggan, buat booking, nomor referensi. */
    public function store(Request $request, ReservationService $reservations)
    {
        $user = $request->user();
        $data = $request->validate([
            'schedule_id' => ['required', 'exists:schedules,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'new_customer_name' => ['nullable', 'required_without:customer_id', 'string', 'max:120'],
            'new_customer_email' => ['nullable', 'email', 'max:150'],
            'new_customer_phone' => ['nullable', 'string', 'max:30'],
            'participants' => ['nullable', 'array'],
            'participants.*.name' => ['nullable', 'string', 'max:120'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'agent_id' => ['nullable', 'exists:agents,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        // Customer hanya boleh memesan untuk dirinya sendiri; agent otomatis tercatat sebagai agen.
        if ($user->customer && ! $user->can('customers.view')) {
            $customerId = $user->customer->id;
        } elseif (! empty($data['customer_id'])) {
            $customerId = (int) $data['customer_id'];
        } else {
            abort_unless($user->can('customers.manage'), 403);
            $customerId = Customer::query()->create([
                'code' => 'CUS-'.strtoupper(Str::random(6)), 'name' => $data['new_customer_name'],
                'email' => $data['new_customer_email'] ?? null, 'phone' => $data['new_customer_phone'] ?? null,
            ])->id;
        }
        $agentId = $user->agent?->id ?? ($user->can('agents.view') ? ($data['agent_id'] ?? null) : null);

        $booking = $reservations->create([
            'customer_id' => $customerId,
            'agent_id' => $agentId,
            'branch_id' => $user->branch_id,
            'channel' => $user->agent ? 'agent' : ($user->customer ? 'web' : 'counter'),
            'promo_code' => $data['promo_code'] ?? null,
            'notes' => $data['notes'] ?? null,
            'items' => [[
                'schedule_id' => (int) $data['schedule_id'],
                'quantity' => (int) $data['quantity'],
                'participants' => array_values(array_filter($data['participants'] ?? [], fn ($p) => ! empty($p['name']))) ?: null,
            ]],
        ], 'web:'.$user->id.':'.$data['idempotency_key']);

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking '.$booking->reference.' berhasil dibuat. Silakan lanjutkan pembayaran.');
    }

    public function show(Booking $booking, PaymentGatewayManager $gateways, RefundService $refunds)
    {
        $this->authorizeBooking($booking);
        $booking->load(['customer', 'agent', 'branch', 'creator', 'items.service', 'items.schedule.inventory', 'histories.user',
            'payments.verifications', 'tickets', 'vouchers', 'cancellation', 'refunds', 'reschedules.fromSchedule', 'reschedules.toSchedule', 'commission']);

        $alternatives = Schedule::query()->with('inventory')
            ->whereIn('service_id', $booking->items->pluck('service_id'))
            ->where('status', 'open')->where('starts_at', '>', now())
            ->whereNotIn('id', $booking->items->pluck('schedule_id'))->orderBy('starts_at')->limit(30)->get();

        return view('bookings.show', [
            'booking' => $booking,
            'methods' => $gateways->enabledMethods(),
            'gateways' => $gateways,
            'alternatives' => $alternatives,
            'refundable' => $booking->status === BookingStatus::Cancelled ? $refunds->remainingRefundable($booking) : '0',
        ]);
    }

    public function cancel(Request $request, Booking $booking, CancellationService $cancellations)
    {
        $this->authorizeBooking($booking);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $user = $request->user();
        // Customer hanya boleh membatalkan sendiri bila diizinkan pengaturan dan booking belum dibayar.
        if ($user->customer && ! $user->can('bookings.view_all')) {
            abort_unless(app(SettingsService::class)->bool('allow_customer_cancel'), 403);
            abort_unless(in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::PaymentVerification, BookingStatus::Confirmed, BookingStatus::Ticketed], true), 403);
        }
        $cancellations->cancel($booking, $data['reason']);

        return back()->with('success', 'Booking dibatalkan. Kapasitas telah dikembalikan.');
    }

    public function reschedule(Request $request, Booking $booking, RescheduleService $service)
    {
        $this->authorizeBooking($booking);
        $data = $request->validate([
            'booking_item_id' => ['required', Rule::exists('booking_items', 'id')->where('booking_id', $booking->id)],
            'schedule_id' => ['required', 'exists:schedules,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $service->reschedule($booking, BookingItem::query()->findOrFail($data['booking_item_id']), Schedule::query()->findOrFail($data['schedule_id']), $data['reason'] ?? null);

        return back()->with('success', 'Reschedule berhasil.');
    }

    public function complete(Booking $booking, ReservationService $reservations)
    {
        $this->authorizeBooking($booking);
        $reservations->complete($booking);

        return back()->with('success', 'Booking ditandai selesai.');
    }
}
