<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class SloConfiguration extends Model
{
    protected $table = 'slo_configurations';

    protected $fillable = [
        'procedure_type',
        'urgency_level',
        'target_hours',
        'warning_threshold_pct',
        'description',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'target_hours'          => 'integer',
        'warning_threshold_pct' => 'integer',
        'is_active'             => 'boolean',
    ];

    // Label tampilan prosedur
    public static array $procedureLabels = [
        'perbaikan'   => 'Perbaikan',
        'pengadaan'   => 'Pengadaan',
        'mutasi'      => 'Mutasi',
        'pemutihan'   => 'Pemutihan',
        'pemeliharaan'=> 'Pemeliharaan',
    ];

    // Label tampilan urgensi
    public static array $urgencyLabels = [
        'tinggi_darurat' => '🔴 Darurat',
        'sedang'         => '🟡 Sedang',
        'rendah'         => '🟢 Rendah',
    ];

    // Scope hanya konfigurasi aktif
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // Cache per-request agar pengecekan batch (Dashboard/Notifikasi/List) tidak memicu N+1 query
    protected static ?array $thresholdCache = null;

    // Helper: dapatkan target jam untuk kombinasi procedure + urgency
    public static function getTargetHours(string $procedureType, string $urgencyLevel): ?int
    {
        if (!Schema::hasTable('slo_configurations')) {
            return null;
        }

        $config = static::active()
            ->where('procedure_type', $procedureType)
            ->where('urgency_level', $urgencyLevel)
            ->first();

        return $config?->target_hours;
    }

    /**
     * Ambil peta warning_threshold_pct seluruh konfigurasi [proc|urgency => pct].
     */
    public static function getWarningThresholdMap(): array
    {
        if (static::$thresholdCache === null) {
            if (!Schema::hasTable('slo_configurations')) {
                static::$thresholdCache = [];
            } else {
                static::$thresholdCache = static::query()
                    ->get(['procedure_type', 'urgency_level', 'warning_threshold_pct'])
                    ->mapWithKeys(fn ($c) => ["{$c->procedure_type}|{$c->urgency_level}" => (int) $c->warning_threshold_pct])
                    ->all();
            }
        }

        return static::$thresholdCache;
    }

    /**
     * Ambil warning_threshold_pct untuk kombinasi prosedur & urgensi (default 75).
     */
    public static function getWarningThreshold(string $procedureType, string $urgencyLevel): int
    {
        $map = static::getWarningThresholdMap();
        return $map["{$procedureType}|{$urgencyLevel}"] ?? 75;
    }

    /**
     * Reset cache internal setelah update master SLO.
     */
    public static function clearCache(): void
    {
        static::$thresholdCache = null;
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
