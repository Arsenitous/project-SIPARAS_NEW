<template>
  <div>
    <!-- Page Header -->
    <div class="page-header room-page-header">
      <div>
        <h1 class="page-title">Master Ruangan &amp; Area Lokasi</h1>
        <p class="page-subtitle">Pilih unit untuk mengecek dan mengelola daftar ruangan maupun area luar/selasar per unit.</p>
      </div>
      <button v-if="canManage" class="btn btn-primary btn-sm room-add-btn" @click="openBatchModal">
        <Plus :size="15" :stroke-width="1.75" />
        <span>Tambah Ruangan (Batch)</span>
      </button>
    </div>

    <!-- Split Layout: Kiri Daftar Unit | Kanan Ruangan Unit Terpilih -->
    <div v-if="masterStore.isLoading && masterStore.units.length === 0" class="card" style="padding:2rem;">
      <div class="skeleton" style="height:360px;border-radius:6px;"></div>
    </div>

    <div v-else class="unit-master-layout">
      <!-- Mobile Compact Unit Switcher Bar (Hanya <= 960px agar data ruangan langsung terlihat) -->
      <div class="mobile-unit-switcher-bar">
        <button
          type="button"
          class="mobile-unit-switcher-btn"
          :class="{ 'is-open': mobileUnitDrawerOpen }"
          @click="mobileUnitDrawerOpen = !mobileUnitDrawerOpen"
        >
          <span class="mus-left">
            <span class="mus-label">Unit Aktif</span>
            <strong class="mus-value">
              {{ selectedUnit ? `${selectedUnit.name} (${selectedUnit.unit_code})` : 'Pilih Unit Kerja...' }}
            </strong>
          </span>
          <span class="mus-action tabular-nums">
            <span>{{ mobileUnitDrawerOpen ? 'Tutup' : `Ganti Unit (${filteredUnits.length})` }}</span>
            <ChevronUp v-if="mobileUnitDrawerOpen" :size="13" :stroke-width="1.75" />
            <ChevronDown v-else :size="13" :stroke-width="1.75" />
          </span>
        </button>
      </div>

      <!-- LEFT PANEL: Daftar 14 Unit -->
      <aside class="card unit-list-panel" :class="{ 'is-mobile-open': mobileUnitDrawerOpen }">
        <div class="unit-panel-head">
          <div class="unit-panel-title-row">
            <h2 class="tabular-nums">Daftar Unit ({{ filteredUnits.length }})</h2>
            <div style="display:flex;align-items:center;gap:0.25rem;">
              <button type="button" class="btn btn-ghost btn-sm" @click="refreshAll" title="Segarkan">
                <RotateCcw :size="14" :stroke-width="1.75" />
              </button>
              <button type="button" class="btn btn-ghost btn-sm mobile-unit-close-btn" @click="mobileUnitDrawerOpen = false" title="Tutup daftar unit">
                <X :size="14" :stroke-width="1.75" />
              </button>
            </div>
          </div>
          <input
            v-model="unitSearch"
            type="search"
            class="unit-search-input"
            placeholder="Cari unit (TK, SD, ITBSS...)…"
          />
          <SearchableSelect
            v-model="unitCategoryFilter"
            :options="unitCategoryFilterOptions"
            size="sm"
            empty-reset-value=""
            :show-error-message="false"
            menu-min-width="195px"
            placeholder="Semua Kategori Unit"
            no-data-text="Kategori tidak ada"
          />
        </div>

        <div class="unit-cards-scroll">
          <button
            v-for="u in filteredUnits"
            :key="u.id"
            type="button"
            class="unit-pick-item"
            :class="{ active: String(selectedUnitId) === String(u.id) }"
            @click="selectUnit(u.id)"
          >
            <div class="unit-pick-top">
              <span class="unit-pick-name">{{ u.name }}</span>
              <span class="unit-pick-code tabular-nums">{{ u.unit_code }}</span>
            </div>
            <div class="unit-pick-counts tabular-nums">
              <span class="pick-pill pick-pill--total">{{ unitStats(u.id).total }} Lokasi</span>
              <span class="pick-sub">
                <span class="sub-stat-inline"><Building2 :size="11" :stroke-width="1.75" /> {{ unitStats(u.id).indoor }}</span>
                <span>·</span>
                <span class="sub-stat-inline"><Trees :size="11" :stroke-width="1.75" /> {{ unitStats(u.id).outdoor }}</span>
              </span>
            </div>
          </button>

          <div v-if="filteredUnits.length === 0" class="unit-empty-mini">
            Tidak ada unit yang cocok.
          </div>
        </div>
      </aside>

      <!-- RIGHT PANEL: Detail & Tabel Ruangan Unit Terpilih -->
      <section class="card unit-detail-panel">
        <div v-if="!selectedUnit" class="empty-state">
          <p style="font-weight:700;color:var(--text-secondary);">Pilih salah satu unit di sebelah kiri</p>
        </div>

        <template v-else>
          <!-- Header Unit Terpilih -->
          <div class="selected-unit-banner">
            <div>
              <div class="selected-unit-title-row">
                <h2>
                  <School :size="17" :stroke-width="1.75" class="unit-banner-icon" />
                  <span>{{ selectedUnit.name }}</span>
                </h2>
                <span class="unit-code-badge tabular-nums">{{ selectedUnit.unit_code }}</span>
                <span class="unit-cat-pill">{{ formatUnitCat(selectedUnit.category) }}</span>
              </div>
              <div class="selected-unit-stats tabular-nums">
                <span>Total Terdaftar: <strong>{{ selectedUnitStats.total }}</strong></span>
                <span>·</span>
                <span class="sub-stat-inline"><Building2 :size="12" :stroke-width="1.75" /> Ruangan: <strong>{{ selectedUnitStats.indoor }}</strong></span>
                <span>·</span>
                <span class="sub-stat-inline"><Trees :size="12" :stroke-width="1.75" /> Area Luar / Selasar: <strong>{{ selectedUnitStats.outdoor }}</strong></span>
                <span v-if="selectedUnitStats.inactive > 0" style="color:var(--text-muted);">
                  · Nonaktif: {{ selectedUnitStats.inactive }}
                </span>
              </div>
            </div>

            <button v-if="canManage" class="btn btn-primary btn-sm" @click="openBatchModal">
              <Plus :size="14" :stroke-width="1.75" />
              <span>Tambah ke {{ selectedUnit.unit_code }}</span>
            </button>
          </div>

          <!-- Filter Ruangan di Unit Ini -->
          <div class="room-filter-bar">
            <div class="room-filter-top">
              <div class="filter-search-wrap">
                <Search :size="15" :stroke-width="1.75" class="filter-search-icon" />
                <input
                  v-model="roomSearch"
                  type="text"
                  class="form-input"
                  style="padding-left:2.35rem;"
                  placeholder="Cari nama ruangan, area, atau lantai di unit ini…"
                />
              </div>
              <button
                type="button"
                class="btn btn-outline btn-sm room-mobile-filter-btn"
                :class="{ 'is-open': showMobileRoomFilters, 'has-active': activeRoomFilterCount > 0 }"
                @click="showMobileRoomFilters = !showMobileRoomFilters"
              >
                <Filter :size="14" :stroke-width="1.75" />
                <span>Filter</span>
                <span v-if="activeRoomFilterCount > 0" class="room-filter-badge tabular-nums">{{ activeRoomFilterCount }}</span>
              </button>
            </div>

            <div class="room-filter-secondary" :class="{ 'is-mobile-open': showMobileRoomFilters }">
              <SearchableSelect
                v-model="filterCategory"
                :options="roomCategoryFilterOptions"
                size="sm"
                empty-reset-value=""
                :show-error-message="false"
                menu-min-width="195px"
                class="room-filter-select"
                style="width:180px;"
                placeholder="Semua Kategori"
                no-data-text="Kategori tidak ada"
              />

              <SearchableSelect
                v-model="filterStatus"
                :options="roomStatusFilterOptions"
                size="sm"
                empty-reset-value=""
                :show-error-message="false"
                menu-min-width="165px"
                class="room-filter-select"
                style="width:155px;"
                placeholder="Semua Status"
                no-data-text="Status tidak ada"
              />
            </div>
          </div>

          <!-- Tabel Ruangan Khusus Unit Terpilih -->
          <div v-if="masterStore.isLoading" style="padding:2rem;">
            <div class="skeleton" style="height:240px;border-radius:8px;"></div>
          </div>

          <div v-else-if="unitFilteredRooms.length === 0" class="empty-state">
            <div class="empty-icon-wrap"><DoorOpen :size="28" :stroke-width="1.5" /></div>
            <p style="font-weight:700;color:var(--text-secondary);">Belum ada data ruangan di {{ selectedUnit.name }}</p>
            <p style="color:var(--text-muted);font-size:0.84rem;margin-top:0.25rem;">
              Klik <strong>+ Tambah ke {{ selectedUnit.unit_code }}</strong> untuk mendaftarkan ruangan dan area selasar unit ini sekaligus.
            </p>
          </div>

          <template v-else>
            <div class="table-wrapper room-desktop-table">
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width:46px;">#</th>
                    <th class="sortable" style="width:170px;" @click="toggleSort('area_category')" title="Urutkan Kategori Area">
                      Kategori Area
                      <span class="sort-icon" :class="{ active: sortBy === 'area_category' }">
                        <ArrowUp v-if="sortBy === 'area_category' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                        <ArrowDown v-else-if="sortBy === 'area_category' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                        <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                      </span>
                    </th>
                    <th class="sortable" @click="toggleSort('name')" title="Urutkan Nama Ruangan / Area">
                      Nama Ruangan / Area
                      <span class="sort-icon" :class="{ active: sortBy === 'name' }">
                        <ArrowUp v-if="sortBy === 'name' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                        <ArrowDown v-else-if="sortBy === 'name' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                        <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                      </span>
                    </th>
                    <th class="sortable" style="width:140px;" @click="toggleSort('floor_level')" title="Urutkan Lantai / Zona">
                      Lantai / Zona
                      <span class="sort-icon" :class="{ active: sortBy === 'floor_level' }">
                        <ArrowUp v-if="sortBy === 'floor_level' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                        <ArrowDown v-else-if="sortBy === 'floor_level' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                        <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                      </span>
                    </th>
                    <th class="sortable" style="width:110px;" @click="toggleSort('is_active')" title="Urutkan Status">
                      Status
                      <span class="sort-icon" :class="{ active: sortBy === 'is_active' }">
                        <ArrowUp v-if="sortBy === 'is_active' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                        <ArrowDown v-else-if="sortBy === 'is_active' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                        <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                      </span>
                    </th>
                    <th v-if="canManage" style="width:130px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(room, idx) in paginatedRooms" :key="room.id">
                    <td class="row-num tabular-nums">{{ pageStart + idx }}</td>
                  <td>
                    <span
                      class="cat-badge"
                      :class="room.area_category === 'area_luar' ? 'cat-outdoor' : 'cat-indoor'"
                    >
                      <Trees v-if="room.area_category === 'area_luar'" :size="12" :stroke-width="1.75" />
                      <Building2 v-else :size="12" :stroke-width="1.75" />
                      <span>{{ room.area_category === 'area_luar' ? 'Area Luar / Selasar' : 'Ruangan' }}</span>
                    </span>
                  </td>
                  <td>
                    <div class="room-name-val">{{ room.name }}</div>
                    <div v-if="room.notes" class="room-notes-sub">{{ room.notes }}</div>
                  </td>
                  <td>{{ room.floor_level || '—' }}</td>
                  <td>
                    <span :class="['badge', room.is_active ? 'badge-success' : 'badge-neutral']">
                      {{ room.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </td>
                  <td v-if="canManage">
                    <div style="display:flex;gap:0.35rem;">
                      <button class="action-btn action-btn-edit" @click="openEdit(room)" title="Edit ruangan">
                        <Pencil :size="14" :stroke-width="1.75" />
                      </button>
                      <button
                        class="action-btn action-btn-toggle"
                        @click="handleToggleActive(room)"
                        :title="room.is_active ? 'Nonaktifkan sementara' : 'Aktifkan kembali'"
                      >
                        <Pause v-if="room.is_active" :size="14" :stroke-width="1.75" />
                        <Play v-else :size="14" :stroke-width="1.75" />
                      </button>
                      <button class="action-btn action-btn-danger" @click="handleDelete(room)" title="Hapus ruangan">
                        <Trash2 :size="14" :stroke-width="1.75" />
                      </button>
                    </div>
                  </td>
                </tr>
                </tbody>
              </table>
            </div>

            <!-- Mobile Room Cards List -->
            <div class="room-mobile-list">
              <article v-for="(room, idx) in paginatedRooms" :key="`mr-${room.id}`" class="room-mobile-card">
                <div class="rmc-top">
                  <span
                    class="cat-badge"
                    :class="room.area_category === 'area_luar' ? 'cat-outdoor' : 'cat-indoor'"
                  >
                    <Trees v-if="room.area_category === 'area_luar'" :size="12" :stroke-width="1.75" />
                    <Building2 v-else :size="12" :stroke-width="1.75" />
                    <span>{{ room.area_category === 'area_luar' ? 'Area Luar / Selasar' : 'Ruangan' }}</span>
                  </span>
                  <span :class="['badge', room.is_active ? 'badge-success' : 'badge-neutral']">
                    {{ room.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </div>
                <div class="rmc-title-row">
                  <span class="rmc-idx tabular-nums">#{{ pageStart + idx }}</span>
                  <h3 class="rmc-name">{{ room.name }}</h3>
                </div>
                <div v-if="room.floor_level || room.notes" class="rmc-meta">
                  <span v-if="room.floor_level" class="rmc-floor">
                    <MapPin :size="12" :stroke-width="1.75" />
                    <span>{{ room.floor_level }}</span>
                  </span>
                  <span v-if="room.notes" class="rmc-notes">{{ room.notes }}</span>
                </div>
                <div v-if="canManage" class="rmc-actions">
                  <button type="button" class="btn btn-outline btn-sm rmc-btn" @click="openEdit(room)">
                    <Pencil :size="13" :stroke-width="1.75" />
                    <span>Edit</span>
                  </button>
                  <button type="button" class="btn btn-outline btn-sm rmc-btn" @click="handleToggleActive(room)">
                    <Pause v-if="room.is_active" :size="13" :stroke-width="1.75" />
                    <Play v-else :size="13" :stroke-width="1.75" />
                    <span>{{ room.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                  </button>
                  <button type="button" class="btn btn-outline btn-sm rmc-btn rmc-btn--danger" @click="handleDelete(room)">
                    <Trash2 :size="13" :stroke-width="1.75" />
                    <span>Hapus</span>
                  </button>
                </div>
              </article>
            </div>

            <TablePagination
              v-model:current-page="currentPage"
              v-model:per-page="perPage"
              :total-items="totalItems"
              :page-start="pageStart"
              :page-end="pageEnd"
              :total-pages="totalPages"
              item-label="ruangan & area"
              :extra-info="roomExtraInfo"
            />
          </template>
        </template>
      </section>
    </div>

    <!-- Modal Input Batch -->
    <RoomBatchModal
      :show="showBatchModal"
      :units="masterStore.units"
      :preselected-unit-id="selectedUnitId"
      @close="showBatchModal = false"
      @saved="onBatchSaved"
    />

    <!-- Modal Edit 1 Ruangan -->
    <transition name="modal">
      <div v-if="showEditModal" class="modal-overlay">
        <div class="modal-card-wide">
          <div class="modal-header">
            <h2>Edit Data Ruangan / Area</h2>
            <button type="button" class="modal-close-btn" @click="closeEditModal" aria-label="Tutup">
              <X :size="15" :stroke-width="1.75" />
            </button>
          </div>

          <form @submit.prevent="submitEdit" style="display:flex;flex-direction:column;gap:1rem;">
            <div class="form-grid-2">
              <div>
                <label class="form-label">Unit Kerja <span class="req">*</span></label>
                <SearchableSelect
                  v-model="editForm.unit_id"
                  :options="roomEditUnitOptions"
                  placeholder="— Ketik atau pilih Unit Kerja —"
                  no-data-text="Unit kerja tidak ditemukan"
                  required
                />
              </div>
              <div>
                <label class="form-label">Kategori Area <span class="req">*</span></label>
                <SearchableSelect
                  v-model="editForm.area_category"
                  :options="areaCategorySelectOptions"
                  :clearable="false"
                  placeholder="Pilih kategori area..."
                  no-data-text="Kategori tidak ditemukan"
                  required
                />
              </div>

              <div>
                <label class="form-label">Nama Ruangan / Area <span class="req">*</span></label>
                <input v-model="editForm.name" type="text" class="form-input" maxlength="120" required />
              </div>
              <div>
                <label class="form-label">Lantai / Zona</label>
                <input v-model="editForm.floor_level" type="text" class="form-input" maxlength="40" placeholder="Cth: Lt. 1 / Area Terbuka" />
              </div>
              <div class="col-span-2">
                <label class="form-label">Keterangan / Detail</label>
                <input v-model="editForm.notes" type="text" class="form-input" maxlength="255" placeholder="Catatan opsional..." />
              </div>
            </div>

            <div class="modal-footer-actions">
              <button type="button" class="btn btn-outline" @click="closeEditModal" :disabled="masterStore.isSubmitting">Batal</button>
              <button type="submit" class="btn btn-primary" :disabled="masterStore.isSubmitting">
                {{ masterStore.isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import {
  Plus, RotateCcw, X, Building2, Trees, School, Search, Filter, DoorOpen,
  ArrowUp, ArrowDown, ArrowUpDown, Pencil, Pause, Play, Trash2, MapPin,
  ChevronUp, ChevronDown,
} from 'lucide-vue-next';
import { useMasterStore } from '@/stores/master';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';
import { useTableControls } from '@/composables/useTableControls';
import RoomBatchModal from '@/components/RoomBatchModal.vue';
import TablePagination from '@/components/TablePagination.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';

const unitCategoryFilterOptions = [
  { value: '', label: 'Semua Kategori Unit' },
  { value: 'persekolahan', label: 'Persekolahan' },
  { value: 'perguruan_tinggi', label: 'Perguruan Tinggi' },
  { value: 'kantor_pusat', label: 'Kantor Pusat' },
];
const areaCategorySelectOptions = [
  { value: 'ruangan', label: 'Ruangan', keywords: 'ruangan indoor' },
  { value: 'area_luar', label: 'Area Luar / Selasar', keywords: 'area luar outdoor selasar' },
];
const roomCategoryFilterOptions = [
  { value: '', label: 'Semua Kategori' },
  ...areaCategorySelectOptions,
];
const roomStatusFilterOptions = [
  { value: '', label: 'Semua Status' },
  { value: 'active', label: 'Aktif', keywords: 'aktif' },
  { value: 'inactive', label: 'Nonaktif', keywords: 'nonaktif' },
];
const roomEditUnitOptions = computed(() =>
  masterStore.units.map((u) => ({
    value: u.id,
    label: u.name,
    keywords: `${u.unit_code || ''} ${u.name}`,
  }))
);

const masterStore = useMasterStore();
const authStore = useAuthStore();
const toast = useToast();
const { confirm } = useConfirm();

const unitSearch = ref('');
const unitCategoryFilter = ref('');
const selectedUnitId = ref('');

const roomSearch = ref('');
const filterCategory = ref('');
const filterStatus = ref('');
const mobileUnitDrawerOpen = ref(false);
const showMobileRoomFilters = ref(false);
const activeRoomFilterCount = computed(() => (filterCategory.value ? 1 : 0) + (filterStatus.value ? 1 : 0));

const showBatchModal = ref(false);
const showEditModal = ref(false);
const editingId = ref(null);

const editForm = ref({
  unit_id: '',
  area_category: 'ruangan',
  name: '',
  floor_level: '',
  notes: '',
  is_active: true,
});

const canManage = computed(() =>
  ['superadmin', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role)
);

const filteredUnits = computed(() => {
  const q = unitSearch.value.trim().toLowerCase();
  return masterStore.units.filter((u) => {
    if (unitCategoryFilter.value && u.category !== unitCategoryFilter.value) return false;
    if (q && !`${u.name} ${u.unit_code}`.toLowerCase().includes(q)) return false;
    return true;
  });
});

const selectedUnit = computed(() =>
  masterStore.units.find((u) => String(u.id) === String(selectedUnitId.value)) || null
);

const roomsByUnitMap = computed(() => {
  const map = {};
  for (const r of masterStore.rooms) {
    const uid = String(r.unit_id);
    if (!map[uid]) map[uid] = [];
    map[uid].push(r);
  }
  return map;
});

const unitStats = (uid) => {
  const list = roomsByUnitMap.value[String(uid)] || [];
  let indoor = 0;
  let outdoor = 0;
  let inactive = 0;
  list.forEach((r) => {
    if (r.area_category === 'area_luar') outdoor++;
    else indoor++;
    if (!r.is_active) inactive++;
  });
  return { total: list.length, indoor, outdoor, inactive };
};

const selectedUnitStats = computed(() =>
  selectedUnitId.value ? unitStats(selectedUnitId.value) : { total: 0, indoor: 0, outdoor: 0, inactive: 0 }
);

const unitFilteredRooms = computed(() => {
  if (!selectedUnitId.value) return [];
  const list = roomsByUnitMap.value[String(selectedUnitId.value)] || [];
  const q = roomSearch.value.trim().toLowerCase();
  return list.filter((r) => {
    if (filterCategory.value && r.area_category !== filterCategory.value) return false;
    if (filterStatus.value === 'active' && !r.is_active) return false;
    if (filterStatus.value === 'inactive' && r.is_active) return false;
    if (q) {
      const hay = `${r.name} ${r.floor_level || ''} ${r.notes || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
});

const {
  sortBy,
  sortDir,
  currentPage,
  perPage,
  totalItems,
  totalPages,
  pageStart,
  pageEnd,
  paginatedItems: paginatedRooms,
  toggleSort,
} = useTableControls(unitFilteredRooms, {
  defaultSortBy: 'name',
  defaultSortDir: 'asc',
  defaultPerPage: 25,
  resetWatchers: [selectedUnitId, roomSearch, filterCategory, filterStatus],
  sorters: {
    area_category: (a, b) => {
      const catCmp = (a.area_category || '').localeCompare(b.area_category || '', 'id-ID');
      if (catCmp !== 0) return catCmp;
      return (a.name || '').localeCompare(b.name || '', 'id-ID', { numeric: true, sensitivity: 'base' });
    },
    is_active: (a, b) => Number(Boolean(b.is_active)) - Number(Boolean(a.is_active)),
  },
});

const roomExtraInfo = computed(() => {
  if (!selectedUnit.value) return '';
  return unitFilteredRooms.value.length < selectedUnitStats.value.total
    ? `pada ${selectedUnit.value.name} (total ${selectedUnitStats.value.total})`
    : `pada ${selectedUnit.value.name}`;
});

const formatUnitCat = (c) => ({
  persekolahan: 'Persekolahan',
  perguruan_tinggi: 'Perguruan Tinggi',
  kantor_pusat: 'Kantor Pusat',
}[c] || c);

const selectUnit = (uid) => {
  selectedUnitId.value = uid;
  roomSearch.value = '';
  filterCategory.value = '';
  filterStatus.value = '';
  mobileUnitDrawerOpen.value = false;
};

const refreshAll = async () => {
  await Promise.all([
    masterStore.fetchUnits(),
    masterStore.fetchRooms(),
  ]);
};

const openBatchModal = () => {
  showBatchModal.value = true;
};

const onBatchSaved = async (res) => {
  if (res?.unitId) {
    selectedUnitId.value = res.unitId;
  }
  await masterStore.fetchRooms();
};

const openEdit = (room) => {
  editingId.value = room.id;
  editForm.value = {
    unit_id: room.unit_id,
    area_category: room.area_category || 'ruangan',
    name: room.name || '',
    floor_level: room.floor_level || '',
    notes: room.notes || '',
    is_active: Boolean(room.is_active),
  };
  showEditModal.value = true;
};

const closeEditModal = () => {
  showEditModal.value = false;
  editingId.value = null;
};

const submitEdit = async () => {
  try {
    await masterStore.updateRoom(editingId.value, {
      unit_id: Number(editForm.value.unit_id),
      area_category: editForm.value.area_category,
      name: editForm.value.name.trim(),
      floor_level: editForm.value.floor_level.trim() || null,
      notes: editForm.value.notes.trim() || null,
      is_active: editForm.value.is_active,
    });
    selectedUnitId.value = Number(editForm.value.unit_id);
    toast.success('Data ruangan berhasil diperbarui.');
    closeEditModal();
  } catch (err) {
    toast.error(err?.message || 'Gagal memperbarui ruangan.');
  }
};

const handleToggleActive = async (room) => {
  try {
    await masterStore.toggleRoomActive(room.id);
    toast.success(`Ruangan "${room.name}" berhasil ${room.is_active ? 'dinonaktifkan' : 'diaktifkan'}.`);
  } catch (err) {
    toast.error(err?.message || 'Gagal mengubah status ruangan.');
  }
};

const handleDelete = async (room) => {
  const ok = await confirm({
    title: 'Hapus Ruangan / Area?',
    message: `Apakah Anda yakin ingin menghapus "${room.name}"? Jika sudah dipakai pada tiket/preventif, gunakan tombol Nonaktifkan.`,
    confirmLabel: 'Hapus',
    cancelLabel: 'Batal',
    type: 'danger',
  });
  if (!ok) return;

  try {
    await masterStore.deleteRoom(room.id);
    toast.success('Ruangan berhasil dihapus.');
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal menghapus ruangan.');
  }
};

onMounted(async () => {
  await Promise.all([
    masterStore.fetchUnits(),
    masterStore.fetchRooms(),
  ]);
  if (!selectedUnitId.value && masterStore.units.length > 0) {
    selectedUnitId.value = masterStore.units[0].id;
  }
});
</script>

<style scoped>
.unit-master-layout {
  display: grid;
  grid-template-columns: 310px 1fr;
  gap: 1.25rem;
  align-items: start;
}
.mobile-unit-switcher-bar,
.mobile-unit-close-btn {
  display: none;
}
@media (max-width: 960px) {
  .unit-master-layout {
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }
  .mobile-unit-switcher-bar {
    display: block;
  }
  .mobile-unit-switcher-btn {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.75rem 0.95rem;
    border-radius: var(--radius-lg);
    border: 1.5px solid var(--border-color);
    background: var(--bg-card);
    color: var(--text-primary);
    cursor: pointer;
    box-shadow: var(--shadow-sm);
    text-align: left;
  }
  .mobile-unit-switcher-btn.is-open {
    border-color: var(--color-primary);
    background: rgba(26, 58, 107, 0.04);
  }
  .mus-left {
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
    min-width: 0;
  }
  .mus-label {
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--text-muted);
  }
  .mus-value {
    font-size: 0.9rem;
    font-weight: 800;
    color: var(--color-primary);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .mus-action {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.74rem;
    font-weight: 700;
    padding: 0.28rem 0.55rem;
    border-radius: 4px;
    background: var(--bg-page);
    border: 1px solid var(--border-color);
    color: var(--text-secondary);
    white-space: nowrap;
    flex-shrink: 0;
  }
  .unit-list-panel {
    display: none !important;
    max-height: 54vh;
  }
  .unit-list-panel.is-mobile-open {
    display: flex !important;
  }
  .mobile-unit-close-btn {
    display: inline-flex;
  }
}

/* LEFT PANEL */
.unit-list-panel {
  padding: 0;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  max-height: 76vh;
}
.unit-panel-head {
  padding: 0.95rem 1rem;
  border-bottom: 1px solid var(--border-color);
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  background: var(--bg-page);
}
.unit-panel-title-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.unit-panel-title-row h2 {
  font-size: 0.9rem;
  font-weight: 800;
  margin: 0;
  color: var(--text-primary);
}
.unit-search-input,
.unit-cat-filter {
  width: 100%;
  padding: 0.42rem 0.65rem;
  border: 1px solid var(--border-input);
  border-radius: 5px;
  background: var(--bg-input);
  color: var(--text-primary);
  font-size: 0.8rem;
}
.unit-cards-scroll {
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  padding: 0.45rem;
  gap: 0.3rem;
}
.unit-pick-item {
  width: 100%;
  text-align: left;
  padding: 0.62rem 0.75rem;
  border-radius: 5px;
  border: 1px solid transparent;
  background: transparent;
  cursor: pointer;
  transition: all 0.14s ease;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}
.unit-pick-item:hover {
  background: var(--bg-page);
  border-color: var(--border-color);
}
.unit-pick-item.active {
  background: var(--color-info-bg);
  border-color: var(--color-info-border);
  box-shadow: inset 3px 0 0 var(--color-primary);
}
.unit-pick-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}
.unit-pick-name {
  font-size: 0.86rem;
  font-weight: 700;
  color: var(--text-primary);
}
.unit-pick-code {
  font-size: 0.69rem;
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 5px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  color: var(--color-primary);
}
.unit-pick-counts {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 0.72rem;
}
.pick-pill {
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 4px;
}
.pick-pill--total {
  background: var(--bg-card);
  color: var(--text-secondary);
  border: 1px solid var(--border-color);
}
.unit-pick-item.active .pick-pill--total {
  background: var(--color-primary);
  color: #fff;
  border-color: var(--color-primary);
}
.pick-sub {
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
}
.sub-stat-inline {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}
.unit-banner-icon {
  color: var(--color-primary);
  flex-shrink: 0;
}
.unit-empty-mini { text-align: center; padding: 1.5rem 0.5rem; font-size: 0.8rem; color: var(--text-muted); }

/* RIGHT PANEL */
.unit-detail-panel {
  padding: 0;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}
.selected-unit-banner {
  padding: 1.1rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  background: var(--bg-page);
}
.selected-unit-title-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.selected-unit-title-row h2 {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 1rem;
  font-weight: 700;
  margin: 0;
  color: var(--text-primary);
}
.unit-code-badge {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 4px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  color: var(--color-primary);
}
.unit-cat-pill {
  font-size: 0.71rem;
  font-weight: 600;
  padding: 2px 7px;
  border-radius: 4px;
  background: var(--color-info-bg);
  color: var(--color-info);
}
.selected-unit-stats {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  font-size: 0.78rem;
  color: var(--text-secondary);
  margin-top: 0.35rem;
}

.room-filter-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 0.65rem;
  align-items: center;
  padding: 0.9rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
}
.room-filter-top,
.room-filter-secondary {
  display: contents;
}
.room-mobile-filter-btn,
.room-mobile-list {
  display: none;
}
.filter-search-wrap { position: relative; flex: 1; min-width: 210px; }
.filter-search-icon {
  position: absolute;
  left: 0.72rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted);
  pointer-events: none;
}
.filter-select {
  padding: 0.5rem 0.75rem;
  border: 1px solid var(--border-input);
  border-radius: var(--radius-md);
  background: var(--bg-input);
  color: var(--text-primary);
  font-size: 0.82rem;
  min-width: 155px;
}

.row-num { color: var(--text-muted); font-size: 0.82rem; font-weight: 600; }
.cat-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.72rem;
  font-weight: 600;
  padding: 2px 7px;
  border-radius: 4px;
  white-space: nowrap;
}
.cat-indoor  { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.cat-outdoor { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
:global(.dark) .cat-indoor  { background: rgba(37, 99, 235, 0.14); color: #93c5fd; border-color: rgba(37, 99, 235, 0.3); }
:global(.dark) .cat-outdoor { background: rgba(16, 185, 129, 0.14); color: #6ee7b7; border-color: rgba(16, 185, 129, 0.3); }
.room-name-val { font-weight: 700; font-size: 0.84rem; color: var(--text-primary); }
.room-notes-sub { font-size: 0.74rem; color: var(--text-muted); margin-top: 2px; }

.action-btn {
  width: 30px;
  height: 30px;
  border-radius: 4px;
  border: 1px solid var(--border-color);
  background: var(--bg-page);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
.action-btn-edit:hover   { background: var(--color-info-bg); color: var(--color-info); border-color: var(--color-info-border); }
.action-btn-toggle:hover { background: var(--color-warning-bg); color: var(--color-warning); border-color: var(--color-warning-border); }
.action-btn-danger:hover { background: var(--color-error-bg); color: var(--color-error); border-color: var(--color-error-border); }

.empty-state { text-align: center; padding: 3rem 1.5rem; }
.empty-icon-wrap { color: var(--text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.5rem; }

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.58);
  backdrop-filter: blur(2px);
  z-index: 220;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}
.modal-card-wide {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px);
  padding: 1.4rem;
  width: 100%;
  max-width: 580px;
  box-shadow: var(--shadow-lg);
}
.modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
.modal-header h2 { font-size: 1.02rem; font-weight: 700; margin: 0; }
.modal-close-btn {
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  border-radius: 4px;
  width: 28px;
  height: 28px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  cursor: pointer;
}
.modal-close-btn:hover { background: var(--bg-hover); color: var(--text-primary); }
.form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0.9rem; }
.col-span-2 { grid-column: span 2; }
.modal-footer-actions { display: flex; justify-content: flex-end; gap: 0.65rem; padding-top: 0.5rem; }
.req { color: var(--color-error); }
@media (max-width: 768px) {
  .room-page-header {
    gap: 0.65rem;
  }
  .room-add-btn {
    padding: 0.48rem 0.85rem;
    font-size: 0.8rem;
  }
  .selected-unit-banner {
    padding: 0.85rem 0.95rem;
  }
  .room-filter-bar {
    flex-direction: column;
    align-items: stretch;
    gap: 0.5rem;
    padding: 0.7rem 0.9rem;
  }
  .room-filter-top {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    width: 100%;
  }
  .filter-search-wrap {
    min-width: 0;
    flex: 1;
  }
  .room-mobile-filter-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    height: 38px;
    padding: 0 0.7rem !important;
    flex-shrink: 0;
    font-weight: 600;
    font-size: 0.78rem;
  }
  .room-mobile-filter-btn.is-open,
  .room-mobile-filter-btn.has-active {
    border-color: var(--color-primary);
    color: var(--color-primary);
    background: rgba(26, 58, 107, 0.06);
  }
  .room-filter-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 17px;
    height: 17px;
    padding: 0 0.25rem;
    border-radius: 4px;
    background: var(--color-primary);
    color: #fff;
    font-size: 0.66rem;
    font-weight: 700;
  }
  .room-filter-secondary {
    display: none;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.5rem;
    padding-top: 0.5rem;
    border-top: 1px dashed var(--border-color);
  }
  .room-filter-secondary.is-mobile-open {
    display: grid;
  }
  .room-filter-select {
    width: 100% !important;
  }
  .room-desktop-table {
    display: none;
  }
  .room-mobile-list {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    padding: 0.75rem 0.9rem;
  }
  .room-mobile-card {
    background: var(--bg-page);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-md);
    padding: 0.78rem 0.85rem;
    display: flex;
    flex-direction: column;
    gap: 0.42rem;
  }
  .rmc-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
  }
  .rmc-title-row {
    display: flex;
    align-items: baseline;
    gap: 0.35rem;
  }
  .rmc-idx {
    font-family: var(--font-mono);
    font-variant-numeric: tabular-nums;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--text-muted);
    flex-shrink: 0;
  }
  .rmc-name {
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0;
    line-height: 1.3;
  }
  .rmc-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.35rem 0.6rem;
    font-size: 0.75rem;
    color: var(--text-muted);
  }
  .rmc-floor {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-weight: 600;
    color: var(--text-secondary);
  }
  .rmc-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.38rem;
    padding-top: 0.42rem;
    border-top: 1px solid var(--border-color);
  }
  .rmc-btn {
    flex: 1 1 auto;
    justify-content: center;
    padding: 0.32rem 0.55rem !important;
    font-size: 0.75rem !important;
  }
  .rmc-btn--danger {
    color: #dc2626;
    border-color: rgba(220,38,38,0.3);
  }
}

@media (max-width: 640px) {
  .room-filter-secondary {
    grid-template-columns: 1fr;
  }
  .form-grid-2 { grid-template-columns: 1fr; }
  .col-span-2 { grid-column: span 1; }
}
</style>
