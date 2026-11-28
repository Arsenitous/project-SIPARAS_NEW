/**
 * Shared SLO formatting & calculation helpers for all SIPARAS frontend views.
 */

export const formatDurationDh = (totalHours) => {
  const absH = Math.abs(Math.round(totalHours || 0));
  if (absH <= 0) return '< 1h';
  const d = Math.floor(absH / 24);
  const h = absH % 24;
  if (d > 0 && h > 0) return `${d}d ${h}h`;
  if (d > 0) return `${d}d`;
  return `${h}h`;
};

const FINAL_TICKET_STATUSES = ['approved', 'rejected', 'in_progress', 'completed', 'signed_archived'];

/**
 * Compute unified SLO state, badge label, CSS class, progress %, and sort value.
 */
export const computeSloMeta = (ticket) => {
  if (!ticket) {
    return {
      state: 'none',
      label: '—',
      detailLabel: '—',
      subLabel: '',
      chipClass: 'slo-none',
      pct: 0,
      isPaused: false,
      pausedDays: 0,
      sortDiff: Number.MAX_SAFE_INTEGER,
    };
  }

  // 1. Sudah final keputusannya
  if (
    ticket.slo_status === 'met_sla' ||
    ticket.slo_status === 'breached_sla' ||
    ticket.kd_decision_at ||
    FINAL_TICKET_STATUSES.includes(ticket.status)
  ) {
    const isBreachedFinal = ticket.slo_status === 'breached_sla';
    return {
      state: isBreachedFinal ? 'breached_sla' : 'met_sla',
      label: isBreachedFinal ? '⚠ Terlewat' : '✓ Tepat Waktu',
      detailLabel: isBreachedFinal ? '⚠️ Terlewat' : '✅ Tepat Waktu',
      subLabel: isBreachedFinal ? 'Melewati Batas SLO' : 'Diselesaikan Tepat Waktu',
      chipClass: isBreachedFinal ? 'slo-breached' : 'slo-met',
      pct: 100,
      isPaused: false,
      pausedDays: 0,
      sortDiff: isBreachedFinal ? 9e12 : 1e13,
    };
  }

  if (!ticket.slo_deadline_at) {
    return {
      state: 'none',
      label: '—',
      detailLabel: '—',
      subLabel: '',
      chipClass: 'slo-none',
      pct: 0,
      isPaused: ticket.status === 'revision_required',
      pausedDays: 0,
      sortDiff: Number.MAX_SAFE_INTEGER,
    };
  }

  const now = Date.now();
  const deadlineMs = new Date(ticket.slo_deadline_at).getTime();
  const submittedMs = ticket.submitted_at ? new Date(ticket.submitted_at).getTime() : now;
  const thresholdPct = Number(ticket.slo_warning_threshold_pct ?? 75);
  const totalMs = Math.max(1, (ticket.slo_target_hours || 24) * 3600000);

  const isPaused = ticket.status === 'revision_required';
  let activePauseMs = 0;
  if (isPaused && ticket.slo_paused_at) {
    activePauseMs = Math.max(0, now - new Date(ticket.slo_paused_at).getTime());
  }
  const accumulatedPausedMs = (ticket.slo_paused_minutes || 0) * 60000;
  const totalPausedMs = accumulatedPausedMs + activePauseMs;

  const effectiveDeadlineMs = deadlineMs + totalPausedMs;
  const diffMs = effectiveDeadlineMs - now;
  const elapsedMs = Math.max(0, now - submittedMs - totalPausedMs);
  const usedPct = Math.min(100, Math.max(0, Math.round((elapsedMs / totalMs) * 100)));
  const absHrs = Math.abs(Math.round(diffMs / 3600000));
  const pausedDays = isPaused ? Math.floor(activePauseMs / 86400000) : 0;

  // 2. Sedang dijeda karena butuh revisi pemohon
  if (isPaused) {
    return {
      state: 'paused',
      label: pausedDays > 0 ? `⏸️ Dijeda (${pausedDays}d)` : '⏸️ Dijeda',
      detailLabel: '⏸️ Dijeda (Menunggu Revisi)',
      subLabel: diffMs < 0 ? `Terlewat ${formatDurationDh(absHrs)}` : `Sisa ${formatDurationDh(absHrs)}`,
      chipClass: 'slo-paused',
      pct: usedPct,
      isPaused: true,
      pausedDays,
      sortDiff: diffMs + 5e11, // diurutkan setelah yang aktif berjalan
    };
  }

  // 3. Lewat deadline -> Merah
  if (diffMs < 0) {
    const dur = formatDurationDh(absHrs);
    return {
      state: 'breached',
      label: `⚠ Lewat ${dur}`,
      detailLabel: '🔴 Melewati Batas',
      subLabel: `Lewat ${dur}`,
      chipClass: 'slo-breached',
      pct: 100,
      isPaused: false,
      pausedDays: 0,
      sortDiff: diffMs,
    };
  }

  // 4. Mendekati batas (berdasarkan warning_threshold_pct dari Master SLO) -> Kuning
  const dur = formatDurationDh(absHrs);
  if (usedPct >= thresholdPct) {
    return {
      state: 'warning',
      label: dur,
      detailLabel: '🟡 Mendekati Batas',
      subLabel: `Sisa ${dur}`,
      chipClass: 'slo-warning',
      pct: usedPct,
      isPaused: false,
      pausedDays: 0,
      sortDiff: diffMs,
    };
  }

  // 5. Aman (On Track) -> Hijau
  return {
    state: 'on_track',
    label: dur,
    detailLabel: '🟢 On Track',
    subLabel: `Sisa ${dur}`,
    chipClass: 'slo-ok',
    pct: usedPct,
    isPaused: false,
    pausedDays: 0,
    sortDiff: diffMs,
  };
};
