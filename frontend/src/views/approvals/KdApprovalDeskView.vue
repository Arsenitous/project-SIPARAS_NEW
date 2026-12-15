<template>
  <div class="kd-desk">

    <!-- ── Page Header ── -->
    <div class="page-header">
      <div>
        <h1 class="page-title">Meja Kerja Approval KD</h1>
        <p class="page-subtitle">Persetujuan final seluruh pengajuan tiket sarpras YGPKB.</p>
      </div>
      <button class="btn btn-outline btn-sm" @click="loadTickets" :disabled="isLoading">
        <span v-if="isLoading" class="spinner-sm"></span>
        <RefreshCw v-else :size="14" :stroke-width="1.75" />
        <span>{{ isLoading ? 'Memuat...' : 'Segarkan' }}</span>
      </button>
    </div>

    <!-- ── Stats ── -->
    <div class="kd-stats">
      <button
        type="button"
        class="kd-stat-card kd-stat-navy"
        :class="{ 'is-active': filterUrgency === '' }"
        @click="filterUrgency = ''; currentPage = 1"
        title="Tampilkan seluruh pengajuan menunggu keputusan"
      >
        <div class="kd-stat-top">
          <div class="kd-stat-title-wrap">
            <span class="kd-stat-dot dot-navy"></span>
            <span class="kd-stat-label">Menunggu Keputusan</span>
          </div>
          <span class="icon-tint-box icon-tint--navy">
            <Inbox :size="15" :stroke-width="1.75" />
          </span>
        </div>
        <span class="kd-stat-num tabular-nums">{{ tickets.length }}</span>
      </button>
      <button
        type="button"
        class="kd-stat-card kd-stat-urgent"
        :class="{ 'is-active': filterUrgency === 'tinggi_darurat' }"
        @click="filterUrgency = filterUrgency === 'tinggi_darurat' ? '' : 'tinggi_darurat'; currentPage = 1"
        title="Filter tiket prioritas tinggi / darurat"
      >
        <div class="kd-stat-top">
          <div class="kd-stat-title-wrap">
            <span class="kd-stat-dot dot-red"></span>
            <span class="kd-stat-label">Tinggi / Darurat</span>
          </div>
          <span class="icon-tint-box icon-tint--danger">
            <AlertTriangle :size="15" :stroke-width="1.75" />
          </span>
        </div>
        <span class="kd-stat-num tabular-nums">{{ urgentCount }}</span>
      </button>
      <div class="kd-stat-card kd-stat-requester">
        <div class="kd-stat-top">
          <div class="kd-stat-title-wrap">
            <span class="kd-stat-dot dot-teal"></span>
            <span class="kd-stat-label">Pemohon Menunggu</span>
          </div>
          <span class="icon-tint-box icon-tint--info">
            <Users :size="15" :stroke-width="1.75" />
          </span>
        </div>
        <span class="kd-stat-num tabular-nums">{{ uniqueRequestersCount }}</span>
      </div>
    </div>

    <!-- ── Main Card ── -->
    <div class="card" style="padding: 0; overflow: hidden;">

      <!-- Card Header -->
      <div class="kd-card-header">
        <div class="kd-card-title">
          <span class="icon-tint-box icon-tint--navy" style="width:26px;height:26px;">
            <Scale :size="14" :stroke-width="1.75" />
          </span>
          <span>Menunggu Persetujuan Anda</span>
          <span v-if="tickets.length" class="badge badge-warning tabular-nums">{{ tickets.length }}</span>
        </div>
        <!-- Filter & Search toolbar -->
        <div class="kd-filter-bar">
          <SearchableSelect
            v-model="filterProcedure"
            :options="procedureFilterOptions"
            size="sm"
            empty-reset-value=""
            :show-error-message="false"
            menu-min-width="175px"
            class="kd-filter-select"
            style="width:165px;"
            placeholder="Semua Prosedur"
            no-data-text="Prosedur tidak ditemukan"
          />
          <SearchableSelect
            v-model="filterUrgency"
            :options="urgencyFilterOptions"
            size="sm"
            empty-reset-value=""
            :show-error-message="false"
            menu-min-width="170px"
            class="kd-filter-select"
            style="width:150px;"
            placeholder="Semua Urgensi"
            no-data-text="Urgensi tidak ditemukan"
          />
          <div class="kd-search-wrap">
            <Search :size="15" :stroke-width="1.75" class="kd-search-icon" />
            <input v-model="search" type="text" placeholder="Cari judul / unit / pemohon / ID..." class="kd-search-input" />
          </div>
        </div>
      </div>

      <!-- Loading -->
      <div v-if="isLoading" class="kd-empty">
        <div class="kd-spinner"></div>
        <p class="kd-empty-text">Memuat antrean persetujuan...</p>
      </div>

      <!-- Empty State -->
      <div v-else-if="filteredTickets.length === 0" class="kd-empty">
        <div class="icon-tint-box icon-tint--success kd-empty-icon">
          <CheckCircle2 :size="26" :stroke-width="1.75" />
        </div>
        <h3 class="kd-empty-title">Meja Kerja Bersih!</h3>
        <p class="kd-empty-text">
          {{ search ? 'Tidak ada tiket yang cocok dengan pencarian.' : 'Semua pengajuan telah diproses. Tidak ada yang menunggu keputusan Anda.' }}
        </p>
      </div>

      <!-- Table -->
      <div v-else class="kd-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th class="sortable" @click="toggleSort('id')" title="Urutkan ID">
                ID Tiket
                <span class="sort-icon" :class="{ active: sortBy === 'id' }">
                  <ArrowUp v-if="sortBy === 'id' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'id' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('procedure_type')" title="Urutkan Prosedur">
                Prosedur
                <span class="sort-icon" :class="{ active: sortBy === 'procedure_type' }">
                  <ArrowUp v-if="sortBy === 'procedure_type' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'procedure_type' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('unit')" title="Urutkan Unit A-Z">
                Unit
                <span class="sort-icon" :class="{ active: sortBy === 'unit' }">
                  <ArrowUp v-if="sortBy === 'unit' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'unit' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('title')" title="Urutkan Judul A-Z / Z-A">
                Judul Pengajuan
                <span class="sort-icon" :class="{ active: sortBy === 'title' }">
                  <ArrowUp v-if="sortBy === 'title' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'title' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('user')" title="Urutkan Pemohon A-Z / Z-A">
                Pemohon
                <span class="sort-icon" :class="{ active: sortBy === 'user' }">
                  <ArrowUp v-if="sortBy === 'user' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'user' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" style="text-align:center;" @click="toggleSort('urgency_level')" title="Urutkan Urgensi">
                Urgensi
                <span class="sort-icon" :class="{ active: sortBy === 'urgency_level' }">
                  <ArrowUp v-if="sortBy === 'urgency_level' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'urgency_level' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" style="text-align:center;" @click="toggleSort('slo_deadline')" title="Urutkan Deadline SLO">
                <span style="display:inline-flex;align-items:center;gap:4px;">
                  <Clock :size="13" :stroke-width="1.75" />
                  <span>SLO</span>
                </span>
                <span class="sort-icon" :class="{ active: sortBy === 'slo_deadline' }">
                  <ArrowUp v-if="sortBy === 'slo_deadline' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'slo_deadline' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th style="text-align:center;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="ticket in paginatedTickets"
              :key="ticket.id"
              class="kd-row"
            >
              <td>
                <span class="kd-ticket-id tabular-nums">#{{ String(ticket.id).padStart(4, '0') }}</span>
              </td>
              <td>
                <span :class="['badge', procedureBadge(ticket.procedure_type)]">
                  {{ procedureLabel(ticket.procedure_type) }}
                </span>
              </td>
              <td class="kd-unit">{{ ticket.unit?.name || '—' }}</td>
              <td class="kd-title">{{ ticket.title }}</td>
              <td class="kd-requester">
                <div style="display:flex;align-items:center;gap:0.45rem;">
                  <User :size="14" :stroke-width="1.75" style="color:var(--text-muted);flex-shrink:0;" />
                  <span style="font-weight:600;color:var(--text-primary);">{{ ticket.user?.name || '—' }}</span>
                </div>
              </td>
              <td style="text-align:center;">
                <span :class="['badge', urgencyBadge(ticket.urgency_level)]">
                  {{ urgencyLabel(ticket.urgency_level) }}
                </span>
              </td>
              <td style="text-align:center;">
                <span :class="['slo-chip', 'tabular-nums', getSloMeta(ticket).chipClass]">
                  {{ getSloMeta(ticket).label }}
                </span>
              </td>
              <td style="text-align:center;">
                <button
                  class="btn btn-primary btn-sm"
                  @click="$router.push(`/tickets/${ticket.id}`)"
                >
                  Buka
                </button>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="filteredTickets.length > 0" class="table-pagination">
          <div class="pagination-info">
            Menampilkan <strong>{{ pageStart }}</strong> - <strong>{{ pageEnd }}</strong> dari <strong>{{ filteredTickets.length }}</strong> tiket
          </div>
          <div class="pagination-controls">
            <div class="per-page-wrap">
              <span class="per-page-label">Tampilkan:</span>
              <SearchableSelect
                v-model="perPageOption"
                :options="perPageSelectOptions"
                size="compact"
                :clearable="false"
                :clear-model-on-invalid="false"
                :show-error-message="false"
                menu-min-width="140px"
                style="width:76px;"
                @change="currentPage = 1"
              />
            </div>
            <div v-if="totalPages > 1" class="page-nav">
              <button class="btn btn-outline btn-xs page-nav-btn" :disabled="currentPage === 1" @click="currentPage--">
                <ChevronLeft :size="13" :stroke-width="1.75" />
                <span>Sebelumnya</span>
              </button>
              <span class="page-indicator tabular-nums">{{ currentPage }} / {{ totalPages }}</span>
              <button class="btn btn-outline btn-xs page-nav-btn" :disabled="currentPage === totalPages" @click="currentPage++">
                <span>Berikutnya</span>
                <ChevronRight :size="13" :stroke-width="1.75" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  RefreshCw, Inbox, AlertTriangle, Users, Scale, CheckCircle2,
  Search, User, Clock, ArrowUp, ArrowDown, ArrowUpDown, ChevronLeft, ChevronRight,
} from 'lucide-vue-next';
import { useTicketStore } from '@/stores/ticket';
import { computeSloMeta } from '@/utils/sloFormat';
import SearchableSelect from '@/components/SearchableSelect.vue';

