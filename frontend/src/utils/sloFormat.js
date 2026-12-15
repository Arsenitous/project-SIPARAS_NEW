/**
 * Shared SLO formatting & per-handoff calculation helpers for SIPARAS frontend views.
 */

export const STAGE_LABELS = {
  asp_review: 'Tinjauan ASP Wilayah',
  kd_approval: 'Persetujuan KD Sarpras',
  applicant_revision: 'Revisi Pemohon',
  direct_kd: 'Langsung KD Sarpras',
};

export const URGENCY_LABELS = {
  tinggi_darurat: 'Darurat',
  sedang: 'Sedang',
  rendah: 'Rendah',
};

export const formatUrgencyLabel = (level, rawLabel = '') => {
  if (level && URGENCY_LABELS[level]) return URGENCY_LABELS[level];
  const cleaned = String(rawLabel || '')
    .replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}]/gu, '')
    .trim();
  return cleaned || '—';
};

/**
 * Format durasi sisa/lewat waktu:
 * - > 1 hari (> 1440 menit) -> XH (contoh: 25 jam -> 1H, 48 jam -> 2H)
 * - <= 1 hari (> 60..1440 menit) -> XJ (contoh: 24 jam -> 24J, 65 menit -> 2J)
 * - <= 1 jam (<= 60 menit) -> XM (contoh: 60 menit -> 60M, 35 menit -> 35M)
 */
export const formatDurationCompact = (absMinutes) => {
  const mins = Math.max(0, Math.round(absMinutes || 0));
  if (mins <= 0) return '< 1M';
  if (mins > 1440) {
    return `${Math.floor(mins / 1440)}H`;
  }
  if (mins > 60) {
    return `${Math.ceil(mins / 60)}J`;
  }
  return `${mins}M`;
};

export const formatHoursCompact = (totalHours) => {
  const hrs = Math.max(0, Number(totalHours || 0));
  if (hrs <= 0) return '—';
  return formatDurationCompact(Math.round(hrs * 60));
};

const ACTIVE_TICKET_STATUSES = ['submitted_to_asp', 'submitted_to_kd', 'revision_required'];

/**
 * Compute unified SLO state, badge label, CSS class, progress %, stage info, and sort value.
 */
export const computeSloMeta = (ticket, nowMs = Date.now()) => {
  if (!ticket) {
    return {
      state: 'none',
      stageKey: null,
      stageLabel: '',
      label: '—',
      detailLabel: '—',
      subLabel: '',
      chipClass: 'slo-none',
      iconKey: 'none',
      pct: 0,
      isRevision: false,
      sortDiff: Number.MAX_SAFE_INTEGER,
    };
  }

  const isActive = ACTIVE_TICKET_STATUSES.includes(ticket.status);

  // 1. Tiket sudah melewati tahap persetujuan (final keputusan ASP/KD)
  if (!isActive || ticket.kd_decision_at) {
    const isBreachedFinal = ticket.slo_status === 'breached_sla';
    return {
      state: isBreachedFinal ? 'breached_sla' : 'met_sla',
      stageKey: ticket.slo_current_stage || null,
      stageLabel: STAGE_LABELS[ticket.slo_current_stage] || '',
      label: isBreachedFinal ? 'Terlambat' : 'Tepat Waktu',
      detailLabel: isBreachedFinal ? 'Terlambat' : 'Tepat Waktu',
      subLabel: isBreachedFinal ? 'Melewati Batas SLO' : 'Diselesaikan Tepat Waktu',
      chipClass: isBreachedFinal ? 'slo-breached' : 'slo-met',
      iconKey: isBreachedFinal ? 'alert' : 'check',
      pct: 100,
      isRevision: false,
      sortDiff: isBreachedFinal ? 9e12 : 1e13,
    };
  }

  // Infer stage aktif dari status jika kolom slo_current_stage kosong
  const stageKey =
    ticket.slo_current_stage ||
    (ticket.status === 'submitted_to_kd'
      ? 'kd_approval'
      : ticket.status === 'revision_required'
        ? 'applicant_revision'
        : 'asp_review');

  const stageLabel = STAGE_LABELS[stageKey] || '';
  const isRevision = ticket.status === 'revision_required';

  if (!ticket.slo_deadline_at) {
    return {
      state: 'none',
      stageKey,
      stageLabel,
      label: '—',
      detailLabel: '—',
      subLabel: '',
      chipClass: 'slo-none',
      iconKey: 'none',
      pct: 0,
      isRevision,
      sortDiff: Number.MAX_SAFE_INTEGER,
    };
  }

  const deadlineMs = new Date(ticket.slo_deadline_at).getTime();
  const startedMs = new Date(ticket.slo_started_at || ticket.submitted_at || ticket.created_at || nowMs).getTime();
  const totalMs = Math.max(1, (ticket.slo_target_hours || 24) * 3600000);

  const diffMs = deadlineMs - nowMs;
  const elapsedMs = Math.max(0, nowMs - startedMs);
  const usedPct = Math.min(100, Math.max(0, Math.round((elapsedMs / totalMs) * 100)));

  const isBreached = diffMs < 0;
  const absMinutes = isBreached
    ? Math.floor(Math.abs(diffMs) / 60000)
    : Math.ceil(diffMs / 60000);
  const dur = formatDurationCompact(absMinutes);

  if (isBreached) {
    return {
      state: 'breached',
      stageKey,
      stageLabel,
      label: `Lewat ${dur}`,
      detailLabel: isRevision ? 'Revisi Terlambat' : 'Melewati Batas',
      subLabel: `Lewat ${dur}`,
      chipClass: 'slo-breached',
      iconKey: 'alert',
      pct: 100,
      isRevision,
      sortDiff: diffMs,
    };
  }

  return {
    state: 'on_track',
    stageKey,
    stageLabel,
    label: isRevision ? `Revisi · ${dur}` : dur,
    detailLabel: isRevision ? 'Revisi Aktif' : 'Sesuai Target',
    subLabel: `Sisa ${dur}`,
    chipClass: isRevision ? 'slo-revision' : 'slo-ok',
    iconKey: isRevision ? 'revision' : 'clock',
    pct: usedPct,
    isRevision,
    sortDiff: diffMs,
  };
};
