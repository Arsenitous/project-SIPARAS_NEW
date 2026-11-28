<?php

namespace App\Services;

use App\Models\SloConfiguration;
use App\Models\Ticket;
use Carbon\Carbon;

class SloCalculationService
{
    /**
     * Ambil target jam SLO dari konfigurasi aktif.
     * Return null jika tidak ada konfigurasi aktif untuk kombinasi tsb.
     */
    public function resolveTargetHours(string $procedureType, string $urgencyLevel): ?int
    {
        return SloConfiguration::getTargetHours($procedureType, $urgencyLevel);
    }

    /**
     * Hitung deadline absolut (submitted_at + target_hours).
     */
    public function calculateDeadline(Carbon $submittedAt, int $targetHours): Carbon
    {
        return $submittedAt->copy()->addHours($targetHours);
    }

    /**
     * Hitung status SLO real-time (on_track / warning / breached).
     * Mempertimbangkan waktu jeda (paused_minutes & active revision pause).
     */
    public function computeStatus(Ticket $ticket): string
    {
        // Jika sudah finalisasi, kembalikan status tersimpan
        if (in_array($ticket->slo_status, ['met_sla', 'breached_sla'])) {
            return $ticket->slo_status;
        }

        $snapshot = $this->getSloSnapshot($ticket);

        return match ($snapshot['realtime_status']) {
            'breached' => 'breached',
            'warning'  => 'warning',
            default    => 'on_track',
        };
    }

    /**
     * Hitung metadata lengkap SLO satu tiket secara konsisten (single source of truth).
     */
    public function getSloSnapshot(Ticket $ticket): array
    {
        $thresholdPct = ($ticket->procedure_type && $ticket->urgency_level)
            ? SloConfiguration::getWarningThreshold($ticket->procedure_type, $ticket->urgency_level)
            : 75;

        // Status sudah final berdasarkan keputusan / status akhir tiket
        if (
            in_array($ticket->slo_status, ['met_sla', 'breached_sla']) ||
            $ticket->kd_decision_at ||
            in_array($ticket->status, ['approved', 'rejected', 'in_progress', 'completed', 'signed_archived'])
        ) {
            $final = $ticket->slo_status === 'breached_sla' ? 'breached_sla' : 'met_sla';
            return [
                'warning_threshold_pct' => $thresholdPct,
                'is_paused'             => false,
                'paused_days'           => 0,
                'effective_deadline_at' => $ticket->slo_deadline_at?->toISOString(),
                'remaining_minutes'     => null,
                'used_pct'              => 100,
                'realtime_status'       => $final,
                'compact_label'         => $final === 'breached_sla' ? '⚠ Terlewat' : '✓ Tepat Waktu',
            ];
        }

        if (!$ticket->submitted_at || !$ticket->slo_deadline_at || !$ticket->slo_target_hours) {
            return [
                'warning_threshold_pct' => $thresholdPct,
                'is_paused'             => $ticket->status === 'revision_required',
                'paused_days'           => 0,
                'effective_deadline_at' => null,
                'remaining_minutes'     => null,
                'used_pct'              => 0,
                'realtime_status'       => 'none',
                'compact_label'         => '—',
            ];
        }

        $now = Carbon::now();
        $deadline = $ticket->slo_deadline_at instanceof Carbon
            ? $ticket->slo_deadline_at->copy()
            : Carbon::parse($ticket->slo_deadline_at);

        $pausedMinutes = (int) ($ticket->slo_paused_minutes ?? 0);
        $isPaused = $ticket->status === 'revision_required';
        $activePauseMinutes = 0;

        if ($isPaused && $ticket->slo_paused_at) {
            $pausedAt = $ticket->slo_paused_at instanceof Carbon
                ? $ticket->slo_paused_at
                : Carbon::parse($ticket->slo_paused_at);
            $activePauseMinutes = max(0, (int) $pausedAt->diffInMinutes($now, false));
        }

        $effectiveDeadline = $deadline->copy()->addMinutes($pausedMinutes + $activePauseMinutes);
        $remainingMinutes = (int) $now->diffInMinutes($effectiveDeadline, false);

        $submittedAt = $ticket->submitted_at instanceof Carbon
            ? $ticket->submitted_at
            : Carbon::parse($ticket->submitted_at);

        $totalMinutes = max(1, (int) $ticket->slo_target_hours * 60);
        $elapsedMinutes = max(0, (int) $submittedAt->diffInMinutes($now, false) - $pausedMinutes - $activePauseMinutes);
        $usedPct = (int) min(100, max(0, round(($elapsedMinutes / $totalMinutes) * 100)));

        $realtimeStatus = 'on_track';
        if ($isPaused) {
            $realtimeStatus = 'paused';
        } elseif ($remainingMinutes < 0) {
            $realtimeStatus = 'breached';
        } elseif ($usedPct >= $thresholdPct) {
            $realtimeStatus = 'warning';
        }

        $absHours = (int) abs(round($remainingMinutes / 60));
        $compact = $this->formatDurationDh($absHours);
        if ($isPaused) {
            $compactLabel = '⏸️ Dijeda';
        } elseif ($remainingMinutes < 0) {
            $compactLabel = "⚠ Lewat {$compact}";
        } else {
            $compactLabel = $compact;
        }

        return [
            'warning_threshold_pct' => $thresholdPct,
            'is_paused'             => $isPaused,
            'paused_days'           => $isPaused ? (int) floor($activePauseMinutes / 1440) : 0,
            'effective_deadline_at' => $effectiveDeadline->toISOString(),
            'remaining_minutes'     => $remainingMinutes,
            'used_pct'              => $usedPct,
            'realtime_status'       => $realtimeStatus,
            'compact_label'         => $compactLabel,
        ];
    }

