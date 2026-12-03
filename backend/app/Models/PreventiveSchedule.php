<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PreventiveSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit_id',
        'room_id',
        'is_custom_location',
        'location_name',
        'facility_name',
        'quantity',
        'unit_metric',
        'estimated_cost',
        'service_scope',
        'inventory_code',
        'frequency_months',
        'last_service_date',
        'default_vendor_id',
        'is_active',
    ];

    protected $casts = [
        'is_custom_location' => 'boolean',
        'quantity'           => 'integer',
        'estimated_cost'     => 'float',
        'frequency_months'   => 'integer',
        'last_service_date'  => 'date',
        'next_due_date'      => 'date',
        'is_active'          => 'boolean',
    ];

    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class, 'room_id'); }
    public function defaultVendor(): BelongsTo { return $this->belongsTo(Vendor::class, 'default_vendor_id'); }
    public function tickets(): HasMany { return $this->hasMany(Ticket::class, 'preventive_schedule_id'); }
    public function latestTicket(): HasOne { return $this->hasOne(Ticket::class, 'preventive_schedule_id')->latestOfMany(); }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
