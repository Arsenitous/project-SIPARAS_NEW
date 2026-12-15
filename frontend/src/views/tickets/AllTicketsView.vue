<template>
  <div>
    <!-- Page Header -->
    <div class="page-header">
      <div class="all-tickets-header-row">
        <div>
          <h1 class="page-title">Daftar Semua Tiket</h1>
          <p class="page-subtitle">Menampilkan data tiket sesuai hak akses akun Anda (Total: <strong class="tabular-nums">{{ allTickets.length }}</strong> tiket)</p>
        </div>
        <div class="all-tickets-header-actions">
          <button class="btn btn-outline btn-sm" @click="loadAllTickets" :disabled="isLoading" title="Segarkan data tiket">
            <RefreshCw :size="14" :stroke-width="1.75" :class="{ 'spin-anim': isLoading }" />
            <span>Segarkan</span>
          </button>
          <button class="btn btn-outline btn-sm" @click="handleExportExcel" :disabled="isExporting" title="Ekspor daftar tiket ke Excel (.xlsx)">
            <span v-if="isExporting" class="spinner-sm"></span>
            <FileSpreadsheet v-else :size="14" :stroke-width="1.75" />
            <span>{{ isExporting ? 'Mengunduh...' : 'Ekspor Excel' }}</span>
          </button>
          <router-link v-if="canCreateTicket" to="/tickets/create" class="btn btn-primary btn-sm">
            <Plus :size="14" :stroke-width="1.75" />
            <span>Buat Tiket</span>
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
          <span>{{ tab.label }}</span>
          <span class="cat-tab-badge tabular-nums">{{ tab.count }}</span>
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
          <span class="status-chip-dot" :class="chip.dotClass"></span>
          <span>{{ chip.label }}</span>
          <span class="status-chip-badge tabular-nums" :class="chip.badgeClass">{{ chip.count }}</span>
        </button>
      </div>
    </div>

    <!-- Main Table Card -->
    <div class="card all-tickets-card" style="margin-top:0.75rem; padding: 0; overflow: hidden;">
      <!-- Filter & Search Toolbar -->
      <div class="table-toolbar">
        <div class="toolbar-top-row">
          <!-- Search Box -->
          <div class="toolbar-search">
            <Search :size="15" :stroke-width="1.75" class="toolbar-search-icon" />
            <input
              v-model="search"
              type="text"
              class="form-input toolbar-input"
              placeholder="Cari ID (#0001), judul, ruangan, atau unit..."
              @input="currentPage = 1"
            />
            <button v-if="search" class="clear-search-btn" @click="search = ''; currentPage = 1" title="Hapus pencarian" aria-label="Hapus pencarian">
              <X :size="14" :stroke-width="1.75" />
            </button>
          </div>

          <!-- Tombol Toggle Filter (Hanya Mobile) -->
          <button
            type="button"
            class="btn btn-outline btn-sm mobile-filter-btn"
            :class="{ 'is-open': showMobileFilters, 'has-active': activeMobileFilterCount > 0 }"
            @click="showMobileFilters = !showMobileFilters"
            :aria-expanded="showMobileFilters ? 'true' : 'false'"
          >
            <Filter :size="14" :stroke-width="1.75" />
            <span>Filter</span>
            <span v-if="activeMobileFilterCount > 0" class="mobile-filter-badge tabular-nums">{{ activeMobileFilterCount }}</span>
            <ChevronDown :size="14" :stroke-width="1.75" class="mobile-filter-caret" :class="{ rotated: showMobileFilters }" />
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
                <span class="status-chip-dot" :class="chip.dotClass"></span>
                <span>{{ chip.label }}</span>
                <span class="status-chip-badge tabular-nums" :class="chip.badgeClass">{{ chip.count }}</span>
              </button>
            </div>
            <div class="mobile-filter-section-label" style="margin-top:0.5rem;">Filter Lanjutan &amp; Urutan</div>
          </div>

          <div class="toolbar-selects-wrap">
            <!-- Filter Unit Sekolah (Role-Aware) -->
            <div v-if="isUnitLocked" class="toolbar-filter-item">
              <div
                class="form-input toolbar-select readonly-unit"
                :title="isDeptYgpkb ? 'Terkunci pada tiket Anda' : 'Unit kerja terkunci'"
              >
                <Lock :size="14" :stroke-width="1.75" class="readonly-unit-icon" />
                <span class="readonly-unit-text">{{ isDeptYgpkb ? (authStore.user?.name || 'Dept. YGPKB') : userUnitName }}</span>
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
                placeholder="Pilih unit..."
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
                menu-min-width="165px"
                placeholder="Pilih urgensi..."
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
                placeholder="Pilih status..."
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
                menu-min-width="185px"
                placeholder="Urutkan..."
                no-data-text="Opsi urutan tidak ada"
                @change="onSortPresetChange"
              />
            </div>

            <!-- Atur Ulang Button -->
            <button
              v-if="hasActiveFilter"
              class="btn btn-outline btn-sm reset-filter-btn"
              @click="resetFilter"
              title="Atur ulang semua filter"
            >
              <RotateCcw :size="14" :stroke-width="1.75" />
              <span>Atur Ulang</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Active Filter Info -->
      <div v-if="hasActiveFilter" class="filter-status-info">
        <span class="filter-status-count">Menampilkan <strong class="tabular-nums">{{ filteredTickets.length }}</strong> dari <span class="tabular-nums">{{ allTickets.length }}</span> tiket.</span>
        <button type="button" class="btn btn-ghost btn-xs filter-reset-inline-btn" @click="resetFilter">
          <RotateCcw :size="13" :stroke-width="1.75" />
          <span>Atur Ulang</span>
        </button>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" style="padding:1.5rem;text-align:center;">
        <div class="skeleton" style="height:240px;border-radius:4px;"></div>
      </div>

      <!-- Empty State -->
      <div v-else-if="filteredTickets.length === 0" class="empty-state">
        <div class="empty-icon">
          <Search :size="28" :stroke-width="1.5" />
        </div>
        <p class="empty-title">Tidak ada tiket yang cocok</p>
        <p class="empty-sub">Ubah kata kunci pencarian atau sesuaikan filter di atas.</p>
        <button v-if="hasActiveFilter" class="btn btn-outline btn-sm" style="margin-top:0.75rem;" @click="resetFilter">
          <RotateCcw :size="14" :stroke-width="1.75" />
          <span>Atur Ulang</span>
        </button>
      </div>

      <!-- Data Table -->
      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th class="sortable" @click="toggleSort('id')" title="Urutkan ID">
                <span>ID</span>
                <span class="sort-icon" :class="{ active: sortBy === 'id' }">
                  <ArrowUp v-if="sortBy === 'id' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'id' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('title')" title="Urutkan Judul">
                <span>Judul</span>
                <span class="sort-icon" :class="{ active: sortBy === 'title' }">
                  <ArrowUp v-if="sortBy === 'title' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'title' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('unit')" title="Urutkan Unit">
                <span>Unit</span>
                <span class="sort-icon" :class="{ active: sortBy === 'unit' }">
                  <ArrowUp v-if="sortBy === 'unit' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'unit' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('procedure_type')" title="Urutkan Tipe">
                <span>Tipe</span>
                <span class="sort-icon" :class="{ active: sortBy === 'procedure_type' }">
                  <ArrowUp v-if="sortBy === 'procedure_type' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'procedure_type' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('urgency_level')" title="Urutkan Urgensi">
                <span>Urgensi</span>
                <span class="sort-icon" :class="{ active: sortBy === 'urgency_level' }">
                  <ArrowUp v-if="sortBy === 'urgency_level' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'urgency_level' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('status')" title="Urutkan Status">
                <span>Status</span>
                <span class="sort-icon" :class="{ active: sortBy === 'status' }">
                  <ArrowUp v-if="sortBy === 'status' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'status' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" style="text-align:center;" @click="toggleSort('slo_deadline')" title="Urutkan Batas SLO">
                <span>SLO</span>
                <span class="sort-icon" :class="{ active: sortBy === 'slo_deadline' }">
                  <ArrowUp v-if="sortBy === 'slo_deadline' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'slo_deadline' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('created_at')" title="Urutkan Tanggal">
                <span>Tanggal</span>
                <span class="sort-icon" :class="{ active: sortBy === 'created_at' }">
                  <ArrowUp v-if="sortBy === 'created_at' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'created_at' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th style="text-align:center;min-width:92px;">Aksi</th>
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
                <code class="ticket-id-badge tabular-nums">#{{ String(ticket.id).padStart(4,'0') }}</code>
              </td>
              <td>
                <div class="title-cell-main" :title="ticket.title">
                  {{ ticket.title }}
                </div>
                <div v-if="ticket.location_name || ticket.specific_location" class="title-cell-sub" :title="ticket.location_name || ticket.specific_location">
                  <MapPin :size="12" :stroke-width="1.75" class="sub-loc-icon" />
                  <span>{{ ticket.location_name || ticket.specific_location }}</span>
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
                <span :class="['slo-chip', 'tabular-nums', getSloMeta(ticket).chipClass]">
                  <span class="slo-dot"></span>
                  <span>{{ getSloMeta(ticket).label }}</span>
                </span>
              </td>
              <td class="date-cell tabular-nums">
                {{ formatDate(ticket.created_at) }}
              </td>
              <td style="text-align:center;" @click.stop>
                <div style="display:inline-flex;align-items:center;gap:0.3rem;justify-content:center;">
                  <button
                    class="btn btn-primary btn-xs"
                    @click="$router.push(`/tickets/${ticket.id}`)"
                    title="Lihat Detail"
                  >Buka</button>
                  <button
                    v-if="canDeleteTicket(ticket, authStore.user)"
                    class="action-btn action-btn-danger"
                    @click="handleDeleteTicket(ticket)"
                    title="Hapus Tiket"
                    aria-label="Hapus Tiket"
                  >
                    <Trash2 :size="14" :stroke-width="1.75" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="filteredTickets.length > 0" class="table-pagination">
        <div class="pagination-info tabular-nums">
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
            <button class="btn btn-outline btn-xs page-nav-btn" :disabled="currentPage === 1" @click="currentPage--">
              <ChevronLeft :size="14" :stroke-width="1.75" />
              <span>Sebelumnya</span>
            </button>
            <span class="page-indicator tabular-nums">{{ currentPage }} / {{ totalPages }}</span>
            <button class="btn btn-outline btn-xs page-nav-btn" :disabled="currentPage === totalPages" @click="currentPage++">
              <span>Berikutnya</span>
              <ChevronRight :size="14" :stroke-width="1.75" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRoute } from 'vue-router';