const procedureFilterOptions = [
  { value: '', label: 'Semua Prosedur' },
  { value: 'perbaikan', label: 'Perbaikan' },
  { value: 'pengadaan', label: 'Pengadaan' },
  { value: 'mutasi', label: 'Mutasi' },
  { value: 'pemeliharaan', label: 'Pemeliharaan' },
  { value: 'pemutihan', label: 'Pemutihan' },
];
const urgencyFilterOptions = [
  { value: '', label: 'Semua Urgensi' },
  { value: 'rendah', label: 'Rendah', keywords: 'rendah' },
  { value: 'sedang', label: 'Sedang', keywords: 'sedang' },
  { value: 'tinggi_darurat', label: 'Darurat', keywords: 'tinggi darurat' },
];
const perPageSelectOptions = [10, 25, 50, 100].map((v) => ({ value: v, label: String(v) }));

const ticketStore = useTicketStore();
const router = useRouter();
const isLoading = ref(false);
const tickets = ref([]);
const search = ref('');
const filterProcedure = ref('');
const filterUrgency = ref('');
const sortBy = ref('id');
const sortDir = ref('desc');

// Pagination (Standar: 10, 25 default, 50, 100)
const currentPage = ref(1);
const perPageOption = ref(25);

const urgencyRank = (level) => {
  const map = { tinggi_darurat: 3, sedang: 2, rendah: 1 };
  return map[level] || 0;
};

