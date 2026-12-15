<template>
  <div>
    <!-- Page Header (Standar Global style.css) -->
    <div class="page-header">
      <div>
        <h1 class="page-title">Jadwal Pemeliharaan Preventif</h1>
        <p class="page-subtitle">
          Monitoring siklus servis berkala fasilitas &amp; mesin di unit operasional YGPKB (Total: <strong>{{ summary.total || 0 }}</strong> jadwal)
        </p>
      </div>
      <button
        v-if="canAddSchedule"
        type="button"
        class="btn btn-primary btn-sm btn-prev-create"
        @click="openModalCreate"
      >
        <Plus :size="15" :stroke-width="1.75" />
        <span>Daftarkan Fasilitas Servis</span>
      </button>
    </div>

    <!-- Quick Status Chips (Seragam dengan Daftar Tiket) -->
    <div class="status-chips-wrap">
      <div class="status-chips">
        <button
          type="button"
          class="status-chip"
          :class="{ 'status-chip--active': !statusFilter }"
          @click="setStatusFilter('')"
        >
          <span class="status-chip-dot dot-all"></span>
          <span>Semua</span>
          <span class="status-chip-badge tabular-nums">{{ summary.total || 0 }}</span>
        </button>
        <button
          type="button"
          class="status-chip"
          :class="{ 'status-chip--active chip-safe': statusFilter === 'safe' }"
          @click="setStatusFilter('safe')"
        >
          <span class="status-chip-dot dot-safe"></span>
          <span>Aman</span>
          <span class="status-chip-badge badge-safe tabular-nums">{{ summary.safe || 0 }}</span>
        </button>
        <button
          type="button"
          class="status-chip"
          :class="{ 'status-chip--active chip-due': statusFilter === 'due' }"
          @click="setStatusFilter('due')"
        >
          <span class="status-chip-dot dot-due"></span>
          <span>Jatuh Tempo</span>
          <span class="status-chip-badge badge-due tabular-nums">{{ summary.due || 0 }}</span>
        </button>
        <button
          type="button"
          class="status-chip"
          :class="{ 'status-chip--active chip-overdue': statusFilter === 'overdue' }"
          @click="setStatusFilter('overdue')"
        >
          <span class="status-chip-dot dot-overdue"></span>
          <span>Terlambat</span>
          <span class="status-chip-badge badge-overdue tabular-nums">{{ summary.overdue || 0 }}</span>
        </button>
      </div>
    </div>

    <!-- Main Card (Toolbar + Data Table Baku) -->
    <div class="card" style="padding: 0; overflow: hidden;">
      <!-- Toolbar Pencarian & Filter Unit (Seragam AllTicketsView / PoListView) -->
      <div class="table-toolbar">
        <div class="toolbar-search">
          <Search :size="15" :stroke-width="1.75" class="toolbar-search-icon" aria-hidden="true" />
          <input
            v-model="searchQuery"
            type="text"
            class="form-input toolbar-input"
            placeholder="Cari fasilitas, mesin, atau ruangan..."
            @input="debounceSearch"
          />
          <button v-if="searchQuery" type="button" class="clear-search-btn" @click="clearSearch" title="Hapus pencarian">
            <X :size="14" :stroke-width="1.75" />
          </button>
        </div>

        <div class="toolbar-filter-item">
          <SearchableSelect
            v-model="selectedUnitId"
            :options="filterUnitOptions"
            size="sm"
            empty-reset-value="semua"
            :disabled="isUnitLocked"
            :show-error-message="false"
            menu-min-width="200px"
            placeholder="Ketik atau pilih unit..."
            no-data-text="Unit kerja tidak ditemukan"
            @change="onUnitFilterChange"
          />
        </div>
      </div>

      <div v-if="isLoading" class="loading-state">
        <div class="spinner"></div>
        <p>Memuat jadwal pemeliharaan preventif...</p>
      </div>

      <div v-else-if="schedules.length === 0" class="empty-state">
        <div class="empty-icon"><Wrench :size="30" :stroke-width="1.5" /></div>
        <h3>Tidak Ada Jadwal Servis</h3>
        <p>Belum ada fasilitas preventif yang sesuai dengan kriteria filter saat ini.</p>
        <button v-if="canAddSchedule" type="button" class="btn btn-outline btn-sm" style="margin-top:0.75rem;" @click="openModalCreate">
          <Plus :size="14" :stroke-width="1.75" />
          <span>Daftarkan Fasilitas Pertama</span>
        </button>
      </div>

      <template v-else>
        <div class="table-wrapper" style="border: none; border-radius: 0;">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:48px;" class="text-center">#</th>
                <th class="sortable" style="min-width:175px;" @click="toggleSort('unit')" title="Urutkan Unit & Lokasi">
                  Unit &amp; Lokasi
                  <span class="sort-icon" :class="{ active: sortBy === 'unit' }">
                    <ArrowUp v-if="sortBy === 'unit' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'unit' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="min-width:250px;" @click="toggleSort('facility_name')" title="Urutkan Nama Fasilitas / Mesin">
                  Fasilitas / Mesin
                  <span class="sort-icon" :class="{ active: sortBy === 'facility_name' }">
                    <ArrowUp v-if="sortBy === 'facility_name' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'facility_name' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable text-center" style="min-width:105px;" @click="toggleSort('frequency_months')" title="Urutkan Siklus Interval">
                  Siklus
                  <span class="sort-icon" :class="{ active: sortBy === 'frequency_months' }">
                    <ArrowUp v-if="sortBy === 'frequency_months' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'frequency_months' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="min-width:115px;" @click="toggleSort('last_service_date')" title="Urutkan Tanggal Servis Terakhir">
                  Terakhir
                  <span class="sort-icon" :class="{ active: sortBy === 'last_service_date' }">
                    <ArrowUp v-if="sortBy === 'last_service_date' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'last_service_date' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="min-width:155px;" @click="toggleSort('next_due_date')" title="Urutkan Jatuh Tempo & Status">
                  Jatuh Tempo
                  <span class="sort-icon" :class="{ active: sortBy === 'next_due_date' }">
                    <ArrowUp v-if="sortBy === 'next_due_date' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'next_due_date' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th style="width:1%;white-space:nowrap;" class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, idx) in paginatedSchedules" :key="item.id" :class="`row--${item.status_indicator}`">
                <td class="text-center row-num tabular-nums">{{ pageStart + idx }}</td>
                <td>
                  <div class="unit-name-val">{{ item.unit?.name || '—' }}</div>
                  <div class="location-text">
                    <span class="loc-inline">
                      <Trees v-if="item.room?.area_category === 'area_luar'" :size="12" :stroke-width="1.75" />
                      <MapPin v-else :size="12" :stroke-width="1.75" />
                      <span>{{ item.location_name }}</span>
                    </span>
                    <span v-if="item.room?.floor_level" class="location-meta">({{ item.room.floor_level }})</span>
                    <span v-else-if="item.is_custom_location" class="location-custom-tag">[Lain-lain]</span>
                  </div>
                </td>
                <td>
                  <div class="facility-title-row">
                    <span class="facility-name">{{ item.facility_name }}</span>
                    <span class="qty-pill tabular-nums">{{ item.quantity || 1 }} {{ item.unit_metric || 'Unit' }}</span>
                  </div>
                  <div v-if="item.service_scope" class="scope-text" :title="item.service_scope">
                    {{ item.service_scope }}
                  </div>
                </td>
                <td class="text-center">
                  <span class="freq-pill tabular-nums">Tiap {{ item.frequency_months }} Bln</span>
                </td>
                <td>
                  <span class="date-text tabular-nums">{{ formatDate(item.last_service_date) }}</span>
                </td>
                <td>
                  <div class="due-date-row">
                    <span class="due-date tabular-nums">{{ formatDate(item.next_due_date) }}</span>
                    <span class="status-indicator-badge tabular-nums" :class="`badge--${item.status_indicator}`">
                      <span class="indicator-dot" :class="`dot-${item.status_indicator}`"></span>
                      <template v-if="item.status_indicator === 'overdue'">
                        Terlambat {{ Math.abs(item.days_remaining) }} Hari
                      </template>
                      <template v-else-if="item.status_indicator === 'due'">
                        Sisa {{ item.days_remaining }} Hari
                      </template>
                      <template v-else>
                        Aman ({{ item.days_remaining }} Hari)
                      </template>
                    </span>
                  </div>
                </td>
              <td class="text-center action-col-cell">
                <div class="action-buttons">
                  <!-- Tombol Proses Servis / Buka Tiket (30px, 1 baris rapi) -->
                  <button
                    v-if="!item.active_ticket"
                    type="button"
                    class="btn-prev-trigger"
                    :disabled="triggeringId === item.id"
                    @click="handleTriggerService(item)"
                    title="Terbitkan tiket servis pemeliharaan otomatis"
                  >
                    <span v-if="triggeringId === item.id" class="spinner-sm"></span>
                    <template v-else>
                      <Zap :size="13" :stroke-width="2" />
                      <span>Proses</span>
                    </template>
                  </button>

                  <router-link
                    v-else
                    :to="`/tickets/${item.active_ticket.id}`"
                    class="btn-prev-ticket"
                    :title="`Buka Tiket #${item.active_ticket.id}`"
                  >
                    <ExternalLink :size="13" :stroke-width="1.75" />
                    <span>Buka</span>
                  </router-link>

                  <!-- Tombol Edit & Hapus (30x30 seragam dengan tabel Master Data) -->
                  <button
                    v-if="canManageSchedule"
                    type="button"
                    class="action-btn action-btn-edit"
                    title="Ubah rincian jadwal"
                    @click="openModalEdit(item)"
                  >
                    <Pencil :size="14" :stroke-width="1.75" />
                  </button>
                  <button
                    v-if="canManageSchedule"
                    type="button"
                    class="action-btn action-btn-danger"
                    title="Hapus jadwal"
                    @click="handleDelete(item)"
                  >
                    <Trash2 :size="14" :stroke-width="1.75" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
          </table>
        </div>

        <TablePagination
          v-model:current-page="currentPage"
          v-model:per-page="perPage"
          :total-items="totalItems"
          :page-start="pageStart"
          :page-end="pageEnd"
          :total-pages="totalPages"
          item-label="jadwal"
        />
      </template>
    </div>

    <!-- ═══════════════════════════════════════════════
         MODAL DAFTARKAN / EDIT FASILITAS PREVENTIF
    ════════════════════════════════════════════════ -->
    <div v-if="showModal" class="modal-overlay">
      <div class="modal-card">
        <div class="modal-header">
          <div class="modal-header-info">
            <h3 class="modal-title">
              <Pencil v-if="isEditMode" :size="15" :stroke-width="1.75" />
              <Plus v-else :size="15" :stroke-width="1.75" />
              <span>{{ isEditMode ? 'Edit Fasilitas Servis' : 'Daftarkan Fasilitas Servis Rutin' }}</span>
            </h3>
            <p class="modal-subtitle">Jadwalkan pemeliharaan berkala sarpras &amp; mesin untuk perawatan preventif.</p>
          </div>
          <button type="button" class="modal-close-btn" @click="showModal = false" aria-label="Tutup">
            <X :size="15" :stroke-width="1.75" />
          </button>
        </div>

        <form @submit.prevent="submitFormSchedule" class="modal-form">
          <div class="modal-body-scroll">
            <!-- Seksi 1: Unit Kerja & Lokasi -->
            <div class="prev-modal-section">
              <div class="prev-section-title">1. Unit Operasional &amp; Lokasi</div>
              <div class="prev-section-grid">
                <div>
                  <label class="form-label">Unit Kerja <span class="req">*</span></label>
                  <SearchableSelect
                    v-model="formSchedule.unit_id"
                    :options="scheduleUnitOptions"
                    :disabled="isEditMode || isUnitLocked"
                    placeholder="— Ketik atau pilih Unit Kerja —"
                    no-data-text="Unit kerja tidak ditemukan"
                    required
                    @change="onScheduleUnitChange"
                  />
                </div>
                <div>
                  <RoomSelectorField
                    :unit-id="formSchedule.unit_id"
                    v-model:room-id="formSchedule.room_id"
                    v-model:is-custom-location="formSchedule.is_custom_location"
                    v-model:location-name="formSchedule.location_name"
                    label="Ruangan / Area Lokasi"
                    placeholder-custom="Cth: Area Halaman / Pos Genset Luar..."
                    compact
                  />
                </div>
              </div>
            </div>

            <!-- Seksi 2: Daftar Fasilitas / Barang Servis (Multi-baris gaya Pengadaan/PO) -->
            <div class="prev-modal-section">
              <div class="prev-items-head">
                <div class="prev-section-title" style="margin-bottom:0;">
                  2. Daftar Fasilitas / Barang Servis <span class="req">*</span>
                  <span v-if="!isEditMode" class="prev-count-pill">
                    {{ formSchedule.items.length }} baris
                  </span>
                </div>
                <button
                  v-if="!isEditMode"
                  type="button"
                  class="btn btn-outline btn-xs"
                  @click="addServiceItemRow"
                >
                  <Plus :size="13" :stroke-width="1.75" />
                  <span>Tambah Baris</span>
                </button>
              </div>

              <div class="prev-items-table-wrap">
                <table class="prev-items-table">
                  <thead>
                    <tr>
                      <th style="width:36px;text-align:center;">#</th>
                      <th>Nama Fasilitas / Mesin <span class="req">*</span></th>
                      <th style="width:96px;">Jumlah <span class="req">*</span></th>
                      <th style="width:116px;">Satuan <span class="req">*</span></th>
                      <th v-if="!isEditMode" style="width:42px;"></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(row, idx) in formSchedule.items" :key="idx">
                      <td class="prev-row-num">{{ idx + 1 }}</td>
                      <td>
                        <input
                          v-model="row.facility_name"
                          type="text"
                          class="table-input"
                          placeholder="Cth: AC Split Panasonic 2 PK, Genset Perkins"
                          required
                          maxlength="150"
                        />
                      </td>
                      <td>
                        <input
                          v-model.number="row.quantity"
                          type="number"
                          min="1"
                          step="1"
                          class="table-input"
                          placeholder="1"
                          required
                        />
                      </td>
                      <td>
                        <SearchableSelect
                          v-model="row.unit_metric"
                          :options="serviceMetricOptions"
                          size="table"
                          :clearable="false"
                          :show-error-message="false"
                          menu-min-width="150px"
                          placeholder="Satuan..."
                          required
                        />
                      </td>
                      <td v-if="!isEditMode" style="text-align:center;">
                        <button
                          type="button"
                          class="btn-row-remove"
                          @click="removeServiceItemRow(idx)"
                          :disabled="formSchedule.items.length === 1"
                          title="Hapus baris"
                        >
                          <X :size="13" :stroke-width="1.75" />
                        </button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Seksi 3: Siklus Jadwal (1-12 Bulan) & Keterangan Servis -->
            <div class="prev-modal-section">
              <div class="prev-section-title">3. Siklus Jadwal &amp; Keterangan</div>
              <div class="modal-grid-2">
                <div>
                  <label class="form-label">Interval Servis Rutin (1–12 Bulan) <span class="req">*</span></label>
                  <div class="interval-addon-group">
                    <input
                      v-model.number="formSchedule.frequency_months"
                      type="number"
                      min="1"
                      max="12"
                      step="1"
                      class="interval-addon-input"
                      placeholder="3"
                      required
                      @input="onFrequencyInput"
                      @blur="onFrequencyBlur"
                    />
                    <span class="interval-addon-unit">Bulan</span>
                  </div>
                  <p class="form-hint-mini">Isi angka manual 1 sampai 12 bulan (cth: 3 = tiap 3 bulan).</p>
                </div>
                <div>
                  <label class="form-label">Tanggal Servis Terakhir <span class="req">*</span></label>
                  <input
                    v-model="formSchedule.last_service_date"
                    type="date"
                    class="form-input form-input-compact"
                    required
                  />
                </div>
              </div>

              <div style="margin-top:0.25rem;">
                <label class="form-label">Keterangan Servis (Opsional)</label>
                <textarea
                  v-model="formSchedule.service_scope"
                  rows="2"
                  class="form-input form-input-compact"
                  placeholder="Cth: Cuci AC 3 unit milik YYS, cek tekanan freon, dan bersihkan saluran air."
                  maxlength="1000"
                ></textarea>
              </div>
            </div>
          </div>

          <!-- Fixed Modal Footer -->
          <div class="modal-footer">
            <button type="button" class="btn btn-outline btn-sm" @click="showModal = false" :disabled="isSubmittingModal">
              Batal
            </button>
            <button type="submit" class="btn btn-primary btn-sm" :disabled="isSubmittingModal">
              <span v-if="isSubmittingModal" class="spinner-sm"></span>
              <span>
                {{
                  isEditMode
                    ? 'Simpan Perubahan'
                    : (formSchedule.items.length > 1 ? `Daftarkan ${formSchedule.items.length} Fasilitas` : 'Daftarkan Jadwal')
                }}
              </span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  Plus, Search, X, Wrench, ArrowUp, ArrowDown, ArrowUpDown,
  Trees, MapPin, Zap, ExternalLink, Pencil, Trash2,
} from 'lucide-vue-next';
import { usePreventiveStore } from '@/stores/preventive';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';
import RoomSelectorField from '@/components/RoomSelectorField.vue';
import TablePagination from '@/components/TablePagination.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { useTableControls } from '@/composables/useTableControls';
import api from '@/services/api';