import {
  RefreshCw,
  FileSpreadsheet,
  Plus,
  Search,
  X,
  Filter,
  ChevronDown,
  Lock,
  RotateCcw,
  ArrowUp,
  ArrowDown,
  ArrowUpDown,
  MapPin,
  Trash2,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next';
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
  { value: 'rendah', label: 'Rendah', keywords: 'rendah' },
  { value: 'sedang', label: 'Sedang', keywords: 'sedang' },
  { value: 'tinggi_darurat', label: 'Darurat', keywords: 'tinggi darurat' },
];
const statusFilterOptions = [
  { value: '', label: 'Semua Status' },
  { value: 'submitted_to_asp', label: 'Menunggu Tinjauan ASP' },
  { value: 'submitted_to_kd', label: 'Menunggu Persetujuan KD' },
  { value: 'revision_required', label: 'Perlu Revisi' },
  { value: 'approved', label: 'Disetujui' },
  { value: 'in_progress', label: 'Diproses' },
  { value: 'completed', label: 'Selesai' },
  { value: 'signed_archived', label: 'Arsip BAST' },
  { value: 'rejected', label: 'Ditolak' },
];
const sortPresetOptions = [
  { value: 'created_at_desc', label: 'Tanggal Terbaru', keywords: 'terbaru desc' },
  { value: 'created_at_asc', label: 'Tanggal Terlama', keywords: 'terlama asc' },
  { value: 'title_asc', label: 'Judul A — Z', keywords: 'judul az ascending' },
  { value: 'title_desc', label: 'Judul Z — A', keywords: 'judul za descending' },
  { value: 'id_asc', label: 'ID Terkecil', keywords: 'id kecil' },
  { value: 'id_desc', label: 'ID Terbesar', keywords: 'id besar' },
  { value: 'urgency_desc', label: 'Urgensi Tertinggi', keywords: 'urgensi darurat' },
];

