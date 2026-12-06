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
          {{ headerBadge.text }}
        </span>
      </div>
    </div>

    <!-- 2. Top Summary Cards (3 Cards Rekapitulasi) -->
    <div class="summary-grid">
      <div class="summary-card summary-card--blue">
        <span class="summary-icon">📋</span>
        <div class="summary-content">
          <p class="summary-label">Total Tiket</p>
          <p class="summary-value">
            <span v-if="isLoadingSummary" class="spinner-sm"></span>
            <span v-else>{{ previewData?.summary?.total ?? 0 }}</span>
          </p>
        </div>
      </div>
      <div class="summary-card summary-card--green">
        <span class="summary-icon">✅</span>
        <div class="summary-content">
          <p class="summary-label">Selesai / BAST</p>
          <p class="summary-value">
            <span v-if="isLoadingSummary" class="spinner-sm"></span>
            <span v-else>{{ previewData?.summary?.selesai ?? 0 }}</span>
          </p>
        </div>
      </div>
      <div class="summary-card summary-card--yellow">
        <span class="summary-icon">⏳</span>
        <div class="summary-content">
          <p class="summary-label">Masih Berjalan</p>
          <p class="summary-value">
            <span v-if="isLoadingSummary" class="spinner-sm"></span>
            <span v-else>{{ previewData?.summary?.aktif ?? 0 }}</span>
          </p>
        </div>
      </div>
    </div>

    <!-- 3. Parameter Laporan Card (Full Width Filter Panel) -->
    <div class="card filter-card">
      <div class="card-header-clean">
        <div style="display:flex;align-items:center;gap:0.5rem;">
          <span style="font-size:1.15rem;">📋</span>
          <h2 style="font-size:0.95rem;font-weight:700;margin:0;">Parameter &amp; Filter Laporan</h2>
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
          <p v-if="isYearly" class="filter-hint">
            📅 Menampilkan rekapitulasi 1 tahun penuh (Januari – Desember {{ filterYear }}).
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
            <input
              type="text"
              class="form-input"
              :value="userUnitName"
              disabled
              style="background:var(--bg-hover, rgba(0,0,0,0.03));cursor:not-allowed;font-weight:600;"
            />
            <p class="filter-hint">🔒 Terkunci khusus untuk unit Anda</p>
          </template>
          <template v-else>
            <SearchableSelect
              v-model="filterUnit"
              :options="unitSelectOptions"
              empty-reset-value=""
              placeholder="Ketik atau pilih unit..."
              no-data-text="Unit sekolah tidak ditemukan"
            />
            <p v-if="isAsp" class="filter-hint">📍 Terbatas pada unit di {{ territoryLabel }}</p>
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
        <div style="display:flex;gap:0.625rem;flex-wrap:wrap;align-items:center;">
          <button class="btn btn-primary" @click="loadPreview" :disabled="isLoading">
            <span v-if="isLoading" class="spinner-sm"></span>
            <span v-else>🔍</span>
            Lihat Pratinjau
          </button>
          <button
            class="btn btn-outline"
            @click="exportPdf"
            :disabled="isExporting || !previewData"
            title="Cetak laporan resmi sebagai PDF A4 Landscape bertanda tangan"
          >
            <span v-if="isExporting" class="spinner-sm"></span>
            <span v-else>🖨</span>
            Cetak PDF
          </button>
          <button
            class="btn btn-outline"
            @click="exportExcel"
            :disabled="isExportingExcel || !previewData"
            title="Unduh rekapitulasi data sebagai spreadsheet Excel (.xlsx)"
          >
            <span v-if="isExportingExcel" class="spinner-sm"></span>
            <span v-else>📊</span>
            Unduh Excel
          </button>
        </div>
        <div v-if="previewData" style="font-size:0.78rem;color:var(--text-muted);">
          Status Data: <strong>Aktif ({{ rawTickets.length }} tiket)</strong>
        </div>
      </div>
    </div>

    <!-- 4. Data Table Card (Full Width) -->
    <div class="card data-card">
      <!-- Toolbar: Title & Search -->
      <div class="table-card-header">
        <div class="header-info">
          <h2 class="table-card-title">📄 Rincian Tiket</h2>
          <p class="table-card-meta">
            Menampilkan <strong>{{ filteredTickets.length }}</strong> dari total {{ rawTickets.length }} tiket —
            Periode: <strong>{{ periodDisplayLabel }}</strong>
            <span v-if="activeUnitLabel"> (Unit: <strong>{{ activeUnitLabel }}</strong>)</span>
          </p>
        </div>

        <div class="header-tools">
          <!-- Search Box -->
          <div class="search-box">
            <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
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
            >✕</button>
          </div>

          <!-- Shortcut Export -->
          <div style="display:flex;gap:0.375rem;">
            <button
              class="btn btn-outline btn-xs"
              @click="exportPdf"
              :disabled="isExporting || !previewData"
              title="Cetak PDF"
            >
              🖨 PDF
            </button>
            <button
              class="btn btn-outline btn-xs"
              @click="exportExcel"
              :disabled="isExportingExcel || !previewData"
              title="Unduh Excel"
            >
              📊 Excel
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
        <div style="font-size:2.5rem;margin-bottom:0.75rem;">📋</div>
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
                    {{ sortBy === 'id' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                  </span>
                </th>
                <th class="sortable" @click="toggleSort('unit')" title="Urutkan Unit">
                  Unit Kerja
                  <span class="sort-icon" :class="{ active: sortBy === 'unit' }">
                    {{ sortBy === 'unit' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                  </span>
                </th>
                <th class="sortable" @click="toggleSort('procedure_type')" title="Urutkan Prosedur">
                  Prosedur
                  <span class="sort-icon" :class="{ active: sortBy === 'procedure_type' }">
                    {{ sortBy === 'procedure_type' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                  </span>
                </th>
                <th class="sortable" @click="toggleSort('title')" title="Urutkan Judul">
                  Judul / Pekerjaan
                  <span class="sort-icon" :class="{ active: sortBy === 'title' }">
                    {{ sortBy === 'title' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                  </span>
                </th>
                <th class="sortable" style="text-align:right;" @click="toggleSort('actual_cost')" title="Urutkan Biaya Riil">
                  Biaya Riil &amp; Indikator
                  <span class="sort-icon" :class="{ active: sortBy === 'actual_cost' }">
                    {{ sortBy === 'actual_cost' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                  </span>
                </th>
                <th class="sortable" style="text-align:center;" @click="toggleSort('status')" title="Urutkan Status">
                  Status
                  <span class="sort-icon" :class="{ active: sortBy === 'status' }">
                    {{ sortBy === 'status' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
                  </span>
                </th>
                <th class="sortable" style="text-align:center;width:105px;" @click="toggleSort('created_at')" title="Urutkan Tanggal">
                  Tgl Dibuat
                  <span class="sort-icon" :class="{ active: sortBy === 'created_at' }">
                    {{ sortBy === 'created_at' ? (sortDir === 'asc' ? '▲' : '▼') : '⇅' }}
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
                <td style="color:var(--text-muted);font-size:0.78rem;text-align:center;">
                  {{ (currentPage - 1) * perPageOption + idx + 1 }}
                </td>
                <td>
                  <code class="ticket-id-badge">#{{ String(t.id).padStart(4, '0') }}</code>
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
                    📍 {{ t.location_name || t.specific_location }}
                  </div>
                </td>
                <td style="text-align:right;font-size:0.82rem;white-space:nowrap;">
                  <template v-if="getCostInfo(t).stage === 'bast_final'">
                    <div style="font-weight:700;color:#0f766e;">{{ formatRupiah(getCostInfo(t).amount) }}</div>
                    <span class="cost-ind cost-ind--final">✓ {{ getCostInfo(t).label }}</span>
                  </template>
                  <template v-else-if="getCostInfo(t).stage === 'bast_draft'">
                    <div style="font-weight:700;color:#b45309;">{{ formatRupiah(getCostInfo(t).amount) }}</div>
                    <span class="cost-ind cost-ind--draft">{{ getCostInfo(t).label }}</span>
                  </template>
                  <template v-else-if="getCostInfo(t).stage === 'po_commit'">
                    <div style="font-weight:700;color:#1d4ed8;">{{ formatRupiah(getCostInfo(t).amount) }}</div>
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
                <td style="text-align:center;color:var(--text-muted);font-size:0.78rem;white-space:nowrap;">
                  {{ formatDate(t.created_at) }}
                </td>
              </tr>
              <tr v-if="paginatedTickets.length === 0">
                <td colspan="8" class="empty-table-row">
                  <div style="font-size:1.8rem;margin-bottom:0.5rem;">🔍</div>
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
          <div class="pagination-info">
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
                ‹ Sebelumnya
              </button>
              <span class="page-indicator">{{ currentPage }} / {{ totalPages }}</span>
              <button
                class="btn btn-outline btn-xs page-nav-btn"
                :disabled="currentPage === totalPages"
                @click="currentPage++"
              >
                Berikutnya ›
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
  if (isKepsek.value) return { text: `🏢 ${userUnitName.value}`, class: 'badge-info' };
  if (isAsp.value) return { text: `📍 ${territoryLabel.value}`, class: 'badge-warning' };
  if (isKd.value) return { text: '⚖️ Divisi Sarpras', class: 'badge-primary' };
  if (role.value === 'koordinator_ski') return { text: '🏫 12 Unit Persekolahan SKI', class: 'badge-purple' };
  if (isKoordinator.value) return { text: '🏛️ Eksekutif YGPKB', class: 'badge-purple' };
  return { text: '🌐 Rekapitulasi Umum', class: 'badge-neutral' };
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
  gap: 1.25rem;
  width: 100%;
}

/* ── 2. Top Summary Cards (Full Width Grid) ── */
.summary-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 1rem;
  width: 100%;
}

.summary-card {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  padding: 1.125rem 1.25rem;
  display: flex;
  align-items: center;
  gap: 1rem;
  box-shadow: var(--shadow-sm);
  transition: transform 0.2s, box-shadow 0.2s;
}

.summary-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.summary-card--blue   { border-top: 4px solid #3b82f6; }
.summary-card--green  { border-top: 4px solid #22c55e; }
.summary-card--yellow { border-top: 4px solid #f59e0b; }

.summary-icon {
  font-size: 2rem;
  line-height: 1;
  flex-shrink: 0;
}

.summary-content {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.summary-label {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin: 0;
}

.summary-value {
  font-size: 1.6rem;
  font-weight: 800;
  color: var(--text-primary);
  line-height: 1.2;
  margin: 0.2rem 0 0;
}

/* ── 3. Filter Card (Full Width Horizontal) ── */
.filter-card {
  padding: 1.25rem 1.5rem;
  width: 100%;
}

.card-header-clean {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 1.125rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid var(--border-color);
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
  margin-top: 1.25rem;
  padding-top: 1rem;
  border-top: 1px dashed var(--border-color);
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1rem;
}

/* ── 4. Table Card (Full Width) ── */
.data-card {
  padding: 0;
  overflow: hidden;
  width: 100%;
}

.table-card-header {
  padding: 1.125rem 1.5rem;
  border-bottom: 1px solid var(--border-color);
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1rem;
}

.header-info {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.table-card-title {
  font-size: 1rem;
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
  width: 15px;
  height: 15px;
  color: var(--text-muted);
  pointer-events: none;
}

.search-input {
  height: 34px;
  font-size: 0.82rem;
  padding-left: 2rem;
  padding-right: 1.8rem;
  min-width: 250px;
  border-radius: var(--radius-md);
}

.search-clear-btn {
  position: absolute;
  right: 0.5rem;
  background: none;
  border: none;
  color: var(--text-muted);
  cursor: pointer;
  font-size: 0.8rem;
  padding: 2px 4px;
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
  padding: 0.68rem 0.5rem;
  font-size: 0.7rem;
}
.table-wrapper .data-table td {
  padding: 0.65rem 0.5rem;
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
  display: inline-block;
  font-size: 0.7rem;
  margin-left: 0.3rem;
  color: var(--text-muted);
}
.sort-icon.active {
  color: var(--color-primary);
  font-weight: bold;
}

.report-row {
  cursor: pointer;
  transition: background-color 0.15s;
}
.report-row:hover {
  background-color: var(--bg-hover, rgba(26,58,107,0.03));
}

.ticket-id-badge {
  font-family: monospace;
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--color-primary);
  background: rgba(26,58,107,0.07);
  padding: 0.15rem 0.4rem;
  border-radius: 5px;
  white-space: nowrap;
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
  font-size: 0.72rem;
  color: var(--text-muted);
  margin-top: 2px;
  max-width: clamp(140px, 19vw, 240px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.cost-ind {
  display: inline-block;
  margin-top: 2px;
  padding: 1px 6px;
  border-radius: 999px;
  font-size: 0.65rem;
  font-weight: 700;
  white-space: nowrap;
}
.cost-ind--final { background: #dcfce7; color: #15803d; }
.cost-ind--draft { background: #fef3c7; color: #92400e; }
.cost-ind--po    { background: #dbeafe; color: #1e40af; }
.cost-ind--non   { background: #f1f5f9; color: #64748b; }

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
  .search-input { min-width: 100%; }
  .table-card-header { flex-direction: column; align-items: flex-start; }
  .header-tools { width: 100%; justify-content: space-between; }
  .table-pagination { flex-direction: column; align-items: flex-start; }
}
</style>
