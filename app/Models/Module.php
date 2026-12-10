<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $fillable = ['code', 'name', 'description', 'type', 'status', 'is_enabled', 'is_required', 'version'];

    protected $casts = ['is_enabled' => 'boolean', 'is_required' => 'boolean'];

    public function isActive(): bool
    {
        return $this->status === 'installed' && $this->is_enabled;
    }
}