const serviceMetricOptions = ['Unit', 'Titik', 'Set', 'Pcs', 'Paket', 'Buah'];
const filterUnitOptions = computed(() => [
  { value: 'semua', label: 'Semua Unit Kerja' },
  ...availableUnits.value.map((u) => ({
    value: u.id,
    label: u.name,
    keywords: `${u.unit_code || ''} ${u.name}`,
  })),
]);
const scheduleUnitOptions = computed(() =>
  availableUnits.value.map((u) => ({
    value: u.id,
    label: u.name,
    keywords: `${u.unit_code || ''} ${u.name}`,
  }))
);

const router = useRouter();
const preventiveStore = usePreventiveStore();
const authStore = useAuthStore();
const toast = useToast();
const { confirm } = useConfirm();

const schedules = computed(() => preventiveStore.schedules);
const summary = computed(() => preventiveStore.summary);
const isLoading = computed(() => preventiveStore.isLoading);

const {
  sortBy,
  sortDir,
  currentPage,
  perPage,
  totalItems,
  totalPages,
  pageStart,
  pageEnd,
  paginatedItems: paginatedSchedules,
  toggleSort,
  resetPage,
} = useTableControls(schedules, {
  defaultSortBy: 'next_due_date',
  defaultSortDir: 'asc',
  defaultPerPage: 25,
  sorters: {
    unit: (a, b) => {
      const unitCmp = (a.unit?.name || '').localeCompare(b.unit?.name || '', 'id-ID', { numeric: true, sensitivity: 'base' });
      if (unitCmp !== 0) return unitCmp;
      return (a.location_name || '').localeCompare(b.location_name || '', 'id-ID', { numeric: true, sensitivity: 'base' });
    },
    facility_name: (a, b) =>
      (a.facility_name || '').localeCompare(b.facility_name || '', 'id-ID', { numeric: true, sensitivity: 'base' }),
    frequency_months: (a, b) => Number(a.frequency_months || 0) - Number(b.frequency_months || 0),
    last_service_date: (a, b) => new Date(a.last_service_date || 0) - new Date(b.last_service_date || 0),
    next_due_date: (a, b) => {
      const dateDiff = new Date(a.next_due_date || 0) - new Date(b.next_due_date || 0);
      return dateDiff !== 0 ? dateDiff : Number(a.days_remaining || 0) - Number(b.days_remaining || 0);
    },
  },
});