const toggleSort = (col) => {
  if (sortBy.value === col) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = col;
    sortDir.value = (col === 'id') ? 'desc' : 'asc';
  }
};

const filteredTickets = computed(() => {
  let list = tickets.value.slice();

  if (search.value.trim()) {
    const q = search.value.trim().toLowerCase();
    list = list.filter(t => {
      const idStr = String(t.id || '');
      const paddedId = '#' + idStr.padStart(4, '0');
      return (
        idStr.includes(q) ||
        paddedId.toLowerCase().includes(q) ||
        t.title?.toLowerCase().includes(q) ||
        t.unit?.name?.toLowerCase().includes(q) ||
        t.user?.name?.toLowerCase().includes(q)
      );
    });
  }

  if (filterProcedure.value) {
    list = list.filter(t => t.procedure_type === filterProcedure.value);
  }

  if (filterUrgency.value) {
    list = list.filter(t => t.urgency_level === filterUrgency.value);
  }

  list.sort((a, b) => {
    let cmp = 0;
    if (sortBy.value === 'id') cmp = Number(a.id || 0) - Number(b.id || 0);
    else if (sortBy.value === 'title') cmp = (a.title || '').localeCompare(b.title || '', 'id-ID');
    else if (sortBy.value === 'unit') cmp = (a.unit?.name || '').localeCompare(b.unit?.name || '', 'id-ID');
    else if (sortBy.value === 'procedure_type') cmp = (a.procedure_type || '').localeCompare(b.procedure_type || '', 'id-ID');
    else if (sortBy.value === 'user') cmp = (a.user?.name || '').localeCompare(b.user?.name || '', 'id-ID');
    else if (sortBy.value === 'urgency_level') cmp = urgencyRank(a.urgency_level) - urgencyRank(b.urgency_level);
    else if (sortBy.value === 'slo_deadline') {
      cmp = computeSloMeta(a).sortDiff - computeSloMeta(b).sortDiff;
    }

    return sortDir.value === 'asc' ? cmp : -cmp;
  });

  return list;
});

