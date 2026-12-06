<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id', 'unit_id', 'vendor_id', 'year', 'sequence_number',
        'po_number', 'vendor_name_snapshot', 'vendor_pic_snapshot',
        'vendor_phone_snapshot', 'vendor_address_snapshot',
        'is_incidental_vendor', 'is_new_vendor_proposal', 'proposed_vendor_specialty',
        'subtotal', 'discount_amount', 'ppn_percent', 'ppn_amount', 'grand_total', 'terbilang_text',
        'notes', 'po_status', 'scan_document_path', 'created_by', 'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'is_incidental_vendor' => 'boolean',
        'is_new_vendor_proposal' => 'boolean',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'ppn_percent' => 'decimal:2',
        'ppn_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'notes' => 'array',
        'approved_at' => 'datetime',
    ];

    public const ROMAN_MONTHS = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    public static function toRomanMonth(int $month): string
    {
        return self::ROMAN_MONTHS[$month]
            ?? throw new \InvalidArgumentException("Bulan tidak valid untuk format Romawi: {$month}");
    }

    /**
     * Format resmi nomor PO YGPKB: [Nomor]/PO/YGPKB/[Romawi Bulan]/[Tahun]
     * Contoh: 001/PO/YGPKB/XII/2026 atau 1161/PO/YGPKB/VI/2026.
     */
    public static function formatPoNumber(int $sequence, int $month, int $year): string
    {
        $romanMonth = self::toRomanMonth($month);

        return sprintf('%03d/PO/YGPKB/%s/%d', $sequence, $romanMonth, $year);
    }

    public function ticket(): BelongsTo { return $this->belongsTo(Ticket::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    
    public function items(): HasMany { return $this->hasMany(PoItem::class, 'purchase_order_id'); }
}
