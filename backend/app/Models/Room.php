<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use HasFactory, SoftDeletes;

    public const PRESET_ORIGINS = [
        'Gedung Utama',
        'Gedung A',
        'Gedung B',
        'Gedung Barat',
        'Gedung Timur',
        'Area Depan / Gerbang',
        'Area Tengah / Selasar Utama',
        'Area Belakang / Lapangan',
        'Area Parkir',
    ];

    protected $fillable = [
        'unit_id',
        'area_category',
        'origin_location',
        'is_custom_origin',
        'name',
        'floor_level',
        'notes',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_custom_origin' => 'boolean',
        'is_active'        => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'room_id');
    }

    public function targetTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'target_room_id');
    }

    public function preventiveSchedules(): HasMany
    {
        return $this->hasMany(PreventiveSchedule::class, 'room_id');
    }

    /**
     * Validasi & resolusi pilihan ruangan (Terdaftar vs Di Luar Ruangan Terdaftar / Lain-lain).
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public static function resolveSelection(
        int $unitId,
        ?int $roomId,
        bool $isCustom,
        ?string $customLocationName,
        string $roomField = 'room_id',
        string $nameField = 'location_name',
        string $label = 'Ruangan / Lokasi',
    ): array {
        if ($isCustom) {
            $cleanName = trim((string) $customLocationName);
            if ($cleanName === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $nameField => ["{$label} wajib diketik manual saat memilih Di Luar Ruangan Terdaftar (Lain-lain)."],
                ]);
            }

            return [
                'room_id'            => null,
                'is_custom_location' => true,
                'location_name'      => mb_strimwidth($cleanName, 0, 150, ''),
                'room'               => null,
            ];
        }

        if (!$roomId) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $roomField => ["Silakan pilih {$label} terdaftar atau aktifkan opsi Di Luar Ruangan Terdaftar (Lain-lain)."],
            ]);
        }

        $room = self::find($roomId);
        if (!$room) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $roomField => ["{$label} tidak ditemukan pada Master Data Ruangan."],
            ]);
        }
        if ((int) $room->unit_id !== $unitId) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $roomField => ["{$label} yang dipilih bukan milik unit kerja yang dipilih."],
            ]);
        }
        if (!$room->is_active) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $roomField => ["{$label} sedang berstatus nonaktif di Master Data."],
            ]);
        }

        return [
            'room_id'            => $room->id,
            'is_custom_location' => false,
            'location_name'      => $room->name,
            'room'               => $room,
        ];
    }
}
