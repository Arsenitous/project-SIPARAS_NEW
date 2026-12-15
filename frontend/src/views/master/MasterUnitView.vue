<template>
  <div>
    <!-- Page Header -->
    <div class="page-header unit-page-header">
      <div>
        <h1 class="page-title">Unit Operasional</h1>
        <p class="page-subtitle">Kelola data 14 unit operasional YGPKB beserta wilayah ASP.</p>
      </div>
      <button v-if="canEdit" class="btn btn-primary btn-sm unit-add-btn" @click="openCreate">
        <Plus :size="15" :stroke-width="1.75" />
        <span>Tambah Unit</span>
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="card unit-filter-card" style="margin-bottom:1rem;">
      <div class="unit-filter-bar">
        <div class="unit-filter-top">
          <div class="filter-search-wrap">
            <Search :size="15" :stroke-width="1.75" class="filter-search-icon" />
            <input v-model="search" type="text" class="form-input" style="padding-left:2.35rem;" placeholder="Cari kode atau nama unit..." @input="onSearch" />
          </div>
          <button
            type="button"
            class="btn btn-outline btn-sm unit-mobile-filter-btn"
            :class="{ 'is-open': showMobileFilter, 'has-active': activeUnitFilterCount > 0 }"
            @click="showMobileFilter = !showMobileFilter"
          >
            <Filter :size="14" :stroke-width="1.75" />
            <span>Filter</span>
            <span v-if="activeUnitFilterCount > 0" class="mobile-filter-dot tabular-nums">{{ activeUnitFilterCount }}</span>
          </button>
        </div>

        <div class="unit-filter-secondary" :class="{ 'is-mobile-open': showMobileFilter }">
          <SearchableSelect
            v-model="filterCategory"
            :options="categoryFilterOptions"
            size="sm"
            empty-reset-value=""
            :show-error-message="false"
            menu-min-width="185px"
            class="unit-filter-select"
            style="width:175px;"
            placeholder="Semua Kategori"
            no-data-text="Kategori tidak ada"
            @change="onSearch"
          />
          <SearchableSelect
            v-model="filterTerritory"
            :options="territoryFilterOptions"
            size="sm"
            empty-reset-value=""
            :show-error-message="false"
            menu-min-width="165px"
            class="unit-filter-select"
            style="width:160px;"
            placeholder="Semua Wilayah"
            no-data-text="Wilayah tidak ada"
            @change="onSearch"
          />
          <button class="btn btn-outline btn-sm filter-refresh-btn" @click="reset">
            <RotateCcw :size="14" :stroke-width="1.75" />
            <span>Atur Ulang</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Table (Desktop) & Card List (Mobile) -->
    <div class="card unit-list-card">
      <div v-if="masterStore.isLoading" style="padding:3rem 0;">
        <div class="skeleton" style="height:300px;border-radius:6px;"></div>
      </div>
      <div v-else-if="filtered.length === 0" class="empty-state">
        <div class="empty-icon-wrap"><Building2 :size="30" :stroke-width="1.5" /></div>
        <p style="font-weight:700;color:var(--text-secondary);">Tidak ada unit ditemukan</p>
        <p style="color:var(--text-muted);font-size:0.84rem;margin-top:0.3rem;">Coba ubah kata kunci pencarian atau filter.</p>
      </div>
      <template v-else>
        <div class="table-wrapper unit-desktop-table">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:50px;">#</th>
              <th class="sortable" style="width:140px;" @click="toggleSort('unit_code')" title="Urutkan Kode Unit">
                Kode Unit
                <span class="sort-icon" :class="{ active: sortBy === 'unit_code' }">
                  <ArrowUp v-if="sortBy === 'unit_code' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'unit_code' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" @click="toggleSort('name')" title="Urutkan Nama Unit A-Z">
                Nama Unit
                <span class="sort-icon" :class="{ active: sortBy === 'name' }">
                  <ArrowUp v-if="sortBy === 'name' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'name' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" style="width:160px;" @click="toggleSort('category')" title="Urutkan Kategori">
                Kategori
                <span class="sort-icon" :class="{ active: sortBy === 'category' }">
                  <ArrowUp v-if="sortBy === 'category' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'category' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th class="sortable" style="width:160px;" @click="toggleSort('asp_territory')" title="Urutkan Wilayah ASP">
                Wilayah ASP
                <span class="sort-icon" :class="{ active: sortBy === 'asp_territory' }">
                  <ArrowUp v-if="sortBy === 'asp_territory' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                  <ArrowDown v-else-if="sortBy === 'asp_territory' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                  <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                </span>
              </th>
              <th style="width:100px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(unit, idx) in paginatedUnits" :key="unit.id">
              <td class="row-num tabular-nums">{{ pageStart + idx }}</td>
              <td><span class="unit-code-badge tabular-nums">{{ unit.unit_code }}</span></td>
              <td class="unit-name-cell">{{ unit.name }}</td>
              <td><span class="badge badge-info" style="font-size:0.72rem;">{{ unit.category }}</span></td>
              <td>
                <span v-if="unit.asp_territory" class="territory-tag">{{ unit.asp_territory }}</span>
                <span v-else class="text-muted">—</span>
              </td>
              <td>
                <div style="display:flex;gap:0.35rem;">
                  <button v-if="canEdit" class="action-btn action-btn-edit" @click="openEdit(unit)" title="Edit unit">
                    <Pencil :size="14" :stroke-width="1.75" />
                  </button>
                  <button v-if="canDelete" class="action-btn action-btn-danger" @click="handleDelete(unit)" title="Hapus unit">
                    <Trash2 :size="14" :stroke-width="1.75" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Card List -->
      <div class="unit-mobile-list">
        <article v-for="(unit, idx) in paginatedUnits" :key="`mu-${unit.id}`" class="unit-mobile-card">
          <div class="umc-top">
            <div class="umc-title-wrap">
              <span class="umc-idx tabular-nums">#{{ pageStart + idx }}</span>
              <span class="unit-code-badge tabular-nums">{{ unit.unit_code }}</span>
              <h3 class="umc-name">{{ unit.name }}</h3>
            </div>
          </div>
          <div class="umc-tags">
            <span class="badge badge-info" style="font-size:0.72rem;">{{ unit.category }}</span>
            <span v-if="unit.asp_territory" class="territory-tag">ASP: {{ unit.asp_territory }}</span>
          </div>
          <div v-if="canEdit || canDelete" class="umc-actions">
            <button v-if="canEdit" type="button" class="btn btn-outline btn-sm umc-btn" @click="openEdit(unit)">
              <Pencil :size="13" :stroke-width="1.75" />
              <span>Edit</span>
            </button>
            <button v-if="canDelete" type="button" class="btn btn-outline btn-sm umc-btn umc-btn--danger" @click="handleDelete(unit)">
              <Trash2 :size="13" :stroke-width="1.75" />
              <span>Hapus</span>
            </button>
          </div>
        </article>
      </div>
      </template>
      <!-- Pagination -->
      <TablePagination
        v-if="!masterStore.isLoading && totalItems > 0"
        v-model:current-page="currentPage"
        v-model:per-page="perPage"
        :total-items="totalItems"
        :page-start="pageStart"
        :page-end="pageEnd"
        :total-pages="totalPages"
        item-label="unit"
        :extra-info="extraInfoText"
      />
    </div>

    <!-- ── Modal Form ── -->
    <transition name="modal">
      <div v-if="showModal" class="modal-overlay">
        <div class="modal-card-wide">
          <div class="modal-header">
            <h2>{{ isEditing ? 'Edit Unit' : 'Tambah Unit Baru' }}</h2>
            <button type="button" class="modal-close-btn" @click="closeModal" aria-label="Tutup">
              <X :size="15" :stroke-width="1.75" />
            </button>
          </div>

          <form @submit.prevent="submitForm" style="display:flex;flex-direction:column;gap:1rem;">
            <div class="form-grid-2">
              <div>
                <label class="form-label">Kode Unit <span class="req">*</span></label>
                <input v-model="form.unit_code" type="text" class="form-input" placeholder="Cth: TK-1, SD-1" maxlength="30" required />
                <p class="form-hint">Format singkat tanpa spasi. Cth: TK-1</p>
              </div>
              <div>
                <label class="form-label">Nama Unit <span class="req">*</span></label>
                <input v-model="form.name" type="text" class="form-input" placeholder="Cth: TK 1, SD 1" maxlength="100" required />
              </div>
              <div>
                <label class="form-label">Kategori <span class="req">*</span></label>
                <SearchableSelect
                  v-model="form.category"
                  :options="categorySelectOptions"
                  placeholder="— Ketik atau pilih Kategori —"
                  no-data-text="Kategori tidak ditemukan"
                  required
                />
              </div>
              <div>
                <label class="form-label">Wilayah ASP</label>
                <SearchableSelect
                  v-model="form.asp_territory"
                  :options="territorySelectOptions"
                  empty-reset-value=""
                  placeholder="— Ketik atau pilih Wilayah —"
                  no-data-text="Wilayah tidak ditemukan"
                />
                <p class="form-hint">Wilayah operasional ASP yang menangani unit ini</p>
              </div>
            </div>

            <div class="modal-footer-actions">
              <button type="button" class="btn btn-outline" @click="closeModal" :disabled="masterStore.isSubmitting">Batal</button>
              <button type="submit" class="btn btn-primary" :disabled="masterStore.isSubmitting">
                <span v-if="masterStore.isSubmitting" class="spinner"></span>
                {{ masterStore.isSubmitting ? 'Menyimpan...' : (isEditing ? 'Simpan Perubahan' : 'Tambah Unit') }}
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
  Plus, Search, Filter, RotateCcw, Building2,
  ArrowUp, ArrowDown, ArrowUpDown, Pencil, Trash2, X,
} from 'lucide-vue-next';
import { useMasterStore } from '@/stores/master';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';
import { useTableControls } from '@/composables/useTableControls';
import TablePagination from '@/components/TablePagination.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';

