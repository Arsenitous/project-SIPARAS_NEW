<template>
  <div class="dashboard-page">
    <!-- Compact SLO Health Monitoring Bar -->
    <section v-if="isLoading" class="slo-monitor-grid">
      <div v-for="n in 4" :key="n" class="skeleton" style="height:68px;border-radius:14px;"></div>
    </section>
    <section v-else class="slo-monitor-grid">
      <button
        type="button"
        class="slo-stat-pill slo-pill--danger"
        @click="navigateToChip('slo_alert')"
        title="Tiket aktif (antrean/revisi) yang melewati batas waktu SLO"
      >
        <span class="slo-stat-icon">🔴</span>
        <div class="slo-stat-info">
          <span class="slo-stat-num">{{ sloSummary.breachedActive }}</span>
          <span class="slo-stat-lbl">Melewati Batas SLO</span>
        </div>
      </button>
      <button
        type="button"
        class="slo-stat-pill slo-pill--ok"
        @click="navigateToChip('pending')"
        title="Tiket aktif menunggu review ASP / approval KD dalam batas SLO"
      >
        <span class="slo-stat-icon">🟢</span>
        <div class="slo-stat-info">
          <span class="slo-stat-num">{{ sloSummary.onTrackActive }}</span>
          <span class="slo-stat-lbl">Berjalan Tepat Waktu</span>
        </div>
      </button>
      <button
        type="button"
        class="slo-stat-pill slo-pill--purple"
        @click="navigateToChip('rejected_rev')"
        title="Tiket dengan countdown revisi aktif di tangan pemohon"
      >
        <span class="slo-stat-icon">🔄</span>
        <div class="slo-stat-info">
          <span class="slo-stat-num">{{ sloSummary.revisionCount }}</span>
          <span class="slo-stat-lbl">Revisi di Pemohon</span>
        </div>
      </button>
      <button
        type="button"
        class="slo-stat-pill slo-pill--met"
        @click="$router.push('/tickets')"
        title="Tiket yang sudah diputuskan sesuai target SLO"
      >
        <span class="slo-stat-icon">✅</span>
        <div class="slo-stat-info">
          <span class="slo-stat-num">{{ sloSummary.decidedMet }} / {{ sloSummary.decidedTotal }}</span>
          <span class="slo-stat-lbl">Keputusan Tepat Waktu</span>
        </div>
      </button>
    </section>

    <!-- Charts Row (Dibesarkan & Pembagian 50:50) -->
    <div class="charts-row">
      <!-- Left (50%): Monthly Trend Bar Chart -->
      <div class="card chart-card">
        <div class="chart-card-head">
          <div>
            <h2 class="chart-title">📈 Tren Tiket Bulanan</h2>
            <p class="chart-subtitle">Volume pengajuan masuk per bulan — Tahun {{ currentYear }}</p>
          </div>
          <div style="display:flex;align-items:center;gap:0.45rem;">
            <span class="year-pill">{{ currentYear }}</span>
            <button
              type="button"
              class="refresh-mini-btn"
              @click="loadAllTickets"
              :disabled="isLoading"
              title="Segarkan data dashboard"
              aria-label="Segarkan"
            >
              <span :class="{ 'spin-anim': isLoading }">↺</span>
            </button>
          </div>
        </div>
        <div class="chart-area">
          <div v-if="isLoading" class="skeleton" style="height:250px;border-radius:10px;"></div>
          <div v-else-if="maxMonthly === 0" class="chart-empty">
            <span style="font-size:1.75rem;">📭</span><br>Belum ada pengajuan tiket tahun ini.
          </div>
          <div v-else class="bar-chart">
            <div
              v-for="(month, idx) in monthlyData"
              :key="idx"
              class="bar-col"
              :title="`${month.label} ${currentYear}: ${month.total} tiket`"
            >
              <div class="bar-wrap">
                <div
                  class="bar-fill"
                  :class="{ 'bar-fill--zero': month.total === 0 }"
                  :style="{ height: month.total > 0 ? Math.max((month.total / maxMonthly * 100), 8) + '%' : '4px' }"
                ></div>
              </div>
              <span v-if="month.total > 0" class="bar-val">{{ month.total }}</span>
              <span class="bar-label">{{ month.label }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right (50%): Procedure Breakdown Donut -->
      <div class="card chart-card">
        <div class="chart-card-head">
          <div>
            <h2 class="chart-title">🗂 Sebaran Prosedur</h2>
            <p class="chart-subtitle">Klik jenis prosedur untuk filter tiket</p>
          </div>
          <span v-if="!isLoading" class="year-pill">{{ allTickets.length }} Total</span>
        </div>
        <div class="chart-area chart-area--center">
          <div v-if="isLoading" class="skeleton" style="height:250px;width:100%;border-radius:10px;"></div>
          <div v-else-if="allTickets.length === 0" class="chart-empty">
            <span style="font-size:1.75rem;">📭</span><br>Belum ada tiket.
          </div>
          <div v-else class="donut-wrap">
            <svg viewBox="0 0 100 100" class="donut-svg">
              <circle cx="50" cy="50" r="35" fill="none" stroke="var(--border-color)" stroke-width="17"/>
              <template v-for="(seg, i) in donutSegments" :key="i">
                <circle
                  cx="50" cy="50" r="35"
                  fill="none"
                  :stroke="seg.color"
                  stroke-width="17"
                  :stroke-dasharray="`${seg.dash} ${seg.gap}`"
                  :stroke-dashoffset="seg.offset"
                  transform="rotate(-90 50 50)"
                  style="cursor:pointer;"
                  @click="navigateToCategory(seg.key)"
                />
              </template>
              <text x="50" y="47" text-anchor="middle" class="donut-num">{{ allTickets.length }}</text>
              <text x="50" y="58" text-anchor="middle" class="donut-sub">tiket</text>
            </svg>
            <div class="donut-legend">
              <button
                v-for="seg in donutSegments"
                :key="seg.key"
                type="button"
                class="legend-item"
                :title="`Lihat ${seg.count} tiket ${seg.label}`"
                @click="navigateToCategory(seg.key)"
              >
                <span class="legend-dot" :style="{ background: seg.color }"></span>
                <span class="legend-label">{{ seg.label }}</span>
                <span class="legend-val">{{ seg.count }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div v-if="quickActions.length" class="quick-actions-section">
      <h2 class="section-heading">Aksi Cepat</h2>
      <div class="quick-actions-grid">
        <router-link
          v-for="action in quickActions"
          :key="action.to"
          :to="action.to"
          class="quick-action-card"
          :class="`quick-action--${action.color}`"
        >
          <span class="quick-action-icon" v-html="action.icon"></span>
          <div>
            <p class="quick-action-title">{{ action.title }}</p>
            <p class="quick-action-desc">{{ action.desc }}</p>
          </div>
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useTicketStore } from '@/stores/ticket';
import { computeSloMeta } from '@/utils/sloFormat';

const authStore = useAuthStore();
const ticketStore = useTicketStore();
const router = useRouter();

const isLoading = ref(true);
const allTickets = ref([]);
const currentYear = new Date().getFullYear();

const navigateToChip = (chipKey) => {
  router.push({ path: '/tickets', query: { chip: chipKey } });
};

const navigateToCategory = (categoryKey) => {
  router.push({ path: '/tickets', query: { category: categoryKey } });
};

const loadAllTickets = async () => {
  isLoading.value = true;
  try {
    const res = await ticketStore.fetchTickets({ per_page: 500 });
    allTickets.value = res?.data || [];
  } catch {
    allTickets.value = [];
  } finally {
    isLoading.value = false;
  }
};

onMounted(() => loadAllTickets());

const sloSummary = computed(() => {
  let breachedActive = 0;
  let onTrackActive = 0;
  let revisionCount = 0;
  let decidedMet = 0;
  let decidedTotal = 0;

  allTickets.value.forEach(t => {
    const slo = computeSloMeta(t);
    if (['submitted_to_asp', 'submitted_to_kd', 'revision_required'].includes(t.status)) {
      if (slo.state === 'breached') breachedActive++;
      else if (t.status !== 'revision_required' && slo.state === 'on_track') onTrackActive++;
      if (t.status === 'revision_required') revisionCount++;
    } else if (slo.state === 'met_sla' || slo.state === 'breached_sla') {
      decidedTotal++;
      if (slo.state === 'met_sla') decidedMet++;
    }
  });

  return { breachedActive, onTrackActive, revisionCount, decidedMet, decidedTotal };
});

// Tren Bulanan
const monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
const monthlyData = computed(() => {
  const counts = Array(12).fill(0);
  allTickets.value.forEach(t => {
    const d = new Date(t.created_at);
    if (d.getFullYear() === currentYear) counts[d.getMonth()]++;
  });
  return counts.map((total, i) => ({ label: monthLabels[i], total }));
});
const maxMonthly = computed(() => Math.max(...monthlyData.value.map(m => m.total), 0));

// Donut chart
const donutMeta = {
  perbaikan:    { label: 'Perbaikan',    color: '#6366f1' },
  pengadaan:    { label: 'Pengadaan',    color: '#3b82f6' },
  mutasi:       { label: 'Mutasi',       color: '#f59e0b' },
  pemeliharaan: { label: 'Pemeliharaan', color: '#22c55e' },
  pemutihan:    { label: 'Pemutihan',    color: '#94a3b8' },
};
const donutSegments = computed(() => {
  const circumference = 2 * Math.PI * 35;
  const total = allTickets.value.length || 1;
  const counts = {};
  allTickets.value.forEach(t => { counts[t.procedure_type] = (counts[t.procedure_type] || 0) + 1; });

  let offsetAcc = 0;
  return Object.entries(donutMeta)
    .map(([key, meta]) => {
      const count = counts[key] || 0;
      const dash = (count / total) * circumference;
      const gap  = circumference - dash;
      const seg  = { key, ...meta, count, dash, gap, offset: circumference - offsetAcc };
      offsetAcc += dash;
      return seg;
    })
    .filter(s => s.count > 0);
});

// Quick Actions
const quickActions = computed(() => {
  const role = authStore.user?.role;
  const actions = [];
  if (['superadmin', 'kepsek', 'dept_ygpkb', 'asp_wilayah', 'kd_sarpras'].includes(role)) {
    actions.push({ to: '/tickets/create', title: 'Buat Tiket Baru', desc: 'Ajukan perbaikan, pengadaan, atau mutasi', color: 'blue',
      icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>` });
  }
  actions.push({ to: '/tickets', title: 'Daftar Semua Tiket', desc: 'Filter per unit, status, & ekspor Excel', color: 'indigo',
    icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 9a2 2 0 012-2h16a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V9z"/><path d="M15 12h.01"/></svg>` });
  if (role === 'asp_wilayah') {
    actions.push({ to: '/tickets/asp-review', title: 'Antrean Review ASP', desc: 'Verifikasi teknis tiket dari unit wilayah Anda', color: 'purple',
      icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>` });
  }
  if (role === 'kd_sarpras') {
    actions.push({ to: '/approval-desk', title: 'Meja Approval KD', desc: 'Setujui, minta revisi, atau tolak pengajuan', color: 'purple',
      icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>` });
  }
  if (['admin_sarpras', 'kd_sarpras', 'asp_wilayah', 'koordinator_ski', 'koordinator_utama'].includes(role)) {
    actions.push({ to: '/purchase-orders', title: 'Manajemen PO & BAST', desc: 'Kelola penerbitan PO & arsip scan BAST', color: 'green',
      icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>` });
  }
  if (['kepsek', 'asp_wilayah', 'kd_sarpras', 'koordinator_ski', 'koordinator_utama', 'admin_sarpras', 'superadmin'].includes(role)) {
    const repTitle = role === 'kepsek' ? 'Laporan Unit' : role === 'asp_wilayah' ? 'Laporan Wilayah' : 'Laporan Sarpras';
    actions.push({ to: '/reports', title: repTitle, desc: 'Pratinjau rekapitulasi & cetak PDF / Excel', color: 'teal',
      icon: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>` });
  }
  return actions;
});
</script>

<style scoped>
.dashboard-page {
  display: flex;
  flex-direction: column;
  gap: 1.35rem;
}

.spin-anim { display: inline-block; animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* ── SLO Monitor Strip ── */
.slo-monitor-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.9rem;
}
@media (max-width: 900px) { .slo-monitor-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 520px) { .slo-monitor-grid { grid-template-columns: 1fr; } }

.slo-stat-pill {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.9rem 1.1rem;
  border-radius: var(--radius-lg);
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-left: 4px solid var(--border-color);
  box-shadow: var(--shadow-sm);
  cursor: pointer;
  text-align: left;
  transition: transform 0.15s, box-shadow 0.15s;
}
.slo-stat-pill:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
.slo-pill--danger  { border-left-color: #dc2626; }
.slo-pill--purple  { border-left-color: #7c3aed; }
.slo-pill--ok      { border-left-color: #16a34a; }
.slo-pill--met     { border-left-color: #2563eb; }

.slo-stat-icon { font-size: 1.3rem; flex-shrink: 0; }
.slo-stat-info { display: flex; flex-direction: column; min-width: 0; }
.slo-stat-num  { font-size: 1.2rem; font-weight: 800; color: var(--text-primary); line-height: 1.15; }
.slo-stat-lbl  { font-size: 0.75rem; color: var(--text-muted); font-weight: 600; margin-top: 2px; }

/* ═══════════════════════════════════════════════════
   CHARTS ROW — DIBESARKAN & PEMBAGIAN 50 : 50
   ═══════════════════════════════════════════════════ */
.charts-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.25rem;
}
@media (max-width: 900px) { .charts-row { grid-template-columns: 1fr; } }

.chart-card {
  padding: 1.55rem 1.65rem;
  display: flex;
  flex-direction: column;
  min-height: 365px;
}
.chart-card-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}
.chart-title { font-size: 1.05rem; font-weight: 800; color: var(--text-primary); }
.chart-subtitle { font-size: 0.82rem; color: var(--text-muted); margin-top: 3px; }
.year-pill {
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--color-primary);
  background: rgba(26, 58, 107, 0.08);
  padding: 0.24rem 0.72rem;
  border-radius: 999px;
}
.refresh-mini-btn {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-page);
  color: var(--text-secondary);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.92rem;
  transition: all 0.15s;
}
.refresh-mini-btn:hover { background: var(--color-info-bg); color: var(--color-info); border-color: var(--color-info-border); }

.chart-area {
  margin-top: 1.35rem;
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
}
.chart-area--center {
  justify-content: center;
}
.chart-empty {
  color: var(--text-muted);
  font-size: 0.88rem;
  text-align: center;
  padding: 3rem 0;
  line-height: 1.8;
}

/* Bar Chart — Enlarged */
.bar-chart {
  display: flex;
  align-items: flex-end;
  gap: 10px;
  height: 250px;
  padding-top: 26px;
  padding-bottom: 28px;
  position: relative;
}
.bar-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-end;
  height: 100%;
  position: relative;
}
.bar-wrap { flex: 1; display: flex; align-items: flex-end; width: 100%; }
.bar-fill {
  width: 100%;
  background: var(--color-primary, #1a3a6b);
  border-radius: 7px 7px 0 0;
  transition: height 0.5s cubic-bezier(0.4, 0, 0.2, 1), background 0.15s;
  opacity: 0.88;
}
.bar-fill--zero { background: var(--border-color); opacity: 0.6; border-radius: 3px; }
.bar-col:hover .bar-fill:not(.bar-fill--zero) { opacity: 1; background: var(--color-accent, #c8a84b); }
.bar-val {
  position: absolute;
  top: -20px;
  font-size: 0.78rem;
  font-weight: 800;
  color: var(--color-primary);
  line-height: 1;
}
.bar-label {
  font-size: 0.74rem;
  font-weight: 600;
  color: var(--text-muted);
  position: absolute;
  bottom: -24px;
  white-space: nowrap;
}

/* Donut Chart — Enlarged */
.donut-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 1.85rem;
  flex-wrap: wrap;
}
.donut-svg { width: 196px; height: 196px; flex-shrink: 0; }
.donut-num { font-size: 16px; font-weight: 800; fill: var(--text-primary); }
.donut-sub { font-size: 7.5px; fill: var(--text-muted); }
.donut-legend { display: flex; flex-direction: column; gap: 0.48rem; flex: 1; min-width: 165px; }
.legend-item {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  font-size: 0.88rem;
  padding: 0.42rem 0.65rem;
  border-radius: 8px;
  border: 1px solid transparent;
  background: transparent;
  cursor: pointer;
  text-align: left;
  transition: all 0.15s;
  width: 100%;
}
.legend-item:hover {
  background: var(--bg-page);
  border-color: var(--border-color);
}
.legend-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
.legend-label { flex: 1; color: var(--text-secondary); font-weight: 500; }
.legend-val { font-weight: 800; color: var(--text-primary); font-size: 0.92rem; }

/* ═══════════════════════════════════════════════════
   QUICK ACTIONS
   ═══════════════════════════════════════════════════ */
.quick-actions-section { margin-top: 0.25rem; }
.section-heading {
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--text-muted);
  margin-bottom: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}
.quick-actions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 0.85rem;
}
.quick-action-card {
  display: flex;
  align-items: center;
  gap: 0.9rem;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  padding: 0.95rem 1.15rem;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.18s;
  box-shadow: var(--shadow-sm);
}
.quick-action-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
.quick-action-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.quick-action-icon :deep(svg) { width: 18px; height: 18px; }
.quick-action--blue   .quick-action-icon { background: #eff6ff; color: #2563eb; }
.quick-action--indigo .quick-action-icon { background: #eef2ff; color: #4f46e5; }
.quick-action--purple .quick-action-icon { background: #f5f3ff; color: #7c3aed; }
.quick-action--green  .quick-action-icon { background: #f0fdf4; color: #16a34a; }
.quick-action--teal   .quick-action-icon { background: #f0fdfa; color: #0d9488; }
.quick-action-title { font-size: 0.86rem; font-weight: 700; color: var(--text-primary); }
.quick-action-desc  { font-size: 0.74rem; color: var(--text-muted); margin-top: 2px; }
</style>
