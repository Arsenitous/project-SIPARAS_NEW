<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slo_configurations', function (Blueprint $table) {
            if (!Schema::hasColumn('slo_configurations', 'asp_target_hours')) {
                $table->unsignedInteger('asp_target_hours')->default(48)->after('target_hours')->comment('Target waktu review ASP Wilayah (jam)');
            }
            if (!Schema::hasColumn('slo_configurations', 'kd_target_hours')) {
                $table->unsignedInteger('kd_target_hours')->default(72)->after('asp_target_hours')->comment('Target waktu approval KD Sarpras (jam)');
            }
            if (!Schema::hasColumn('slo_configurations', 'revision_target_hours')) {
                $table->unsignedInteger('revision_target_hours')->default(48)->after('kd_target_hours')->comment('Target waktu pemohon mengirim revisi (jam)');
            }
            if (Schema::hasColumn('slo_configurations', 'warning_threshold_pct')) {
                $table->dropColumn('warning_threshold_pct');
            }
        });

        // Inisialisasi target per tangan yang proporsional untuk baris eksisting
        $defaults = [
            'tinggi_darurat' => ['asp' => 24,  'kd' => 48,  'rev' => 24],
            'sedang'         => ['asp' => 72,  'kd' => 96,  'rev' => 48],
            'rendah'         => ['asp' => 168, 'kd' => 168, 'rev' => 72],
        ];

        foreach ($defaults as $urgency => $vals) {
            DB::table('slo_configurations')
                ->where('urgency_level', $urgency)
                ->update([
                    'asp_target_hours'      => $vals['asp'],
                    'kd_target_hours'       => $vals['kd'],
                    'revision_target_hours' => $vals['rev'],
                    'target_hours'          => $vals['asp'] + $vals['kd'],
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('slo_configurations', function (Blueprint $table) {
            if (!Schema::hasColumn('slo_configurations', 'warning_threshold_pct')) {
                $table->unsignedTinyInteger('warning_threshold_pct')->default(75)->after('target_hours');
            }
            $dropCols = [];
            foreach (['asp_target_hours', 'kd_target_hours', 'revision_target_hours'] as $col) {
                if (Schema::hasColumn('slo_configurations', $col)) {
                    $dropCols[] = $col;
                }
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