const totalPages = computed(() => Math.ceil(filteredTickets.value.length / perPageOption.value) || 1);
const pageStart  = computed(() => filteredTickets.value.length === 0 ? 0 : (currentPage.value - 1) * perPageOption.value + 1);
const pageEnd    = computed(() => Math.min(currentPage.value * perPageOption.value, filteredTickets.value.length));
const paginatedTickets = computed(() => {
  const start = (currentPage.value - 1) * perPageOption.value;
  return filteredTickets.value.slice(start, start + perPageOption.value);
});

const urgentCount = computed(() => tickets.value.filter(t => t.urgency_level === 'tinggi_darurat').length);
const uniqueRequestersCount = computed(() => new Set(tickets.value.map(t => t.user_id || t.user?.id).filter(Boolean)).size);

const loadTickets = async () => {
  isLoading.value = true;
  try {
    await ticketStore.fetchTickets({ status: 'submitted_to_kd' });
    tickets.value = ticketStore.tickets || [];
  } catch { /* ignore */ }
  finally { isLoading.value = false; }
};

// ── Formatters & helpers ──
const formatCurrency = (val) => {
  if (!val) return '—';
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};

const formatCurrencyShort = (val) => {
  if (!val) return 'Rp 0';
  if (val >= 1_000_000_000) return `Rp ${(val / 1_000_000_000).toFixed(1)}M`;
  if (val >= 1_000_000) return `Rp ${(val / 1_000_000).toFixed(1)} Jt`;
  if (val >= 1_000) return `Rp ${(val / 1_000).toFixed(0)}K`;
  return `Rp ${val}`;
};

const procedureLabel = (type) => ({ perbaikan: 'Perbaikan', pengadaan: 'Pengadaan', mutasi: 'Mutasi', pemutihan: 'Pemutihan', pemeliharaan: 'Pemeliharaan' }[type] || type);
const procedureBadge = (type) => ({ perbaikan: 'badge-neutral', pengadaan: 'badge-info', mutasi: 'badge-warning', pemutihan: 'badge-neutral', pemeliharaan: 'badge-success' }[type] || 'badge-neutral');
const urgencyLabel = (level) => ({ rendah: 'Rendah', sedang: 'Sedang', tinggi_darurat: 'Darurat' }[level] || level);
const urgencyBadge = (level) => ({ rendah: 'badge-success', sedang: 'badge-warning', tinggi_darurat: 'badge-error' }[level] || 'badge-neutral');

