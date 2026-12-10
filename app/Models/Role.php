<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const SUPER_ADMIN = 'super-admin';

    public const ADMINISTRATOR = 'administrator';

    public const MANAGER = 'manager';

    public const RESERVATION_OFFICER = 'reservation-officer';

    public const TICKETING_OFFICER = 'ticketing-officer';

    public const FINANCE_OFFICER = 'finance-officer';

    public const CASHIER = 'cashier';

    public const CUSTOMER_SERVICE = 'customer-service';

    public const AGENT = 'agent';

    public const PARTNER = 'partner';

    public const CUSTOMER = 'customer';

    protected $fillable = ['name', 'slug', 'description', 'is_system'];

    protected $casts = ['is_system' => 'boolean'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles');
    }

    public function isSuperAdmin(): bool
    {
        return $this->slug === self::SUPER_ADMIN;
    }
}
