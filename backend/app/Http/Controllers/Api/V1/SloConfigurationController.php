<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SloConfiguration;
use Illuminate\Http\Request;

class SloConfigurationController extends Controller
{
    /**
     * GET /api/v1/master/slos
     * Daftar semua konfigurasi SLO (semua role yang terauth bisa baca).
     */
    public function index(Request $request)
    {
        $configs = SloConfiguration::orderByRaw("FIELD(procedure_type, 'perbaikan','pengadaan','mutasi','pemutihan','pemeliharaan')")
            ->orderByRaw("FIELD(urgency_level, 'tinggi_darurat','sedang','rendah')")
            ->get()
            ->map(function ($cfg) {
                return [
                    'id'                   => $cfg->id,
                    'procedure_type'       => $cfg->procedure_type,
                    'procedure_label'      => SloConfiguration::$procedureLabels[$cfg->procedure_type] ?? $cfg->procedure_type,
                    'urgency_level'        => $cfg->urgency_level,
                    'urgency_label'        => SloConfiguration::$urgencyLabels[$cfg->urgency_level] ?? $cfg->urgency_level,
                    'target_hours'         => $cfg->target_hours,
                    'target_days'          => round($cfg->target_hours / 24, 1),
                    'warning_threshold_pct'=> $cfg->warning_threshold_pct,
                    'description'          => $cfg->description,
                    'is_active'            => $cfg->is_active,
                    'updated_at'           => $cfg->updated_at?->toISOString(),
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $configs,
        ]);
    }

    /**
     * PUT /api/v1/master/slos/{id}
     * Update konfigurasi SLO (kd_sarpras, admin_sarpras, superadmin).
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'target_hours'          => 'sometimes|required|integer|min:1|max:8760',
            'warning_threshold_pct' => 'sometimes|required|integer|min:1|max:99',
            'description'           => 'sometimes|nullable|string|max:255',
            'is_active'             => 'sometimes|boolean',
        ], [
            'target_hours.min'          => 'Target minimal 1 jam.',
            'target_hours.max'          => 'Target maksimal 8760 jam (1 tahun).',
            'warning_threshold_pct.min' => 'Threshold peringatan minimal 1%.',
            'warning_threshold_pct.max' => 'Threshold peringatan maksimal 99%.',
        ]);

        $config = SloConfiguration::findOrFail($id);

        $config->update([
            'target_hours'          => $request->input('target_hours', $config->target_hours),
            'warning_threshold_pct' => $request->input('warning_threshold_pct', $config->warning_threshold_pct),
            'description'           => $request->input('description', $config->description),
            'is_active'             => $request->input('is_active', $config->is_active),
            'updated_by'            => $request->user()->id,
        ]);

        SloConfiguration::clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi SLO berhasil diperbarui.',
            'data'    => [
                'id'                    => $config->id,
                'procedure_type'        => $config->procedure_type,
                'procedure_label'       => SloConfiguration::$procedureLabels[$config->procedure_type] ?? $config->procedure_type,
                'urgency_level'         => $config->urgency_level,
                'urgency_label'         => SloConfiguration::$urgencyLabels[$config->urgency_level] ?? $config->urgency_level,
                'target_hours'          => $config->target_hours,
                'target_days'           => round($config->target_hours / 24, 1),
                'warning_threshold_pct' => $config->warning_threshold_pct,
                'description'           => $config->description,
                'is_active'             => $config->is_active,
                'updated_at'            => $config->updated_at?->toISOString(),
            ],
        ]);
    }

    /**
     * PATCH /api/v1/master/slos/{id}/toggle-active
     * Toggle status aktif/nonaktif konfigurasi SLO.
     */
    public function toggleActive(Request $request, $id)
    {
        $config = SloConfiguration::findOrFail($id);
        $config->update([
            'is_active'  => !$config->is_active,
            'updated_by' => $request->user()->id,
        ]);

        SloConfiguration::clearCache();

        $status = $config->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'success'   => true,
            'message'   => "Konfigurasi SLO berhasil {$status}.",
            'is_active' => $config->is_active,
        ]);
    }
}
