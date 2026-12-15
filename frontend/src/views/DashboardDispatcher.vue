<template>
  <div class="dashboard-page">
    <!-- KPI Summary Cards -->
    <section v-if="isLoading" class="kpi-grid">
      <div v-for="n in 4" :key="n" class="kpi-card">
        <div class="skeleton" style="height:56px;border-radius:4px;"></div>
      </div>
    </section>
    <section v-else class="kpi-grid" aria-label="Ringkasan Kinerja SLO">
      <button
        type="button"
        class="kpi-card kpi-card--danger"
        @click="navigateToChip('slo_alert')"
        title="Tiket aktif (antrean/revisi) yang melewati batas waktu SLO"
      >
        <div class="kpi-head">
          <div class="kpi-title-wrap">
            <span class="kpi-dot kpi-dot--danger"></span>
            <span class="kpi-label">Terlambat SLO</span>
          </div>
          <span class="icon-tint-box icon-tint--danger kpi-icon-box">
            <AlertTriangle :size="15" :stroke-width="1.75" />
          </span>
        </div>
        <div class="kpi-value-row">
          <span class="kpi-value kpi-value--danger tabular-nums">{{ sloSummary.breachedActive }}</span>
          <span class="kpi-sub">Perlu tindak lanjut</span>
        </div>
      </button>

      <button
        type="button"
        class="kpi-card kpi-card--ok"
        @click="navigateToChip('pending')"
        title="Tiket aktif menunggu tinjauan ASP / persetujuan KD dalam batas SLO"
      >
        <div class="kpi-head">
          <div class="kpi-title-wrap">
            <span class="kpi-dot kpi-dot--ok"></span>
            <span class="kpi-label">Sesuai Target</span>
          </div>
          <span class="icon-tint-box icon-tint--success kpi-icon-box">
            <Clock :size="15" :stroke-width="1.75" />
          </span>
        </div>
        <div class="kpi-value-row">
          <span class="kpi-value tabular-nums">{{ sloSummary.onTrackActive }}</span>
          <span class="kpi-sub">Dalam batas waktu</span>
        </div>
      </button>

      <button
        type="button"
        class="kpi-card kpi-card--revision"
        @click="navigateToChip('rejected_rev')"
        title="Tiket dengan penghitung revisi aktif di tangan pemohon"
      >
        <div class="kpi-head">
          <div class="kpi-title-wrap">
            <span class="kpi-dot kpi-dot--revision"></span>
            <span class="kpi-label">Revisi di Pemohon</span>
          </div>
          <span class="icon-tint-box icon-tint--purple kpi-icon-box">
            <RotateCw :size="15" :stroke-width="1.75" />
          </span>
        </div>
        <div class="kpi-value-row">
          <span class="kpi-value tabular-nums">{{ sloSummary.revisionCount }}</span>
          <span class="kpi-sub">Menunggu pemohon</span>
        </div>
      </button>

      <button
        type="button"
        class="kpi-card kpi-card--met"
        @click="$router.push('/tickets')"
        title="Tiket yang sudah diputuskan sesuai target SLO"
      >
        <div class="kpi-head">
          <div class="kpi-title-wrap">
            <span class="kpi-dot kpi-dot--met"></span>
            <span class="kpi-label">Keputusan Tepat Waktu</span>
          </div>
          <span class="icon-tint-box icon-tint--info kpi-icon-box">
            <CheckCircle2 :size="15" :stroke-width="1.75" />
          </span>
        </div>
        <div class="kpi-value-row">
          <span class="kpi-value tabular-nums">{{ sloSummary.decidedMet }} / {{ sloSummary.decidedTotal }}</span>
          <span class="kpi-sub tabular-nums">{{ metRatePct }}% tepat waktu</span>
        </div>
      </button>
    </section>

    <!-- Charts Row (50:50) -->
    <div class="charts-row">
      <!-- Left: Monthly Trend Bar Chart -->
      <div class="card chart-card">
        <div class="chart-card-head">
          <div>
            <h2 class="chart-title">
              <TrendingUp :size="16" :stroke-width="1.75" />
              <span>Tren Tiket Bulanan</span>
            </h2>
            <p class="chart-subtitle">Volume pengajuan masuk per bulan — Tahun {{ currentYear }}</p>
          </div>
          <div class="chart-head-actions">
            <span class="year-tag tabular-nums">{{ currentYear }}</span>
            <button
              type="button"
              class="btn btn-outline btn-icon btn-sm"
              @click="loadAllTickets"
              :disabled="isLoading"
              title="Segarkan data beranda"
              aria-label="Segarkan"
            >
              <RefreshCw :size="14" :stroke-width="1.75" :class="{ 'spin-anim': isLoading }" />
            </button>
          </div>
        </div>
        <div class="chart-area">
          <div v-if="isLoading" class="skeleton" style="height:230px;border-radius:4px;"></div>
          <div v-else-if="maxMonthly === 0" class="chart-empty">
            <Inbox :size="28" :stroke-width="1.5" />
            <span>Belum ada pengajuan tiket tahun ini.</span>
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
                  :style="{ height: month.total > 0 ? Math.max((month.total / maxMonthly * 100), 8) + '%' : '3px' }"
                ></div>
              </div>
              <span v-if="month.total > 0" class="bar-val tabular-nums">{{ month.total }}</span>
              <span class="bar-label">{{ month.label }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Procedure Breakdown Donut -->
      <div class="card chart-card">
        <div class="chart-card-head">
          <div>
            <h2 class="chart-title">
              <PieChart :size="16" :stroke-width="1.75" />
              <span>Sebaran Prosedur</span>
            </h2>
            <p class="chart-subtitle">Klik jenis prosedur untuk memfilter daftar tiket</p>
          </div>
          <span v-if="!isLoading" class="year-tag tabular-nums">{{ allTickets.length }} Total</span>
        </div>
        <div class="chart-area chart-area--center">
          <div v-if="isLoading" class="skeleton" style="height:230px;width:100%;border-radius:4px;"></div>
          <div v-else-if="allTickets.length === 0" class="chart-empty">
            <Inbox :size="28" :stroke-width="1.5" />
            <span>Belum ada tiket.</span>
          </div>
          <div v-else class="donut-wrap">
            <svg viewBox="0 0 100 100" class="donut-svg">
              <circle cx="50" cy="50" r="35" fill="none" stroke="var(--border-subtle)" stroke-width="16"/>
              <template v-for="(seg, i) in donutSegments" :key="i">
                <circle
                  cx="50" cy="50" r="35"
                  fill="none"
                  :stroke="seg.color"
                  stroke-width="16"
                  :stroke-dasharray="`${seg.dash} ${seg.gap}`"
                  :stroke-dashoffset="seg.offset"
                  transform="rotate(-90 50 50)"
                  style="cursor:pointer;"
                  @click="navigateToCategory(seg.key)"
                />
              </template>
              <text x="50" y="47" text-anchor="middle" class="donut-num tabular-nums">{{ allTickets.length }}</text>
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
                <span class="legend-val tabular-nums">{{ seg.count }}</span>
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
        >
          <span class="icon-tint-box icon-tint--navy quick-action-icon">
            <component :is="action.icon" :size="16" :stroke-width="1.75" />
          </span>
          <div class="quick-action-body">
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
import {
  AlertTriangle,
  Clock,
  RotateCw,
  CheckCircle2,
  TrendingUp,
  RefreshCw,
  Inbox,
  PieChart,
  FilePlus2,
  ClipboardList,
  ClipboardCheck,
  FileText,
  BarChart3,
} from 'lucide-vue-next';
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

const metRatePct = computed(() =>
  sloSummary.value.decidedTotal > 0
    ? Math.round((sloSummary.value.decidedMet / sloSummary.value.decidedTotal) * 100)
    : 0
);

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
  perbaikan:    { label: 'Perbaikan',    color: '#1a3a6b' },
  pengadaan:    { label: 'Pengadaan',    color: '#2563eb' },
  mutasi:       { label: 'Mutasi',       color: '#d97706' },
  pemeliharaan: { label: 'Pemeliharaan', color: '#15803d' },
  pemutihan:    { label: 'Pemutihan',    color: '#64748b' },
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
    actions.push({
      to: '/tickets/create',
      title: 'Buat Tiket Baru',
      desc: 'Ajukan perbaikan, pengadaan, atau mutasi',
      icon: FilePlus2,
    });
  }
  actions.push({
    to: '/tickets',
    title: 'Daftar Semua Tiket',
    desc: 'Filter per unit, status, dan ekspor Excel',
    icon: ClipboardList,
  });
  if (role === 'asp_wilayah') {
    actions.push({
      to: '/tickets/asp-review',
      title: 'Antrean Tinjauan ASP',
      desc: 'Verifikasi teknis tiket wilayah Anda',
      icon: ClipboardCheck,
    });
  }
  if (role === 'kd_sarpras') {
    actions.push({
      to: '/approval-desk',
      title: 'Meja Persetujuan KD',
      desc: 'Setujui, minta revisi, atau tolak pengajuan',
      icon: CheckCircle2,
    });
  }
  if (['admin_sarpras', 'kd_sarpras', 'asp_wilayah', 'koordinator_ski', 'koordinator_utama'].includes(role)) {
    actions.push({
      to: '/purchase-orders',
      title: 'Manajemen PO & BAST',
      desc: 'Kelola penerbitan PO dan arsip scan BAST',
      icon: FileText,
    });
  }
  if (['kepsek', 'asp_wilayah', 'kd_sarpras', 'koordinator_ski', 'koordinator_utama', 'admin_sarpras', 'superadmin'].includes(role)) {
    const repTitle = role === 'kepsek' ? 'Laporan Unit' : role === 'asp_wilayah' ? 'Laporan Wilayah' : 'Laporan Sarpras';
    actions.push({
      to: '/reports',
      title: repTitle,
      desc: 'Pratinjau rekapitulasi dan unduh PDF / Excel',
      icon: BarChart3,
    });
  }
  return actions;
});
</script>

