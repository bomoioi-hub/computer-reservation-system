<?php

namespace App\Models;

use App\Domain\Reservation\BookingStatus;
use App\Domain\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'reference', 'customer_id', 'agent_id', 'branch_id', 'created_by', 'channel', 'status', 'currency',
        'subtotal', 'discount_total', 'fee_total', 'tax_total', 'grand_total', 'paid_total', 'refunded_total',
        'pricing_snapshot', 'promo_code', 'idempotency_key', 'notes', 'expires_at', 'confirmed_at',
        'cancelled_at', 'completed_at',
    ];

    protected $casts = [
        'status' => BookingStatus::class,
        'pricing_snapshot' => 'array',
        'expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'completed_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'fee_total' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_total' => 'decimal:2',
        'refunded_total' => 'decimal:2',
    ];

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function cancellation(): HasOne
    {
        return $this->hasOne(Cancellation::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function reschedules(): HasMany
    {
        return $this->hasMany(Reschedule::class);
    }

    public function commission(): HasOne
    {
        return $this->hasOne(Commission::class);
    }

    public function outstanding(): string
    {
        return Money::max0(Money::sub($this->grand_total, $this->paid_total));
    }

    public function isFullyPaid(): bool
    {
        return Money::cmp($this->paid_total, $this->grand_total) >= 0;
    }

    public function refundableBalance(): string
    {
        return Money::sub($this->paid_total, $this->refunded_total);
    }

    /** Batasi query sesuai hak akses data user (cabang / customer / agent). */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin() || $user->hasPermission('bookings.view_all')) {
            return $user->isBranchScoped() ? $query->where('branch_id', $user->branch_id) : $query;
        }

        if ($user->customer) {
            return $query->where('customer_id', $user->customer->id);
        }

        if ($user->agent) {
            return $query->where('agent_id', $user->agent->id);
        }

        return $user->branch_id ? $query->where('branch_id', $user->branch_id) : $query->whereRaw('1 = 0');
    }
}
