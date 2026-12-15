<template>
  <div class="report-page">
    <!-- 1. Page Header -->
    <div class="page-header">
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
        <div>
          <h1 class="page-title">{{ reportTitle }}</h1>
          <p class="page-subtitle">{{ reportSubtitle }}</p>
        </div>
        <span class="badge" :class="headerBadge.class">
          <component :is="headerBadge.icon" :size="13" :stroke-width="1.75" />
          <span>{{ headerBadge.text }}</span>
        </span>
      </div>
    </div>

    <!-- 2. Top Summary Cards -->
    <div class="summary-strip">
      <div class="summary-cell summary-cell--blue">
        <div class="summary-cell-top">
          <span class="summary-dot dot-blue"></span>
          <span class="summary-label">Total Tiket</span>
          <span class="icon-tint-box icon-tint--info summary-icon-box">
            <ClipboardList :size="14" :stroke-width="1.75" />
          </span>
        </div>
        <div class="summary-value tabular-nums">
          <span v-if="isLoadingSummary" class="spinner-sm"></span>
          <span v-else>{{ previewData?.summary?.total ?? 0 }}</span>
        </div>
      </div>
      <div class="summary-cell summary-cell--green">
        <div class="summary-cell-top">
          <span class="summary-dot dot-green"></span>
          <span class="summary-label">Selesai / BAST</span>
          <span class="icon-tint-box icon-tint--success summary-icon-box">
            <CheckCircle2 :size="14" :stroke-width="1.75" />
          </span>
        </div>
        <div class="summary-value tabular-nums">
          <span v-if="isLoadingSummary" class="spinner-sm"></span>
          <span v-else>{{ previewData?.summary?.selesai ?? 0 }}</span>
        </div>
      </div>
      <div class="summary-cell summary-cell--amber">
        <div class="summary-cell-top">
          <span class="summary-dot dot-amber"></span>
          <span class="summary-label">Masih Berjalan</span>
          <span class="icon-tint-box icon-tint--warning summary-icon-box">
            <Clock :size="14" :stroke-width="1.75" />
          </span>
        </div>
        <div class="summary-value tabular-nums">
          <span v-if="isLoadingSummary" class="spinner-sm"></span>
          <span v-else>{{ previewData?.summary?.aktif ?? 0 }}</span>
        </div>
      </div>
    </div>

    <!-- 3. Parameter Laporan Card (Full Width Filter Panel) -->
    <div class="card filter-card">
      <div class="card-header-clean">
        <div class="card-header-title">
          <ClipboardList :size="16" :stroke-width="1.75" />
          <h2>Parameter &amp; Filter Laporan</h2>
        </div>
        <span style="font-size:0.75rem;color:var(--text-muted);">
          Sesuaikan periode &amp; unit, lalu klik <strong>Lihat Pratinjau</strong> atau langsung <strong>Cetak</strong>.
        </span>
      </div>

      <div class="filter-grid">
        <!-- Periode Bulan & Checkbox 1 Tahun Penuh -->
        <div class="form-group">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.375rem;">
            <label class="form-label" style="margin-bottom:0;">Periode Bulan</label>
            <label class="yearly-toggle">
              <input type="checkbox" v-model="isYearly" @change="onToggleYearly" />
              <span>1 Tahun Penuh</span>
            </label>
          </div>
          <SearchableSelect
            v-model="filterMonth"
            :options="monthSelectOptions"
            :disabled="isYearly"
            empty-reset-value=""
            placeholder="Ketik atau pilih bulan..."
            no-data-text="Bulan tidak ditemukan"
          />
          <p v-if="isYearly" class="filter-hint filter-hint-inline">
            <Calendar :size="12" :stroke-width="1.75" />
            <span>Rekapitulasi Jan – Des {{ filterYear }}</span>
          </p>
        </div>

        <!-- Periode Tahun -->
        <div class="form-group">
          <label class="form-label">Periode Tahun</label>
          <SearchableSelect
            v-model="filterYear"
            :options="yearSelectOptions"
            :clearable="false"
            :clear-model-on-invalid="false"
            placeholder="Pilih tahun..."
            no-data-text="Tahun tidak ditemukan"
          />
        </div>

        <!-- Unit Sekolah (Role Scoped) -->
        <div class="form-group">
          <label class="form-label">Unit Sekolah</label>
          <template v-if="isKepsek">
            <div class="locked-unit-field">
              <span class="locked-unit-name">{{ userUnitName }}</span>
              <Lock :size="14" :stroke-width="1.75" class="locked-unit-icon" />
            </div>
          </template>
          <template v-else>
            <SearchableSelect
              v-model="filterUnit"
              :options="unitSelectOptions"
              empty-reset-value=""
              placeholder="Ketik atau pilih unit..."
              no-data-text="Unit sekolah tidak ditemukan"
            />
            <p v-if="isAsp" class="filter-hint filter-hint-inline">
              <MapPin :size="12" :stroke-width="1.75" />
              <span>Terbatas pada {{ territoryLabel }}</span>
            </p>
          </template>
        </div>

        <!-- Tipe Prosedur -->
        <div class="form-group">
          <label class="form-label">Tipe Prosedur</label>
          <SearchableSelect
            v-model="filterProcedure"
            :options="procedureSelectOptions"
            empty-reset-value=""
            placeholder="Ketik atau pilih prosedur..."
            no-data-text="Prosedur tidak ditemukan"
          />
        </div>
      </div>

      <!-- Action Buttons Bar -->
      <div class="filter-action-bar">
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
          <button class="btn btn-primary btn-sm" @click="loadPreview" :disabled="isLoading">
            <span v-if="isLoading" class="spinner-sm"></span>
            <Search v-else :size="14" :stroke-width="1.75" />
            <span>Lihat Pratinjau</span>
          </button>
          <button
            class="btn btn-outline btn-sm"
            @click="exportPdf"
            :disabled="isExporting || !previewData"
            title="Cetak laporan resmi sebagai PDF A4 Landscape bertanda tangan"
          >
            <span v-if="isExporting" class="spinner-sm"></span>
            <Printer v-else :size="14" :stroke-width="1.75" />
            <span>Cetak PDF</span>
          </button>
          <button
            class="btn btn-outline btn-sm"
            @click="exportExcel"
            :disabled="isExportingExcel || !previewData"
            title="Unduh rekapitulasi data sebagai spreadsheet Excel (.xlsx)"
          >
            <span v-if="isExportingExcel" class="spinner-sm"></span>
            <FileSpreadsheet v-else :size="14" :stroke-width="1.75" />
            <span>Unduh Excel</span>
          </button>
        </div>
        <div v-if="previewData" style="font-size:0.78rem;color:var(--text-muted);" class="tabular-nums">
          Status Data: <strong>Aktif ({{ rawTickets.length }} tiket)</strong>
        </div>
      </div>
    </div>

    <!-- 4. Data Table Card (Full Width) -->
    <div class="card data-card">
      <!-- Toolbar: Title & Search -->
      <div class="table-card-header">
        <div class="header-info">
          <h2 class="table-card-title">
            <FileText :size="15" :stroke-width="1.75" />
            <span>Rincian Tiket</span>
          </h2>
          <p class="table-card-meta tabular-nums">
            Menampilkan <strong>{{ filteredTickets.length }}</strong> dari total {{ rawTickets.length }} tiket —
            Periode: <strong>{{ periodDisplayLabel }}</strong>
            <span v-if="activeUnitLabel"> (Unit: <strong>{{ activeUnitLabel }}</strong>)</span>
          </p>
        </div>

        <div class="header-tools">
          <!-- Search Box -->
          <div class="search-box">
            <Search :size="14" :stroke-width="1.75" class="search-icon" />
            <input
              v-model="searchQuery"
              type="text"
              class="form-input search-input"
              placeholder="Cari ID (#0001), judul, unit, lokasi..."
              @input="currentPage = 1"
            />
            <button
              v-if="searchQuery"
              class="search-clear-btn"
              @click="searchQuery = ''; currentPage = 1"
              title="Hapus pencarian"
            >
              <X :size="13" :stroke-width="1.75" />
            </button>
          </div>

          <!-- Shortcut Export -->
          <div style="display:flex;gap:0.375rem;">
            <button
              class="btn btn-outline btn-xs"
              @click="exportPdf"
              :disabled="isExporting || !previewData"
              title="Cetak PDF"
            >
              <Printer :size="13" :stroke-width="1.75" />
              <span>PDF</span>
            </button>
            <button
              class="btn btn-outline btn-xs"
              @click="exportExcel"
              :disabled="isExportingExcel || !previewData"
              title="Unduh Excel"
            >
              <FileSpreadsheet :size="13" :stroke-width="1.75" />
              <span>Excel</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="table-loading">
        <div class="spinner-lg"></div>
        <p>Memuat rincian data laporan...</p>
      </div>

      <!-- Empty Preview State -->
      <div v-else-if="!previewData" class="table-empty">
        <div class="empty-icon-wrap"><ClipboardList :size="30" :stroke-width="1.5" /></div>
        <h3>Belum Ada Pratinjau</h3>
        <p>Silakan klik tombol <strong>Lihat Pratinjau</strong> di atas untuk memuat data laporan.</p>
      </div>

      <!-- Table Content -->
      <div v-else>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:45px;text-align:center;">No</th>
                <th class="sortable" @click="toggleSort('id')" title="Urutkan ID Tiket">
                  ID Tiket
                  <span class="sort-icon" :class="{ active: sortBy === 'id' }">
                    <ArrowUp v-if="sortBy === 'id' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'id' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" @click="toggleSort('unit')" title="Urutkan Unit">
                  Unit Kerja
                  <span class="sort-icon" :class="{ active: sortBy === 'unit' }">
                    <ArrowUp v-if="sortBy === 'unit' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'unit' && sortDir === 'desc'" :size="12" :stroke-width="2" />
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
                <th class="sortable" @click="toggleSort('title')" title="Urutkan Judul">
                  Judul / Pekerjaan
                  <span class="sort-icon" :class="{ active: sortBy === 'title' }">
                    <ArrowUp v-if="sortBy === 'title' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'title' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="text-align:right;" @click="toggleSort('actual_cost')" title="Urutkan Biaya Riil">
                  Biaya Riil &amp; Indikator
                  <span class="sort-icon" :class="{ active: sortBy === 'actual_cost' }">
                    <ArrowUp v-if="sortBy === 'actual_cost' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'actual_cost' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="text-align:center;" @click="toggleSort('status')" title="Urutkan Status">
                  Status
                  <span class="sort-icon" :class="{ active: sortBy === 'status' }">
                    <ArrowUp v-if="sortBy === 'status' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'status' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="text-align:center;width:105px;" @click="toggleSort('created_at')" title="Urutkan Tanggal">
                  Tgl Dibuat
                  <span class="sort-icon" :class="{ active: sortBy === 'created_at' }">
                    <ArrowUp v-if="sortBy === 'created_at' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'created_at' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(t, idx) in paginatedTickets"
                :key="t.id"
                class="report-row"
                @click="$router.push(`/tickets/${t.id}`)"
                title="Klik untuk membuka detail tiket"
              >
                <td class="tabular-nums" style="color:var(--text-muted);font-size:0.78rem;text-align:center;">
                  {{ (currentPage - 1) * perPageOption + idx + 1 }}
                </td>
                <td>
                  <code class="ticket-id-badge tabular-nums">#{{ String(t.id).padStart(4, '0') }}</code>
                </td>
                <td style="font-size:0.82rem;white-space:nowrap;font-weight:600;">
                  {{ t.unit?.name || '—' }}
                </td>
                <td>
                  <span class="badge" :class="procedureBadge(t.procedure_type)" style="font-size:0.7rem;">
                    {{ formatType(t.procedure_type) }}
                  </span>
                </td>
                <td>
                  <div class="ticket-title-text" :title="t.title">{{ t.title }}</div>
                  <div v-if="t.location_name || t.specific_location" class="ticket-location-sub" :title="t.location_name || t.specific_location">
                    <MapPin :size="11" :stroke-width="1.75" />
                    <span>{{ t.location_name || t.specific_location }}</span>
                  </div>
                </td>
                <td style="text-align:right;font-size:0.82rem;white-space:nowrap;" class="tabular-nums">
                  <template v-if="getCostInfo(t).stage === 'bast_final'">
                    <div class="cost-val cost-val--final">{{ formatRupiah(getCostInfo(t).amount) }}</div>
                    <span class="cost-ind cost-ind--final">
                      <Check :size="10" :stroke-width="2.2" />
                      <span>{{ getCostInfo(t).label }}</span>
                    </span>
                  </template>
                  <template v-else-if="getCostInfo(t).stage === 'bast_draft'">
                    <div class="cost-val cost-val--draft">{{ formatRupiah(getCostInfo(t).amount) }}</div>
                    <span class="cost-ind cost-ind--draft">{{ getCostInfo(t).label }}</span>
                  </template>
                  <template v-else-if="getCostInfo(t).stage === 'po_commit'">
                    <div class="cost-val cost-val--po">{{ formatRupiah(getCostInfo(t).amount) }}</div>
                    <span class="cost-ind cost-ind--po">{{ getCostInfo(t).label }}</span>
                  </template>
                  <template v-else-if="getCostInfo(t).stage === 'non_cost'">
                    <div style="font-weight:600;color:var(--text-secondary);">Rp 0</div>
                    <span class="cost-ind cost-ind--non">Non-Biaya</span>
                  </template>
                  <span v-else style="color:var(--text-muted);">—</span>
                </td>
                <td style="text-align:center;">
                  <span class="badge" :class="statusBadge(t.status)" style="font-size:0.7rem;">
                    {{ formatStatus(t.status) }}
                  </span>
                </td>
                <td class="tabular-nums" style="text-align:center;color:var(--text-muted);font-size:0.78rem;white-space:nowrap;">
                  {{ formatDate(t.created_at) }}
                </td>
              </tr>
              <tr v-if="paginatedTickets.length === 0">
                <td colspan="8" class="empty-table-row">
                  <div class="empty-icon-wrap"><Search :size="24" :stroke-width="1.5" /></div>
                  <p style="font-weight:600;margin-bottom:0.25rem;">Tidak ada tiket yang sesuai kriteria.</p>
                  <p style="font-size:0.8rem;color:var(--text-muted);">
                    {{ searchQuery ? 'Coba ubah kata kunci pencarian Anda.' : 'Tidak ada data tiket pada periode ini.' }}
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- 5. Standard Pagination Footer (10, 25 default, 50, 100) -->
        <div v-if="filteredTickets.length > 0" class="table-pagination">
          <div class="pagination-info tabular-nums">
            Menampilkan <strong>{{ pageStart }}</strong> - <strong>{{ pageEnd }}</strong> dari <strong>{{ filteredTickets.length }}</strong> tiket
            <span v-if="filteredTickets.length !== rawTickets.length" style="color:var(--text-muted);font-size:0.75rem;">
              (difilter dari {{ rawTickets.length }} tiket)
            </span>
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
              <button
                class="btn btn-outline btn-xs page-nav-btn"
                :disabled="currentPage === 1"
                @click="currentPage--"
              >
                <ChevronLeft :size="13" :stroke-width="1.75" />
                <span>Sebelumnya</span>
              </button>
              <span class="page-indicator tabular-nums">{{ currentPage }} / {{ totalPages }}</span>
              <button
                class="btn btn-outline btn-xs page-nav-btn"
                :disabled="currentPage === totalPages"
                @click="currentPage++"
              >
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
import {
  ClipboardList, CheckCircle2, Clock, Calendar, Lock, MapPin, Search,
  Printer, FileSpreadsheet, FileText, X, Check, Building2, Scale, School,
  Landmark, Globe, ArrowUp, ArrowDown, ArrowUpDown, ChevronLeft, ChevronRight,
} from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import SearchableSelect from '@/components/SearchableSelect.vue';
import apiClient from '@/services/api';