const unitFilterOptions = computed(() => [
  {
    value: '',
    label: isAsp.value ? 'Semua Unit Wilayah' : (isKoorSki.value ? 'Semua Unit SKI' : 'Semua Unit'),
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
  if (route.query.chip && validChips.includes(route.query.chip)) {
    activeStatusChip.value = route.query.chip;
  }
  if (route.query.status) filterStatus.value = route.query.status;
  if (route.query.urgency) filterUrgency.value = route.query.urgency;
  if (route.query.category) activeCategory.value = route.query.category;
  if (route.query.unit_id) filterUnit.value = route.query.unit_id;
  await Promise.all([loadUnits(), loadAllTickets()]);
});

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

// Live counts for Quick Actionable Status Chips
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
  { key: 'semua',        label: 'Semua',          dotClass: 'dot-all',         activeClass: '',                 badgeClass: '',                  count: statusChipCounts.value.all,          title: 'Tampilkan seluruh tiket' },
  { key: 'darurat',      label: 'Darurat',        dotClass: 'dot-darurat',     activeClass: 'chip-darurat',     badgeClass: 'badge-darurat',     count: statusChipCounts.value.darurat,      title: 'Tiket darurat menunggu keputusan' },
  { key: 'slo_alert',    label: 'Terlambat SLO',  dotClass: 'dot-slo',         activeClass: 'chip-slo',         badgeClass: 'badge-slo',         count: statusChipCounts.value.slo_alert,    title: 'Tiket aktif melewati batas SLO' },
  { key: 'pending',      label: 'Menunggu',       dotClass: 'dot-pending',     activeClass: 'chip-pending',     badgeClass: 'badge-pending',     count: statusChipCounts.value.pending,      title: 'Menunggu tinjauan ASP atau persetujuan KD' },
  { key: 'in_progress',  label: 'Diproses',       dotClass: 'dot-in-progress', activeClass: 'chip-in-progress', badgeClass: 'badge-in-progress', count: statusChipCounts.value.in_progress,  title: 'Disetujui KD dan sedang dikerjakan' },
  { key: 'completed',    label: 'Selesai',        dotClass: 'dot-completed',   activeClass: 'chip-completed',   badgeClass: 'badge-completed',   count: statusChipCounts.value.completed,    title: 'Pekerjaan selesai dan/atau arsip BAST' },
  { key: 'rejected_rev', label: 'Revisi / Tolak', dotClass: 'dot-rejected',    activeClass: 'chip-rejected',    badgeClass: 'badge-rejected',    count: statusChipCounts.value.rejected_rev, title: 'Dikembalikan untuk revisi atau ditolak' },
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
    toast.success('Daftar tiket berhasil diekspor ke Excel.');
  } catch (err) {
    toast.error(err?.message || 'Gagal mengekspor data ke Excel.');
  } finally {
    isExporting.value = false;
  }
};

