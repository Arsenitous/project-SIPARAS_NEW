<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketSloStage extends Model
{
    protected $table = 'ticket_slo_stages';

    protected $fillable = [
        'ticket_id',
        'stage_key',
        'holder_role',
        'holder_user_id',
        'target_hours',
        'started_at',
        'deadline_at',
        'completed_at',
        'action_taken',
        'outcome',
    ];

    protected $casts = [
        'target_hours' => 'integer',
        'started_at'   => 'datetime',
        'deadline_at'  => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function holderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'holder_user_id');
    }
}