const perPageSelectOptions = [10, 25, 50, 100].map((v) => ({ value: v, label: String(v) }));
const procedureSelectOptions = [
  { value: '', label: 'Semua Prosedur' },
  { value: 'perbaikan', label: 'Perbaikan' },
  { value: 'pengadaan', label: 'Pengadaan' },
  { value: 'mutasi', label: 'Mutasi' },
  { value: 'pemeliharaan', label: 'Pemeliharaan' },
  { value: 'pemutihan', label: 'Pemutihan' },
];

const monthSelectOptions = computed(() => [
  { value: '', label: 'Semua Bulan (1 Tahun Penuh)', keywords: 'semua tahun' },
  ...monthLabels.map((label, idx) => ({ value: idx + 1, label })),
]);

const yearSelectOptions = computed(() =>
  yearOptions.value.map((y) => ({ value: y, label: String(y) }))
);

const unitSelectOptions = computed(() => [
  {
    value: '',
    label: isAsp.value ? 'Semua Unit Wilayah' : (role.value === 'koordinator_ski' ? 'Semua Unit SKI (12 Sekolah)' : 'Semua Unit YGPKB'),
  },
  ...units.value.map((u) => ({
    value: u.id,
    label: u.name,
    keywords: `${u.unit_code || ''} ${u.name}`,
  })),
]);