const urgencyRank = (level) => ({ tinggi_darurat: 3, sedang: 2, rendah: 1 }[level] || 0);

const filteredTickets = computed(() => {
  let list = allTickets.value.slice();

  if (isDeptYgpkb.value && authStore.user?.id) {
    list = list.filter(t => Number(t.user_id) === Number(authStore.user.id) && t.procedure_type !== 'pemeliharaan');
  } else if (isUnitLocked.value && authStore.user?.unit_id) {
    list = list.filter(t => t.unit_id == authStore.user.unit_id || t.unit?.id == authStore.user.unit_id);
  } else if (filterUnit.value) {
    list = list.filter(t => t.unit_id == filterUnit.value || t.unit?.id == filterUnit.value);
  }

  if (activeCategory.value !== 'semua') {
    list = list.filter(t => t.procedure_type === activeCategory.value);
  }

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

  if (filterUrgency.value) list = list.filter(t => t.urgency_level === filterUrgency.value);
  if (filterStatus.value) list = list.filter(t => t.status === filterStatus.value);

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
  gap: 0.45rem;
  flex-wrap: wrap;
}

.spin-anim { animation: spin 0.8s linear infinite; }

/* ── Category Tabs ── */
.category-tabs-wrap {
  margin-top: 0.75rem;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  padding-bottom: 2px;
}
.category-tabs {
  display: flex;
  gap: 0.35rem;
  min-width: max-content;
}
.cat-tab {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.4rem 0.8rem;
  border-radius: 5px;
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-secondary);
  font-size: 0.8rem;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  transition: border-color 0.12s ease, background-color 0.12s ease, color 0.12s ease;
  white-space: nowrap;
}
.cat-tab:hover {
  border-color: var(--color-primary);
  color: var(--color-primary);
  background: var(--bg-surface-subtle);
}
.dark .cat-tab:hover {
  border-color: var(--color-info);
  color: var(--color-info);
}
.cat-tab--active {
  background: var(--color-primary);
  color: #fff;
  border-color: var(--color-primary);
}
.cat-tab--active:hover {
  background: var(--color-primary-dark);
  color: #fff;
}
.dark .cat-tab--active {
  background: #1d4ed8;
  border-color: #2563eb;
  color: #f8fafc;
}
.dark .cat-tab--active:hover {
  background: #2563eb;
  border-color: #3b82f6;
  color: #fff;
}
.cat-tab-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.08rem 0.38rem;
  border-radius: 4px;
  background: rgba(15, 23, 42, 0.08);
  min-width: 20px;
  text-align: center;
  line-height: 1.35;
}
.dark .cat-tab-badge {
  background: rgba(255, 255, 255, 0.1);
}
.cat-tab--active .cat-tab-badge {
  background: rgba(255, 255, 255, 0.22);
  color: #fff;
}