// ── SLO Helpers ──
const getSloMeta = (ticket) => computeSloMeta(ticket);

onMounted(() => loadTickets());
</script>

<style scoped>
.kd-desk { display: flex; flex-direction: column; gap: 1.5rem; }

/* ── Stats ── */
.kd-stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
}

.kd-stat-card {
  --kd-accent: var(--color-primary);
  --kd-ring: rgba(26, 58, 107, 0.14);
  --kd-bg-tint: rgba(26, 58, 107, 0.03);
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  padding: 0.9rem 1.1rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  box-shadow: var(--shadow-sm);
  text-align: left;
  font-family: inherit;
  transition: border-color 0.14s ease, box-shadow 0.14s ease, background-color 0.14s ease, transform 0.1s ease;
}
button.kd-stat-card { cursor: pointer; }
:global(.dark) .kd-stat-navy { --kd-accent: var(--color-info); --kd-ring: rgba(96, 165, 250, 0.22); --kd-bg-tint: rgba(59, 130, 246, 0.09); }
.kd-stat-card.kd-stat-urgent    { --kd-accent: var(--color-error); --kd-ring: rgba(220, 38, 38, 0.14); --kd-bg-tint: rgba(220, 38, 38, 0.035); }
.kd-stat-card.kd-stat-requester { --kd-accent: var(--color-info);  --kd-ring: rgba(37, 99, 235, 0.14);  --kd-bg-tint: rgba(37, 99, 235, 0.035); }

.kd-stat-card:hover,
.kd-stat-card:focus-visible,
.kd-stat-card.is-active {
  outline: none;
  border-color: var(--kd-accent);
  box-shadow: 0 0 0 2px var(--kd-ring), var(--shadow-sm);
}
.kd-stat-card.is-active { background: var(--kd-bg-tint); }
button.kd-stat-card:active { transform: scale(0.99); }

.kd-stat-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}
.kd-stat-title-wrap { display: flex; align-items: center; gap: 0.4rem; }
.kd-stat-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
.dot-navy { background: var(--color-primary); }
:global(.dark) .dot-navy { background: var(--color-info); }
.dot-red  { background: var(--color-error); }
.dot-teal { background: var(--color-info); }

.kd-stat-num { font-size: 1.65rem; font-weight: 700; color: var(--text-primary); line-height: 1.1; }
.kd-stat-num-sm { font-size: 1.35rem; }
.kd-stat-label { font-size: 0.72rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; }