const authStore = useAuthStore();
const toast = useToast();

const role = computed(() => authStore.user?.role || '');
const isKepsek = computed(() => role.value === 'kepsek');
const isAsp = computed(() => role.value === 'asp_wilayah');
const isKd = computed(() => role.value === 'kd_sarpras');
const isKoordinator = computed(() => ['koordinator_ski', 'koordinator_utama'].includes(role.value));
const userUnitName = computed(() => authStore.user?.unit?.name || 'Unit Anda');

// Date & Filter states
const now = new Date();
const filterMonth = ref(now.getMonth() + 1);
const filterYear  = ref(now.getFullYear());
const isYearly    = ref(false);
const filterUnit  = ref('');
const filterProcedure = ref('');

// Data states
const isLoading = ref(false);
const isLoadingSummary = ref(false);
const isExporting = ref(false);
const isExportingExcel = ref(false);
const previewData = ref(null);
const units = ref([]);

// Search, Sort & Pagination states
const searchQuery = ref('');
const sortBy = ref('id');
const sortDir = ref('desc');
const currentPage = ref(1);
const perPageOption = ref(25); // Standar default: 25

const monthLabels = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

const yearOptions = computed(() => {
  const yr = now.getFullYear();
  return [yr, yr - 1, yr - 2, yr - 3].filter(y => y >= 2020);
});

