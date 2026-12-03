<?php

namespace App\Services;

use App\Models\SloConfiguration;
use App\Models\Ticket;
use App\Models\TicketSloStage;
use Carbon\Carbon;

class SloCalculationService
{
    public const STAGE_LABELS = [
        'asp_review'         => 'Review ASP Wilayah',
        'kd_approval'        => 'Approval KD Sarpras',
        'applicant_revision' => 'Revisi Pemohon',
        'direct_kd'          => 'Direct KD Sarpras',
    ];

    public const ACTIVE_TICKET_STATUSES = [
        'submitted_to_asp',
        'submitted_to_kd',
        'revision_required',
    ];

    /**
     * Ambil target jam SLO dari konfigurasi aktif berdasarkan tahap/tangan.
     */
    public function resolveStageTargetHours(string $procedureType, string $urgencyLevel, string $stageKey): ?int
    {
        return SloConfiguration::getStageTargetHours($procedureType, $urgencyLevel, $stageKey);
    }

    /**
     * Format durasi sisa/lewat waktu secara ringkas:
     * - > 1 hari (> 1440 menit) -> XD (floor, mis. 25 jam = 1D, 48 jam = 2D)
     * - <= 1 hari (> 60..1440 menit) -> XH (ceil, mis. 24 jam = 24H, 65 menit = 2H)
     * - <= 1 jam (<= 60 menit) -> XM (mis. 60 menit = 60M, 35 menit = 35M)
     */
    public function formatDurationCompact(int $absMinutes): string
    {
        if ($absMinutes <= 0) {
            return '< 1M';
        }
        if ($absMinutes > 1440) {
            $days = (int) floor($absMinutes / 1440);
            return "{$days}D";
        }
        if ($absMinutes > 60) {
            $hours = (int) ceil($absMinutes / 60);
            return "{$hours}H";
        }
        return "{$absMinutes}M";
    }

    /**
     * Mulai clock SLO baru untuk tangan/tahap penerima.
     */
    public function startStage(
        Ticket $ticket,
        string $stageKey,
        string $holderRole,
        ?int $holderUserId = null,
        ?Carbon $startAt = null
    ): ?TicketSloStage {
        $now = $startAt ? $startAt->copy() : Carbon::now();

        // Pastikan stage aktif sebelumnya ditutup terlebih dahulu jika masih terbuka
        TicketSloStage::where('ticket_id', $ticket->id)
            ->where('outcome', 'active')
            ->get()
            ->each(function (TicketSloStage $open) use ($now) {
                $outcome = $now->gt($open->deadline_at) ? 'breached_sla' : 'met_sla';
                $open->update([
                    'completed_at' => $now,
                    'action_taken' => $open->action_taken ?: 'handoff',
                    'outcome'      => $outcome,
                ]);
            });

        $targetHours = $this->resolveStageTargetHours($ticket->procedure_type, $ticket->urgency_level, $stageKey);

        if ($targetHours === null) {
            $ticket->update([
                'submitted_at'      => $ticket->submitted_at ?? $now,
                'kd_decision_at'    => $stageKey === 'direct_kd' ? $now : $ticket->kd_decision_at,
                'slo_started_at'    => $now,
                'slo_current_stage' => $stageKey,
                'slo_target_hours'  => null,
                'slo_deadline_at'   => null,
                'slo_status'        => $stageKey === 'direct_kd' ? 'met_sla' : 'on_track',
            ]);
            return null;
        }

        $deadline = $now->copy()->addHours($targetHours);

        if ($stageKey === 'direct_kd') {
            $stage = TicketSloStage::create([
                'ticket_id'      => $ticket->id,
                'stage_key'      => 'direct_kd',
                'holder_role'    => $holderRole,
                'holder_user_id' => $holderUserId,
                'target_hours'   => $targetHours,
                'started_at'     => $now,
                'deadline_at'    => $deadline,
                'completed_at'   => $now,
                'action_taken'   => 'direct_approved',
                'outcome'        => 'met_sla',
            ]);

            $ticket->update([
                'submitted_at'      => $ticket->submitted_at ?? $now,
                'kd_decision_at'    => $now,
                'slo_started_at'    => $now,
                'slo_current_stage' => 'direct_kd',
                'slo_target_hours'  => $targetHours,
                'slo_deadline_at'   => $deadline,
                'slo_status'        => 'met_sla',
            ]);

            return $stage;
        }

        $stage = TicketSloStage::create([
            'ticket_id'      => $ticket->id,
            'stage_key'      => $stageKey,
            'holder_role'    => $holderRole,
            'holder_user_id' => $holderUserId,
            'target_hours'   => $targetHours,
            'started_at'     => $now,
            'deadline_at'    => $deadline,
            'outcome'        => 'active',
        ]);

        $ticket->update([
            'submitted_at'      => $ticket->submitted_at ?? $now,
            'slo_started_at'    => $now,
            'slo_current_stage' => $stageKey,
            'slo_target_hours'  => $targetHours,
            'slo_deadline_at'   => $deadline,
            'slo_status'        => 'on_track',
        ]);

        return $stage;
    }