<style scoped>
.dashboard-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.spin-anim { animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* ── KPI SUMMARY CARDS (4-column crisp ERP grid) ── */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.75rem;
}
.kpi-card {
  --kpi-accent: var(--color-primary);
  --kpi-ring: rgba(26, 58, 107, 0.14);
  --kpi-active-bg: rgba(26, 58, 107, 0.03);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 0.7rem;
  padding: 0.85rem 1rem;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px);
  box-shadow: var(--shadow-sm);
  cursor: pointer;
  text-align: left;
  font-family: inherit;
  transition: border-color 0.14s ease, box-shadow 0.14s ease, background-color 0.14s ease, transform 0.1s ease;
}
.kpi-card--danger   { --kpi-accent: var(--color-error); --kpi-ring: rgba(220, 38, 38, 0.14); --kpi-active-bg: rgba(220, 38, 38, 0.035); }
.kpi-card--ok       { --kpi-accent: var(--color-success); --kpi-ring: rgba(21, 128, 61, 0.14); --kpi-active-bg: rgba(21, 128, 61, 0.035); }
.kpi-card--revision { --kpi-accent: #7c3aed; --kpi-ring: rgba(124, 58, 237, 0.14); --kpi-active-bg: rgba(124, 58, 237, 0.035); }
.kpi-card--met      { --kpi-accent: var(--color-info); --kpi-ring: rgba(37, 99, 235, 0.14); --kpi-active-bg: rgba(37, 99, 235, 0.035); }
.dark .kpi-card--revision { --kpi-accent: #a78bfa; --kpi-ring: rgba(167, 139, 250, 0.22); --kpi-active-bg: rgba(167, 139, 250, 0.08); }

.kpi-card:hover {
  border-color: var(--kpi-accent);
  box-shadow: 0 0 0 2px var(--kpi-ring), var(--shadow-sm);
}
.kpi-card:focus-visible {
  outline: none;
  border-color: var(--kpi-accent);
  box-shadow: 0 0 0 2px var(--kpi-ring), var(--shadow-sm);
}
.kpi-card:active {
  transform: scale(0.99);
  background: var(--kpi-active-bg);
  border-color: var(--kpi-accent);
  box-shadow: 0 0 0 3px var(--kpi-ring);
}
.kpi-card:hover .kpi-icon-box,
.kpi-card:active .kpi-icon-box {
  transform: scale(1.06);
}

.kpi-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}
.kpi-title-wrap {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  min-width: 0;
}
.kpi-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
}
.kpi-dot--danger   { background: var(--color-error); }
.kpi-dot--ok       { background: var(--color-success); }
.kpi-dot--revision { background: #7c3aed; }
.kpi-dot--met      { background: var(--color-info); }
.dark .kpi-dot--revision { background: #a78bfa; }

.kpi-label {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.035em;
  color: var(--text-secondary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.kpi-value-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.5rem;
}
.kpi-value {
  font-size: 1.55rem;
  font-weight: 700;
  color: var(--text-primary);
  line-height: 1.1;
}
.kpi-value--danger {
  color: var(--color-error);
}
.kpi-sub {
  font-size: 0.74rem;
  font-weight: 500;
  color: var(--text-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

@media (max-width: 1024px) {
  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 520px) {
  .kpi-grid {
    grid-template-columns: 1fr;
  }
}

/* ═══════════════════════════════════════════════════
   CHARTS ROW (50 : 50)
   ═══════════════════════════════════════════════════ */
.charts-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}
@media (max-width: 900px) { .charts-row { grid-template-columns: 1fr; } }

.chart-card {
  padding: 1rem 1.25rem;
  display: flex;
  flex-direction: column;
  min-height: 325px;
}
.chart-card-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid var(--border-subtle);
}
.chart-head-actions {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.chart-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.9375rem;
  font-weight: 700;
  color: var(--text-primary);
}
.chart-subtitle { font-size: 0.78rem; color: var(--text-muted); margin-top: 2px; }
.year-tag {
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--color-primary);
  background: var(--color-info-bg);
  border: 1px solid var(--color-info-border);
  padding: 0.2rem 0.55rem;
  border-radius: 4px;
}
.dark .year-tag {
  color: var(--color-info);
}

.chart-area {
  margin-top: 1rem;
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
  font-size: 0.85rem;
  text-align: center;
  padding: 2.5rem 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
}

/* Bar Chart */
.bar-chart {
  display: flex;
  align-items: flex-end;
  gap: 8px;
  height: 220px;
  padding-top: 24px;
  padding-bottom: 24px;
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
  border-radius: 3px 3px 0 0;
  transition: height 0.4s ease, background-color 0.15s;
  opacity: 0.9;
}
.dark .bar-fill:not(.bar-fill--zero) {
  background: #3b82f6;
}
.bar-fill--zero { background: var(--border-color); opacity: 0.55; border-radius: 2px; }
.bar-col:hover .bar-fill:not(.bar-fill--zero) { opacity: 1; background: var(--color-accent, #c8a84b); }
.bar-val {
  position: absolute;
  top: -18px;
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--color-primary);
  line-height: 1;
}
.dark .bar-val {
  color: var(--color-info);
}
.bar-label {
  font-size: 0.72rem;
  font-weight: 600;
  color: var(--text-muted);
  position: absolute;
  bottom: -20px;
  white-space: nowrap;
}

/* Donut Chart */
.donut-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 1.5rem;
  flex-wrap: wrap;
}
.donut-svg { width: 176px; height: 176px; flex-shrink: 0; }
.donut-num { font-size: 16px; font-weight: 700; fill: var(--text-primary); }
.donut-sub { font-size: 7.5px; fill: var(--text-muted); }
.donut-legend { display: flex; flex-direction: column; gap: 0.35rem; flex: 1; min-width: 160px; }
.legend-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.83rem;
  padding: 0.36rem 0.55rem;
  border-radius: 4px;
  border: 1px solid transparent;
  background: transparent;
  cursor: pointer;
  text-align: left;
  font-family: inherit;
  transition: background-color 0.12s, border-color 0.12s;
  width: 100%;
}
.legend-item:hover {
  background: var(--bg-surface-subtle);
  border-color: var(--border-color);
}
.legend-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.legend-label { flex: 1; color: var(--text-secondary); font-weight: 500; }
.legend-val { font-weight: 700; color: var(--text-primary); font-size: 0.86rem; }

/* ═══════════════════════════════════════════════════
   QUICK ACTIONS (COMPACT ERP TILES)
   ═══════════════════════════════════════════════════ */
.quick-actions-section { margin-top: 0.15rem; }
.section-heading {
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--text-muted);
  margin-bottom: 0.55rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
.quick-actions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 0.75rem;
}
.quick-action-card {
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px);
  padding: 0.8rem 0.95rem;
  text-decoration: none;
  cursor: pointer;
  transition: border-color 0.14s ease, background-color 0.14s ease, box-shadow 0.14s ease, transform 0.1s ease;
  box-shadow: var(--shadow-sm);
}
.quick-action-card:hover {
  border-color: var(--color-primary);
  background: var(--bg-surface-subtle);
  box-shadow: 0 0 0 2px rgba(26, 58, 107, 0.12), var(--shadow-sm);
}
.quick-action-card:active {
  transform: scale(0.99);
  box-shadow: 0 0 0 2px rgba(26, 58, 107, 0.2);
}
.dark .quick-action-card:hover {
  border-color: var(--color-info);
  box-shadow: 0 0 0 2px rgba(96, 165, 250, 0.18), var(--shadow-sm);
}
.quick-action-icon {
  width: 32px;
  height: 32px;
  margin-top: 1px;
}
.quick-action-card:hover .quick-action-icon {
  background: rgba(26, 58, 107, 0.16);
}
.dark .quick-action-card:hover .quick-action-icon {
  background: rgba(96, 165, 250, 0.22);
}
.quick-action-body {
  min-width: 0;
}
.quick-action-title { font-size: 0.83rem; font-weight: 700; color: var(--text-primary); line-height: 1.3; }
.quick-action-desc  { font-size: 0.73rem; color: var(--text-muted); margin-top: 2px; line-height: 1.35; }
</style>