// Dynamic Headings based on user role
const reportTitle = computed(() => {
  if (isKepsek.value) return 'Laporan Unit Sekolah';
  if (isAsp.value) return 'Laporan Wilayah ASP';
  if (isKd.value) return 'Laporan Realisasi Sarpras YGPKB';
  if (isKoordinator.value) return 'Laporan Eksekutif Sarpras';
  return 'Laporan Rekapitulasi Sarpras';
});

const reportSubtitle = computed(() => {
  if (isKepsek.value) return `Rekapitulasi sarana & prasarana untuk unit ${userUnitName.value}`;
  if (isAsp.value) return `Rekapitulasi sarana & prasarana wilayah ${territoryLabel.value}`;
  if (isKd.value) return 'Rekapitulasi seluruh realisasi tiket dan penyerapan anggaran Sarpras YGPKB';
  if (role.value === 'koordinator_ski') return 'Ringkasan eksekutif pemeliharaan dan pengadaan sarpras 12 Unit Persekolahan SKI';
  if (isKoordinator.value) return 'Ringkasan eksekutif pemeliharaan dan pengadaan sarpras lintas unit YGPKB';
  return 'Rekapitulasi sarana & prasarana seluruh unit operasional YGPKB';
});

const territoryLabel = computed(() => {
  const t = authStore.user?.asp_territory;
  if (!t) return 'Wilayah ASP';
  const map = {
    kota: 'Wilayah Kota Pontianak',
    kubu_raya: 'Wilayah Kubu Raya',
    pontianak: 'Wilayah Pontianak',
    regu: 'Wilayah Regu',
    ibc: 'Wilayah IBC',
    itbss: 'Wilayah ITBSS',
  };
  return map[t] || `Wilayah ${t.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase())}`;
});

