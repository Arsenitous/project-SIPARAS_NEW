<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;
    
    protected $fillable = [
        'module',
        'record_id',
        'user_id',
        'role',
        'action',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Pastikan created_at dari MySQL CURRENT_TIMESTAMP (WIB) dikonversi
     * dengan benar ke timezone aplikasi tanpa pergeseran ganda.
     */
    public function getCreatedAtAttribute($value)
    {
        return $value ? \Carbon\Carbon::parse($value, 'Asia/Jakarta') : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