    /**
     * Tutup clock SLO tangan yang sedang aktif saat perpindahan tangan atau keputusan final.
     */
    public function closeCurrentStage(
        Ticket $ticket,
        string $actionTaken,
        bool $markTicketFinal = false,
        bool $setKdDecisionAt = false
    ): string {
        $now = Carbon::now();

        $activeStage = TicketSloStage::where('ticket_id', $ticket->id)
            ->where('outcome', 'active')
            ->orderByDesc('id')
            ->first();

        $deadline = $activeStage?->deadline_at
            ?? ($ticket->slo_deadline_at ? Carbon::parse($ticket->slo_deadline_at) : null);

        $outcome = ($deadline && $now->gt($deadline)) ? 'breached_sla' : 'met_sla';

        if ($activeStage) {
            $activeStage->update([
                'completed_at' => $now,
                'action_taken' => $actionTaken,
                'outcome'      => $outcome,
            ]);
        }

        if ($markTicketFinal) {
            $updates = ['slo_status' => $outcome];
            if ($setKdDecisionAt) {
                $updates['kd_decision_at'] = $now;
            }
            $ticket->update($updates);
        }

        return $outcome;
    }

    /**
     * Hitung metadata lengkap SLO tangan aktif satu tiket (single source of truth).
     */
    public function getSloSnapshot(Ticket $ticket): array
    {
        $isActiveTicket = in_array($ticket->status, self::ACTIVE_TICKET_STATUSES, true);

        // Status sudah final (approved / rejected / in_progress / completed / signed_archived)
        if (!$isActiveTicket || $ticket->kd_decision_at) {
            $final = $ticket->slo_status === 'breached_sla' ? 'breached_sla' : 'met_sla';
            return [
                'current_stage'         => $ticket->slo_current_stage,
                'current_stage_label'   => self::STAGE_LABELS[$ticket->slo_current_stage] ?? null,
                'started_at'            => $ticket->slo_started_at?->toISOString(),
                'effective_deadline_at' => $ticket->slo_deadline_at?->toISOString(),
                'remaining_minutes'     => null,
                'used_pct'              => 100,
                'realtime_status'       => $final,
                'compact_label'         => $final === 'breached_sla' ? '⚠ Terlewat' : '✓ Tepat Waktu',
            ];
        }

        if (!$ticket->slo_deadline_at || !$ticket->slo_target_hours) {
            return [
                'current_stage'         => $ticket->slo_current_stage,
                'current_stage_label'   => self::STAGE_LABELS[$ticket->slo_current_stage] ?? null,
                'started_at'            => $ticket->slo_started_at?->toISOString(),
                'effective_deadline_at' => null,
                'remaining_minutes'     => null,
                'used_pct'              => 0,
                'realtime_status'       => 'none',
                'compact_label'         => '—',
            ];
        }

        $now = Carbon::now();
        $startedAt = $ticket->slo_started_at
            ? ($ticket->slo_started_at instanceof Carbon ? $ticket->slo_started_at : Carbon::parse($ticket->slo_started_at))
            : ($ticket->submitted_at
                ? ($ticket->submitted_at instanceof Carbon ? $ticket->submitted_at : Carbon::parse($ticket->submitted_at))
                : Carbon::parse($ticket->created_at));

        $deadline = $ticket->slo_deadline_at instanceof Carbon
            ? $ticket->slo_deadline_at->copy()
            : Carbon::parse($ticket->slo_deadline_at);

        $diffSeconds = $now->diffInSeconds($deadline, false);
        $isBreached = $diffSeconds < 0;

        $absMinutes = $diffSeconds >= 0
            ? (int) ceil($diffSeconds / 60)
            : (int) floor(abs($diffSeconds) / 60);

        $remainingMinutes = $isBreached ? -$absMinutes : $absMinutes;

        $totalSeconds = max(1, (int) $ticket->slo_target_hours * 3600);
        $elapsedSeconds = max(0, $startedAt->diffInSeconds($now, false));
        $usedPct = (int) min(100, max(0, round(($elapsedSeconds / $totalSeconds) * 100)));

        $realtimeStatus = $isBreached ? 'breached' : 'on_track';
        $compact = $this->formatDurationCompact($absMinutes);

        if ($isBreached) {
            $compactLabel = "⚠ Lewat {$compact}";
        } elseif ($ticket->status === 'revision_required') {
            $compactLabel = "Revisi • {$compact}";
        } else {
            $compactLabel = $compact;
        }

        return [
            'current_stage'         => $ticket->slo_current_stage,
            'current_stage_label'   => self::STAGE_LABELS[$ticket->slo_current_stage] ?? null,
            'started_at'            => $startedAt->toISOString(),
            'effective_deadline_at' => $deadline->toISOString(),
            'remaining_minutes'     => $remainingMinutes,
            'used_pct'              => $usedPct,
            'realtime_status'       => $realtimeStatus,
            'compact_label'         => $compactLabel,
        ];
    }

    /**
     * Hitung status SLO real-time (on_track / breached / final).
     */
    public function computeStatus(Ticket $ticket): string
    {
        $snapshot = $this->getSloSnapshot($ticket);
        return $snapshot['realtime_status'];
    }

    /**
     * Sisipkan atribut SLO dinamis ke model Ticket untuk respons JSON API.
     */
    public function attachSloAttributes(Ticket $ticket): Ticket
    {
        $snapshot = $this->getSloSnapshot($ticket);
        $ticket->setAttribute('slo_realtime_status', $snapshot['realtime_status']);
        $ticket->setAttribute('slo_current_stage_label', $snapshot['current_stage_label']);
        return $ticket;
    }

    /**
     * Perbarui slo_status real-time di DB (untuk job/scheduler).
     */
    public function refreshStatus(Ticket $ticket): void
    {
        if (!in_array($ticket->status, self::ACTIVE_TICKET_STATUSES, true)) {
            return;
        }

        $newStatus = $this->computeStatus($ticket);
        if (in_array($newStatus, ['on_track', 'breached'], true) && $newStatus !== $ticket->slo_status) {
            $ticket->update(['slo_status' => $newStatus]);
        }
    }
}