const headerBadge = computed(() => {
  if (isKepsek.value) return { text: userUnitName.value, icon: Building2, class: 'badge-info' };
  if (isAsp.value) return { text: territoryLabel.value, icon: MapPin, class: 'badge-warning' };
  if (isKd.value) return { text: 'Divisi Sarpras', icon: Scale, class: 'badge-primary' };
  if (role.value === 'koordinator_ski') return { text: '12 Unit Persekolahan SKI', icon: School, class: 'badge-purple' };
  if (isKoordinator.value) return { text: 'Eksekutif YGPKB', icon: Landmark, class: 'badge-purple' };
  return { text: 'Rekapitulasi Umum', icon: Globe, class: 'badge-neutral' };
});

const onToggleYearly = () => {
  if (isYearly.value) {
    filterMonth.value = '';
  } else {
    filterMonth.value = now.getMonth() + 1;
  }
};

const periodDisplayLabel = computed(() => {
  if (filterMonth.value && monthLabels[filterMonth.value - 1]) {
    return `${monthLabels[filterMonth.value - 1]} ${filterYear.value}`;
  }
  return `Tahun ${filterYear.value} (1 Tahun Penuh)`;
});

const activeUnitLabel = computed(() => {
  if (isKepsek.value) return userUnitName.value;
  if (!filterUnit.value) return '';
  const u = units.value.find(item => item.id == filterUnit.value);
  return u ? u.name : '';
});

// Load Units based on user's territory/permissions
const loadUnits = async () => {
  if (isKepsek.value) return; // Kepsek strictly locks to own unit
  try {
    const params = { per_page: 100 };
    if (isAsp.value && authStore.user?.asp_territory) {
      params.asp_territory = authStore.user.asp_territory;
    }
    const res = await apiClient.get('/master-data/units', { params });
    units.value = res.data?.data || res.data || [];
  } catch {
    units.value = [];
  }
};

// Raw tickets from API
const rawTickets = computed(() => {
  return previewData.value?.tickets || [];
});

// Helper vendor extraction (prioritaskan data final Berita Acara sebelum PO/Tiket)
const getVendorName = (t) => {
  const activePo = (t.purchaseOrders || t.purchase_orders || []).find(po => po.po_status !== 'rejected');
  return (
    t.bastDocument?.executor_or_vendor_name ||
    t.bast_document?.executor_or_vendor_name ||
    activePo?.vendor_name_snapshot ||
    activePo?.vendor?.name ||
    t.actual_vendor_name ||
    '—'
  );
};

// Helper indikator biaya riil (sinkron dengan PDF backend)
const getCostInfo = (t) => {
  if (t?.cost_meta) return t.cost_meta;
  const amt = t?.actual_cost != null ? Number(t.actual_cost) : null;
  if (amt !== null) {
    if (['mutasi', 'pemutihan'].includes(t.procedure_type) && amt <= 0) {
      return { stage: 'non_cost', label: 'Non-Biaya', amount: 0 };
    }
    return { stage: 'bast_final', label: 'Final BAST', amount: amt };
  }
  return { stage: 'pending', label: 'Belum Ada', amount: null };
};

// Filtered & Sorted Tickets
const filteredTickets = computed(() => {
  let list = [...rawTickets.value];

  // 1. Text Search Filter
  const q = searchQuery.value.trim().toLowerCase();
  if (q) {
    list = list.filter(t => {
      const idMatch = `#${String(t.id).padStart(4, '0')}`.includes(q) || String(t.id).includes(q);
      const titleMatch = (t.title || '').toLowerCase().includes(q);
      const unitMatch = (t.unit?.name || '').toLowerCase().includes(q);
      const procMatch = (t.procedure_type || '').toLowerCase().includes(q);
      const vendorMatch = getVendorName(t).toLowerCase().includes(q);
      const locMatch = `${t.location_name || ''} ${t.specific_location || ''}`.toLowerCase().includes(q);
      const statusMatch = (t.status || '').toLowerCase().includes(q);
      return idMatch || titleMatch || unitMatch || procMatch || vendorMatch || locMatch || statusMatch;
    });
  }

  // 2. Sorting
  const key = sortBy.value;
  const dir = sortDir.value === 'asc' ? 1 : -1;

  list.sort((a, b) => {
    let aVal = a[key];
    let bVal = b[key];

    if (key === 'unit') {
      aVal = a.unit?.name || '';
      bVal = b.unit?.name || '';
    } else if (key === 'vendor') {
      aVal = getVendorName(a);
      bVal = getVendorName(b);
    } else if (key === 'actual_cost') {
      aVal = Number(getCostInfo(a).amount ?? -1);
      bVal = Number(getCostInfo(b).amount ?? -1);
      return (aVal - bVal) * dir;
    } else if (key === 'id') {
      return (Number(a.id) - Number(b.id)) * dir;
    }

    if (typeof aVal === 'string') {
      return aVal.localeCompare(bVal || '') * dir;
    }
    return ((aVal > bVal ? 1 : aVal < bVal ? -1 : 0) * dir);
  });

  return list;
});

// Pagination Calculations
const totalPages = computed(() => {
  return Math.ceil(filteredTickets.value.length / perPageOption.value) || 1;
});

const pageStart = computed(() => {
  if (filteredTickets.value.length === 0) return 0;
  return (currentPage.value - 1) * perPageOption.value + 1;
});

const pageEnd = computed(() => {
  return Math.min(currentPage.value * perPageOption.value, filteredTickets.value.length);
});

const paginatedTickets = computed(() => {
  const start = (currentPage.value - 1) * perPageOption.value;
  return filteredTickets.value.slice(start, start + perPageOption.value);
});