const selectedUnitId = ref('semua');
const statusFilter = ref('');
const searchQuery = ref('');
const searchTimer = ref(null);

const units = ref([]);
const triggeringId = ref(null);

// Modal state
const showModal = ref(false);
const isEditMode = ref(false);
const editingId = ref(null);
const isSubmittingModal = ref(false);

const defaultServiceItem = () => ({ facility_name: '', quantity: 1, unit_metric: 'Unit' });

const formSchedule = ref({
  unit_id: '',
  room_id: null,
  is_custom_location: false,
  location_name: '',
  items: [defaultServiceItem()],
  service_scope: '',
  frequency_months: 3,
  last_service_date: new Date().toISOString().split('T')[0],
});

const addServiceItemRow = () => {
  formSchedule.value.items.push(defaultServiceItem());
};

const removeServiceItemRow = (idx) => {
  if (formSchedule.value.items.length > 1) {
    formSchedule.value.items.splice(idx, 1);
  }
};

const onFrequencyInput = () => {
  const val = Number(formSchedule.value.frequency_months);
  if (Number.isFinite(val) && val > 12) {
    formSchedule.value.frequency_months = 12;
  }
};

const onFrequencyBlur = () => {
  const raw = Number(formSchedule.value.frequency_months);
  if (!Number.isFinite(raw) || raw < 1) {
    formSchedule.value.frequency_months = 1;
  } else if (raw > 12) {
    formSchedule.value.frequency_months = 12;
  } else {
    formSchedule.value.frequency_months = Math.round(raw);
  }
};