const categorySelectOptions = [
  { value: 'persekolahan', label: 'Persekolahan' },
  { value: 'yayasan', label: 'Yayasan' },
  { value: 'perguruan_tinggi', label: 'Perguruan Tinggi' },
];
const categoryFilterOptions = [
  { value: '', label: 'Semua Kategori' },
  ...categorySelectOptions,
];
const territoryList = [
  { value: 'kota', label: 'Kota' },
  { value: 'regu', label: 'Regu' },
  { value: 'kubu_raya', label: 'Kubu Raya' },
  { value: 'ibc', label: 'IBC' },
  { value: 'itbss', label: 'ITBSS' },
];
const territoryFilterOptions = [
  { value: '', label: 'Semua Wilayah' },
  ...territoryList,
];
const territorySelectOptions = [
  { value: '', label: '— Tidak ada —', keywords: 'tidak ada kosong' },
  ...territoryList,
];

const masterStore = useMasterStore();
const authStore   = useAuthStore();
const toast       = useToast();
const { confirm } = useConfirm();

const search           = ref('');
const filterCategory   = ref('');
const filterTerritory  = ref('');
const showMobileFilter = ref(false);
const activeUnitFilterCount = computed(() => (filterCategory.value ? 1 : 0) + (filterTerritory.value ? 1 : 0));
const showModal        = ref(false);
const isEditing       = ref(false);
const editingId       = ref(null);