const toggleSort = (col) => {
  if (sortBy.value === col) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = col;
    sortDir.value = 'asc';
  }
};

// API Calls
const loadPreview = async () => {
  isLoading.value = true;
  isLoadingSummary.value = true;
  currentPage.value = 1;

  try {
    const params = {
      period_year: filterYear.value,
    };
    if (filterMonth.value) {
      params.period_month = filterMonth.value;
    }
    if (isKepsek.value) {
      params.unit_id = authStore.user?.unit_id;
    } else if (filterUnit.value) {
      params.unit_id = filterUnit.value;
    }
    if (filterProcedure.value) params.procedure_type = filterProcedure.value;

    const res = await apiClient.get('/reports/asp', { params });
    // apiClient interceptor automatically un緻-unwraps response.data
    previewData.value = res?.summary ? res : (res?.data || res);
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal memuat data laporan.');
  } finally {
    isLoading.value = false;
    isLoadingSummary.value = false;
  }
};

const exportPdf = async () => {
  isExporting.value = true;
  try {
    const params = new URLSearchParams({
      period_year: filterYear.value,
    });
    if (filterMonth.value) {
      params.append('period_month', filterMonth.value);
    }
    if (isKepsek.value) {
      params.append('unit_id', authStore.user?.unit_id || '');
    } else if (filterUnit.value) {
      params.append('unit_id', filterUnit.value);
    }
    if (filterProcedure.value) params.append('procedure_type', filterProcedure.value);

    const baseUrl = import.meta.env.VITE_API_URL?.replace('/api/v1','') || '';
    const token = authStore.token;
    const url = `${baseUrl}/api/v1/reports/asp/export-pdf?${params.toString()}`;

    const response = await fetch(url, { headers: { Authorization: `Bearer ${token}`, Accept: 'application/pdf' } });
    if (!response.ok) throw new Error('Gagal mengunduh PDF');
    const blob = await response.blob();
    const href = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = href;

    const monthSuffix = filterMonth.value && monthLabels[filterMonth.value - 1]
      ? monthLabels[filterMonth.value - 1]
      : 'Tahunan';

    let fileScope = 'YGPKB';
    if (isKepsek.value) {
      fileScope = userUnitName.value.replace(/ /g, '_');
    } else if (isAsp.value) {
      fileScope = territoryLabel.value.replace(/ /g, '_');
    } else if (activeUnitLabel.value) {
      fileScope = activeUnitLabel.value.replace(/ /g, '_');
    }

    a.download = `Laporan_Sarpras_${fileScope}_${monthSuffix}_${filterYear.value}.pdf`;

    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(href);
    toast.success('PDF laporan berhasil diunduh!');
  } catch {
    toast.error('Gagal mengunduh PDF laporan.');
  } finally {
    isExporting.value = false;
  }
};

const exportExcel = async () => {
  isExportingExcel.value = true;
  try {
    const params = new URLSearchParams({
      period_year: filterYear.value,
    });
    if (filterMonth.value) {
      params.append('period_month', filterMonth.value);
    }
    if (isKepsek.value) {
      params.append('unit_id', authStore.user?.unit_id || '');
    } else if (filterUnit.value) {
      params.append('unit_id', filterUnit.value);
    }
    if (filterProcedure.value) params.append('procedure_type', filterProcedure.value);

    const baseUrl = import.meta.env.VITE_API_URL?.replace('/api/v1','') || '';
    const token = authStore.token;
    const url = `${baseUrl}/api/v1/reports/asp/export-excel?${params.toString()}`;

    const response = await fetch(url, { headers: { Authorization: `Bearer ${token}` } });
    if (!response.ok) throw new Error('Gagal mengunduh Excel');
    const blob = await response.blob();
    const href = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = href;

    const monthSuffix = filterMonth.value && monthLabels[filterMonth.value - 1]
      ? monthLabels[filterMonth.value - 1]
      : 'Tahunan';

    let fileScope = 'YGPKB';
    if (isKepsek.value) {
      fileScope = userUnitName.value.replace(/ /g, '_');
    } else if (isAsp.value) {
      fileScope = territoryLabel.value.replace(/ /g, '_');
    } else if (activeUnitLabel.value) {
      fileScope = activeUnitLabel.value.replace(/ /g, '_');
    }

    a.download = `Laporan_Sarpras_${fileScope}_${monthSuffix}_${filterYear.value}.xlsx`;

    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(href);
    toast.success('Excel laporan berhasil diunduh!');
  } catch {
    toast.error('Gagal mengunduh Excel laporan.');
  } finally {
    isExportingExcel.value = false;
  }
};

onMounted(async () => {
  await loadUnits();
  // Auto-load preview on initial mount so user immediately sees live data
  await loadPreview();
});

// Formatters
const formatRupiah = (val) => {
  if (!val && val !== 0) return '—';
  return new Intl.NumberFormat('id-ID', { style:'currency', currency:'IDR', minimumFractionDigits:0 }).format(val);
};

const formatDate = (isoStr) => {
  if (!isoStr) return '—';
  const d = new Date(isoStr);
  return d.toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' });
};