const onScheduleUnitChange = () => {
  formSchedule.value.room_id = null;
  if (!formSchedule.value.is_custom_location) {
    formSchedule.value.location_name = '';
  }
};

// Role permissions
const userRole = computed(() => authStore.user?.role);
const isUnitLocked = computed(() => userRole.value === 'kepsek' && !!authStore.user?.unit_id);
const canAddSchedule = computed(() => ['superadmin', 'admin_sarpras', 'kd_sarpras', 'asp_wilayah'].includes(userRole.value));
const canManageSchedule = computed(() => ['superadmin', 'admin_sarpras', 'kd_sarpras', 'asp_wilayah'].includes(userRole.value));

const availableUnits = computed(() => {
  if (userRole.value === 'asp_wilayah' && authStore.user?.asp_territory) {
    return units.value.filter(u => u.asp_territory === authStore.user.asp_territory);
  }
  if (isUnitLocked.value) {
    return units.value.filter(u => u.id === authStore.user.unit_id);
  }
  return units.value;
});

const formatDate = (d) => {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const setStatusFilter = (val) => {
  statusFilter.value = val;
  resetPage();
  loadData();
};

const onUnitFilterChange = () => {
  resetPage();
  loadData();
};

const clearSearch = () => {
  searchQuery.value = '';
  resetPage();
  loadData();
};

const debounceSearch = () => {
  clearTimeout(searchTimer.value);
  searchTimer.value = setTimeout(() => {
    resetPage();
    loadData();
  }, 350);
};

const loadData = async () => {
  const params = {};
  if (selectedUnitId.value && selectedUnitId.value !== 'semua') {
    params.unit_id = selectedUnitId.value;
  }
  if (statusFilter.value) {
    params.status = statusFilter.value;
  }
  if (searchQuery.value.trim()) {
    params.q = searchQuery.value.trim();
  }
  await preventiveStore.fetchSchedules(params);
};

// Aksi Proses Servis
const handleTriggerService = async (item) => {
  const isConfirmed = await confirm({
    title: 'Terbitkan Tiket Servis Rutin?',
    message: `Sistem akan otomatis membuat tiket Pemeliharaan baru untuk "${item.facility_name}" di ${item.location_name} (${item.unit?.name}). Tiket akan masuk ke alur review berjenjang. Lanjutkan?`,
    confirmText: 'Ya, Terbitkan Tiket',
    cancelText: 'Batal',
    variant: 'primary',
  });

  if (!isConfirmed) return;

  triggeringId.value = item.id;
  try {
    const res = await preventiveStore.triggerService(item.id);
    toast.success(res.message || 'Tiket servis preventif berhasil dibuat!', 'Servis Diproses');
    await loadData();
    if (res.ticket_id) {
      router.push(`/tickets/${res.ticket_id}`);
    }
  } catch (error) {
    const msg = error?.message || 'Gagal menerbitkan tiket servis.';
    toast.error(msg, 'Proses Servis Gagal');
  } finally {
    triggeringId.value = null;
  }
};

// Modal Handlers
const openModalCreate = () => {
  isEditMode.value = false;
  editingId.value = null;
  formSchedule.value = {
    unit_id: availableUnits.value[0]?.id || '',
    room_id: null,
    is_custom_location: false,
    location_name: '',
    items: [defaultServiceItem()],
    service_scope: '',
    frequency_months: 3,
    last_service_date: new Date().toISOString().split('T')[0],
  };
  showModal.value = true;
};

const openModalEdit = (item) => {
  isEditMode.value = true;
  editingId.value = item.id;
  formSchedule.value = {
    unit_id: item.unit_id,
    room_id: item.room_id || null,
    is_custom_location: item.room_id ? Boolean(item.is_custom_location) : true,
    location_name: item.location_name,
    items: [{
      facility_name: item.facility_name || '',
      quantity: item.quantity || 1,
      unit_metric: item.unit_metric || 'Unit',
    }],
    service_scope: item.service_scope || '',
    frequency_months: Math.min(12, Math.max(1, Number(item.frequency_months || 3))),
    last_service_date: item.last_service_date || new Date().toISOString().split('T')[0],
  };
  showModal.value = true;
};

const submitFormSchedule = async () => {
  const freq = Number(formSchedule.value.frequency_months);
  if (!Number.isInteger(freq) || freq < 1 || freq > 12) {
    toast.error('Interval servis harus berupa angka bulat antara 1 sampai 12 bulan.', 'Validasi');
    return;
  }

  const validItems = formSchedule.value.items
    .map(it => ({
      facility_name: (it.facility_name || '').trim(),
      quantity: Math.max(1, Number(it.quantity || 1)),
      unit_metric: it.unit_metric || 'Unit',
    }))
    .filter(it => it.facility_name.length > 0);

  if (validItems.length === 0) {
    toast.error('Minimal 1 baris nama fasilitas/barang servis wajib diisi.', 'Validasi');
    return;
  }

  isSubmittingModal.value = true;
  try {
    if (isEditMode.value) {
      const target = validItems[0];
      await preventiveStore.updateSchedule(editingId.value, {
        room_id: formSchedule.value.room_id,
        is_custom_location: formSchedule.value.is_custom_location,
        location_name: formSchedule.value.location_name,
        facility_name: target.facility_name,
        quantity: target.quantity,
        unit_metric: target.unit_metric,
        frequency_months: freq,
        last_service_date: formSchedule.value.last_service_date,
        service_scope: formSchedule.value.service_scope,
      });
      toast.success('Jadwal servis preventif berhasil diperbarui.', 'Tersimpan');
    } else {
      const res = await preventiveStore.createSchedule({
        unit_id: formSchedule.value.unit_id,
        room_id: formSchedule.value.room_id,
        is_custom_location: formSchedule.value.is_custom_location,
        location_name: formSchedule.value.location_name,
        items: validItems,
        frequency_months: freq,
        last_service_date: formSchedule.value.last_service_date,
        service_scope: formSchedule.value.service_scope,
      });
      toast.success(
        res?.message || `${validItems.length} fasilitas servis berhasil didaftarkan ke kalender.`,
        'Berhasil'
      );
    }
    showModal.value = false;
    await loadData();
  } catch (error) {
    const msg = error?.errors
      ? Object.values(error.errors).flat().join(', ')
      : (error?.message || 'Gagal menyimpan data jadwal.');
    toast.error(msg, 'Operasi Gagal');
  } finally {
    isSubmittingModal.value = false;
  }
};

const handleDelete = async (item) => {
  const isConfirmed = await confirm({
    title: 'Hapus Fasilitas Preventif?',
    message: `Apakah Anda yakin ingin menghapus jadwal servis "${item.facility_name}" di ${item.location_name}? Riwayat tiket lama tetap tersimpan.`,
    confirmText: 'Hapus Jadwal',
    cancelText: 'Batal',
    variant: 'danger',
  });

  if (!isConfirmed) return;

  try {
    await preventiveStore.deleteSchedule(item.id);
    toast.success('Jadwal fasilitas berhasil dihapus.', 'Dihapus');
    await loadData();
  } catch (error) {
    toast.error(error?.message || 'Gagal menghapus jadwal.', 'Error');
  }
};

onMounted(async () => {
  // Load master units
  try {
    const unitsRes = await api.get('/master/units');
    units.value = unitsRes.data || [];
  } catch { /* ignore */ }

  if (isUnitLocked.value) {
    selectedUnitId.value = authStore.user.unit_id;
  }

  await loadData();
});
</script>

<style scoped>
/* Header Button (Menyerupai + Buat Draf PO pada PoListView) */
.btn-prev-create {
  padding: 0.42rem 0.85rem;
  min-height: 36px;
  border-radius: var(--radius-md, 5px);
  gap: 0.375rem;
  font-size: 0.8125rem;
  font-weight: 600;
  letter-spacing: 0.01em;
}

/* ── STATUS CHIPS (Seragam AllTicketsView) ── */
.status-chips-wrap {
  margin-bottom: 0.875rem;
}
.status-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}
.status-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  padding: 0.35rem 0.65rem;
  border-radius: var(--radius-sm, 4px);
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-secondary);
  font-size: 0.78rem;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  transition: all 0.15s ease;
  white-space: nowrap;
}
.status-chip:hover {
  background: var(--bg-hover, rgba(0, 0, 0, 0.03));
  border-color: var(--text-muted);
}
.status-chip-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  display: inline-block;
  flex-shrink: 0;
}
.dot-all { background: #64748b; }
.dot-safe { background: #16a34a; }
.dot-due { background: #d97706; }
.dot-overdue { background: #dc2626; }
.status-chip-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.06rem 0.35rem;
  border-radius: 3px;
  background: var(--bg-surface-subtle, rgba(0, 0, 0, 0.06));
  min-width: 18px;
  text-align: center;
}
.status-chip--active {
  background: var(--color-primary, #1a3a6b) !important;
  color: #fff !important;
  border-color: var(--color-primary, #1a3a6b) !important;
}
.status-chip--active .status-chip-dot {
  background: #fff !important;
}
.status-chip--active .status-chip-badge {
  background: rgba(255, 255, 255, 0.22) !important;
  color: #fff !important;
}
.status-chip--active.chip-safe {
  background: #166534 !important;
  border-color: #166534 !important;
}
.status-chip--active.chip-due {
  background: #b45309 !important;
  border-color: #b45309 !important;
}
.status-chip--active.chip-overdue {
  background: #b91c1c !important;
  border-color: #b91c1c !important;
}

/* ── TOOLBAR DALAM CARD (Seragam AllTicketsView / MasterRoomView) ── */
.table-toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 0.65rem;
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--border-color);
  align-items: center;
  justify-content: space-between;
}
.toolbar-search {
  position: relative;
  flex: 1;
  min-width: 220px;
}
.toolbar-search-icon {
  position: absolute;
  left: 0.7rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted);
  pointer-events: none;
}
.toolbar-input {
  padding-left: 2.15rem !important;
  padding-right: 2rem;
  width: 100%;
  height: 36px;
  font-size: 0.84rem;
}
.clear-search-btn {
  position: absolute;
  right: 0.5rem;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: var(--text-muted);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.2rem;
}
.clear-search-btn:hover { color: var(--text-primary); }
.toolbar-filter-item {
  min-width: 195px;
}
.toolbar-select {
  width: 100%;
  height: 36px;
  font-size: 0.84rem;
}

/* ── CELL & ASSET TYPOGRAPHY (Seragam data-table / MasterRoomView / MasterVendorView) ── */
.data-table th.text-center {
  text-align: center;
}
.row--overdue td:first-child { box-shadow: inset 3px 0 0 #dc2626; }
.row--due td:first-child     { box-shadow: inset 3px 0 0 #d97706; }
.row-num {
  color: var(--text-muted);
  font-size: 0.8rem;
  font-weight: 600;
}

.unit-name-val {
  font-weight: 700;
  color: var(--text-primary);
  font-size: 0.84rem;
}
.location-text {
  font-size: 0.76rem;
  color: var(--text-muted);
  margin-top: 2px;
  line-height: 1.4;
}
.loc-inline {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  vertical-align: middle;
}
.location-meta {
  color: var(--text-muted);
  font-size: 0.72rem;
  margin-left: 0.25rem;
}
.location-custom-tag {
  color: var(--color-info);
  font-size: 0.7rem;
  font-weight: 600;
  margin-left: 0.25rem;
}

.facility-title-row {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  flex-wrap: wrap;
}
.facility-name {
  font-weight: 600;
  color: var(--text-primary);
  font-size: 0.84rem;
}
.qty-pill {
  display: inline-block;
  padding: 0.1rem 0.42rem;
  border-radius: 4px;
  background: rgba(26, 58, 107, 0.08);
  color: var(--color-primary);
  font-size: 0.72rem;
  font-weight: 700;
  white-space: nowrap;
}
:global(.dark) .qty-pill {
  background: rgba(96, 165, 250, 0.15);
  color: #93c5fd;
}
.scope-text {
  font-size: 0.76rem;
  color: var(--text-muted);
  margin-top: 2px;
  max-width: 360px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  line-height: 1.38;
}

.freq-pill {
  display: inline-block;
  padding: 0.18rem 0.55rem;
  border-radius: 4px;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--text-secondary);
  white-space: nowrap;
}

.date-text {
  font-size: 0.82rem;
  color: var(--text-secondary);
  white-space: nowrap;
}

.due-date-row {
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.due-date {
  font-weight: 600;
  font-size: 0.82rem;
  color: var(--text-primary);
  white-space: nowrap;
}
.status-indicator-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 2px 7px;
  border-radius: 4px;
  border: 1px solid transparent;
  font-size: 0.71rem;
  font-weight: 600;
  width: fit-content;
  white-space: nowrap;
}
.indicator-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  flex-shrink: 0;
}
.badge--safe    { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
.badge--due     { background: #fffbeb; color: #b45309; border-color: #fde68a; }
.badge--overdue { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
:global(.dark) .badge--safe    { background: rgba(22, 163, 74, 0.14); color: #86efac; border-color: rgba(22, 163, 74, 0.3); }
:global(.dark) .badge--due     { background: rgba(217, 119, 6, 0.14); color: #fcd34d; border-color: rgba(217, 119, 6, 0.3); }
:global(.dark) .badge--overdue { background: rgba(220, 38, 38, 0.14); color: #fca5a5; border-color: rgba(220, 38, 38, 0.3); }

/* Action cell: 1 clean horizontal line */
.action-col-cell {
  white-space: nowrap;
  width: 1%;
}
.action-buttons {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  flex-wrap: nowrap;
  white-space: nowrap;
}

.btn-prev-trigger,
.btn-prev-ticket {
  height: 28px;
  min-width: 80px;
  padding: 0 0.55rem;
  border-radius: var(--radius-sm, 4px);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  font-size: 0.75rem;
  font-weight: 600;
  font-family: inherit;
  white-space: nowrap;
  cursor: pointer;
  text-decoration: none;
  transition: background 0.15s ease, border-color 0.15s ease;
  border: 1px solid var(--color-primary, #1a3a6b);
  background: var(--color-primary, #1a3a6b);
  color: #fff;
}
.btn-prev-trigger:hover:not(:disabled),
.btn-prev-ticket:hover {
  background: var(--color-primary-dark, #132c52);
  border-color: var(--color-primary-dark, #132c52);
  color: #fff;
}
.btn-prev-trigger:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

/* Loading & Empty */
.loading-state, .empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3rem 1rem;
  text-align: center;
  color: var(--text-muted);
}
.empty-icon {
  color: var(--text-muted);
  margin-bottom: 0.5rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
.empty-state h3 {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}
.empty-state p {
  font-size: 0.8125rem;
  margin-top: 0.25rem;
}

/* ── MODAL ── */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.58);
  backdrop-filter: blur(2px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  z-index: 1000;
}
.modal-card {
  background: var(--bg-card);
  border-radius: var(--radius-lg, 6px);
  border: 1px solid var(--border-color);
  max-width: 760px;
  width: 100%;
  max-height: 92vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 18px 40px -12px rgba(0, 0, 0, 0.28);
  overflow: hidden;
}
.modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  padding: 0.9rem 1.15rem 0.8rem;
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-card);
  flex-shrink: 0;
}
.modal-header-info {
  display: flex;
  flex-direction: column;
}
.modal-title {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.96rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}
.modal-subtitle {
  font-size: 0.74rem;
  color: var(--text-muted);
  margin: 0.2rem 0 0 0;
}
.modal-close-btn {
  width: 28px;
  height: 28px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: var(--radius-sm, 4px);
  border: 1px solid var(--border-color);
  background: var(--bg-page);
  color: var(--text-muted);
  cursor: pointer;
  transition: all 0.15s;
}
.modal-close-btn:hover {
  background: var(--bg-hover, #e2e8f0);
  color: var(--text-primary);
}
.modal-form {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
  overflow: hidden;
}
.modal-body-scroll {
  padding: 1rem 1.25rem;
  overflow-y: auto;
  flex: 1;
  min-height: 0;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 transparent;
}
.modal-body-scroll::-webkit-scrollbar {
  width: 5px;
}
.modal-body-scroll::-webkit-scrollbar-track {
  background: transparent;
}
.modal-body-scroll::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 4px;
}
.modal-body-scroll::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
.form-label {
  display: block;
  font-size: 0.76rem;
  font-weight: 700;
  color: var(--text-secondary);
  margin-bottom: 0.25rem;
  letter-spacing: 0.01em;
}
.form-input-compact {
  padding: 0.42rem 0.65rem !important;
  font-size: 0.84rem !important;
  border-radius: 6px !important;
}
.modal-grid-2 {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem;
}
@media (max-width: 520px) {
  .modal-grid-2 { grid-template-columns: 1fr; gap: 0.55rem; }
  .modal-card { max-height: 88vh; }
}
.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  padding: 0.75rem 1.25rem;
  border-top: 1px solid var(--border-color);
  background: var(--bg-card);
  flex-shrink: 0;
}

/* Modal Section Cards & PO-Style Multi-item Table */
.prev-modal-section {
  background: var(--bg-page, #f8fafc);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px);
  padding: 0.8rem 0.95rem;
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
}
.prev-section-title {
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--color-primary, #1a3a6b);
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.prev-section-grid {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
}
.prev-count-pill {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 4px;
  background: rgba(26, 58, 107, 0.1);
  color: var(--color-primary);
}
.prev-items-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}
.prev-items-table-wrap {
  overflow-x: auto;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md, 5px);
  background: var(--bg-card);
}
.prev-items-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.82rem;
  min-width: 470px;
}
.prev-items-table thead tr {
  background: var(--bg-page);
  border-bottom: 1px solid var(--border-color);
}
.prev-items-table th {
  padding: 0.45rem 0.5rem;
  text-align: left;
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.03em;
}
.prev-items-table td {
  padding: 0.38rem 0.42rem;
  border-bottom: 1px solid var(--border-color);
  vertical-align: middle;
}
.prev-items-table tbody tr:last-child td {
  border-bottom: none;
}
.prev-row-num {
  text-align: center;
  font-size: 0.76rem;
  font-weight: 700;
  color: var(--text-muted);
}
.table-input {
  width: 100%;
  padding: 0.42rem 0.58rem;
  border: 1px solid var(--border-input);
  border-radius: 6px;
  background: var(--bg-input);
  color: var(--text-primary);
  font-size: 0.83rem;
  font-family: inherit;
  outline: none;
}
.table-input:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 2px rgba(26, 58, 107, 0.1);
}
.btn-row-remove {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  border: 1px solid var(--color-error-border, #fecaca);
  background: var(--color-error-bg, #fef2f2);
  color: var(--color-error, #dc2626);
  font-size: 0.75rem;
  font-weight: 700;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s;
}
.btn-row-remove:hover:not(:disabled) {
  background: #dc2626;
  border-color: #dc2626;
  color: #fff;
}
.btn-row-remove:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}
.interval-addon-group {
  display: flex;
  align-items: stretch;
  border: 1px solid var(--border-input);
  border-radius: 6px;
  background: var(--bg-input);
  overflow: hidden;
  transition: border-color 0.15s, box-shadow 0.15s;
}
.interval-addon-group:focus-within {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 2px rgba(26, 58, 107, 0.1);
}
.interval-addon-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  padding: 0.42rem 0.65rem;
  font-size: 0.84rem;
  font-family: inherit;
  color: var(--text-primary);
  font-weight: 600;
}
.interval-addon-unit {
  display: inline-flex;
  align-items: center;
  padding: 0 0.75rem;
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--text-secondary);
  background: var(--bg-page);
  border-left: 1px solid var(--border-color);
  white-space: nowrap;
}
.form-hint-mini {
  font-size: 0.7rem;
  color: var(--text-muted);
  margin: 0.25rem 0 0 0;
}

.req { color: var(--color-error); }
.text-xs { font-size: 0.72rem; }
.text-error { color: var(--color-error); }
.spinner-sm {
  width: 12px;
  height: 12px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 640px) {
  .table-toolbar { padding: 0.75rem 1rem; }
  .toolbar-search { min-width: 100%; }
  .toolbar-filter-item { width: 100%; min-width: 0; }
  .modal-overlay { padding: 0.75rem; }
  .modal-card { max-height: 92dvh; }
  .modal-footer { flex-wrap: wrap; padding: 0.75rem 1rem; }
}
</style>
