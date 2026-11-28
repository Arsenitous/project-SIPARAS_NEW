<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            // Waktu tiket resmi diajukan (clock start)
            $table->timestamp('submitted_at')->nullable()->after('status');
            // Waktu KD mengambil keputusan (clock end)
            $table->timestamp('kd_decision_at')->nullable()->after('submitted_at');
            // Target jam dari slo_configurations saat tiket dibuat
            $table->unsignedInteger('slo_target_hours')->nullable()->after('kd_decision_at');
            // Deadline absolut = submitted_at + slo_target_hours
            $table->timestamp('slo_deadline_at')->nullable()->after('slo_target_hours');
            // Akumulasi menit clock dijeda (saat status revision_required)
            $table->unsignedInteger('slo_paused_minutes')->default(0)->after('slo_deadline_at');
            // Waktu mulai jeda terakhir (untuk menghitung selisih saat resume)
            $table->timestamp('slo_paused_at')->nullable()->after('slo_paused_minutes');
            // Status SLO real-time
            $table->enum('slo_status', ['on_track', 'warning', 'breached', 'met_sla', 'breached_sla'])
                  ->default('on_track')->after('slo_paused_at');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn([
                'submitted_at', 'kd_decision_at', 'slo_target_hours',
                'slo_deadline_at', 'slo_paused_minutes', 'slo_paused_at', 'slo_status',
            ]);
        });
    }
};
