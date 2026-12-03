<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotification extends Model
{
    protected $table = 'user_notifications';

    protected $fillable = [
        'user_id',
        'ticket_id',
        'ticket_code',
        'ticket_title',
        'actor_id',
        'actor_name',
        'actor_role',
        'event_type',
        'severity',
        'title',
        'action_summary',
        'status_from',
        'status_to',
        'message',
        'movement_notes',
        'slo_snapshot_label',
        'route',
        'is_seen',
        'read_at',
    ];

    protected $casts = [
        'is_seen' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
