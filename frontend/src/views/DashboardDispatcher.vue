<template>
  <div class="dashboard-page">
    <!-- Hero Executive Summary Banner + Pipeline Bar (OPSI A — Fokus Alur Pengajuan) -->
    <section class="hero-pipeline-card">
      <!-- Top Row: Identity, Summary Numbers & Primary Action -->
      <div class="hero-top">
        <div class="hero-identity">
          <div class="hero-scope-pill">
            <span class="hero-scope-dot"></span>
            <span>{{ roleScopeLabel }}</span>
          </div>
          <h1 class="hero-title">Alur Pengajuan Sarpras</h1>
          <p class="hero-subtitle">
            Selamat datang, <strong>{{ displayName }}</strong> — {{ formatDate(now) }}
          </p>
        </div>

        <div class="hero-right">
          <!-- Total & Completion Rate (Pure Flow Metrics — Tanpa Realisasi Rupiah) -->
          <div class="hero-kpi-strip" v-if="!isLoading">
            <div
              class="hero-kpi-item"
              role="button"
              tabindex="0"
              title="Lihat semua tiket"
              @click="$router.push('/tickets')"
            >
              <span class="hero-kpi-num">{{ allTickets.length }}</span>
              <span class="hero-kpi-lbl">Total Tiket</span>
            </div>
            <div class="hero-kpi-divider"></div>
            <div
              class="hero-kpi-item"
              role="button"
              tabindex="0"
              title="Lihat tiket selesai / BAST"
              @click="navigateToChip('completed')"
            >
              <span class="hero-kpi-num hero-kpi-num--emerald">{{ completionRate }}%</span>
              <span class="hero-kpi-lbl">Tuntas (BAST)</span>
            </div>
            <div class="hero-kpi-divider"></div>
            <div
              class="hero-kpi-item"
              role="button"
              tabindex="0"
              :title="`${sloSummary.decidedMet} dari ${sloSummary.decidedTotal} keputusan tepat waktu · Klik untuk pantau tiket kritis SLO`"
              @click="navigateToChip('slo_alert')"
            >
              <span class="hero-kpi-num" :class="sloSummary.complianceRate >= 80 ? 'hero-kpi-num--emerald' : 'hero-kpi-num--amber'">
                {{ sloSummary.complianceRate }}%
              </span>
              <span class="hero-kpi-lbl">Kepatuhan SLO</span>
            </div>
          </div>
          <div class="hero-kpi-strip" v-else>
            <div class="hero-skeleton" style="width:150px;height:42px;"></div>
          </div>

          <div class="hero-actions">
            <button
              class="hero-btn-icon"
              @click="loadAllTickets"
              :disabled="isLoading"
              title="Segarkan data dashboard"
              aria-label="Segarkan"
            >
              <span :class="{ 'spin-anim': isLoading }">↺</span>
            </button>
            <router-link v-if="canCreateTicket" to="/tickets/create" class="hero-btn-primary">
              + Buat Tiket
            </router-link>
            <router-link v-else to="/tickets" class="hero-btn-primary">
              Daftar Tiket →
            </router-link>
          </div>
        </div>
      </div>

      <!-- Segmented Visual Pipeline Progress Bar -->
      <div class="pipeline-bar-section">
        <div class="pipeline-bar-header">
          <span class="pipeline-bar-title">PROPORSI ALUR TIKET</span>
          <span class="pipeline-bar-hint">Klik tahap di bawah untuk memfilter Daftar Tiket secara akurat</span>
        </div>

        <div v-if="isLoading" class="hero-skeleton" style="width:100%;height:12px;border-radius:999px;"></div>
        <div v-else class="pipeline-track" role="img" :aria-label="`Distribusi alur dari ${allTickets.length} tiket`">
          <template v-if="allTickets.length > 0">
            <div
              v-for="stage in pipelineStages"
              :key="stage.chip"
              v-show="stage.count > 0"
              class="pipeline-segment"
              :class="`seg--${stage.color}`"
              :style="{ width: stage.pct + '%' }"
              :title="`${stage.label}: ${stage.count} tiket (${stage.pct}%) — Klik untuk lihat`"
              @click="navigateToChip(stage.chip)"
            ></div>
          </template>
          <div v-else class="pipeline-empty-track"></div>
        </div>
      </div>

      <!-- 4 Mutually Exclusive Pipeline Stage Cards (100% Synced with AllTicketsView Chips) -->
      <div class="pipeline-stages-grid">
        <button
          v-for="stage in pipelineStages"
          :key="stage.chip"
          type="button"
          class="pipeline-stage-btn"
          :class="`stage--${stage.color}`"
          @click="navigateToChip(stage.chip)"
          :title="`Klik untuk melihat ${stage.count} tiket pada tahap ${stage.label}`"
        >
          <div class="stage-top">
            <span class="stage-dot" :class="`dot--${stage.color}`"></span>
            <span class="stage-label">{{ stage.label }}</span>
            <span class="stage-arrow">→</span>
          </div>
          <div class="stage-bottom">
            <span v-if="isLoading" class="hero-skeleton" style="width:36px;height:28px;"></span>
            <template v-else>
              <span class="stage-count">{{ stage.count }}</span>
              <span class="stage-pct">{{ stage.pct }}%</span>
            </template>
          </div>
          <p class="stage-hint">{{ stage.hint }}</p>
        </button>
      </div>
    </section>

    <!-- Compact SLO Health Monitoring Bar -->
    <section class="slo-monitor-grid" v-if="!isLoading">
      <button
        type="button"
        class="slo-stat-pill slo-pill--danger"
        @click="navigateToChip('slo_alert')"
        title="Tiket aktif yang melewati target SLO"
      >
        <span class="slo-stat-icon">🔴</span>
        <div class="slo-stat-info">
          <span class="slo-stat-num">{{ sloSummary.breachedActive }}</span>
          <span class="slo-stat-lbl">Melewati Batas SLO</span>
        </div>
      </button>
      <button
        type="button"
        class="slo-stat-pill slo-pill--warning"
        @click="navigateToChip('slo_alert')"
        title="Tiket aktif mendekati batas deadline SLO"
      >
        <span class="slo-stat-icon">🟡</span>
        <div class="slo-stat-info">
          <span class="slo-stat-num">{{ sloSummary.warningActive }}</span>
          <span class="slo-stat-lbl">Mendekati Deadline</span>
        </div>
      </button>
      <button
        type="button"
        class="slo-stat-pill slo-pill--purple"
        @click="navigateToChip('rejected_rev')"
        title="Tiket dijeda menunggu perbaikan/revisi pemohon"
      >
        <span class="slo-stat-icon">⏸️</span>
        <div class="slo-stat-info">
          <span class="slo-stat-num">{{ sloSummary.pausedCount }}</span>
          <span class="slo-stat-lbl">Dijeda (Revisi)</span>
        </div>
      </button>
      <button
        type="button"
        class="slo-stat-pill slo-pill--ok"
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

    <!-- Charts Row -->
    <div class="charts-row">
      <!-- Monthly Trend Bar Chart -->
      <div class="card chart-card">
        <div class="chart-card-head">
          <div>
            <h2 class="chart-title">📈 Tren Tiket Bulanan</h2>
            <p class="chart-subtitle">Volume pengajuan masuk per bulan — Tahun {{ currentYear }}</p>
          </div>
          <span class="year-pill">{{ currentYear }}</span>
        </div>
        <div class="chart-area">
          <div v-if="isLoading" class="skeleton" style="height:170px;border-radius:8px;"></div>
          <div v-else-if="maxMonthly === 0" class="chart-empty">
            <span style="font-size:1.5rem;">📭</span><br>Belum ada pengajuan tiket tahun ini.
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
              <span v-if="month.total > 0" class="bar-val">{{ month.total }}</span>
              <span class="bar-label">{{ month.label }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Procedure Breakdown Donut (Clickable Legend) -->
      <div class="card chart-card">
        <div class="chart-card-head">
          <div>
            <h2 class="chart-title">🗂 Sebaran Prosedur</h2>
            <p class="chart-subtitle">Klik jenis prosedur untuk filter tiket</p>
          </div>
        </div>
        <div class="chart-area">
          <div v-if="isLoading" class="skeleton" style="height:170px;border-radius:8px;"></div>
          <div v-else-if="allTickets.length === 0" class="chart-empty">
            <span style="font-size:1.5rem;">📭</span><br>Belum ada tiket.
          </div>
          <div v-else class="donut-wrap">
            <svg viewBox="0 0 100 100" class="donut-svg">
              <circle cx="50" cy="50" r="35" fill="none" stroke="var(--border-color)" stroke-width="18"/>
              <template v-for="(seg, i) in donutSegments" :key="i">
                <circle
                  cx="50" cy="50" r="35"
                  fill="none"
                  :stroke="seg.color"
                  stroke-width="18"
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

    <!-- Operational Monitoring Row: Perlu Perhatian + 5 Tiket Terbaru -->
    <div class="ops-row">
      <!-- Left: Perlu Perhatian Segera (Darurat Antre Tindakan + Perlu Revisi) -->
      <div class="card ops-card">
        <div class="ops-card-head">
          <div class="ops-head-left">
            <span class="ops-icon ops-icon--alert">🚨</span>
            <div>
              <h2 class="chart-title">Perlu Perhatian Segera</h2>
              <p class="chart-subtitle">Tiket lewat/mendekati SLO, darurat antre, &amp; perlu revisi</p>
            </div>
          </div>
          <span v-if="attentionTickets.length > 0" class="ops-count-pill ops-count-pill--red">
            {{ attentionTickets.length }}
          </span>
        </div>

        <div v-if="isLoading" style="padding:1rem 1.25rem;">
          <div class="skeleton" style="height:120px;border-radius:8px;"></div>
        </div>
        <div v-else-if="attentionTickets.length === 0" class="ops-empty">
          <span class="ops-empty-icon">✅</span>
          <p class="ops-empty-title">Semua Alur Terkendali</p>
          <p class="ops-empty-sub">Tidak ada tiket darurat yang menunggu tindakan atau revisi saat ini.</p>
        </div>
        <div v-else class="ops-list">
          <div
            v-for="item in attentionTickets.slice(0, 5)"
            :key="item.ticket.id"
            class="ops-item"
            @click="$router.push(`/tickets/${item.ticket.id}`)"
          >
            <code class="ticket-id-badge">#{{ String(item.ticket.id).padStart(4, '0') }}</code>
            <div class="ops-item-body">
              <span class="ops-item-title">{{ item.ticket.title }}</span>
              <span class="ops-item-meta">🏢 {{ item.ticket.unit?.name || '—' }} • {{ formatShortDate(item.ticket.created_at) }}</span>
            </div>
            <div class="ops-item-badges">
              <span
                v-if="item.slo.state !== 'none'"
                class="slo-chip-mini"
                :class="item.slo.chipClass"
              >{{ item.slo.label }}</span>
              <span
                v-if="item.ticket.urgency_level === 'tinggi_darurat'"
                class="badge badge-error"
                style="font-size:0.68rem;"
              >Darurat</span>
              <span class="badge" :class="statusBadge(item.ticket.status)" style="font-size:0.68rem;">
                {{ formatStatus(item.ticket.status) }}
              </span>
            </div>
          </div>
          <div
            v-if="attentionTickets.length > 5"
            class="ops-footer-link"
            @click="navigateToChip((sloSummary.breachedActive + sloSummary.warningActive) > 0 ? 'slo_alert' : 'darurat')"
          >
            Lihat semua tiket prioritas ({{ attentionTickets.length }}) →
          </div>
        </div>
      </div>

      <!-- Right: 5 Tiket Terbaru -->
      <div class="card ops-card">
        <div class="ops-card-head">
          <div class="ops-head-left">
            <span class="ops-icon ops-icon--recent">🕒</span>
            <div>
              <h2 class="chart-title">Aktivitas Tiket Terbaru</h2>
              <p class="chart-subtitle">5 pengajuan terakhir pada cakupan akses Anda</p>
            </div>
          </div>
          <router-link to="/tickets" class="ops-head-link">Semua →</router-link>
        </div>

        <div v-if="isLoading" style="padding:1rem 1.25rem;">
          <div class="skeleton" style="height:120px;border-radius:8px;"></div>
        </div>
        <div v-else-if="recentTickets.length === 0" class="ops-empty">
          <span class="ops-empty-icon">📭</span>
          <p class="ops-empty-title">Belum Ada Pengajuan</p>
          <p class="ops-empty-sub">Tiket yang diajukan akan muncul otomatis di sini.</p>
        </div>
        <div v-else class="ops-list">
          <div
            v-for="ticket in recentTickets"
            :key="ticket.id"
            class="ops-item"
            @click="$router.push(`/tickets/${ticket.id}`)"
          >
            <code class="ticket-id-badge">#{{ String(ticket.id).padStart(4, '0') }}</code>
            <div class="ops-item-body">
              <span class="ops-item-title">{{ ticket.title }}</span>
              <span class="ops-item-meta">
                🏢 {{ ticket.unit?.name || '—' }} • {{ formatType(ticket.procedure_type) }} • {{ formatShortDate(ticket.created_at) }}
              </span>
            </div>
            <span class="badge" :class="statusBadge(ticket.status)" style="font-size:0.68rem;flex-shrink:0;">
              {{ formatStatus(ticket.status) }}
            </span>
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
const now = ref(new Date().toISOString());
const currentYear = new Date().getFullYear();

const canCreateTicket = computed(() =>
  ['superadmin', 'kepsek', 'dept_ygpkb', 'asp_wilayah', 'kd_sarpras'].includes(authStore.user?.role)
);

const displayName = computed(() =>
  authStore.user?.name || formatRole(authStore.user?.role)
);

const roleScopeLabel = computed(() => {
  const role = authStore.user?.role;
  const roleLabel = formatRole(role);
  if (role === 'kepsek' && authStore.user?.unit?.name) {
    return `${roleLabel} • ${authStore.user.unit.name}`;
  }
  if (role === 'asp_wilayah' && authStore.user?.asp_territory) {
    const terr = authStore.user.asp_territory.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    return `${roleLabel} • Wilayah ${terr}`;
  }
  if (role === 'koordinator_ski') {
    return `${roleLabel} • 12 Unit Persekolahan SKI`;
  }
  if (['kd_sarpras', 'koordinator_utama', 'admin_sarpras', 'superadmin'].includes(role)) {
    return `${roleLabel} • Seluruh Unit YGPKB`;
  }
  return roleLabel;
});

// Navigasi ke Daftar Tiket dengan sinkronisasi 100% ke Quick Status Chips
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

// 4 Kelompok Pipeline yang Saling Lepas (Mutually Exclusive — mencakup 100% dari 8 status DB)
// 1. pending      : submitted_to_asp, submitted_to_kd
// 2. in_progress  : approved, in_progress
// 3. completed    : completed, signed_archived
// 4. rejected_rev : revision_required, rejected
const pipelineStages = computed(() => {
  let pending = 0, inProgress = 0, completed = 0, rejectedRev = 0;
  allTickets.value.forEach(t => {
    if (['submitted_to_asp', 'submitted_to_kd'].includes(t.status)) pending++;
    else if (['approved', 'in_progress'].includes(t.status)) inProgress++;
    else if (['completed', 'signed_archived'].includes(t.status)) completed++;
    else if (['revision_required', 'rejected'].includes(t.status)) rejectedRev++;
  });

  const total = allTickets.value.length;
  const pctOf = (n) => (total > 0 ? Math.round((n / total) * 100) : 0);

  return [
    {
      chip: 'pending',
      label: 'Menunggu Verifikasi',
      hint: 'Antre review ASP / approval KD',
      count: pending,
      pct: pctOf(pending),
      color: 'amber',
    },
    {
      chip: 'in_progress',
      label: 'Sedang Diproses',
      hint: 'Disetujui, PO & pengerjaan',
      count: inProgress,
      pct: pctOf(inProgress),
      color: 'sky',
    },
    {
      chip: 'completed',
      label: 'Selesai / BAST',
      hint: 'Pekerjaan tuntas & arsip BAST',
      count: completed,
      pct: pctOf(completed),
      color: 'emerald',
    },
    {
      chip: 'rejected_rev',
      label: 'Revisi / Ditolak',
      hint: 'Perlu perbaikan atau ditolak',
      count: rejectedRev,
      pct: pctOf(rejectedRev),
      color: 'rose',
    },
  ];
});

const completionRate = computed(() => {
  const total = allTickets.value.length;
  if (total === 0) return 0;
  const completedStage = pipelineStages.value.find(s => s.chip === 'completed');
  return Math.round(((completedStage?.count || 0) / total) * 100);
});

const sloSummary = computed(() => {
  let breachedActive = 0;
  let warningActive = 0;
  let pausedCount = 0;
  let decidedMet = 0;
  let decidedTotal = 0;

  allTickets.value.forEach(t => {
    const slo = computeSloMeta(t);
    if (['submitted_to_asp', 'submitted_to_kd'].includes(t.status)) {
      if (slo.state === 'breached') breachedActive++;
      else if (slo.state === 'warning') warningActive++;
    } else if (t.status === 'revision_required') {
      pausedCount++;
    } else if (slo.state === 'met_sla' || slo.state === 'breached_sla') {
      decidedTotal++;
      if (slo.state === 'met_sla') decidedMet++;
    }
  });

  const complianceRate = decidedTotal > 0 ? Math.round((decidedMet / decidedTotal) * 100) : 100;
  return { breachedActive, warningActive, pausedCount, decidedMet, decidedTotal, complianceRate };
});

// Perlu Perhatian Segera: Prioritaskan Tiket Breached SLO -> Warning SLO -> Darurat Antre -> Perlu Revisi
const attentionTickets = computed(() => {
  const rows = [];
  allTickets.value.forEach(t => {
    const slo = computeSloMeta(t);
    const isActivePending = ['submitted_to_asp', 'submitted_to_kd'].includes(t.status);
    const isSloCritical = isActivePending && (slo.state === 'breached' || slo.state === 'warning');
    const isUrgentPending = t.urgency_level === 'tinggi_darurat' && isActivePending;
    const isRevisionNeeded = t.status === 'revision_required';

    if (isSloCritical || isUrgentPending || isRevisionNeeded) {
      let rank = 4;
      if (isActivePending && slo.state === 'breached') rank = 1;
      else if (isActivePending && slo.state === 'warning') rank = 2;
      else if (isUrgentPending) rank = 3;
      rows.push({ ticket: t, slo, rank });
    }
  });

  return rows.sort((a, b) => {
    if (a.rank !== b.rank) return a.rank - b.rank;
    return a.slo.sortDiff - b.slo.sortDiff;
  });
});

// 5 Tiket Terbaru
const recentTickets = computed(() => {
  return allTickets.value
    .slice()
    .sort((a, b) => new Date(b.created_at || 0) - new Date(a.created_at || 0))
    .slice(0, 5);
});

// Tren Bulanan
const monthLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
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
  if (['superadmin','kepsek','dept_ygpkb','asp_wilayah','kd_sarpras'].includes(role)) {
    actions.push({ to:'/tickets/create', title:'Buat Tiket Baru', desc:'Ajukan perbaikan, pengadaan, atau mutasi', color:'blue',
      icon:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>` });
  }
  actions.push({ to:'/tickets', title:'Daftar Semua Tiket', desc:'Filter per unit, status, & ekspor Excel', color:'indigo',
    icon:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 9a2 2 0 012-2h16a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V9z"/><path d="M15 12h.01"/></svg>` });
  if (role === 'asp_wilayah') {
    actions.push({ to:'/tickets/asp-review', title:'Antrean Review ASP', desc:'Verifikasi teknis tiket dari unit wilayah Anda', color:'purple',
      icon:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>` });
  }
  if (role === 'kd_sarpras') {
    actions.push({ to:'/approval-desk', title:'Meja Approval KD', desc:'Setujui, minta revisi, atau tolak pengajuan', color:'purple',
      icon:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>` });
  }
  if (['admin_sarpras','kd_sarpras','asp_wilayah','koordinator_ski','koordinator_utama'].includes(role)) {
    actions.push({ to:'/purchase-orders', title:'Manajemen PO & BAST', desc:'Kelola penerbitan PO & arsip scan BAST', color:'green',
      icon:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>` });
  }
  if (['kepsek','asp_wilayah','kd_sarpras','koordinator_ski','koordinator_utama','admin_sarpras','superadmin'].includes(role)) {
    const repTitle = role === 'kepsek' ? 'Laporan Unit' : role === 'asp_wilayah' ? 'Laporan Wilayah' : 'Laporan Sarpras';
    actions.push({ to:'/reports', title: repTitle, desc:'Pratinjau rekapitulasi & cetak PDF / Excel', color:'teal',
      icon:`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>` });
  }
  return actions;
});

const formatRole = (role) => ({
  superadmin:'Super Administrator', kepsek:'Kepala Sekolah', dept_ygpkb:'Departemen YGPKB',
  asp_wilayah:'ASP Wilayah', kd_sarpras:'KD Sarpras', admin_sarpras:'Admin Sarpras',
  koordinator_ski:'Koordinator SKI', koordinator_utama:'Koordinator Utama',
}[role] || role);
const formatType = (t) => ({ perbaikan:'Perbaikan', pengadaan:'Pengadaan', mutasi:'Mutasi', pemutihan:'Pemutihan', pemeliharaan:'Pemeliharaan' }[t] || t);
const statusBadge = (s) => ({
  approved:'badge-success', completed:'badge-success', signed_archived:'badge-success',
  rejected:'badge-error', revision_required:'badge-warning',
  submitted_to_asp:'badge-info', submitted_to_kd:'badge-info', in_progress:'badge-info',
}[s] || 'badge-neutral');
const formatStatus = (s) => ({
  submitted_to_asp:'Menunggu ASP', submitted_to_kd:'Menunggu KD', revision_required:'Perlu Revisi',
  approved:'Disetujui', in_progress:'Diproses', signed_archived:'Selesai (BAST)',
  completed:'Selesai', rejected:'Ditolak',
}[s] || s);
const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day:'numeric', month:'long', year:'numeric' }) : '-';
const formatShortDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' }) : '-';
</script>

<style scoped>
.dashboard-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

/* ═══════════════════════════════════════════════════
   HERO EXECUTIVE SUMMARY BANNER + PIPELINE BAR
   ═══════════════════════════════════════════════════ */
.hero-pipeline-card {
  background: linear-gradient(135deg, #0d2142 0%, #1a3a6b 58%, #214985 100%);
  border-radius: 16px;
  padding: 1.5rem 1.75rem;
  color: #ffffff;
  box-shadow: 0 10px 28px rgba(13, 33, 66, 0.16);
  position: relative;
  overflow: hidden;
}
.hero-pipeline-card::before {
  content: '';
  position: absolute;
  top: -70px;
  right: -60px;
  width: 240px;
  height: 240px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(200, 168, 75, 0.18) 0%, rgba(200, 168, 75, 0) 70%);
  pointer-events: none;
}

.hero-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1.25rem;
  position: relative;
  z-index: 1;
}
.hero-scope-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.03em;
  color: #e2e8f0;
  background: rgba(255, 255, 255, 0.11);
  border: 1px solid rgba(255, 255, 255, 0.16);
  padding: 0.25rem 0.7rem;
  border-radius: 999px;
  margin-bottom: 0.55rem;
}
.hero-scope-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #34d399;
  box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.22);
}
.hero-title {
  font-size: 1.45rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: #ffffff;
  line-height: 1.2;
}
.hero-subtitle {
  font-size: 0.84rem;
  color: rgba(226, 232, 240, 0.85);
  margin-top: 0.3rem;
}
.hero-subtitle strong { color: #ffffff; }

.hero-right {
  display: flex;
  align-items: center;
  gap: 1.25rem;
  flex-wrap: wrap;
}
.hero-kpi-strip {
  display: flex;
  align-items: center;
  gap: 1rem;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 12px;
  padding: 0.5rem 1.1rem;
}
.hero-kpi-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  cursor: pointer;
  transition: opacity 0.15s;
}
.hero-kpi-item:hover { opacity: 0.85; }
.hero-kpi-num {
  font-size: 1.35rem;
  font-weight: 800;
  line-height: 1.1;
  color: #ffffff;
}
.hero-kpi-num--emerald { color: #6ee7b7; }
.hero-kpi-num--amber   { color: #fcd34d; }
.hero-kpi-lbl {
  font-size: 0.68rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: rgba(226, 232, 240, 0.8);
  margin-top: 2px;
}
.hero-kpi-divider {
  width: 1px;
  height: 28px;
  background: rgba(255, 255, 255, 0.18);
}

.hero-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.hero-btn-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  background: rgba(255, 255, 255, 0.1);
  color: #ffffff;
  font-size: 1rem;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: background 0.18s;
}
.hero-btn-icon:hover { background: rgba(255, 255, 255, 0.2); }
.hero-btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.52rem 1rem;
  border-radius: 10px;
  background: #ffffff;
  color: #0f2547;
  font-size: 0.82rem;
  font-weight: 700;
  text-decoration: none;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
  transition: transform 0.15s, box-shadow 0.15s;
}
.hero-btn-primary:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22);
}

/* Pipeline Progress Bar */
.pipeline-bar-section {
  margin-top: 1.35rem;
  position: relative;
  z-index: 1;
}
.pipeline-bar-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}
.pipeline-bar-title {
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: rgba(226, 232, 240, 0.78);
}
.pipeline-bar-hint {
  font-size: 0.72rem;
  color: rgba(226, 232, 240, 0.65);
}
.pipeline-track {
  display: flex;
  width: 100%;
  height: 11px;
  border-radius: 999px;
  overflow: hidden;
  background: rgba(255, 255, 255, 0.13);
  gap: 2px;
}
.pipeline-segment {
  height: 100%;
  cursor: pointer;
  transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1), filter 0.15s;
  min-width: 6px;
}
.pipeline-segment:hover { filter: brightness(1.15); }
.seg--amber   { background: #fbbf24; }
.seg--sky     { background: #38bdf8; }
.seg--emerald { background: #34d399; }
.seg--rose    { background: #f87171; }
.pipeline-empty-track { width: 100%; height: 100%; background: rgba(255, 255, 255, 0.1); }

/* 4 Stage Interactive Buttons */
.pipeline-stages-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.75rem;
  margin-top: 1rem;
  position: relative;
  z-index: 1;
}
@media (max-width: 960px) { .pipeline-stages-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 520px) { .pipeline-stages-grid { grid-template-columns: 1fr; } }

.pipeline-stage-btn {
  text-align: left;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.13);
  border-radius: 12px;
  padding: 0.85rem 1rem;
  color: #ffffff;
  cursor: pointer;
  transition: all 0.18s ease;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.pipeline-stage-btn:hover {
  background: rgba(255, 255, 255, 0.15);
  border-color: rgba(255, 255, 255, 0.28);
  transform: translateY(-2px);
}
.stage-top {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}
.stage-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
  flex-shrink: 0;
}
.dot--amber   { background: #fbbf24; }
.dot--sky     { background: #38bdf8; }
.dot--emerald { background: #34d399; }
.dot--rose    { background: #f87171; }

.stage-label {
  font-size: 0.78rem;
  font-weight: 600;
  color: rgba(241, 245, 249, 0.92);
  flex: 1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.stage-arrow {
  font-size: 0.78rem;
  opacity: 0.45;
  transition: transform 0.15s, opacity 0.15s;
}
.pipeline-stage-btn:hover .stage-arrow { opacity: 1; transform: translateX(3px); }

.stage-bottom {
  display: flex;
  align-items: baseline;
  gap: 0.5rem;
  margin-top: 0.1rem;
}
.stage-count {
  font-size: 1.65rem;
  font-weight: 800;
  line-height: 1.1;
  color: #ffffff;
}
.stage-pct {
  font-size: 0.74rem;
  font-weight: 600;
  color: rgba(226, 232, 240, 0.75);
  background: rgba(255, 255, 255, 0.1);
  padding: 0.1rem 0.42rem;
  border-radius: 6px;
}
.stage-hint {
  font-size: 0.71rem;
  color: rgba(203, 213, 225, 0.75);
  margin: 0;
  line-height: 1.3;
}

.hero-skeleton {
  background: rgba(255, 255, 255, 0.16);
  border-radius: 8px;
  display: inline-block;
  animation: pulse-hero 1.4s ease-in-out infinite;
}
@keyframes pulse-hero { 0%, 100% { opacity: 0.5; } 50% { opacity: 0.9; } }
.spin-anim { display: inline-block; animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* ═══════════════════════════════════════════════════
   CHARTS ROW
   ═══════════════════════════════════════════════════ */
.charts-row {
  display: grid;
  grid-template-columns: 1fr 330px;
  gap: 1.125rem;
}
@media (max-width: 900px) { .charts-row { grid-template-columns: 1fr; } }

.chart-card { padding: 1.25rem 1.35rem; }
.chart-card-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}
.chart-title { font-size: 0.95rem; font-weight: 700; color: var(--text-primary); }
.chart-subtitle { font-size: 0.78rem; color: var(--text-muted); margin-top: 2px; }
.year-pill {
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--color-primary);
  background: rgba(26, 58, 107, 0.08);
  padding: 0.2rem 0.6rem;
  border-radius: 999px;
}
.chart-area { margin-top: 1.15rem; }
.chart-empty { color: var(--text-muted); font-size: 0.85rem; text-align: center; padding: 2.25rem 0; line-height: 1.8; }

/* Bar Chart */
.bar-chart {
  display: flex;
  align-items: flex-end;
  gap: 6px;
  height: 165px;
  padding-top: 18px;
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
  border-radius: 5px 5px 0 0;
  transition: height 0.5s cubic-bezier(0.4, 0, 0.2, 1), background 0.15s;
  opacity: 0.86;
}
.bar-fill--zero { background: var(--border-color); opacity: 0.6; border-radius: 2px; }
.bar-col:hover .bar-fill:not(.bar-fill--zero) { opacity: 1; background: var(--color-accent, #c8a84b); }
.bar-val {
  position: absolute;
  top: -16px;
  font-size: 0.68rem;
  font-weight: 700;
  color: var(--color-primary);
  line-height: 1;
}
.bar-label {
  font-size: 0.65rem;
  color: var(--text-muted);
  position: absolute;
  bottom: -20px;
  white-space: nowrap;
}

/* Donut Chart */
.donut-wrap { display: flex; align-items: center; gap: 1.1rem; flex-wrap: wrap; }
.donut-svg { width: 122px; height: 122px; flex-shrink: 0; }
.donut-num { font-size: 14px; font-weight: 800; fill: var(--text-primary); }
.donut-sub { font-size: 7px; fill: var(--text-muted); }
.donut-legend { display: flex; flex-direction: column; gap: 0.3rem; flex: 1; min-width: 130px; }
.legend-item {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.78rem;
  padding: 0.25rem 0.45rem;
  border-radius: 6px;
  border: none;
  background: transparent;
  cursor: pointer;
  text-align: left;
  transition: background 0.15s;
  width: 100%;
}
.legend-item:hover { background: var(--bg-hover, rgba(0, 0, 0, 0.04)); }
.legend-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.legend-label { flex: 1; color: var(--text-secondary); }
.legend-val { font-weight: 700; color: var(--text-primary); }

/* ═══════════════════════════════════════════════════
   OPERATIONAL ROW (Perlu Perhatian + 5 Tiket Terbaru)
   ═══════════════════════════════════════════════════ */
.ops-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.125rem;
}
@media (max-width: 920px) { .ops-row { grid-template-columns: 1fr; } }

.ops-card { overflow: hidden; display: flex; flex-direction: column; }
.ops-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
}
.ops-head-left { display: flex; align-items: center; gap: 0.7rem; }
.ops-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
  flex-shrink: 0;
}
.ops-icon--alert  { background: #fef2f2; }
.ops-icon--recent { background: #eff6ff; }
.ops-count-pill {
  font-size: 0.74rem;
  font-weight: 700;
  padding: 0.15rem 0.55rem;
  border-radius: 999px;
}
.ops-count-pill--red { background: #fee2e2; color: #b91c1c; }
.ops-head-link {
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--color-primary);
  text-decoration: none;
  white-space: nowrap;
}
.ops-head-link:hover { text-decoration: underline; }

.ops-empty {
  padding: 2rem 1.25rem;
  text-align: center;
  color: var(--text-muted);
}
.ops-empty-icon { font-size: 1.65rem; display: block; margin-bottom: 0.4rem; }
.ops-empty-title { font-size: 0.88rem; font-weight: 700; color: var(--text-secondary); }
.ops-empty-sub { font-size: 0.78rem; margin-top: 0.2rem; }

.ops-list { display: flex; flex-direction: column; }
.ops-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.72rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
  cursor: pointer;
  transition: background 0.15s;
}
.ops-item:last-child { border-bottom: none; }
.ops-item:hover { background: var(--bg-hover, rgba(0, 0, 0, 0.03)); }
.ops-item-body { flex: 1; min-width: 0; }
.ops-item-title {
  display: block;
  font-size: 0.84rem;
  font-weight: 600;
  color: var(--text-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ops-item-meta {
  display: block;
  font-size: 0.72rem;
  color: var(--text-muted);
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ops-item-badges {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  flex-shrink: 0;
}
.ops-footer-link {
  text-align: center;
  padding: 0.65rem;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--color-primary);
  cursor: pointer;
  border-top: 1px solid var(--border-color);
  background: var(--bg-hover, rgba(0, 0, 0, 0.015));
}
.ops-footer-link:hover { text-decoration: underline; }

.ticket-id-badge {
  font-family: monospace;
  font-size: 0.76rem;
  font-weight: 700;
  color: var(--color-primary);
  background: rgba(26, 58, 107, 0.08);
  padding: 0.18rem 0.42rem;
  border-radius: 6px;
  flex-shrink: 0;
}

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

/* ── SLO Monitor Strip ── */
.slo-monitor-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.85rem;
}
@media (max-width: 900px) { .slo-monitor-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 520px) { .slo-monitor-grid { grid-template-columns: 1fr; } }

.slo-stat-pill {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.85rem 1.05rem;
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
.slo-pill--warning { border-left-color: #f59e0b; }
.slo-pill--purple  { border-left-color: #9333ea; }
.slo-pill--ok      { border-left-color: #16a34a; }

.slo-stat-icon { font-size: 1.25rem; flex-shrink: 0; }
.slo-stat-info { display: flex; flex-direction: column; min-width: 0; }
.slo-stat-num  { font-size: 1.15rem; font-weight: 800; color: var(--text-primary); line-height: 1.15; }
.slo-stat-lbl  { font-size: 0.74rem; color: var(--text-muted); font-weight: 600; margin-top: 2px; }

.slo-chip-mini {
  display: inline-block;
  padding: 2px 7px;
  border-radius: 999px;
  font-size: 0.67rem;
  font-weight: 700;
  white-space: nowrap;
}
.slo-ok       { background: #dcfce7; color: #15803d; }
.slo-warning  { background: #fef3c7; color: #92400e; }
.slo-breached { background: #fee2e2; color: #991b1b; }
.slo-paused   { background: #f3e8ff; color: #7e22ce; }
.slo-met      { background: #dbeafe; color: #1e40af; }
</style>
