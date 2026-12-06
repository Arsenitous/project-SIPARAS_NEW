<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BastDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'bast_type',
        'handover_date',
        'executor_or_vendor_name',
        'is_executor_manual',
        'actual_cost',
        'work_details',
        'result_status',
        'actual_salvage_value',
        'disposal_recipient',
        'general_notes',
        'location_override',
        'items_snapshot',
        'scan_document_path',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'handover_date'        => 'date:Y-m-d',
        'actual_cost'          => 'decimal:2',
        'actual_salvage_value' => 'decimal:2',
        'items_snapshot'       => 'array',
        'is_executor_manual'   => 'boolean',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Tentukan apakah pelaksana BAST merupakan tim internal Sarpras (tanpa vendor eksternal / PO).
     */
    public static function isInternalExecutorName(?string $name): bool
    {
        return in_array(strtolower(trim((string) ($name ?? ''))), [
            '', 'tim internal sarpras', 'internal', 'internal sarpras',
        ], true);
    }
}
