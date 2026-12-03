<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bersihkan status 'warning' lama sebelum mengubah enum
        DB::table('tickets')
            ->where('slo_status', 'warning')
            ->update(['slo_status' => 'on_track']);

        // 2. Tambah kolom active hand-off dan hapus kolom pause lama
        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'slo_started_at')) {
                $table->timestamp('slo_started_at')->nullable()->after('kd_decision_at');
            }
            if (!Schema::hasColumn('tickets', 'slo_current_stage')) {
                $table->string('slo_current_stage', 40)->nullable()->after('slo_started_at');
            }
            $dropCols = [];
            foreach (['slo_paused_minutes', 'slo_paused_at'] as $col) {
                if (Schema::hasColumn('tickets', $col)) {
                    $dropCols[] = $col;
                }
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        DB::statement("ALTER TABLE tickets MODIFY COLUMN slo_status ENUM('on_track','breached','met_sla','breached_sla') NOT NULL DEFAULT 'on_track'");

        // 3. Backfill stage aktif & riwayat dasar dari tiket eksisting
        $configs = DB::table('slo_configurations')
            ->where('is_active', true)
            ->get()
            ->keyBy(fn ($c) => "{$c->procedure_type}|{$c->urgency_level}");

        $tickets = DB::table('tickets')->orderBy('id')->get();
        $now = Carbon::now();

        foreach ($tickets as $t) {
            $cfg = $configs["{$t->procedure_type}|{$t->urgency_level}"] ?? null;

            // Pertahankan tiket tanpa target SLO (mis. rule nonaktif saat dibuat)
            if ($t->slo_target_hours === null && $t->slo_deadline_at === null && $t->status !== 'revision_required') {
                continue;
            }

            // Tiket sudah final persetujuannya
            if ($t->kd_decision_at || in_array($t->status, ['approved', 'rejected', 'in_progress', 'completed', 'signed_archived'])) {
                $startedAt = $t->asp_approval_at ?: ($t->submitted_at ?: $t->created_at);
                $stageKey = ($t->routing_path === 'jalur_4_direct_kd') ? 'direct_kd' : ($t->status === 'rejected' && $t->asp_approval_status === 'rejected' ? 'asp_review' : 'kd_approval');
                $holderRole = ($stageKey === 'asp_review') ? 'asp_wilayah' : 'kd_sarpras';
                $targetHrs = $t->slo_target_hours ?: ($cfg?->kd_target_hours ?? 48);
                $deadlineAt = $t->slo_deadline_at ?: Carbon::parse($startedAt)->addHours($targetHrs)->toDateTimeString();
                $completedAt = $t->kd_decision_at ?: ($t->kd_approval_at ?: ($t->asp_approval_at ?: $t->updated_at));
                $outcome = ($t->slo_status === 'breached_sla') ? 'breached_sla' : 'met_sla';

                DB::table('tickets')->where('id', $t->id)->update([
                    'slo_started_at'    => $startedAt,
                    'slo_current_stage' => $stageKey,
                ]);

                DB::table('ticket_slo_stages')->insert([
                    'ticket_id'      => $t->id,
                    'stage_key'      => $stageKey,
                    'holder_role'    => $holderRole,
                    'holder_user_id' => $stageKey === 'asp_review' ? $t->asp_approval_by : $t->kd_approval_by,
                    'target_hours'   => $targetHrs,
                    'started_at'     => $startedAt,
                    'deadline_at'    => $deadlineAt,
                    'completed_at'   => $completedAt,
                    'action_taken'   => $t->status === 'rejected' ? 'rejected' : 'approved',
                    'outcome'        => $outcome,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
                continue;
            }

            // Tiket aktif: submitted_to_asp
            if ($t->status === 'submitted_to_asp' && $t->slo_target_hours !== null) {
                $startedAt = Carbon::parse($t->submitted_at ?: $t->created_at);
                $targetHrs = $cfg ? (int) $cfg->asp_target_hours : (int) $t->slo_target_hours;
                $deadlineAt = $startedAt->copy()->addHours($targetHrs);
                $isBreached = $now->gt($deadlineAt);

                DB::table('tickets')->where('id', $t->id)->update([
                    'slo_started_at'    => $startedAt->toDateTimeString(),
                    'slo_current_stage' => 'asp_review',
                    'slo_target_hours'  => $targetHrs,
                    'slo_deadline_at'   => $deadlineAt->toDateTimeString(),
                    'slo_status'        => $isBreached ? 'breached' : 'on_track',
                ]);

                DB::table('ticket_slo_stages')->insert([
                    'ticket_id'    => $t->id,
                    'stage_key'    => 'asp_review',
                    'holder_role'  => 'asp_wilayah',
                    'target_hours' => $targetHrs,
                    'started_at'   => $startedAt->toDateTimeString(),
                    'deadline_at'  => $deadlineAt->toDateTimeString(),
                    'outcome'      => 'active',
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
                continue;
            }

            // Tiket aktif: submitted_to_kd
            if ($t->status === 'submitted_to_kd' && $t->slo_target_hours !== null) {
                $startedAt = Carbon::parse($t->asp_approval_at ?: ($t->submitted_at ?: $t->created_at));
                $targetHrs = $cfg ? (int) $cfg->kd_target_hours : (int) $t->slo_target_hours;
                $deadlineAt = $startedAt->copy()->addHours($targetHrs);
                $isBreached = $now->gt($deadlineAt);

                // Jika pernah lewat ASP sebelumnya, simpan catatan stage asp_review
                if ($t->asp_approval_status === 'approved' && $t->asp_approval_at && $t->submitted_at) {
                    $aspStart = Carbon::parse($t->submitted_at);
                    $aspTarget = $cfg ? (int) $cfg->asp_target_hours : (int) $t->slo_target_hours;
                    $aspDeadline = $aspStart->copy()->addHours($aspTarget);
                    $aspEnd = Carbon::parse($t->asp_approval_at);
                    DB::table('ticket_slo_stages')->insert([
                        'ticket_id'      => $t->id,
                        'stage_key'      => 'asp_review',
                        'holder_role'    => 'asp_wilayah',
                        'holder_user_id' => $t->asp_approval_by,
                        'target_hours'   => $aspTarget,
                        'started_at'     => $aspStart->toDateTimeString(),
                        'deadline_at'    => $aspDeadline->toDateTimeString(),
                        'completed_at'   => $aspEnd->toDateTimeString(),
                        'action_taken'   => 'approved',
                        'outcome'        => $aspEnd->gt($aspDeadline) ? 'breached_sla' : 'met_sla',
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ]);
                }

                DB::table('tickets')->where('id', $t->id)->update([
                    'slo_started_at'    => $startedAt->toDateTimeString(),
                    'slo_current_stage' => 'kd_approval',
                    'slo_target_hours'  => $targetHrs,
                    'slo_deadline_at'   => $deadlineAt->toDateTimeString(),
                    'slo_status'        => $isBreached ? 'breached' : 'on_track',
                ]);

                DB::table('ticket_slo_stages')->insert([
                    'ticket_id'    => $t->id,
                    'stage_key'    => 'kd_approval',
                    'holder_role'  => 'kd_sarpras',
                    'target_hours' => $targetHrs,
                    'started_at'   => $startedAt->toDateTimeString(),
                    'deadline_at'  => $deadlineAt->toDateTimeString(),
                    'outcome'      => 'active',
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
                continue;
            }

            // Tiket aktif: revision_required -> aktifkan countdown revisi pemohon
            if ($t->status === 'revision_required') {
                $targetHrs = $cfg ? (int) $cfg->revision_target_hours : ($t->slo_target_hours ? (int) $t->slo_target_hours : 48);
                $startedAt = $t->kd_approval_at ? Carbon::parse($t->kd_approval_at) : ($t->asp_approval_at ? Carbon::parse($t->asp_approval_at) : Carbon::parse($t->updated_at));
                $deadlineAt = $startedAt->copy()->addHours($targetHrs);
                $isBreached = $now->gt($deadlineAt);
                $holderRole = match ($t->routing_path) {
                    'jalur_2_kantor_pusat' => 'dept_ygpkb',
                    'jalur_3_temuan_asp'   => 'asp_wilayah',
                    default                => 'kepsek',
                };

                DB::table('tickets')->where('id', $t->id)->update([
                    'slo_started_at'    => $startedAt->toDateTimeString(),
                    'slo_current_stage' => 'applicant_revision',
                    'slo_target_hours'  => $targetHrs,
                    'slo_deadline_at'   => $deadlineAt->toDateTimeString(),
                    'slo_status'        => $isBreached ? 'breached' : 'on_track',
                ]);

                DB::table('ticket_slo_stages')->insert([
                    'ticket_id'      => $t->id,
                    'stage_key'      => 'applicant_revision',
                    'holder_role'    => $holderRole,
                    'holder_user_id' => $t->user_id,
                    'target_hours'   => $targetHrs,
                    'started_at'     => $startedAt->toDateTimeString(),
                    'deadline_at'    => $deadlineAt->toDateTimeString(),
                    'outcome'        => 'active',
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tickets MODIFY COLUMN slo_status ENUM('on_track','warning','breached','met_sla','breached_sla') NOT NULL DEFAULT 'on_track'");

        Schema::table('tickets', function (Blueprint $table) {
            $dropCols = [];
            foreach (['slo_started_at', 'slo_current_stage'] as $col) {
                if (Schema::hasColumn('tickets', $col)) {
                    $dropCols[] = $col;
                }
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
            if (!Schema::hasColumn('tickets', 'slo_paused_minutes')) {
                $table->unsignedInteger('slo_paused_minutes')->default(0)->after('slo_deadline_at');
            }
            if (!Schema::hasColumn('tickets', 'slo_paused_at')) {
                $table->timestamp('slo_paused_at')->nullable()->after('slo_paused_minutes');
            }
        });
    }
};