/* ── Quick Actionable Status Chips (Compact Rectangular Tags) ── */
.status-chips-wrap {
  margin-top: 0.6rem;
}
.status-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
}
.status-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  padding: 0.3rem 0.6rem;
  border-radius: 4px;
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-secondary);
  font-size: 0.75rem;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  transition: background-color 0.12s ease, border-color 0.12s ease, color 0.12s ease;
  white-space: nowrap;
}
.status-chip:hover {
  background: var(--bg-surface-subtle);
  border-color: var(--text-muted);
}
.status-chip-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  display: inline-block;
  flex-shrink: 0;
}
.status-chip-badge {
  font-size: 0.69rem;
  font-weight: 700;
  padding: 0.06rem 0.34rem;
  border-radius: 4px;
  background: var(--bg-page);
  color: var(--text-secondary);
  min-width: 18px;
  text-align: center;
}
/* Dot colors */
.dot-all         { background: #64748b; }
.dot-darurat     { background: #dc2626; }
.dot-slo         { background: #d97706; }
.dot-pending     { background: #eab308; }
.dot-in-progress { background: #2563eb; }
.dot-completed   { background: #15803d; }
.dot-rejected    { background: #64748b; }

/* Active chip states: subtle ERP tint + crisp border */
.status-chip--active {
  background: rgba(26, 58, 107, 0.08);
  color: var(--color-primary);
  border-color: var(--color-primary);
}
.dark .status-chip--active {
  background: rgba(96, 165, 250, 0.14);
  color: #93c5fd;
  border-color: #60a5fa;
}
.status-chip--active .status-chip-badge {
  background: rgba(26, 58, 107, 0.14);
  color: var(--color-primary);
}
.dark .status-chip--active .status-chip-badge {
  background: rgba(96, 165, 250, 0.22);
  color: #bfdbfe;
}
.status-chip--active.chip-darurat {
  background: var(--color-error-bg);
  color: var(--color-error);
  border-color: var(--color-error-border);
}
.status-chip--active.chip-darurat .status-chip-badge {
  background: rgba(220, 38, 38, 0.14);
  color: var(--color-error);
}
.status-chip--active.chip-slo,
.status-chip--active.chip-pending {
  background: var(--color-warning-bg);
  color: var(--color-warning);
  border-color: var(--color-warning-border);
}
.status-chip--active.chip-slo .status-chip-badge,
.status-chip--active.chip-pending .status-chip-badge {
  background: rgba(180, 83, 9, 0.14);
  color: var(--color-warning);
}
.status-chip--active.chip-in-progress {
  background: var(--color-info-bg);
  color: var(--color-info);
  border-color: var(--color-info-border);
}
.status-chip--active.chip-in-progress .status-chip-badge {
  background: rgba(29, 78, 216, 0.14);
  color: var(--color-info);
}
.status-chip--active.chip-completed {
  background: var(--color-success-bg);
  color: var(--color-success);
  border-color: var(--color-success-border);
}
.status-chip--active.chip-completed .status-chip-badge {
  background: rgba(21, 128, 61, 0.14);
  color: var(--color-success);
}
.status-chip--active.chip-rejected {
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
  border-color: var(--text-muted);
}

.readonly-unit {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-secondary);
  background: var(--bg-surface-subtle);
  display: flex;
  align-items: center;
  gap: 0.375rem;
  white-space: nowrap;
  user-select: none;
  min-height: 34px;
  padding: 0.35rem 0.65rem;
}
.readonly-unit-icon {
  color: var(--text-muted);
  flex-shrink: 0;
}
.readonly-unit-text {
  overflow: hidden;
  text-overflow: ellipsis;
}

/* ── Toolbar ── */
.table-toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--border-color);
  align-items: center;
  background: var(--bg-card);
}
.toolbar-search {
  position: relative;
  flex: 1;
  min-width: 200px;
}
.toolbar-search-icon {
  position: absolute;
  left: 0.65rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted);
  pointer-events: none;
}
.toolbar-input {
  padding-left: 2.1rem !important;
  padding-right: 1.9rem !important;
  width: 100%;
  min-height: 34px;
  font-size: 0.82rem;
}
.clear-search-btn {
  position: absolute;
  right: 0.45rem;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: var(--text-muted);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.15rem;
}
.clear-search-btn:hover { color: var(--text-primary); }

.toolbar-top-row { display: contents; }
.toolbar-secondary-filters,
.toolbar-selects-wrap { display: contents; }
.mobile-filter-btn,
.mobile-chips-drawer { display: none; }
.toolbar-filter-item { min-width: 148px; }
.toolbar-select { width: 100%; }

/* ── Filter Info Bar ── */
.filter-status-info {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: nowrap;
  gap: 0.5rem;
  padding: 0.4rem 1rem;
  font-size: 0.78rem;
  color: var(--text-secondary);
  border-bottom: 1px solid var(--border-subtle);
  background: var(--bg-surface-subtle);
}
.filter-status-count {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.filter-reset-inline-btn {
  flex-shrink: 0;
  color: var(--color-primary);
}
.dark .filter-reset-inline-btn {
  color: var(--color-info);
}

/* ── Empty State ── */
.empty-state { text-align: center; padding: 2.5rem 1.25rem; color: var(--text-muted); }
.empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 0.5rem;
  color: var(--text-muted);
}
.empty-title { font-size: 0.95rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 0.25rem; }
.empty-sub { font-size: 0.8rem; }

/* ── Table (Compact Fit) ── */
.table-wrapper { overflow-x: auto; border: none; border-radius: 0; }
.table-wrapper .data-table { width: 100%; }
.table-wrapper .data-table thead th {
  padding: 0.55rem 0.5rem;
  font-size: 0.7rem;
  letter-spacing: 0.03em;
}
.table-wrapper .data-table td {
  padding: 0.52rem 0.5rem;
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
  padding: 0.15rem 0.45rem;
  font-size: 0.69rem;
  gap: 0.28rem;
}
.table-wrapper .data-table .badge::before {
  width: 5px;
  height: 5px;
}
.title-cell-main {
  font-weight: 600;
  color: var(--text-primary);
  max-width: clamp(140px, 16vw, 230px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.title-cell-sub {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.71rem;
  color: var(--text-muted);
  margin-top: 2px;
  max-width: clamp(140px, 16vw, 230px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.sub-loc-icon { flex-shrink: 0; }
.date-cell {
  color: var(--text-muted);
  font-size: 0.74rem;
  white-space: nowrap;
}
.sortable { cursor: pointer; user-select: none; white-space: nowrap; }
.sortable:hover { background: var(--bg-surface-subtle); }
.sort-icon {
  display: inline-flex;
  align-items: center;
  color: var(--text-muted);
  margin-left: 0.22rem;
  vertical-align: middle;
}
.sort-icon.active { color: var(--color-primary); }
.dark .sort-icon.active { color: var(--color-info); }

.ticket-id-badge {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--color-primary);
  background: rgba(26, 58, 107, 0.07);
  border: 1px solid rgba(26, 58, 107, 0.14);
  padding: 0.12rem 0.35rem;
  border-radius: 4px;
}
.dark .ticket-id-badge {
  color: var(--color-info);
  background: var(--color-info-bg);
  border-color: var(--color-info-border);
}
.unit-tag {
  display: inline-block;
  font-size: 0.73rem;
  font-weight: 600;
  color: var(--text-secondary);
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-subtle);
  padding: 0.14rem 0.4rem;
  border-radius: 4px;
  white-space: nowrap;
  max-width: 110px;
  overflow: hidden;
  text-overflow: ellipsis;
  vertical-align: middle;
}

/* ── Pagination ── */
.table-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.65rem;
  padding: 0.65rem 1rem;
  border-top: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  font-size: 0.78rem;
  color: var(--text-muted);
}
.pagination-controls { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
.per-page-wrap { display: flex; align-items: center; gap: 0.4rem; }
.page-nav { display: flex; align-items: center; gap: 0.4rem; }
.page-nav-btn { font-size: 0.75rem; }
.page-indicator { font-size: 0.78rem; font-weight: 600; color: var(--text-secondary); }

/* ── Spinner ── */
.spinner-sm {
  width: 14px; height: 14px;
  border: 2px solid currentColor; border-top-color: transparent;
  border-radius: 50%; display: inline-block;
  animation: spin 0.7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ── SLO Chip (Rectangular ERP Tag with Indicator Dot) ── */
.slo-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.15rem 0.45rem;
  border-radius: 4px;
  border: 1px solid transparent;
  font-size: 0.7rem;
  font-weight: 600;
  white-space: nowrap;
  line-height: 1.3;
}
.slo-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
  flex-shrink: 0;
}
.slo-ok {
  background: var(--color-success-bg);
  color: var(--color-success);
  border-color: var(--color-success-border);
}
.slo-breached {
  background: var(--color-error-bg);
  color: var(--color-error);
  border-color: var(--color-error-border);
}
.slo-revision {
  background: rgba(124, 58, 237, 0.08);
  color: #6d28d9;
  border-color: rgba(124, 58, 237, 0.25);
}
.dark .slo-revision {
  background: rgba(167, 139, 250, 0.14);
  color: #c4b5fd;
  border-color: rgba(167, 139, 250, 0.28);
}
.slo-met {
  background: var(--color-info-bg);
  color: var(--color-info);
  border-color: var(--color-info-border);
}
.slo-none {
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
  border-color: var(--border-subtle);
}

@media (max-width: 768px) {
  .status-chips-wrap--desktop {
    display: none;
  }
  .category-tabs-wrap {
    margin-top: 0.6rem;
  }
  .cat-tab {
    padding: 0.35rem 0.7rem;
    font-size: 0.76rem;
    gap: 0.32rem;
  }
  .all-tickets-card {
    margin-top: 0.6rem !important;
  }
  .table-toolbar {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 0.5rem;
    padding: 0.65rem 0.75rem;
  }
  .toolbar-top-row {
    display: flex;
    align-items: center;
    gap: 0.45rem;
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
    height: 34px;
    padding: 0 0.65rem !important;
    font-weight: 600;
    font-size: 0.76rem;
  }
  .mobile-filter-btn.is-open,
  .mobile-filter-btn.has-active {
    border-color: var(--color-primary);
    color: var(--color-primary);
    background: rgba(26, 58, 107, 0.06);
  }
  .dark .mobile-filter-btn.is-open,
  .dark .mobile-filter-btn.has-active {
    border-color: var(--color-info);
    color: var(--color-info);
    background: var(--color-info-bg);
  }
  .mobile-filter-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 17px;
    height: 17px;
    padding: 0 0.28rem;
    border-radius: 4px;
    background: var(--color-primary);
    color: #fff;
    font-size: 0.67rem;
    font-weight: 700;
    line-height: 1;
  }
  .mobile-filter-caret {
    transition: transform 0.16s ease;
  }
  .mobile-filter-caret.rotated {
    transform: rotate(180deg);
  }
  .toolbar-secondary-filters {
    display: none;
    flex-direction: column;
    gap: 0.5rem;
    padding-top: 0.55rem;
    border-top: 1px solid var(--border-subtle);
  }
  .toolbar-secondary-filters.is-mobile-open {
    display: flex;
  }
  .mobile-chips-drawer {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
  }
  .mobile-filter-section-label {
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--text-muted);
  }
  .status-chips--mobile {
    display: flex;
    flex-wrap: wrap;
    gap: 0.3rem;
  }
  .status-chips--mobile .status-chip {
    padding: 0.25rem 0.5rem;
    font-size: 0.72rem;
  }
  .toolbar-selects-wrap {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.45rem;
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
    padding-left: 0.6rem;
    padding-right: 0.6rem;
    font-size: 0.76rem;
  }
  .toolbar-selects-wrap {
    grid-template-columns: 1fr;
  }
  .filter-status-info {
    padding: 0.4rem 0.75rem;
    font-size: 0.73rem;
    gap: 0.35rem;
  }
  .table-pagination {
    padding: 0.65rem 0.75rem;
  }
}
</style>