const FORM_DEFAULT = { unit_code: '', name: '', category: '', asp_territory: '' };
const form = ref({ ...FORM_DEFAULT });

const canEdit   = computed(() => ['superadmin', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role));
const canDelete = computed(() => ['superadmin', 'admin_sarpras'].includes(authStore.user?.role));

const filtered = computed(() => {
  const q = search.value.toLowerCase();
  return masterStore.units.filter(u => {
    const matchSearch = !q || u.name?.toLowerCase().includes(q) || u.unit_code?.toLowerCase().includes(q);
    const matchCat = !filterCategory.value || u.category === filterCategory.value;
    const matchTerr = !filterTerritory.value || u.asp_territory === filterTerritory.value;
    return matchSearch && matchCat && matchTerr;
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
  paginatedItems: paginatedUnits,
  toggleSort,
} = useTableControls(filtered, {
  defaultSortBy: 'name',
  defaultSortDir: 'asc',
  defaultPerPage: 25,
  resetWatchers: [search, filterCategory, filterTerritory],
});

const extraInfoText = computed(() =>
  filtered.value.length < masterStore.units.length
    ? `(total ${masterStore.units.length} unit)`
    : ''
);

function onSearch() { /* reactive */ }

function reset() {
  search.value = '';
  filterCategory.value = '';
  filterTerritory.value = '';
  masterStore.fetchUnits();
}

function openCreate() {
  isEditing.value = false;
  editingId.value = null;
  form.value = { ...FORM_DEFAULT };
  showModal.value = true;
}

function openEdit(unit) {
  isEditing.value = true;
  editingId.value = unit.id;
  form.value = {
    unit_code:     unit.unit_code     || '',
    name:          unit.name          || '',
    category:      unit.category      || '',
    asp_territory: unit.asp_territory || '',
  };
  showModal.value = true;
}

function closeModal() { showModal.value = false; }

async function submitForm() {
  try {
    if (isEditing.value) {
      await masterStore.updateUnit(editingId.value, form.value);
      toast.success('Unit berhasil diperbarui.');
    } else {
      await masterStore.createUnit(form.value);
      toast.success('Unit baru berhasil ditambahkan!');
    }
    closeModal();
    masterStore.fetchUnits();
  } catch (e) {
    const msg = e?.errors ? Object.values(e.errors).flat().join(', ') : (e?.message || 'Gagal menyimpan unit.');
    toast.error(msg, 'Kesalahan');
  }
}

async function handleDelete(unit) {
  const ok = await confirm({
    title: `Hapus Unit: ${unit.name}`,
    message: `Yakin ingin menghapus unit "${unit.name}" (${unit.unit_code})? Tindakan ini tidak dapat dibatalkan.`,
    confirmLabel: 'Ya, Hapus',
    type: 'danger',
  });
  if (!ok) return;
  try {
    await masterStore.deleteUnit(unit.id);
    toast.success(`Unit "${unit.name}" berhasil dihapus.`);
  } catch (e) {
    toast.error(e?.message || 'Gagal menghapus unit.');
  }
}

onMounted(() => masterStore.fetchUnits());
</script>

<style scoped>
.unit-filter-bar { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
.unit-filter-top,
.unit-filter-secondary { display: contents; }
.unit-mobile-filter-btn,
.unit-mobile-list { display: none; }
.filter-search-wrap { position: relative; flex: 1; min-width: 200px; }
.filter-search-icon { position: absolute; left: 0.72rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); pointer-events: none; }

.filter-select {
  height: 42px; width: auto; min-width: 140px;
  padding: 0 2.25rem 0 0.875rem;
  font-size: 0.875rem; font-family: inherit;
  background: var(--bg-input);
  border: 1.5px solid var(--border-input);
  border-radius: var(--radius-md);
  color: var(--text-primary);
  outline: none; cursor: pointer; appearance: none; flex-shrink: 0;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
  background-repeat: no-repeat; background-position: right 0.625rem center;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.filter-select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 3px rgba(26,58,107,0.1); }

.filter-refresh-btn { height: 36px; padding: 0 0.85rem; display: inline-flex; align-items: center; gap: 0.375rem; font-size: 0.8125rem; white-space: nowrap; flex-shrink: 0; }

.unit-code-badge {
  font-family: var(--font-mono); font-variant-numeric: tabular-nums; font-size: 0.78rem; font-weight: 700;
  color: var(--color-primary); background: rgba(26,58,107,0.07);
  padding: 0.16rem 0.45rem; border-radius: 4px; white-space: nowrap;
}
:global(.dark) .unit-code-badge { color: #93c5fd; background: rgba(59, 130, 246, 0.15); }
.unit-name-cell  { font-weight: 600; font-size: 0.84rem; }
.row-num         { font-size: 0.8rem; color: var(--text-muted); text-align: center; }
.territory-tag   { display: inline-block; font-size: 0.72rem; font-weight: 600; background: var(--color-info-bg); color: var(--color-info); border: 1px solid var(--color-info-border); border-radius: 4px; padding: 0.12rem 0.5rem; text-transform: capitalize; }
.text-muted      { color: var(--text-muted); font-size: 0.8rem; }
.empty-state     { text-align: center; padding: 3rem 1rem; }
.empty-icon-wrap { color: var(--text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.5rem; }
.table-footer    { padding: 0.75rem 1rem; font-size: 0.8rem; color: var(--text-muted); border-top: 1px solid var(--border-color); }

.btn-danger-ghost { background: var(--color-error-bg, #fef2f2); color: var(--color-error, #dc2626); border: 1px solid var(--color-error-border, #fecaca); }
.btn-danger-ghost:hover:not(:disabled) { background: var(--color-error, #dc2626); color: #fff; }

/* Modal */
.modal-overlay   { position: fixed; inset: 0; background: rgba(15,23,42,0.58); backdrop-filter: blur(2px); z-index: 900; display: flex; align-items: center; justify-content: center; padding: 1rem; }
.modal-card-wide { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg, 6px); padding: 1.5rem; width: 100%; max-width: 520px; box-shadow: 0 20px 50px rgba(0,0,0,0.22); max-height: 90vh; overflow-y: auto; }
.modal-header    { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.1rem; }
.modal-header h2 { font-size: 1.05rem; font-weight: 700; color: var(--text-primary); }
.modal-close-btn { width: 28px; height: 28px; border: 1px solid var(--border-color); background: var(--bg-page); border-radius: 4px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--text-muted); }
.modal-close-btn:hover { background: var(--bg-hover); color: var(--text-primary); }
.modal-footer-actions { display: flex; justify-content: flex-end; gap: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--border-color); margin-top: 0.25rem; }

.form-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
.req  { color: var(--color-error); }
.form-hint { font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem; }

.spinner { width: 14px; height: 14px; border: 2px solid rgba(255,255,255,0.3); border-top-color: #fff; border-radius: 50%; animation: spin 0.7s linear infinite; display: inline-block; margin-right: 0.375rem; }
@keyframes spin { to { transform: rotate(360deg); } }

.modal-enter-active { animation: modal-in 0.25s cubic-bezier(0.34,1.56,0.64,1); }
.modal-leave-active { animation: modal-out 0.18s ease forwards; }
@keyframes modal-in  { from { opacity: 0; transform: scale(0.9) translateY(16px); } to { opacity: 1; transform: none; } }
@keyframes modal-out { from { opacity: 1; } to { opacity: 0; transform: scale(0.94); } }

@media (max-width: 768px) {
  .unit-page-header { gap: 0.65rem; }
  .unit-add-btn { padding: 0.48rem 0.85rem; font-size: 0.8rem; }
  .unit-filter-card { padding: 0.75rem 0.85rem !important; margin-bottom: 0.85rem !important; }
  .unit-filter-bar { flex-direction: column; align-items: stretch; gap: 0.55rem; }
  .unit-filter-top { display: flex; align-items: center; gap: 0.5rem; width: 100%; }
  .filter-search-wrap { min-width: 0; flex: 1; }
  .unit-mobile-filter-btn {
    display: inline-flex; align-items: center; gap: 0.35rem;
    height: 38px; padding: 0 0.7rem !important; flex-shrink: 0;
    font-weight: 600; font-size: 0.78rem;
  }
  .unit-mobile-filter-btn.is-open,
  .unit-mobile-filter-btn.has-active {
    border-color: var(--color-primary); color: var(--color-primary); background: rgba(26, 58, 107, 0.06);
  }
  .mobile-filter-dot {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 17px; height: 17px; padding: 0 0.25rem; border-radius: 4px;
    background: var(--color-primary); color: #fff; font-size: 0.66rem; font-weight: 700;
  }
  .unit-filter-secondary {
    display: none; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.5rem;
    padding-top: 0.55rem; border-top: 1px dashed var(--border-color);
  }
  .unit-filter-secondary.is-mobile-open { display: grid; }
  .unit-filter-select { width: 100% !important; }
  .filter-refresh-btn { grid-column: 1 / -1; width: 100%; justify-content: center; height: 36px; font-size: 0.8rem; }
  .unit-list-card { padding: 0.75rem !important; }
  .unit-desktop-table { display: none; }
  .unit-mobile-list { display: flex; flex-direction: column; gap: 0.6rem; }
  .unit-mobile-card {
    background: var(--bg-page); border: 1px solid var(--border-color); border-radius: var(--radius-md);
    padding: 0.8rem 0.85rem; display: flex; flex-direction: column; gap: 0.45rem;
  }
  .umc-title-wrap { display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; }
  .umc-idx { font-family: var(--font-mono); font-variant-numeric: tabular-nums; font-size: 0.72rem; font-weight: 700; color: var(--text-muted); }
  .umc-name { font-size: 0.9rem; font-weight: 700; color: var(--text-primary); margin: 0; }
  .umc-tags { display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; }
  .umc-actions { display: flex; gap: 0.4rem; padding-top: 0.42rem; border-top: 1px solid var(--border-color); }
  .umc-btn { flex: 1 1 auto; justify-content: center; padding: 0.34rem 0.55rem !important; font-size: 0.76rem !important; }
  .umc-btn--danger { color: #dc2626; border-color: rgba(220,38,38,0.3); }
  .modal-card-wide { padding: 1.25rem; }
}
@media (max-width: 640px) {
  .unit-filter-secondary { grid-template-columns: 1fr; }
}
@media (max-width: 520px) {
  .form-grid-2 { grid-template-columns: 1fr; }
}
</style>