    /**
     * Format total jam menjadi notasi ringkas d & h (misal: 5d 3h, 1d 6h, 7h, < 1h).
     */
    public function formatDurationDh(int $totalHours): string
    {
        if ($totalHours <= 0) {
            return '< 1h';
        }
        $d = intdiv($totalHours, 24);
        $h = $totalHours % 24;
        if ($d > 0 && $h > 0) {
            return "{$d}d {$h}h";
        }
        if ($d > 0) {
            return "{$d}d";
        }
        return "{$h}h";
    }

    /**
     * Sisipkan atribut SLO dinamis ke model Ticket untuk respons JSON API.
     */
    public function attachSloAttributes(Ticket $ticket): Ticket
    {
        $snapshot = $this->getSloSnapshot($ticket);
        $ticket->setAttribute('slo_warning_threshold_pct', $snapshot['warning_threshold_pct']);
        $ticket->setAttribute('slo_is_paused', $snapshot['is_paused']);
        $ticket->setAttribute('slo_realtime_status', $snapshot['realtime_status']);
        return $ticket;
    }

    /**
     * Set SLO pada tiket baru yang baru diajukan.
     * Dipanggil di TicketController::store() setelah Ticket::create().
     */
    public function initializeSlo(Ticket $ticket): void
    {
        $targetHours = $this->resolveTargetHours($ticket->procedure_type, $ticket->urgency_level);

        if ($targetHours === null) {
            // Tidak ada konfigurasi SLO aktif — lewati
            return;
        }

        $submittedAt = Carbon::now();
        $deadline    = $this->calculateDeadline($submittedAt, $targetHours);
        $isDirectKdApproved = ($ticket->kd_approval_status ?? null) === 'approved';

        $ticket->update([
            'submitted_at'       => $submittedAt,
            'kd_decision_at'     => $isDirectKdApproved ? $submittedAt : null,
            'slo_target_hours'   => $targetHours,
            'slo_deadline_at'    => $deadline,
            'slo_paused_minutes' => 0,
            'slo_paused_at'      => null,
            'slo_status'         => $isDirectKdApproved ? 'met_sla' : 'on_track',
        ]);
    }

    /**
     * Jeda SLO clock — dipanggil saat status berubah ke revision_required.
     * Mencatat waktu mulai jeda untuk dihitung saat resume.
     */
    public function pauseClock(Ticket $ticket): void
    {
        if ($ticket->slo_paused_at) {
            // Sudah dalam keadaan dijeda — jangan timpa waktu jeda
            return;
        }

        $ticket->update([
            'slo_paused_at' => Carbon::now(),
        ]);
    }

    /**
     * Lanjutkan SLO clock — dipanggil saat pemohon submit revisi.
     * Akumulasi menit jeda ke slo_paused_minutes dan reset slo_paused_at.
     */
    public function resumeClock(Ticket $ticket): void
    {
        if (!$ticket->slo_paused_at) {
            // Tidak sedang dijeda — tidak ada yang dilakukan
            return;
        }

        $pausedAt = $ticket->slo_paused_at instanceof Carbon
            ? $ticket->slo_paused_at
            : Carbon::parse($ticket->slo_paused_at);

        $additionalPausedMinutes = max(0, (int) $pausedAt->diffInMinutes(Carbon::now(), false));

        $ticket->update([
            'slo_paused_minutes' => ($ticket->slo_paused_minutes ?? 0) + $additionalPausedMinutes,
            'slo_paused_at'      => null,
        ]);
    }

    /**
     * Finalisasi SLO — dipanggil saat keputusan final (approved / rejected oleh KD atau rejected oleh ASP).
     * Sets kd_decision_at (jika keputusan KD) dan menentukan met_sla / breached_sla.
     */
    public function finalizeDecision(Ticket $ticket, bool $setKdDecisionAt = true): void
    {
        $now = Carbon::now();

        // Hentikan jeda jika masih aktif (seharusnya tidak, tapi sebagai safety net)
        if ($ticket->slo_paused_at) {
            $this->resumeClock($ticket);
            $ticket->refresh();
        }

        // Tentukan status akhir
        $realtimeStatus = $this->computeStatus($ticket);
        $finalSloStatus = ($realtimeStatus === 'breached') ? 'breached_sla' : 'met_sla';

        $data = [
            'slo_status' => $finalSloStatus,
        ];
        if ($setKdDecisionAt) {
            $data['kd_decision_at'] = $now;
        }

        $ticket->update($data);
    }

    /**
     * Perbarui slo_status real-time di DB (untuk job/scheduler).
     * Tidak mengubah met_sla / breached_sla yang sudah final.
     */
    public function refreshStatus(Ticket $ticket): void
    {
        if (in_array($ticket->slo_status, ['met_sla', 'breached_sla'])) {
            return;
        }

        $newStatus = $this->computeStatus($ticket);

        if ($newStatus !== $ticket->slo_status) {
            $ticket->update(['slo_status' => $newStatus]);
        }
    }
}
