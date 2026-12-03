<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SloConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $procedures = ['perbaikan', 'pengadaan', 'mutasi', 'pemutihan'];
        $matrix = [];

        foreach ($procedures as $proc) {
            $matrix[] = [
                'procedure_type'        => $proc,
                'urgency_level'         => 'tinggi_darurat',
                'target_hours'          => 72,
                'asp_target_hours'      => 24,
                'kd_target_hours'       => 48,
                'revision_target_hours' => 24,
                'description'           => ucfirst($proc) . ' Darurat — ASP 1D, KD 2D, Revisi 1D',
                'is_active'             => 1,
                'created_by'            => null,
                'updated_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
            ];
            $matrix[] = [
                'procedure_type'        => $proc,
                'urgency_level'         => 'sedang',
                'target_hours'          => 168,
                'asp_target_hours'      => 72,
                'kd_target_hours'       => 96,
                'revision_target_hours' => 48,
                'description'           => ucfirst($proc) . ' Sedang — ASP 3D, KD 4D, Revisi 2D',
                'is_active'             => 1,
                'created_by'            => null,
                'updated_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
            ];
            $matrix[] = [
                'procedure_type'        => $proc,
                'urgency_level'         => 'rendah',
                'target_hours'          => 336,
                'asp_target_hours'      => 168,
                'kd_target_hours'       => 168,
                'revision_target_hours' => 72,
                'description'           => ucfirst($proc) . ' Rendah — ASP 7D, KD 7D, Revisi 3D',
                'is_active'             => 1,
                'created_by'            => null,
                'updated_by'            => null,
                'created_at'            => $now,
                'updated_at'            => $now,
            ];
        }

        // Pemeliharaan sedang
        $matrix[] = [
            'procedure_type'        => 'pemeliharaan',
            'urgency_level'         => 'sedang',
            'target_hours'          => 168,
            'asp_target_hours'      => 72,
            'kd_target_hours'       => 96,
            'revision_target_hours' => 48,
            'description'           => 'Pemeliharaan Preventif — ASP 3D, KD 4D, Revisi 2D',
            'is_active'             => 1,
            'created_by'            => null,
            'updated_by'            => null,
            'created_at'            => $now,
            'updated_at'            => $now,
        ];

        // Pemeliharaan tinggi_darurat
        $matrix[] = [
            'procedure_type'        => 'pemeliharaan',
            'urgency_level'         => 'tinggi_darurat',
            'target_hours'          => 72,
            'asp_target_hours'      => 24,
            'kd_target_hours'       => 48,
            'revision_target_hours' => 24,
            'description'           => 'Pemeliharaan Overdue / Darurat — ASP 1D, KD 2D, Revisi 1D',
            'is_active'             => 1,
            'created_by'            => null,
            'updated_by'            => null,
            'created_at'            => $now,
            'updated_at'            => $now,
        ];

        foreach ($matrix as $row) {
            DB::table('slo_configurations')->updateOrInsert(
                [
                    'procedure_type' => $row['procedure_type'],
                    'urgency_level'  => $row['urgency_level'],
                ],
                $row
            );
        }

        $this->command->info('✅ SloConfigurationSeeder: ' . count($matrix) . ' konfigurasi SLO per tangan berhasil di-seed.');
    }
}
