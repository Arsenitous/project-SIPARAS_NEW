<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SloConfiguration extends Model
{
    protected $table = 'slo_configurations';

    protected $fillable = [
        'procedure_type',
        'urgency_level',
        'target_hours',
        'asp_target_hours',
        'kd_target_hours',
        'revision_target_hours',
        'description',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'target_hours'          => 'integer',
        'asp_target_hours'      => 'integer',
        'kd_target_hours'       => 'integer',
        'revision_target_hours' => 'integer',
        'is_active'             => 'boolean',
    ];

    public static array $procedureLabels = [
        'perbaikan'    => 'Perbaikan',
        'pengadaan'    => 'Pengadaan',
        'mutasi'       => 'Mutasi',
        'pemutihan'    => 'Pemutihan',
        'pemeliharaan' => 'Pemeliharaan',
    ];

    public static array $urgencyLabels = [
        'tinggi_darurat' => '🔴 Darurat',
        'sedang'         => '🟡 Sedang',
        'rendah'         => '🟢 Rendah',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Ambil target jam SLO untuk tangan/tahap tertentu berdasarkan konfigurasi aktif.
     * stageKey: asp_review | kd_approval | applicant_revision | direct_kd
     */
    public static function getStageTargetHours(string $procedureType, string $urgencyLevel, string $stageKey): ?int
    {
        if (!Schema::hasTable('slo_configurations')) {
            return null;
        }

        $config = static::active()
            ->where('procedure_type', $procedureType)
            ->where('urgency_level', $urgencyLevel)
            ->first();

        if (!$config) {
            return null;
        }

        return match ($stageKey) {
            'asp_review'         => (int) $config->asp_target_hours,
            'kd_approval'        => (int) $config->kd_target_hours,
            'applicant_revision' => (int) $config->revision_target_hours,
            'direct_kd'          => (int) $config->kd_target_hours,
            default              => (int) $config->target_hours,
        };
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
