<template>
  <div>
    <!-- Page Header -->
    <div class="page-header">
      <div class="all-tickets-header-row">
        <div>
          <h1 class="page-title">Daftar Semua Tiket</h1>
          <p class="page-subtitle">Menampilkan data tiket sesuai hak akses akun Anda (Total: <strong>{{ allTickets.length }}</strong> tiket)</p>
        </div>
        <div class="all-tickets-header-actions">
          <button class="btn btn-outline btn-sm" @click="loadAllTickets" :disabled="isLoading" title="Segarkan data tiket">
            <span v-if="!isLoading" style="font-size:0.9rem;">↺</span>
            <span v-else class="spinner-sm"></span>
            Segarkan
          </button>
          <button class="btn btn-outline btn-sm" @click="handleExportExcel" :disabled="isExporting" title="Ekspor daftar tiket ke Excel (.xlsx)">
            <span v-if="!isExporting" style="font-size:0.9rem;">📊</span>
            <span v-else class="spinner-sm"></span>
            {{ isExporting ? 'Mengunduh...' : 'Ekspor Excel' }}
          </button>
          <router-link v-if="canCreateTicket" to="/tickets/create" class="btn btn-primary btn-sm">
            + Buat Tiket
          </router-link>
        </div>
      </div>
    </div>

    <!-- Segmented Category Tabs (Prosedur) -->
    <div class="category-tabs-wrap">
      <div class="category-tabs">
        <button
          v-for="tab in categoryTabs"
          :key="tab.key"
          class="cat-tab"
          :class="{ 'cat-tab--active': activeCategory === tab.key }"
          @click="selectCategory(tab.key)"
        >
          {{ tab.label }}
          <span class="cat-tab-badge">{{ tab.count }}</span>
        </button>
      </div>
    </div>

    <!-- Quick Actionable Status Chips (Desktop selalu tampil; di mobile ringkas di dalam tombol Filter) -->
    <div class="status-chips-wrap status-chips-wrap--desktop">
      <div class="status-chips">
        <button
          v-for="chip in statusChipItems"
          :key="chip.key"
          class="status-chip"
          :class="[chip.activeClass, { 'status-chip--active': activeStatusChip === chip.key }]"
          @click="selectStatusChip(chip.key)"
          :title="chip.title"
        >
          <span v-if="chip.dotClass" class="status-chip-dot" :class="chip.dotClass"></span>
          {{ chip.icon }}{{ chip.label }}
          <span class="status-chip-badge" :class="chip.badgeClass">{{ chip.count }}</span>
        </button>
      </div>
    </div>

    <!-- Main Table Card -->
    <div class="card all-tickets-card" style="margin-top:1rem; padding: 0; overflow: hidden;">
      <!-- Filter & Search Toolbar -->
      <div class="table-toolbar">
        <div class="toolbar-top-row">
          <!-- Search Box -->
          <div class="toolbar-search">
            <svg class="toolbar-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input
              v-model="search"
              type="text"
              class="form-input toolbar-input"
              placeholder="Cari ID (#0001), judul, ruangan, atau unit..."
              @input="currentPage = 1"
            />
            <button v-if="search" class="clear-search-btn" @click="search = ''; currentPage = 1" title="Hapus pencarian">✕</button>
          </div>

          <!-- Tombol Toggle Filter (Hanya Mobile) -->
          <button
            type="button"
            class="btn btn-outline btn-sm mobile-filter-btn"
            :class="{ 'is-open': showMobileFilters, 'has-active': activeMobileFilterCount > 0 }"
            @click="showMobileFilters = !showMobileFilters"
            :aria-expanded="showMobileFilters ? 'true' : 'false'"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="width:14px;height:14px;flex-shrink:0;">
              <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
            </svg>
            <span>Filter</span>
            <span v-if="activeMobileFilterCount > 0" class="mobile-filter-badge">{{ activeMobileFilterCount }}</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="mobile-filter-caret" :class="{ rotated: showMobileFilters }">
              <polyline points="6 9 12 15 18 9"/>
            </svg>
          </button>
        </div>

        <div class="toolbar-secondary-filters" :class="{ 'is-mobile-open': showMobileFilters }">
          <!-- Quick Status Chips di Dalam Drawer Filter Mobile -->
          <div class="mobile-chips-drawer">
            <div class="mobile-filter-section-label">Status Cepat</div>
            <div class="status-chips status-chips--mobile">
              <button
                v-for="chip in statusChipItems"
                :key="chip.key"
                type="button"
                class="status-chip"
                :class="[chip.activeClass, { 'status-chip--active': activeStatusChip === chip.key }]"
                @click="selectStatusChip(chip.key)"
              >
                <span v-if="chip.dotClass" class="status-chip-dot" :class="chip.dotClass"></span>
                {{ chip.icon }}{{ chip.label }}
                <span class="status-chip-badge" :class="chip.badgeClass">{{ chip.count }}</span>
              </button>
            </div>
            <div class="mobile-filter-section-label" style="margin-top:0.55rem;">Filter Lanjutan &amp; Urutan</div>
          </div>

          <div class="toolbar-selects-wrap">
            <!-- Filter Unit Sekolah (Role-Aware) -->
            <div v-if="isUnitLocked" class="toolbar-filter-item">
              <div
                class="form-input toolbar-select readonly-unit"
                :title="isDeptYgpkb ? 'Terkunci khusus tiket yang Anda ajukan sendiri' : 'Unit Anda Terkunci'"
              >
                {{ isDeptYgpkb ? `👤 Tiket Anda (${authStore.user?.name || 'Dept. YGPKB'})` : `🏢 ${userUnitName}` }}
              </div>
            </div>
            <div v-else class="toolbar-filter-item">
              <SearchableSelect
                v-model="filterUnit"
                :options="unitFilterOptions"
                size="sm"
                empty-reset-value=""
                :show-error-message="false"
                menu-min-width="190px"
                placeholder="Ketik atau pilih unit..."
                no-data-text="Unit tidak ditemukan"
                @change="currentPage = 1"
              />
            </div>

            <!-- Filter Urgensi -->
            <div class="toolbar-filter-item">
              <SearchableSelect
                v-model="filterUrgency"
                :options="urgencyFilterOptions"
                size="sm"
                empty-reset-value=""
                :show-error-message="false"
                menu-min-width="170px"
                placeholder="Ketik / pilih urgensi..."
                no-data-text="Urgensi tidak ditemukan"
                @change="currentPage = 1"
              />
            </div>

            <!-- Filter Status -->
            <div class="toolbar-filter-item">
              <SearchableSelect
                v-model="filterStatus"
                :options="statusFilterOptions"
                size="sm"
                empty-reset-value=""
                :show-error-message="false"
                menu-min-width="195px"
                placeholder="Ketik / pilih status..."
                no-data-text="Status tidak ditemukan"
                @change="currentPage = 1"
              />
            </div>

            <!-- Shortcut Sort -->
            <div class="toolbar-filter-item">
              <SearchableSelect
                v-model="sortPreset"
                :options="sortPresetOptions"
                size="sm"
                :clearable="false"
                :clear-model-on-invalid="false"
                :show-error-message="false"
                menu-min-width="195px"
                placeholder="Urutkan..."
                no-data-text="Opsi urutan tidak ada"
                @change="onSortPresetChange"
              />
            </div>

            <!-- Reset Button -->
            <button
              v-if="hasActiveFilter"
              class="btn btn-outline btn-sm reset-filter-btn"
              @click="resetFilter"
              title="Reset semua filter"
            >
              Reset Filter
            </button>
          </div>
        </div>
      </div>

      <!-- Active Filter Info -->
      <div v-if="hasActiveFilter" class="filter-status-info">
        <span class="filter-status-count">Menampilkan <strong>{{ filteredTickets.length }}</strong> dari total {{ allTickets.length }} tiket.</span>
        <button type="button" class="btn btn-ghost btn-sm filter-reset-inline-btn" @click="resetFilter">
          Reset Semua Filter
        </button>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" style="padding:2.5rem;text-align:center;">
        <div class="skeleton" style="height:250px;border-radius:8px;"></div>
      </div>

      <!-- Empty State -->
      <div v-else-if="filteredTickets.length === 0" class="empty-state">
        <div class="empty-icon">🔍</div>
        <p class="empty-title">Tidak ada tiket yang cocok</p>
        <p class="empty-sub">Coba ubah kata kunci pencarian atau sesuaikan opsi filter di atas.</p>
        <button v-if="hasActiveFilter" class="btn btn-outline btn-sm" style="margin-top:0.75rem;" @click="resetFilter">
          Reset Filter
        </button>
      </div>

      <!-- Data Table -->
      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th class="sortable" @click="toggleSort('id')" title="Urutkan ID">
                ID
                <span class="sort-icon" :class="{ active: sortBy === 'id' }">
                  {{ sortBy === 'id' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </th>
              <th class="sortable" @click="toggleSort('title')" title="Urutkan Judul A-Z / Z-A">
                Judul
                <span class="sort-icon" :class="{ active: sortBy === 'title' }">
                  {{ sortBy === 'title' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </th>
              <th class="sortable" @click="toggleSort('unit')" title="Urutkan Unit">
                Unit
                <span class="sort-icon" :class="{ active: sortBy === 'unit' }">
                  {{ sortBy === 'unit' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </th>
              <th class="sortable" @click="toggleSort('procedure_type')" title="Urutkan Tipe">
                Tipe
                <span class="sort-icon" :class="{ active: sortBy === 'procedure_type' }">
                  {{ sortBy === 'procedure_type' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </th>
              <th class="sortable" @click="toggleSort('urgency_level')" title="Urutkan Urgensi">
                Urgensi
                <span class="sort-icon" :class="{ active: sortBy === 'urgency_level' }">
                  {{ sortBy === 'urgency_level' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </th>
              <th class="sortable" @click="toggleSort('status')" title="Urutkan Status">
                Status
                <span class="sort-icon" :class="{ active: sortBy === 'status' }">
                  {{ sortBy === 'status' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </th>
              <th class="sortable" style="text-align:center;" @click="toggleSort('slo_deadline')" title="Urutkan Deadline SLO">
                SLO
                <span class="sort-icon" :class="{ active: sortBy === 'slo_deadline' }">
                  {{ sortBy === 'slo_deadline' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </th>
              <th class="sortable" @click="toggleSort('created_at')" title="Urutkan Tanggal">
                Tanggal
                <span class="sort-icon" :class="{ active: sortBy === 'created_at' }">
                  {{ sortBy === 'created_at' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                </span>
              </th>
              <th style="text-align:center;min-width:96px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="ticket in paginatedTickets"
              :key="ticket.id"
              style="cursor:pointer;"
              @click="$router.push(`/tickets/${ticket.id}`)"
            >
              <td>
                <code class="ticket-id-badge">#{{ String(ticket.id).padStart(4,'0') }}</code>
              </td>
              <td>
                <div class="title-cell-main" :title="ticket.title">
                  {{ ticket.title }}
                </div>
                <div v-if="ticket.location_name || ticket.specific_location" class="title-cell-sub" :title="ticket.location_name || ticket.specific_location">
                  📍 {{ ticket.location_name || ticket.specific_location }}
                </div>
              </td>
              <td>
                <span class="unit-tag" :title="ticket.unit?.name || ''">{{ ticket.unit?.name || '—' }}</span>
              </td>
              <td>
                <span class="badge" :class="procedureBadge(ticket.procedure_type)">
                  {{ formatType(ticket.procedure_type) }}
                </span>
              </td>
              <td>
                <span class="badge" :class="urgencyBadge(ticket.urgency_level)">
                  {{ formatUrgency(ticket.urgency_level) }}
                </span>
              </td>
              <td>
                <span class="badge" :class="statusBadge(ticket.status)">
                  {{ formatStatus(ticket.status) }}
                </span>
              </td>
              <td style="text-align:center;">
                <span :class="['slo-chip', getSloMeta(ticket).chipClass]">
                  {{ getSloMeta(ticket).label }}
                </span>
              </td>
              <td class="date-cell">
                {{ formatDate(ticket.created_at) }}
              </td>
              <td style="text-align:center;" @click.stop>
                <div style="display:inline-flex;align-items:center;gap:0.375rem;justify-content:center;">
                  <button
                    class="btn btn-primary btn-sm"
                    @click="$router.push(`/tickets/${ticket.id}`)"
                    title="Lihat Detail"
                  >Buka</button>
                  <button
                    v-if="canDeleteTicket(ticket, authStore.user)"
                    class="btn btn-outline btn-sm"
                    @click="handleDeleteTicket(ticket)"
                    title="Hapus Tiket"
                    style="color:var(--color-error);border-color:var(--color-error-border);padding:0.375rem 0.5rem;"
                  >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;margin-right:0;">
                      <polyline points="3 6 5 6 21 6"/>
                      <path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="filteredTickets.length > 0" class="table-pagination">
        <div class="pagination-info">
          Menampilkan <strong>{{ pageStart }}</strong> - <strong>{{ pageEnd }}</strong> dari <strong>{{ filteredTickets.length }}</strong> tiket
        </div>
        <div class="pagination-controls">
          <div class="per-page-wrap">
            <span style="font-size:0.78rem;color:var(--text-muted);">Tampilkan:</span>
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
            <button class="btn btn-outline btn-xs page-nav-btn" :disabled="currentPage === 1" @click="currentPage--">‹ Sebelumnya</button>
            <span class="page-indicator">{{ currentPage }} / {{ totalPages }}</span>
            <button class="btn btn-outline btn-xs page-nav-btn" :disabled="currentPage === totalPages" @click="currentPage++">Berikutnya ›</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useTicketStore } from '@/stores/ticket';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';
import { canDeleteTicket } from '@/utils/ticketWorkflow';
import { computeSloMeta } from '@/utils/sloFormat';
import SearchableSelect from '@/components/SearchableSelect.vue';
import api from '@/services/api';
import { downloadApiFile } from '@/utils/downloadFile';

const perPageSelectOptions = [10, 25, 50, 100].map((v) => ({ value: v, label: String(v) }));
const urgencyFilterOptions = [
  { value: '', label: 'Semua Urgensi' },
  { value: 'rendah', label: '🟢 Rendah', keywords: 'rendah hijau' },
  { value: 'sedang', label: '🟡 Sedang', keywords: 'sedang kuning' },
  { value: 'tinggi_darurat', label: '🔴 Darurat', keywords: 'tinggi darurat merah' },
];
const statusFilterOptions = [
  { value: '', label: 'Semua Status' },
  { value: 'submitted_to_asp', label: 'Menunggu Review ASP' },
  { value: 'submitted_to_kd', label: 'Menunggu Approval KD' },
  { value: 'revision_required', label: 'Perlu Revisi' },
  { value: 'approved', label: 'Disetujui' },
  { value: 'in_progress', label: 'Diproses' },
  { value: 'completed', label: 'Selesai' },
  { value: 'signed_archived', label: 'Arsip BAST' },
  { value: 'rejected', label: 'Ditolak' },
];
const sortPresetOptions = [
  { value: 'created_at_desc', label: '📅 Tanggal Terbaru', keywords: 'terbaru desc' },
  { value: 'created_at_asc', label: '📅 Tanggal Terlama', keywords: 'terlama asc' },
  { value: 'title_asc', label: '🔤 Judul A — Z', keywords: 'judul az ascending' },
  { value: 'title_desc', label: '🔤 Judul Z — A', keywords: 'judul za descending' },
  { value: 'id_asc', label: '🔢 ID Terkecil', keywords: 'id kecil' },
  { value: 'id_desc', label: '🔢 ID Terbesar', keywords: 'id besar' },
  { value: 'urgency_desc', label: '⚡ Urgensi Tertinggi', keywords: 'urgensi darurat' },
];

const unitFilterOptions = computed(() => [
  {
    value: '',
    label: isAsp.value ? 'Semua Unit Wilayah' : (isKoorSki.value ? 'Semua Unit SKI (12 Sekolah)' : 'Semua Unit (14 Unit)'),
  },
  ...units.value.map((u) => ({
    value: u.id,
    label: u.name,
    keywords: `${u.unit_code || ''} ${u.name}`,
  })),
]);

const getSloMeta = (ticket) => computeSloMeta(ticket);
const isSloAlertTicket = (t) =>
  ['submitted_to_asp', 'submitted_to_kd', 'revision_required'].includes(t.status) &&
  computeSloMeta(t).state === 'breached';

const authStore = useAuthStore();
const ticketStore = useTicketStore();
const toast = useToast();
const { confirm } = useConfirm();
const route = useRoute();

const isLoading = ref(true);
const isExporting = ref(false);
const allTickets = ref([]);
const units = ref([]);

// Role Helpers
const isKepsek = computed(() => authStore.user?.role === 'kepsek');
const isDeptYgpkb = computed(() => authStore.user?.role === 'dept_ygpkb');
const isUnitLocked = computed(() => ['kepsek', 'dept_ygpkb'].includes(authStore.user?.role));
const isAsp = computed(() => authStore.user?.role === 'asp_wilayah');
const isKoorSki = computed(() => authStore.user?.role === 'koordinator_ski');
const userUnitName = computed(() => authStore.user?.unit?.name || (authStore.user?.role === 'dept_ygpkb' ? 'Unit YGPKB' : 'Unit Anda'));

// Category Tabs (Prosedur)
const activeCategory = ref('semua');

// Quick Actionable Status Chips
const activeStatusChip = ref('semua');

// Filter & Search
const search = ref('');
const filterUnit = ref('');
const filterUrgency = ref('');
const filterStatus = ref('');
const sortPreset = ref('created_at_desc');
const sortBy = ref('created_at');
const sortDir = ref('desc');

// Pagination
const currentPage = ref(1);
const perPageOption = ref(25);

const canCreateTicket = computed(() =>
  ['superadmin', 'kepsek', 'dept_ygpkb', 'asp_wilayah', 'kd_sarpras'].includes(authStore.user?.role)
);

// Load units based on role & territory
const loadUnits = async () => {
  if (isUnitLocked.value) {
    filterUnit.value = authStore.user?.unit_id || '';
    return;
  }
  try {
    const params = { per_page: 100 };
    if (isAsp.value && authStore.user?.asp_territory) {
      params.asp_territory = authStore.user.asp_territory;
    }
    const res = await api.get('/master/units', { params });
    units.value = res.data?.data || res.data || [];
  } catch {
    units.value = [];
  }
};

const validChips = ['semua', 'darurat', 'slo_alert', 'pending', 'in_progress', 'completed', 'rejected_rev'];

onMounted(async () => {
  // Apply query params from navigation (e.g. from Dashboard pipeline banner)
  if (route.query.chip && validChips.includes(route.query.chip)) {
    activeStatusChip.value = route.query.chip;
  }
  if (route.query.status) filterStatus.value = route.query.status;
  if (route.query.urgency) filterUrgency.value = route.query.urgency;
  if (route.query.category) activeCategory.value = route.query.category;
  if (route.query.unit_id) filterUnit.value = route.query.unit_id;
  await Promise.all([loadUnits(), loadAllTickets()]);
});

// Reactive to query changes (e.g. back/forward navigation)
watch(() => route.query, (q) => {
  if (q.chip !== undefined) {
    activeStatusChip.value = validChips.includes(q.chip) ? q.chip : 'semua';
  }
  if (q.status !== undefined) filterStatus.value = q.status || '';
  if (q.urgency !== undefined) filterUrgency.value = q.urgency || '';
  if (q.category !== undefined) activeCategory.value = q.category || 'semua';
  if (q.unit_id !== undefined) filterUnit.value = q.unit_id || '';
  currentPage.value = 1;
});

const selectCategory = (key) => {
  activeCategory.value = key;
  currentPage.value = 1;
};

const selectStatusChip = (key) => {
  activeStatusChip.value = key;
  currentPage.value = 1;
};

// Live counts per procedure category
const categoryTabs = computed(() => {
  const all = allTickets.value;
  const countOf = (type) => type === 'semua' ? all.length : all.filter(t => t.procedure_type === type).length;
  const tabs = [
    { key: 'semua',        label: 'Semua',        count: countOf('semua') },
    { key: 'perbaikan',    label: 'Perbaikan',    count: countOf('perbaikan') },
    { key: 'pengadaan',    label: 'Pengadaan',    count: countOf('pengadaan') },
    { key: 'mutasi',       label: 'Mutasi',       count: countOf('mutasi') },
    { key: 'pemeliharaan', label: 'Pemeliharaan', count: countOf('pemeliharaan') },
    { key: 'pemutihan',    label: 'Pemutihan',    count: countOf('pemutihan') },
  ];
  return isDeptYgpkb.value ? tabs.filter(t => t.key !== 'pemeliharaan') : tabs;
});

// Live counts for Quick Actionable Status Chips (responsive to unit filter & category tabs)
const statusChipCounts = computed(() => {
  let list = allTickets.value;
  if (isDeptYgpkb.value && authStore.user?.id) {
    list = list.filter(t => Number(t.user_id) === Number(authStore.user.id) && t.procedure_type !== 'pemeliharaan');
  } else if (isKepsek.value && authStore.user?.unit_id) {
    list = list.filter(t => t.unit_id == authStore.user.unit_id || t.unit?.id == authStore.user.unit_id);
  } else if (filterUnit.value) {
    list = list.filter(t => t.unit_id == filterUnit.value || t.unit?.id == filterUnit.value);
  }
  if (activeCategory.value !== 'semua') {
    list = list.filter(t => t.procedure_type === activeCategory.value);
  }
  return {
    all: list.length,
    darurat: list.filter(t => t.urgency_level === 'tinggi_darurat' && ['submitted_to_asp', 'submitted_to_kd'].includes(t.status)).length,
    slo_alert: list.filter(isSloAlertTicket).length,
    pending: list.filter(t => ['submitted_to_asp', 'submitted_to_kd'].includes(t.status)).length,
    in_progress: list.filter(t => ['in_progress', 'approved'].includes(t.status)).length,
    completed: list.filter(t => ['completed', 'signed_archived'].includes(t.status)).length,
    rejected_rev: list.filter(t => ['rejected', 'revision_required'].includes(t.status)).length,
  };
});

const statusChipItems = computed(() => [
  { key: 'semua',        label: 'Semua',          icon: '',    dotClass: 'dot-all', activeClass: '',                 badgeClass: '',                  count: statusChipCounts.value.all,          title: 'Tampilkan seluruh tiket sesuai hak akses Anda' },
  { key: 'darurat',      label: 'Darurat',        icon: '🚨 ', dotClass: '',        activeClass: 'chip-darurat',     badgeClass: 'badge-darurat',     count: statusChipCounts.value.darurat,      title: 'Tiket berurgensi Darurat yang masih menunggu Review ASP atau Approval KD' },
  { key: 'slo_alert',    label: 'Batas SLO',      icon: '⏱️ ', dotClass: '',        activeClass: 'chip-slo',         badgeClass: 'badge-slo',         count: statusChipCounts.value.slo_alert,    title: 'Tiket aktif (antrean/revisi) yang melewati batas target SLO' },
  { key: 'pending',      label: 'Menunggu',       icon: '⏳ ', dotClass: '',        activeClass: 'chip-pending',     badgeClass: 'badge-pending',     count: statusChipCounts.value.pending,      title: 'Seluruh tiket yang sedang menunggu Review ASP atau Approval KD' },
  { key: 'in_progress',  label: 'Diproses',       icon: '🔧 ', dotClass: '',        activeClass: 'chip-in-progress', badgeClass: 'badge-in-progress', count: statusChipCounts.value.in_progress,  title: 'Tiket yang sudah disetujui KD dan sedang dikerjakan / proses PO' },
  { key: 'completed',    label: 'Selesai',        icon: '✅ ', dotClass: '',        activeClass: 'chip-completed',   badgeClass: 'badge-completed',   count: statusChipCounts.value.completed,    title: 'Tiket yang pekerjaannya telah selesai dan/atau sudah diarsipkan BAST' },
  { key: 'rejected_rev', label: 'Revisi / Tolak', icon: '❌ ', dotClass: '',        activeClass: 'chip-rejected',    badgeClass: 'badge-rejected',    count: statusChipCounts.value.rejected_rev, title: 'Tiket yang dikembalikan untuk revisi pemohon atau ditolak' },
]);

const showMobileFilters = ref(false);

const activeMobileFilterCount = computed(() => {
  let count = 0;
  if (activeStatusChip.value !== 'semua') count++;
  if (!isUnitLocked.value && filterUnit.value) count++;
  if (filterUrgency.value) count++;
  if (filterStatus.value) count++;
  if (sortPreset.value !== 'created_at_desc') count++;
  return count;
});

const hasActiveFilter = computed(() =>
  !!(
    search.value.trim() ||
    filterUrgency.value ||
    filterStatus.value ||
    (!isUnitLocked.value && filterUnit.value) ||
    activeCategory.value !== 'semua' ||
    activeStatusChip.value !== 'semua'
  )
);

const handleDeleteTicket = async (ticket) => {
  const confirmed = await confirm({
    title: 'Hapus Tiket #' + String(ticket.id).padStart(4, '0'),
    message: `Apakah Anda yakin ingin menghapus tiket "${ticket.title}"? Seluruh berkas lampiran dan riwayat tiket ini akan dihapus secara permanen.`,
    confirmLabel: 'Ya, Hapus Tiket',
    cancelLabel: 'Batal',
    type: 'danger',
  });
  if (!confirmed) return;
  try {
    const res = await ticketStore.deleteTicket(ticket.id);
    toast.success(res?.message || 'Tiket berhasil dihapus.');
    allTickets.value = allTickets.value.filter(t => t.id !== ticket.id);
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Gagal menghapus tiket.');
  }
};

const resetFilter = () => {
  search.value = '';
  filterUrgency.value = '';
  filterStatus.value = '';
  if (!isUnitLocked.value) filterUnit.value = '';
  activeCategory.value = 'semua';
  activeStatusChip.value = 'semua';
  sortPreset.value = 'created_at_desc';
  sortBy.value = 'created_at';
  sortDir.value = 'desc';
  currentPage.value = 1;
};

const onSortPresetChange = () => {
  if (sortPreset.value.startsWith('created_at')) {
    sortBy.value = 'created_at';
    sortDir.value = sortPreset.value.endsWith('asc') ? 'asc' : 'desc';
  } else if (sortPreset.value === 'urgency_desc') {
    sortBy.value = 'urgency_level';
    sortDir.value = 'desc';
  } else {
    const [f, d] = sortPreset.value.split('_');
    sortBy.value = f;
    sortDir.value = d;
  }
};

const toggleSort = (column) => {
  if (sortBy.value === column) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = column;
    sortDir.value = column === 'created_at' ? 'desc' : 'asc';
  }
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

const handleExportExcel = async () => {
  isExporting.value = true;
  try {
    const params = {};
    if (isUnitLocked.value) {
      params.unit_id = authStore.user?.unit_id;
    } else if (filterUnit.value) {
      params.unit_id = filterUnit.value;
    }
    if (activeCategory.value !== 'semua') {
      params.procedure_type = activeCategory.value;
    }
    if (filterUrgency.value) {
      params.urgency_level = filterUrgency.value;
    } else if (activeStatusChip.value === 'darurat') {
      params.urgency_level = 'tinggi_darurat';
      params.status = 'submitted_to_asp,submitted_to_kd';
    }
    if (filterStatus.value) {
      params.status = filterStatus.value;
    } else if (activeStatusChip.value === 'pending') {
      params.status = 'submitted_to_asp,submitted_to_kd';
    } else if (activeStatusChip.value === 'in_progress') {
      params.status = 'in_progress,approved';
    } else if (activeStatusChip.value === 'completed') {
      params.status = 'completed,signed_archived';
    } else if (activeStatusChip.value === 'rejected_rev') {
      params.status = 'rejected,revision_required';
    }
    if (search.value.trim()) {
      params.search = search.value.trim();
    }

    const now = new Date();
    const dateStr = now.toISOString().slice(0, 10).replace(/-/g, '');
    let scopeName = 'Semua_Unit';
    if (isDeptYgpkb.value) scopeName = (authStore.user?.name || 'Dept_YGPKB').replace(/ /g, '_');
    else if (isKepsek.value) scopeName = userUnitName.value.replace(/ /g, '_');
    else if (filterUnit.value) {
      const u = units.value.find(item => item.id == filterUnit.value);
      if (u) scopeName = u.name.replace(/ /g, '_');
    }

    const filename = `Daftar_Tiket_SIPARAS_${scopeName}_${dateStr}.xlsx`;
    await downloadApiFile('/tickets/export-excel', params, filename);
    toast.success('Daftar tiket berhasil diekspor ke Excel!');
  } catch (err) {
    toast.error(err?.message || 'Gagal mengekspor data ke Excel.');
  } finally {
    isExporting.value = false;
  }
};

const urgencyRank = (level) => ({ tinggi_darurat: 3, sedang: 2, rendah: 1 }[level] || 0);

const filteredTickets = computed(() => {
  let list = allTickets.value.slice();

  // Unit / User filter
  if (isDeptYgpkb.value && authStore.user?.id) {
    list = list.filter(t => Number(t.user_id) === Number(authStore.user.id) && t.procedure_type !== 'pemeliharaan');
  } else if (isUnitLocked.value && authStore.user?.unit_id) {
    list = list.filter(t => t.unit_id == authStore.user.unit_id || t.unit?.id == authStore.user.unit_id);
  } else if (filterUnit.value) {
    list = list.filter(t => t.unit_id == filterUnit.value || t.unit?.id == filterUnit.value);
  }

  // Procedure Type (Category Tabs)
  if (activeCategory.value !== 'semua') {
    list = list.filter(t => t.procedure_type === activeCategory.value);
  }

  // Quick Actionable Status Chip
  if (activeStatusChip.value === 'darurat') {
    list = list.filter(t => t.urgency_level === 'tinggi_darurat' && ['submitted_to_asp', 'submitted_to_kd'].includes(t.status));
  } else if (activeStatusChip.value === 'slo_alert') {
    list = list.filter(isSloAlertTicket);
  } else if (activeStatusChip.value === 'pending') {
    list = list.filter(t => ['submitted_to_asp', 'submitted_to_kd'].includes(t.status));
  } else if (activeStatusChip.value === 'in_progress') {
    list = list.filter(t => ['in_progress', 'approved'].includes(t.status));
  } else if (activeStatusChip.value === 'completed') {
    list = list.filter(t => ['completed', 'signed_archived'].includes(t.status));
  } else if (activeStatusChip.value === 'rejected_rev') {
    list = list.filter(t => ['rejected', 'revision_required'].includes(t.status));
  }

  // Search query
  if (search.value.trim()) {
    const q = search.value.trim().toLowerCase();
    list = list.filter(t => {
      const idStr = String(t.id || '');
      return (
        idStr.includes(q) ||
        ('#' + idStr.padStart(4, '0')).includes(q) ||
        (t.title || '').toLowerCase().includes(q) ||
        (t.unit?.name || '').toLowerCase().includes(q) ||
        (t.location_name || '').toLowerCase().includes(q) ||
        (t.specific_location || '').toLowerCase().includes(q)
      );
    });
  }

  // Dropdown Urgensi
  if (filterUrgency.value) list = list.filter(t => t.urgency_level === filterUrgency.value);

  // Dropdown Status
  if (filterStatus.value) list = list.filter(t => t.status === filterStatus.value);

  // Sorting
  list.sort((a, b) => {
    let cmp = 0;
    if (sortBy.value === 'id') cmp = Number(a.id || 0) - Number(b.id || 0);
    else if (sortBy.value === 'title') cmp = (a.title || '').localeCompare(b.title || '', 'id-ID', { sensitivity: 'base' });
    else if (sortBy.value === 'unit') cmp = (a.unit?.name || '').localeCompare(b.unit?.name || '', 'id-ID', { sensitivity: 'base' });
    else if (sortBy.value === 'procedure_type') cmp = (a.procedure_type || '').localeCompare(b.procedure_type || '', 'id-ID');
    else if (sortBy.value === 'urgency_level') cmp = urgencyRank(a.urgency_level) - urgencyRank(b.urgency_level);
    else if (sortBy.value === 'status') cmp = (a.status || '').localeCompare(b.status || '', 'id-ID');
    else if (sortBy.value === 'slo_deadline') cmp = computeSloMeta(a).sortDiff - computeSloMeta(b).sortDiff;
    else if (sortBy.value === 'created_at') cmp = new Date(a.created_at || 0) - new Date(b.created_at || 0);
    return sortDir.value === 'asc' ? cmp : -cmp;
  });

  return list;
});

const totalPages = computed(() => {
  if (!perPageOption.value || perPageOption.value >= 9999) return 1;
  return Math.ceil(filteredTickets.value.length / perPageOption.value) || 1;
});
const paginatedTickets = computed(() => {
  if (!perPageOption.value || perPageOption.value >= 9999) return filteredTickets.value;
  const start = (currentPage.value - 1) * perPageOption.value;
  return filteredTickets.value.slice(start, start + perPageOption.value);
});
const pageStart = computed(() => filteredTickets.value.length === 0 ? 0 : (currentPage.value - 1) * perPageOption.value + 1);
const pageEnd = computed(() => Math.min(currentPage.value * perPageOption.value, filteredTickets.value.length));

const formatType = (t) => ({ perbaikan:'Perbaikan', pengadaan:'Pengadaan', mutasi:'Mutasi', pemutihan:'Pemutihan', pemeliharaan:'Pemeliharaan' }[t] || t);
const procedureBadge = (t) => ({ perbaikan:'badge-neutral', pengadaan:'badge-info', mutasi:'badge-warning', pemutihan:'badge-neutral', pemeliharaan:'badge-success' }[t] || 'badge-neutral');
const formatUrgency = (u) => ({ rendah:'Rendah', sedang:'Sedang', tinggi_darurat:'Darurat' }[u] || u);
const urgencyBadge = (u) => ({ rendah:'badge-info', sedang:'badge-warning', tinggi_darurat:'badge-error' }[u] || 'badge-neutral');
const formatStatus = (s) => ({ submitted_to_asp:'Menunggu ASP', submitted_to_kd:'Menunggu KD', revision_required:'Perlu Revisi', approved:'Disetujui', in_progress:'Diproses', signed_archived:'Selesai (BAST)', completed:'Selesai', rejected:'Ditolak' }[s] || s);
const statusBadge = (s) => ({ approved:'badge-success', completed:'badge-success', signed_archived:'badge-success', rejected:'badge-error', revision_required:'badge-warning', submitted_to_asp:'badge-info', submitted_to_kd:'badge-info', in_progress:'badge-info' }[s] || 'badge-neutral');
const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' }) : '-';
</script>

<style scoped>
/* ── Header ── */
.all-tickets-header-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem 1rem;
}
.all-tickets-header-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

/* ── Category Tabs ── */
.category-tabs-wrap {
  margin-top: 1.25rem;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  padding-bottom: 2px;
}
.category-tabs {
  display: flex;
  gap: 0.375rem;
  min-width: max-content;
}
.cat-tab {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1.1rem;
  border-radius: 999px;
  border: 1.5px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-secondary);
  font-size: 0.84rem;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.18s ease;
  white-space: nowrap;
}
.cat-tab:hover {
  border-color: var(--color-primary);
  color: var(--color-primary);
  background: rgba(26, 58, 107, 0.05);
}
.cat-tab--active {
  background: var(--color-primary);
  color: #fff;
  border-color: var(--color-primary);
}
.cat-tab-badge {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.1rem 0.42rem;
  border-radius: 999px;
  background: rgba(0,0,0,0.12);
  min-width: 20px;
  text-align: center;
  line-height: 1.4;
}
.cat-tab--active .cat-tab-badge {
  background: rgba(255,255,255,0.25);
}

/* ── Quick Actionable Status Chips ── */
.status-chips-wrap {
  margin-top: 0.75rem;
}
.status-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}
.status-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.34rem 0.65rem;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-secondary);
  font-size: 0.76rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.16s ease;
  white-space: nowrap;
}
.status-chip:hover {
  background: var(--bg-hover, rgba(0,0,0,0.03));
  border-color: var(--text-muted);
}
.status-chip-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  display: inline-block;
}
.status-chip-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.08rem 0.36rem;
  border-radius: 6px;
  background: rgba(0,0,0,0.06);
  min-width: 18px;
  text-align: center;
}
/* Dot colors */
.dot-all { background: #64748b; }
.dot-darurat { background: #ef4444; }
.dot-slo { background: #ea580c; }
.dot-pending { background: #f59e0b; }
.dot-in-progress { background: #3b82f6; }
.dot-completed { background: #10b981; }
.dot-rejected { background: #94a3b8; }

/* Active chip states */
.status-chip--active {
  background: var(--color-primary, #1e3a8a) !important;
  color: #fff !important;
  border-color: var(--color-primary, #1e3a8a) !important;
}
.status-chip--active .status-chip-badge {
  background: rgba(255,255,255,0.25) !important;
  color: #fff !important;
}
.status-chip--active.chip-darurat {
  background: #dc2626 !important;
  border-color: #dc2626 !important;
}
.status-chip--active.chip-slo {
  background: #ea580c !important;
  border-color: #ea580c !important;
}
.status-chip--active.chip-pending {
  background: #d97706 !important;
  border-color: #d97706 !important;
}
.status-chip--active.chip-in-progress {
  background: #2563eb !important;
  border-color: #2563eb !important;
}
.status-chip--active.chip-completed {
  background: #059669 !important;
  border-color: #059669 !important;
}
.status-chip--active.chip-rejected {
  background: #475569 !important;
  border-color: #475569 !important;
}

.readonly-unit {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-secondary);
  background: var(--bg-hover, rgba(0,0,0,0.04));
  display: flex;
  align-items: center;
  white-space: nowrap;
  user-select: none;
}

/* ── Toolbar ── */
.table-toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 0.625rem;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
  align-items: center;
}
.toolbar-search {
  position: relative;
  flex: 1;
  min-width: 200px;
}
.toolbar-search-icon {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  width: 16px; height: 16px;
  color: var(--text-muted);
  pointer-events: none;
}
.toolbar-input { padding-left: 2.25rem !important; padding-right: 2rem; width: 100%; }
.clear-search-btn {
  position: absolute;
  right: 0.5rem; top: 50%;
  transform: translateY(-50%);
  background: none; border: none;
  color: var(--text-muted); cursor: pointer; font-size: 0.85rem; padding: 0.2rem;
}
.toolbar-top-row {
  display: contents;
}
.toolbar-secondary-filters,
.toolbar-selects-wrap {
  display: contents;
}
.mobile-filter-btn,
.mobile-chips-drawer {
  display: none;
}
.toolbar-filter-item { min-width: 155px; }
.toolbar-select { width: 100%; }

/* ── Filter Info Bar ── */
.filter-status-info {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: nowrap;
  gap: 0.5rem;
  padding: 0.5rem 1.25rem;
  font-size: 0.82rem;
  color: var(--text-muted);
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-hover, rgba(0,0,0,0.02));
}
.filter-status-count {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.filter-reset-inline-btn {
  flex-shrink: 0;
  white-space: nowrap;
  font-size: 0.78rem;
  padding: 0.2rem 0.5rem;
  color: var(--color-primary, var(--text-muted));
  font-weight: 600;
  cursor: pointer;
}

/* ── Empty State ── */
.empty-state { text-align: center; padding: 3rem 1.5rem; color: var(--text-muted); }
.empty-icon { font-size: 2.5rem; margin-bottom: 0.75rem; }
.empty-title { font-size: 1rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 0.375rem; }
.empty-sub { font-size: 0.85rem; }

/* ── Table (Compact Fit Tanpa Scroll Horizontal di Desktop) ── */
.table-wrapper { overflow-x: auto; border: none; border-radius: 0; }
.table-wrapper .data-table { width: 100%; }
.table-wrapper .data-table thead th {
  padding: 0.68rem 0.45rem;
  font-size: 0.7rem;
  letter-spacing: 0.03em;
}
.table-wrapper .data-table td {
  padding: 0.65rem 0.45rem;
  font-size: 0.8rem;
}
.table-wrapper .data-table thead th:first-child,
.table-wrapper .data-table td:first-child {
  padding-left: 0.9rem;
}
.table-wrapper .data-table thead th:last-child,
.table-wrapper .data-table td:last-child {
  padding-right: 0.9rem;
}
.table-wrapper .data-table .badge {
  padding: 0.16rem 0.48rem;
  font-size: 0.69rem;
  gap: 0.25rem;
}
.table-wrapper .data-table .badge::before {
  width: 5px;
  height: 5px;
}
.title-cell-main {
  font-weight: 600;
  color: var(--text-primary);
  max-width: clamp(130px, 15vw, 220px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.title-cell-sub {
  font-size: 0.72rem;
  color: var(--text-muted);
  margin-top: 2px;
  max-width: clamp(130px, 15vw, 220px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.date-cell {
  color: var(--text-muted);
  font-size: 0.74rem;
  white-space: nowrap;
}
.sortable { cursor: pointer; user-select: none; white-space: nowrap; }
.sortable:hover { background: var(--bg-hover, rgba(0,0,0,0.03)); }
.sort-icon { font-size: 0.7rem; color: var(--text-muted); margin-left: 0.2rem; }
.sort-icon.active { color: var(--color-primary); }
.ticket-id-badge {
  font-family: monospace; font-size: 0.76rem; font-weight: 700;
  color: var(--color-primary); background: rgba(26,58,107,0.07);
  padding: 0.14rem 0.36rem; border-radius: 5px;
}
.unit-tag {
  display: inline-block;
  font-size: 0.73rem; font-weight: 600; color: var(--text-secondary);
  background: var(--bg-hover, rgba(0,0,0,0.04));
  padding: 0.16rem 0.42rem; border-radius: 5px; white-space: nowrap;
  max-width: 105px; overflow: hidden; text-overflow: ellipsis;
  vertical-align: middle;
}

/* ── Pagination ── */
.table-pagination {
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 0.75rem;
  padding: 0.875rem 1.25rem;
  border-top: 1px solid var(--border-color);
  font-size: 0.82rem; color: var(--text-muted);
}
.pagination-controls { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
.per-page-wrap { display: flex; align-items: center; gap: 0.5rem; }
.per-page-select { width: auto; padding: 0.3rem 0.5rem !important; font-size: 0.8rem; }
.page-nav { display: flex; align-items: center; gap: 0.5rem; }
.page-nav-btn { font-size: 0.78rem; padding: 0.3rem 0.6rem !important; }
.page-indicator { font-size: 0.82rem; font-weight: 600; color: var(--text-secondary); }

/* ── Spinner ── */
.spinner-sm {
  width: 14px; height: 14px;
  border: 2px solid currentColor; border-top-color: transparent;
  border-radius: 50%; display: inline-block;
  animation: spin 0.7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ── SLO Chip ── */
.slo-chip {
  display: inline-block; padding: 2px 7px; border-radius: 20px;
  font-size: 0.7rem; font-weight: 700; white-space: nowrap;
}
.slo-ok       { background: #dcfce7; color: #15803d; }
.slo-breached { background: #fee2e2; color: #991b1b; }
.slo-revision { background: #ede9fe; color: #6d28d9; }
.slo-met      { background: #dbeafe; color: #1e40af; }
.slo-none     { background: #f1f5f9; color: #94a3b8; }

@media (max-width: 768px) {
  .status-chips-wrap--desktop {
    display: none;
  }
  .category-tabs-wrap {
    margin-top: 0.75rem;
  }
  .cat-tab {
    padding: 0.38rem 0.78rem;
    font-size: 0.78rem;
    gap: 0.35rem;
  }
  .all-tickets-card {
    margin-top: 0.65rem !important;
  }
  .table-toolbar {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 0.6rem;
    padding: 0.7rem 0.85rem;
  }
  .toolbar-top-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    width: 100%;
  }
  .toolbar-search {
    min-width: 0;
    flex: 1;
  }
  .mobile-filter-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    flex-shrink: 0;
    height: 36px;
    padding: 0 0.7rem !important;
    font-weight: 600;
    font-size: 0.78rem;
  }
  .mobile-filter-btn.is-open,
  .mobile-filter-btn.has-active {
    border-color: var(--color-primary);
    color: var(--color-primary);
    background: rgba(26, 58, 107, 0.06);
  }
  .mobile-filter-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 18px;
    height: 18px;
    padding: 0 0.3rem;
    border-radius: 999px;
    background: var(--color-primary);
    color: #fff;
    font-size: 0.68rem;
    font-weight: 700;
    line-height: 1;
  }
  .mobile-filter-caret {
    width: 13px;
    height: 13px;
    transition: transform 0.18s ease;
  }
  .mobile-filter-caret.rotated {
    transform: rotate(180deg);
  }
  .toolbar-secondary-filters {
    display: none;
    flex-direction: column;
    gap: 0.5rem;
    padding-top: 0.6rem;
    border-top: 1px dashed var(--border-color);
  }
  .toolbar-secondary-filters.is-mobile-open {
    display: flex;
  }
  .mobile-chips-drawer {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
  }
  .mobile-filter-section-label {
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-muted);
  }
  .status-chips--mobile {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
  }
  .status-chips--mobile .status-chip {
    padding: 0.28rem 0.55rem;
    font-size: 0.73rem;
  }
  .toolbar-selects-wrap {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.5rem;
    width: 100%;
  }
  .toolbar-filter-item {
    min-width: 0;
  }
  .reset-filter-btn {
    grid-column: 1 / -1;
    width: 100%;
    justify-content: center;
  }
}

@media (max-width: 640px) {
  .all-tickets-header-actions {
    width: 100%;
  }
  .all-tickets-header-actions .btn {
    flex: 1 1 auto;
    justify-content: center;
    padding-left: 0.65rem;
    padding-right: 0.65rem;
    font-size: 0.76rem;
  }
  .toolbar-selects-wrap {
    grid-template-columns: 1fr;
  }
  .filter-status-info {
    padding: 0.45rem 0.875rem;
    font-size: 0.73rem;
    gap: 0.35rem;
  }
  .filter-reset-inline-btn {
    font-size: 0.72rem;
    padding: 0.15rem 0.35rem;
  }
  .table-pagination {
    padding: 0.75rem 1rem;
  }
}
</style>