const formatType = (t) => ({
  perbaikan: 'Perbaikan',
  pengadaan: 'Pengadaan',
  mutasi: 'Mutasi',
  pemutihan: 'Pemutihan',
  pemeliharaan: 'Pemeliharaan'
}[t] || t);

const procedureBadge = (t) => ({
  perbaikan: 'badge-neutral',
  pengadaan: 'badge-info',
  mutasi: 'badge-warning',
  pemutihan: 'badge-neutral',
  pemeliharaan: 'badge-success'
}[t] || 'badge-neutral');

const formatStatus = (s) => ({
  submitted_to_asp: 'Menunggu ASP',
  submitted_to_kd: 'Menunggu KD',
  revision_required: 'Perlu Revisi',
  approved: 'Disetujui',
  in_progress: 'Diproses',
  signed_archived: 'Selesai (BAST)',
  completed: 'Selesai',
  rejected: 'Ditolak'
}[s] || s);

const statusBadge = (s) => ({
  approved: 'badge-success',
  completed: 'badge-success',
  signed_archived: 'badge-success',
  rejected: 'badge-error',
  revision_required: 'badge-warning',
  submitted_to_asp: 'badge-info',
  submitted_to_kd: 'badge-info',
  in_progress: 'badge-info'
}[s] || 'badge-neutral');
</script>

<style scoped>
.report-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  width: 100%;
}

/* ── 2. Top Summary Cards ── */
.summary-strip {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
  width: 100%;
}

.summary-cell {
  --sum-accent: var(--color-info);
  --sum-ring: rgba(37, 99, 235, 0.14);
  padding: 0.85rem 1.05rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px);
  box-shadow: var(--shadow-sm);
  transition: border-color 0.14s ease, box-shadow 0.14s ease;
}
.summary-cell--green { --sum-accent: var(--color-success); --sum-ring: rgba(21, 128, 61, 0.14); }
.summary-cell--amber { --sum-accent: var(--color-warning); --sum-ring: rgba(217, 119, 6, 0.14); }
.summary-cell:hover {
  border-color: var(--sum-accent);
  box-shadow: 0 0 0 2px var(--sum-ring), var(--shadow-sm);
}

.summary-cell-top {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.summary-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  flex-shrink: 0;
}
.dot-blue  { background: #2563eb; }
.dot-green { background: #16a34a; }
.dot-amber { background: #d97706; }

.summary-label {
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  flex: 1;
}

.summary-icon-box {
  width: 26px;
  height: 26px;
}

.summary-value {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--text-primary);
  line-height: 1.2;
}

/* ── 3. Filter Card (Full Width Horizontal) ── */
.filter-card {
  padding: 1rem 1.25rem;
  width: 100%;
}

.card-header-clean {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 0.9rem;
  padding-bottom: 0.65rem;
  border-bottom: 1px solid var(--border-color);
}
.card-header-title {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  color: var(--text-primary);
}
.card-header-title h2 {
  font-size: 0.92rem;
  font-weight: 700;
  margin: 0;
}

.filter-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 1rem;
  align-items: start;
}

.form-group {
  margin: 0;
}

.form-label {
  display: block;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-secondary);
  margin-bottom: 0.375rem;
}

.filter-hint {
  font-size: 0.72rem;
  color: var(--text-muted);
  margin-top: 4px;
  line-height: 1.3;
}
.filter-hint-inline {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
}

.locked-unit-field {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  height: 36px;
  padding: 0 0.7rem;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md, 5px);
  background: var(--bg-surface-subtle, rgba(0, 0, 0, 0.03));
  color: var(--text-primary);
  font-size: 0.84rem;
  font-weight: 600;
  cursor: not-allowed;
}
.locked-unit-name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.locked-unit-icon {
  color: var(--text-muted);
  flex-shrink: 0;
}

.yearly-toggle {
  font-size: 0.75rem;
  color: var(--color-primary);
  font-weight: 600;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  user-select: none;
}

.filter-action-bar {
  margin-top: 1rem;
  padding-top: 0.85rem;
  border-top: 1px solid var(--border-subtle, var(--border-color));
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem;
}

/* ── 4. Table Card (Full Width) ── */
.data-card {
  padding: 0;
  overflow: hidden;
  width: 100%;
}

.table-card-header {
  padding: 0.9rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.85rem;
}