/* ── Card Header ── */
.kd-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.125rem 1.5rem;
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-surface-subtle, var(--bg-page));
  flex-wrap: wrap;
}
.kd-card-title { display: flex; align-items: center; gap: 0.625rem; font-size: 1rem; font-weight: 700; color: var(--text-primary); }
.kd-filter-bar { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
.kd-card-icon { font-size: 1.125rem; }

/* ── Search ── */
.kd-search-wrap { position: relative; display: flex; align-items: center; }
.kd-search-icon { position: absolute; left: 0.75rem; width: 15px; height: 15px; color: var(--text-muted); pointer-events: none; }
.kd-search-input {
  padding: 0.5rem 0.875rem 0.5rem 2.25rem;
  border: 1.5px solid var(--border-input);
  border-radius: var(--radius-md);
  background: var(--bg-input);
  font-size: 0.875rem;
  font-family: inherit;
  color: var(--text-primary);
  outline: none;
  width: 220px;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.kd-search-input:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgba(26,58,107,0.1);
}

/* ── Empty ── */
.kd-empty { padding: 4rem 2rem; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 0.75rem; }
.kd-empty-icon { width: 52px; height: 52px; border-radius: 6px; margin-bottom: 0.25rem; }
.kd-spinner { width: 40px; height: 40px; border: 3px solid var(--border-color); border-top-color: var(--color-primary); border-radius: 50%; animation: spin 0.8s linear infinite; }
.kd-empty-title { font-size: 1.125rem; font-weight: 700; color: var(--text-primary); margin: 0; }
.kd-empty-text { font-size: 0.9rem; color: var(--text-muted); margin: 0; max-width: 360px; }

/* ── Table ── */
.kd-table-wrap { overflow-x: auto; }
.kd-table-wrap .data-table thead th,
.kd-table-wrap .data-table td { padding: 0.7rem 0.55rem; font-size: 0.82rem; }
.kd-table-wrap .data-table thead th:first-child,
.kd-table-wrap .data-table td:first-child { padding-left: 1rem; }
.kd-table-wrap .data-table thead th:last-child,
.kd-table-wrap .data-table td:last-child { padding-right: 1rem; }
.kd-row { transition: background 0.12s; }
.kd-row:hover td { background: var(--bg-surface-subtle, var(--bg-page)) !important; }
.kd-ticket-id { font-family: var(--font-mono); font-variant-numeric: tabular-nums; font-weight: 700; font-size: 0.875rem; color: var(--color-primary); }
:global(.dark) .kd-ticket-id { color: var(--color-info); }
.kd-unit { font-size: 0.875rem; color: var(--text-secondary); }
.kd-title { max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.kd-cost { font-weight: 700; font-size: 0.875rem; color: var(--text-primary); }

.spinner-sm { width: 14px; height: 14px; border: 2px solid rgba(0,0,0,0.15); border-top-color: var(--color-primary); border-radius: 50%; display: inline-block; animation: spin 0.7s linear infinite; margin-right: 0.375rem; vertical-align: middle; }

/* ── Pagination ── */
.table-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem;
  padding: 0.875rem 1.25rem;
  border-top: 1px solid var(--border-color);
  background: var(--bg-card);
}
.pagination-info { font-size: 0.8rem; color: var(--text-secondary); }
.pagination-controls { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
.per-page-wrap { display: flex; align-items: center; gap: 0.4rem; }
.per-page-label { font-size: 0.78rem; color: var(--text-muted); }
.per-page-select { height: 30px; font-size: 0.78rem; padding: 0 1.5rem 0 0.5rem; width: auto; border-radius: var(--radius-sm); }
.page-nav { display: flex; align-items: center; gap: 0.375rem; }
.page-nav-btn { height: 30px; padding: 0 0.625rem; font-size: 0.78rem; }
.page-indicator { font-size: 0.78rem; font-weight: 600; color: var(--text-primary); padding: 0 0.375rem; }

@keyframes spin { to { transform: rotate(360deg); } }

/* ── SLO Chip ── */
.slo-chip {
  display: inline-block; padding: 2px 8px; border-radius: 4px;
  font-size: 0.74rem; font-weight: 700; white-space: nowrap;
  border: 1px solid transparent;
}
.slo-ok       { background: var(--color-success-bg); color: var(--color-success); border-color: var(--color-success-border); }
.slo-breached { background: var(--color-error-bg);   color: var(--color-error);   border-color: var(--color-error-border); }
.slo-revision { background: #ede9fe; color: #6d28d9; border-color: #ddd6fe; }
.slo-met      { background: var(--color-info-bg);    color: var(--color-info);    border-color: var(--color-info-border); }
.slo-none     { background: var(--bg-surface-subtle); color: var(--text-muted); border-color: var(--border-color); }
:global(.dark) .slo-revision { background: rgba(167, 139, 250, 0.14); color: #c4b5fd; border-color: rgba(167, 139, 250, 0.28); }

@media (max-width: 640px) {
  .kd-stats {
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }
  .kd-card-header {
    padding: 0.875rem 1rem;
    flex-direction: column;
    align-items: stretch;
  }
  .kd-filter-bar {
    width: 100%;
  }
  .kd-filter-select {
    flex: 1 1 140px;
    width: auto !important;
  }
  .kd-search-wrap,
  .kd-search-input {
    width: 100%;
  }
  .table-pagination {
    padding: 0.75rem 1rem;
  }
}
</style>
