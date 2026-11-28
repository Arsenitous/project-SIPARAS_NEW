<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SloConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // Matrix SLO yang disetujui:
        // 4 prosedur utama: tinggi_darurat=72j (3hr), sedang=168j (7hr), rendah=336j (14hr)
        // Pemeliharaan: hanya sedang=168j (dipicu preventive scheduler)

        $procedures = ['perbaikan', 'pengadaan', 'mutasi', 'pemutihan'];

        $matrix = [];

        foreach ($procedures as $proc) {
            $matrix[] = [
                'procedure_type'      => $proc,
                'urgency_level'       => 'tinggi_darurat',
                'target_hours'        => 72,   // 3 hari
                'warning_threshold_pct' => 75,
                'description'         => ucfirst($proc) . ' Darurat — target 3 hari',
                'is_active'           => 1,
                'created_by'          => null,
                'updated_by'          => null,
                'created_at'          => $now,
                'updated_at'          => $now,
            ];
            $matrix[] = [
                'procedure_type'      => $proc,
                'urgency_level'       => 'sedang',
                'target_hours'        => 168,  // 7 hari
                'warning_threshold_pct' => 75,
                'description'         => ucfirst($proc) . ' Sedang — target 7 hari',
                'is_active'           => 1,
                'created_by'          => null,
                'updated_by'          => null,
                'created_at'          => $now,
                'updated_at'          => $now,
            ];
            $matrix[] = [
                'procedure_type'      => $proc,
                'urgency_level'       => 'rendah',
                'target_hours'        => 336,  // 14 hari
                'warning_threshold_pct' => 75,
                'description'         => ucfirst($proc) . ' Rendah — target 14 hari',
                'is_active'           => 1,
                'created_by'          => null,
                'updated_by'          => null,
                'created_at'          => $now,
                'updated_at'          => $now,
            ];
        }

        // Pemeliharaan hanya sedang (dipicu oleh Kalender Preventif)
        $matrix[] = [
            'procedure_type'      => 'pemeliharaan',
            'urgency_level'       => 'sedang',
            'target_hours'        => 168,  // 7 hari
            'warning_threshold_pct' => 75,
            'description'         => 'Pemeliharaan Preventif — target 7 hari',
            'is_active'           => 1,
            'created_by'          => null,
            'updated_by'          => null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];

        // Pemeliharaan tinggi_darurat (overdue)
        $matrix[] = [
            'procedure_type'      => 'pemeliharaan',
            'urgency_level'       => 'tinggi_darurat',
            'target_hours'        => 72,   // 3 hari
            'warning_threshold_pct' => 75,
            'description'         => 'Pemeliharaan Overdue / Darurat — target 3 hari',
            'is_active'           => 1,
            'created_by'          => null,
            'updated_by'          => null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];

        // Upsert agar bisa dijalankan ulang tanpa duplikat
        foreach ($matrix as $row) {
            DB::table('slo_configurations')->updateOrInsert(
                [
                    'procedure_type' => $row['procedure_type'],
                    'urgency_level'  => $row['urgency_level'],
                ],
                $row
            );
        }

        $this->command->info('✅ SloConfigurationSeeder: ' . count($matrix) . ' konfigurasi SLO berhasil di-seed.');
    }
}