.header-info {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.table-card-title {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.95rem;
  font-weight: 700;
  margin: 0;
  color: var(--text-primary);
}

.table-card-meta {
  font-size: 0.8rem;
  color: var(--text-muted);
  margin: 0;
}

.header-tools {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

/* Search Box */
.search-box {
  position: relative;
  display: flex;
  align-items: center;
}

.search-icon {
  position: absolute;
  left: 0.65rem;
  color: var(--text-muted);
  pointer-events: none;
}

.search-input {
  height: 34px;
  font-size: 0.82rem;
  padding-left: 2rem;
  padding-right: 1.8rem;
  min-width: 240px;
  border-radius: var(--radius-md);
}

.search-clear-btn {
  position: absolute;
  right: 0.45rem;
  background: none;
  border: none;
  color: var(--text-muted);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 2px;
}
.search-clear-btn:hover { color: var(--text-primary); }

/* Table */
.table-wrapper {
  overflow-x: auto;
  width: 100%;
  border: none;
  border-radius: 0;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}
.table-wrapper .data-table thead th {
  padding: 0.58rem 0.5rem;
  font-size: 0.7rem;
}
.table-wrapper .data-table td {
  padding: 0.55rem 0.5rem;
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

.data-table th.sortable {
  cursor: pointer;
  user-select: none;
  transition: background 0.15s;
}
.data-table th.sortable:hover {
  background: var(--bg-hover, rgba(0,0,0,0.04));
}

.sort-icon {
  display: inline-flex;
  align-items: center;
  vertical-align: middle;
  margin-left: 0.25rem;
  color: var(--text-muted);
}
.sort-icon.active {
  color: var(--color-primary);
}

.report-row {
  cursor: pointer;
  transition: background-color 0.15s;
}
.report-row:hover {
  background-color: var(--bg-hover, rgba(26,58,107,0.03));
}

.ticket-id-badge {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--color-primary);
  background: rgba(26,58,107,0.07);
  padding: 0.14rem 0.38rem;
  border-radius: 4px;
  white-space: nowrap;
}
:global(.dark) .ticket-id-badge {
  color: #93c5fd;
  background: rgba(59, 130, 246, 0.14);
}

.ticket-title-text {
  max-width: clamp(140px, 19vw, 240px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-weight: 600;
  font-size: 0.82rem;
  color: var(--text-primary);
}

.ticket-location-sub {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.72rem;
  color: var(--text-muted);
  margin-top: 2px;
  max-width: clamp(140px, 19vw, 240px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.cost-val { font-weight: 700; }
.cost-val--final { color: #0f766e; }
.cost-val--draft { color: #b45309; }
.cost-val--po    { color: #1d4ed8; }
:global(.dark) .cost-val--final { color: #5eead4; }
:global(.dark) .cost-val--draft { color: #fcd34d; }
:global(.dark) .cost-val--po    { color: #93c5fd; }

.cost-ind {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  margin-top: 2px;
  padding: 1px 6px;
  border-radius: 4px;
  font-size: 0.65rem;
  font-weight: 700;
  white-space: nowrap;
}
.cost-ind--final { background: #dcfce7; color: #15803d; }
.cost-ind--draft { background: #fef3c7; color: #92400e; }
.cost-ind--po    { background: #dbeafe; color: #1e40af; }
.cost-ind--non   { background: #f1f5f9; color: #64748b; }
:global(.dark) .cost-ind--final { background: rgba(22, 163, 74, 0.16); color: #86efac; }
:global(.dark) .cost-ind--draft { background: rgba(217, 119, 6, 0.16); color: #fcd34d; }
:global(.dark) .cost-ind--po    { background: rgba(37, 99, 235, 0.16); color: #93c5fd; }
:global(.dark) .cost-ind--non   { background: rgba(148, 163, 184, 0.14); color: #94a3b8; }

.empty-icon-wrap {
  color: var(--text-muted);
  margin-bottom: 0.5rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.table-loading {
  padding: 3.5rem;
  text-align: center;
  color: var(--text-muted);
}
.table-empty {
  padding: 4rem 2rem;
  text-align: center;
  color: var(--text-muted);
}
.table-empty h3 {
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--text-secondary);
  margin-bottom: 0.4rem;
}

.empty-table-row {
  text-align: center;
  padding: 3rem 1rem !important;
  color: var(--text-muted);
}

/* ── 5. Standard Pagination Footer ── */
.table-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.875rem 1.25rem;
  border-top: 1px solid var(--border-color);
  background: var(--bg-card);
  flex-wrap: wrap;
  gap: 0.75rem;
}

.pagination-info {
  font-size: 0.8rem;
  color: var(--text-secondary);
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}

.per-page-wrap {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.per-page-label {
  font-size: 0.78rem;
  color: var(--text-muted);
}

.per-page-select {
  height: 30px;
  font-size: 0.78rem;
  padding: 0 1.5rem 0 0.5rem;
  width: auto;
  border-radius: var(--radius-sm);
}

.page-nav {
  display: flex;
  align-items: center;
  gap: 0.375rem;
}

.page-nav-btn {
  height: 30px;
  padding: 0 0.625rem;
  font-size: 0.78rem;
}

.page-indicator {
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--text-primary);
  padding: 0 0.375rem;
}

/* ── Utilities ── */
.spinner-sm {
  width: 14px;
  height: 14px;
  border: 2px solid currentColor;
  border-top-color: transparent;
  border-radius: 50%;
  display: inline-block;
  animation: spin 0.7s linear infinite;
  vertical-align: middle;
}

.spinner-lg {
  width: 38px;
  height: 38px;
  border: 3px solid var(--border-color);
  border-top-color: var(--color-primary);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  margin: 0 auto 1rem;
}

@keyframes spin { to { transform: rotate(360deg); } }

@media (max-width: 768px) {
  .summary-strip {
    grid-template-columns: 1fr;
  }
  .search-input { min-width: 100%; }
  .search-box { width: 100%; }
  .table-card-header { flex-direction: column; align-items: flex-start; padding: 0.85rem 1rem; }
  .header-tools { width: 100%; justify-content: space-between; }
  .table-pagination { flex-direction: column; align-items: flex-start; padding: 0.75rem 1rem; }
}
</style>
