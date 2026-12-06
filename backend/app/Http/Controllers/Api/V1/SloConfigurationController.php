<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SloConfiguration;
use Illuminate\Http\Request;

class SloConfigurationController extends Controller
{
    /**
     * GET /api/v1/master/slos
     * Daftar semua konfigurasi SLO per tangan (semua role yang terauth bisa baca).
     */
    public function index(Request $request)
    {
        $configs = SloConfiguration::orderByRaw("CASE procedure_type WHEN 'perbaikan' THEN 1 WHEN 'pengadaan' THEN 2 WHEN 'mutasi' THEN 3 WHEN 'pemutihan' THEN 4 WHEN 'pemeliharaan' THEN 5 ELSE 6 END")
            ->orderByRaw("CASE urgency_level WHEN 'tinggi_darurat' THEN 1 WHEN 'sedang' THEN 2 WHEN 'rendah' THEN 3 ELSE 4 END")
            ->get()
            ->map(fn (SloConfiguration $cfg) => $this->formatConfig($cfg));

        return response()->json([
            'success' => true,
            'data'    => $configs,
        ]);
    }

    /**
     * PUT /api/v1/master/slos/{id}
     * Update konfigurasi target SLO per tangan (kd_sarpras, admin_sarpras, superadmin).
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'asp_target_hours'      => 'sometimes|required|integer|min:1|max:8760',
            'kd_target_hours'       => 'sometimes|required|integer|min:1|max:8760',
            'revision_target_hours' => 'sometimes|required|integer|min:1|max:8760',
            'description'           => 'sometimes|nullable|string|max:255',
            'is_active'             => 'sometimes|boolean',
        ], [
            'asp_target_hours.min'      => 'Target ASP minimal 1 jam.',
            'asp_target_hours.max'      => 'Target ASP maksimal 8760 jam (1 tahun).',
            'kd_target_hours.min'       => 'Target KD minimal 1 jam.',
            'kd_target_hours.max'       => 'Target KD maksimal 8760 jam (1 tahun).',
            'revision_target_hours.min' => 'Target Revisi Pemohon minimal 1 jam.',
            'revision_target_hours.max' => 'Target Revisi Pemohon maksimal 8760 jam (1 tahun).',
        ]);

        $config = SloConfiguration::findOrFail($id);

        $aspHours = (int) $request->input('asp_target_hours', $config->asp_target_hours);
        $kdHours  = (int) $request->input('kd_target_hours', $config->kd_target_hours);
        $revHours = (int) $request->input('revision_target_hours', $config->revision_target_hours);

        $config->update([
            'asp_target_hours'      => $aspHours,
            'kd_target_hours'       => $kdHours,
            'revision_target_hours' => $revHours,
            'target_hours'          => $aspHours + $kdHours,
            'description'           => $request->input('description', $config->description),
            'is_active'             => $request->input('is_active', $config->is_active),
            'updated_by'            => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi SLO berhasil diperbarui.',
            'data'    => $this->formatConfig($config),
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

        $status = $config->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'success'   => true,
            'message'   => "Konfigurasi SLO berhasil {$status}.",
            'is_active' => $config->is_active,
        ]);
    }

    protected function formatConfig(SloConfiguration $cfg): array
    {
        return [
            'id'                    => $cfg->id,
            'procedure_type'        => $cfg->procedure_type,
            'procedure_label'       => SloConfiguration::$procedureLabels[$cfg->procedure_type] ?? $cfg->procedure_type,
            'urgency_level'         => $cfg->urgency_level,
            'urgency_label'         => SloConfiguration::$urgencyLabels[$cfg->urgency_level] ?? $cfg->urgency_level,
            'target_hours'          => (int) $cfg->target_hours,
            'asp_target_hours'      => (int) $cfg->asp_target_hours,
            'asp_target_days'       => round($cfg->asp_target_hours / 24, 1),
            'kd_target_hours'       => (int) $cfg->kd_target_hours,
            'kd_target_days'        => round($cfg->kd_target_hours / 24, 1),
            'revision_target_hours' => (int) $cfg->revision_target_hours,
            'revision_target_days'  => round($cfg->revision_target_hours / 24, 1),
            'description'           => $cfg->description,
            'is_active'             => $cfg->is_active,
            'updated_at'            => $cfg->updated_at?->toISOString(),
        ];
    }
}
