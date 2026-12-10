<?php

namespace App\Http\Controllers;

use App\Domain\Reservation\BookingStatus;
use App\Models\Agent;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard berbasis peran. Semua angka berasal dari query nyata, tanpa data statis.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->customer && ! $user->can('bookings.view_all')) {
            return $this->customer($user);
        }
        if ($user->can('finance.view') && ! $user->can('users.view') && ! $user->isSuperAdmin()) {
            return redirect()->route('finance.index');
        }
        if ($user->isSuperAdmin() || $user->can('reports.view')) {
            return $this->executive($user);
        }

        return $this->operator($user);
    }

    private function executive($user)
    {
        $scope = fn () => Booking::query()->visibleTo($user);
        $revenue = BookingStatus::revenueStatuses();
        $counts = $scope()->select('status', DB::raw('count(*) c'))->groupBy('status')->pluck('c', 'status');
        $gross = (float) $scope()->whereIn('status', $revenue)->sum('grand_total');
        $refunded = (float) $scope()->sum('refunded_total');
        $taxes = (float) $scope()->whereIn('status', $revenue)->sum('tax_total');
        $inventory = Inventory::query()->whereHas('schedule', fn ($q) => $q->where('starts_at', '>=', now())->where('status', 'open'));
        $capacity = (clone $inventory)->sum('total_capacity');
        $occupied = (clone $inventory)->sum(DB::raw('held_capacity + reserved_capacity + used_capacity'));

        $days = collect(range(29, 0))->map(fn ($d) => now()->subDays($d)->toDateString());
        $daily = $scope()->where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->select(DB::raw('DATE(created_at) d'), DB::raw('count(*) c'),
                DB::raw("SUM(CASE WHEN status IN ('".implode("','", $revenue)."') THEN grand_total ELSE 0 END) r"))
            ->groupBy('d')->get()->keyBy('d');

        return view('dashboard.executive', [
            'stats' => [
                'total' => $counts->sum(),
                'today' => $scope()->whereDate('created_at', today())->count(),
                'pending' => ($counts[BookingStatus::PendingPayment->value] ?? 0) + ($counts[BookingStatus::PaymentVerification->value] ?? 0),
                'confirmed' => collect($revenue)->sum(fn ($s) => $counts[$s] ?? 0),
                'cancelled' => ($counts[BookingStatus::Cancelled->value] ?? 0) + ($counts[BookingStatus::RefundRequested->value] ?? 0) + ($counts[BookingStatus::Refunded->value] ?? 0),
                'gross' => $gross,
                'net' => $gross - $taxes - $refunded,
                'customers' => Customer::query()->count(),
                'agents' => Agent::query()->count(),
                'available' => (clone $inventory)->sum(DB::raw('total_capacity - held_capacity - reserved_capacity - used_capacity - blocked_capacity')),
                'occupancy' => $capacity > 0 ? round($occupied / $capacity * 100, 1) : 0,
            ],
            'chart' => [
                'labels' => $days->map(fn ($d) => date('d M', strtotime($d)))->values(),
                'bookings' => $days->map(fn ($d) => (int) ($daily[$d]->c ?? 0))->values(),
                'revenue' => $days->map(fn ($d) => (float) ($daily[$d]->r ?? 0))->values(),
            ],
            'topServices' => DB::table('booking_items')->join('bookings', 'bookings.id', '=', 'booking_items.booking_id')
                ->join('services', 'services.id', '=', 'booking_items.service_id')
                ->whereIn('bookings.status', $revenue)
                ->when($user->isBranchScoped(), fn ($q) => $q->where('bookings.branch_id', $user->branch_id))
                ->select('services.name', DB::raw('SUM(booking_items.quantity) qty'), DB::raw('SUM(booking_items.line_total) total'))
                ->groupBy('services.name')->orderByDesc('total')->limit(5)->get(),
            'branches' => DB::table('bookings')->leftJoin('branches', 'branches.id', '=', 'bookings.branch_id')
                ->whereIn('bookings.status', $revenue)
                ->when($user->isBranchScoped(), fn ($q) => $q->where('bookings.branch_id', $user->branch_id))
                ->select(DB::raw("COALESCE(branches.name, 'Tanpa cabang') name"), DB::raw('count(*) c'), DB::raw('SUM(grand_total) total'))
                ->groupBy('branches.name')->orderByDesc('total')->get(),
            'recent' => $scope()->with('customer')->latest('id')->limit(8)->get(),
            'activity' => AuditLog::query()->with('user')->latest('id')->limit(8)->get(),
        ]);
    }

    private function operator($user)
    {
        $scope = fn () => Booking::query()->visibleTo($user);

        return view('dashboard.operator', [
            'stats' => [
                'new' => $scope()->whereDate('created_at', today())->count(),
                'pending_verification' => Payment::query()->where('status', Payment::STATUS_AWAITING_VERIFICATION)
                    ->whereIn('booking_id', $scope()->select('id'))->count(),
                'to_ticket' => $scope()->where('status', BookingStatus::Confirmed->value)->count(),
                'refunds' => Refund::query()->where('status', 'requested')->whereIn('booking_id', $scope()->select('id'))->count(),
                'today_service' => $scope()->whereHas('items.schedule', fn ($q) => $q->whereDate('starts_at', today()))
                    ->whereIn('status', [BookingStatus::Ticketed->value, BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value])->count(),
            ],
            'today' => $scope()->with(['customer', 'items.schedule.service'])
                ->whereHas('items.schedule', fn ($q) => $q->whereDate('starts_at', today()))
                ->whereNotIn('status', [BookingStatus::Expired->value])->limit(20)->get(),
            'tasks' => $scope()->with('customer')->whereIn('status', [BookingStatus::PaymentVerification->value, BookingStatus::Confirmed->value, BookingStatus::RefundRequested->value])
                ->latest('updated_at')->limit(15)->get(),
        ]);
    }

    private function customer($user)
    {
        $customer = $user->customer;
        $bookings = Booking::query()->where('customer_id', $customer->id);

        return view('dashboard.customer', [
            'customer' => $customer,
            'bookings' => (clone $bookings)->with('items.schedule.service')->latest('id')->limit(10)->get(),
            'tickets' => Ticket::query()->whereIn('booking_id', (clone $bookings)->select('id'))->where('status', 'issued')->with('item.schedule.service')->latest('id')->limit(10)->get(),
            'payments' => Payment::query()->whereIn('booking_id', (clone $bookings)->select('id'))->latest('id')->limit(10)->get(),
            'stats' => [
                'active' => (clone $bookings)->whereIn('status', [BookingStatus::PendingPayment->value, BookingStatus::PaymentVerification->value, BookingStatus::Confirmed->value, BookingStatus::Ticketed->value])->count(),
                'completed' => (clone $bookings)->where('status', BookingStatus::Completed->value)->count(),
                'spent' => (float) (clone $bookings)->sum('paid_total') - (float) (clone $bookings)->sum('refunded_total'),
            ],
        ]);
    }
}
