<template>
  <div>
    <!-- Page Header -->
    <div class="page-header vendor-page-header">
      <div>
        <h1 class="page-title">Mitra Vendor</h1>
        <p class="page-subtitle">Kelola data rekanan / vendor untuk pengadaan barang dan jasa.</p>
      </div>
      <button v-if="canEdit" class="btn btn-primary btn-sm vendor-add-btn" @click="openCreate">
        <Plus :size="15" :stroke-width="1.75" />
        <span>Tambah Vendor</span>
      </button>
    </div>

    <!-- Stats Cards (Interaktif Filter Status) -->
    <div class="vendor-stats-strip">
      <button
        type="button"
        class="vstat-cell vstat-cell--navy"
        :class="{ 'is-active': filterStatus === '' }"
        @click="filterStatus = ''"
        title="Tampilkan semua vendor"
      >
        <div class="vstat-top">
          <span class="vstat-dot dot-navy"></span>
          <span class="vstat-label">Total Vendor</span>
          <span class="icon-tint-box icon-tint--navy vstat-icon-box">
            <Building2 :size="14" :stroke-width="1.75" />
          </span>
        </div>
        <div class="vstat-num tabular-nums">{{ masterStore.vendors.length }}</div>
      </button>
      <button
        type="button"
        class="vstat-cell vstat-cell--success"
        :class="{ 'is-active': filterStatus === '1' }"
        @click="filterStatus = filterStatus === '1' ? '' : '1'"
        title="Filter vendor aktif"
      >
        <div class="vstat-top">
          <span class="vstat-dot dot-green"></span>
          <span class="vstat-label">Aktif</span>
          <span class="icon-tint-box icon-tint--success vstat-icon-box">
            <CheckCircle2 :size="14" :stroke-width="1.75" />
          </span>
        </div>
        <div class="vstat-num tabular-nums">{{ activeCount }}</div>
      </button>
      <button
        type="button"
        class="vstat-cell vstat-cell--danger"
        :class="{ 'is-active': filterStatus === '0' }"
        @click="filterStatus = filterStatus === '0' ? '' : '0'"
        title="Filter vendor nonaktif"
      >
        <div class="vstat-top">
          <span class="vstat-dot dot-red"></span>
          <span class="vstat-label">Nonaktif</span>
          <span class="icon-tint-box icon-tint--danger vstat-icon-box">
            <Ban :size="14" :stroke-width="1.75" />
          </span>
        </div>
        <div class="vstat-num tabular-nums">{{ inactiveCount }}</div>
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="card vendor-filter-card" style="margin-bottom:1rem;">
      <div class="vendor-filter-bar">
        <div class="vendor-filter-top">
          <div class="filter-search-wrap">
            <Search :size="15" :stroke-width="1.75" class="filter-search-icon" />
            <input v-model="search" type="text" class="form-input" style="padding-left:2.35rem;" placeholder="Cari nama vendor, spesialisasi, atau PIC..." />
          </div>
          <button
            type="button"
            class="btn btn-outline btn-sm vendor-mobile-filter-btn"
            :class="{ 'is-open': showMobileFilter, 'has-active': filterStatus !== '' }"
            @click="showMobileFilter = !showMobileFilter"
          >
            <Filter :size="14" :stroke-width="1.75" />
            <span>Filter</span>
            <span v-if="filterStatus !== ''" class="mobile-filter-dot tabular-nums">1</span>
          </button>
        </div>
        <div class="vendor-filter-secondary" :class="{ 'is-mobile-open': showMobileFilter }">
          <SearchableSelect
            v-model="filterStatus"
            :options="vendorStatusFilterOptions"
            size="sm"
            empty-reset-value=""
            :show-error-message="false"
            menu-min-width="165px"
            class="vendor-filter-select"
            style="width:155px;"
            placeholder="Semua Status"
            no-data-text="Status tidak ada"
          />
          <button class="btn btn-outline btn-sm filter-refresh-btn" @click="reset">
            <RotateCcw :size="14" :stroke-width="1.75" />
            <span>Atur Ulang</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Table (Desktop) & Card List (Mobile) -->
    <div class="card vendor-list-card">
      <div v-if="masterStore.isLoading" style="padding:3rem 0;">
        <div class="skeleton" style="height:300px;border-radius:6px;"></div>
      </div>
      <div v-else-if="filtered.length === 0" class="empty-state">
        <div class="empty-icon-wrap"><Building2 :size="30" :stroke-width="1.5" /></div>
        <p style="font-weight:700;color:var(--text-secondary);">Tidak ada vendor ditemukan</p>
        <p style="color:var(--text-muted);font-size:0.84rem;margin-top:0.3rem;">Coba ubah kata kunci atau tambah vendor baru.</p>
      </div>
      <template v-else>
        <!-- Desktop Table -->
        <div class="table-wrapper vendor-desktop-table">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:40px;">#</th>
                <th class="sortable" style="width:230px;" @click="toggleSort('name')" title="Urutkan Nama Vendor A-Z">
                  Nama Vendor
                  <span class="sort-icon" :class="{ active: sortBy === 'name' }">
                    <ArrowUp v-if="sortBy === 'name' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'name' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="width:160px;" @click="toggleSort('pic_name')" title="Urutkan PIC">
                  PIC
                  <span class="sort-icon" :class="{ active: sortBy === 'pic_name' }">
                    <ArrowUp v-if="sortBy === 'pic_name' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'pic_name' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="width:150px;" @click="toggleSort('phone')" title="Urutkan Telepon">
                  Telepon
                  <span class="sort-icon" :class="{ active: sortBy === 'phone' }">
                    <ArrowUp v-if="sortBy === 'phone' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'phone' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="width:200px;" @click="toggleSort('specialty')" title="Urutkan Spesialisasi">
                  Spesialisasi
                  <span class="sort-icon" :class="{ active: sortBy === 'specialty' }">
                    <ArrowUp v-if="sortBy === 'specialty' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'specialty' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="width:120px;" @click="toggleSort('is_active')" title="Urutkan Status">
                  Status
                  <span class="sort-icon" :class="{ active: sortBy === 'is_active' }">
                    <ArrowUp v-if="sortBy === 'is_active' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'is_active' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th style="width:110px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(vendor, idx) in paginatedVendors" :key="vendor.id">
                <td class="row-num tabular-nums">{{ pageStart + idx }}</td>
                <td>
                  <p class="vendor-name">{{ vendor.name }}</p>
                  <p v-if="vendor.address" class="vendor-address">{{ vendor.address }}</p>
                </td>
                <td class="vendor-pic">{{ vendor.pic_name || '—' }}</td>
                <td class="vendor-phone tabular-nums">{{ vendor.phone || '—' }}</td>
                <td><span v-if="vendor.specialty" class="specialty-tag">{{ vendor.specialty }}</span><span v-else class="text-muted">—</span></td>
                <td>
                  <span :class="['badge', vendor.is_active ? 'badge-success' : 'badge-error']">
                    {{ vendor.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td>
                  <div style="display:flex;gap:0.35rem;">
                    <button v-if="canEdit" class="action-btn action-btn-edit" @click="openEdit(vendor)" title="Edit vendor">
                      <Pencil :size="14" :stroke-width="1.75" />
                    </button>
                    <button v-if="canEdit" :class="['action-btn', vendor.is_active ? 'action-btn-warning' : 'action-btn-success']" @click="handleToggle(vendor)" :title="vendor.is_active ? 'Nonaktifkan' : 'Aktifkan'">
                      <XCircle v-if="vendor.is_active" :size="14" :stroke-width="1.75" />
                      <Check v-else :size="14" :stroke-width="1.75" />
                    </button>
                    <button v-if="canDelete" class="action-btn action-btn-danger" @click="handleDelete(vendor)" title="Hapus vendor">
                      <Trash2 :size="14" :stroke-width="1.75" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Mobile Card List -->
        <div class="vendor-mobile-list">
          <article v-for="(vendor, idx) in paginatedVendors" :key="`m-${vendor.id}`" class="vendor-mobile-card">
            <div class="vmc-head">
              <div class="vmc-title-wrap">
                <span class="vmc-index tabular-nums">#{{ pageStart + idx }}</span>
                <h3 class="vmc-name">{{ vendor.name }}</h3>
              </div>
              <span :class="['badge', vendor.is_active ? 'badge-success' : 'badge-error']">
                {{ vendor.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>

            <div v-if="vendor.specialty" class="vmc-specialty-wrap">
              <span class="specialty-tag">{{ vendor.specialty }}</span>
            </div>

            <div class="vmc-meta-grid">
              <div class="vmc-meta-item">
                <span class="vmc-meta-label">PIC</span>
                <span class="vmc-meta-val">{{ vendor.pic_name || '—' }}</span>
              </div>
              <div class="vmc-meta-item">
                <span class="vmc-meta-label">Telepon</span>
                <span class="vmc-meta-val vmc-phone tabular-nums">{{ vendor.phone || '—' }}</span>
              </div>
            </div>

            <p v-if="vendor.address" class="vmc-address">
              <MapPin :size="12" :stroke-width="1.75" />
              <span>{{ vendor.address }}</span>
            </p>

            <div v-if="canEdit || canDelete" class="vmc-actions">
              <button v-if="canEdit" type="button" class="btn btn-outline btn-sm vmc-btn" @click="openEdit(vendor)">
                <Pencil :size="13" :stroke-width="1.75" />
                <span>Edit</span>
              </button>
              <button
                v-if="canEdit"
                type="button"
                class="btn btn-outline btn-sm vmc-btn"
                :class="vendor.is_active ? 'vmc-btn--warn' : 'vmc-btn--ok'"
                @click="handleToggle(vendor)"
              >
                <Pause v-if="vendor.is_active" :size="13" :stroke-width="1.75" />
                <Play v-else :size="13" :stroke-width="1.75" />
                <span>{{ vendor.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
              </button>
              <button v-if="canDelete" type="button" class="btn btn-outline btn-sm vmc-btn vmc-btn--danger" @click="handleDelete(vendor)" title="Hapus vendor">
                <Trash2 :size="13" :stroke-width="1.75" />
                <span>Hapus</span>
              </button>
            </div>
          </article>
        </div>
      </template>
      <TablePagination
        v-if="!masterStore.isLoading && totalItems > 0"
        v-model:current-page="currentPage"
        v-model:per-page="perPage"
        :total-items="totalItems"
        :page-start="pageStart"
        :page-end="pageEnd"
        :total-pages="totalPages"
        item-label="vendor"
        :extra-info="extraInfoText"
      />
    </div>

    <!-- ── Modal Form ── -->
    <transition name="modal">
      <div v-if="showModal" class="modal-overlay">
        <div class="modal-card-wide">
          <div class="modal-header">
            <h2>{{ isEditing ? 'Edit Vendor' : 'Tambah Vendor Baru' }}</h2>
            <button type="button" class="modal-close-btn" @click="closeModal" aria-label="Tutup">
              <X :size="15" :stroke-width="1.75" />
            </button>
          </div>

          <form @submit.prevent="submitForm" style="display:flex;flex-direction:column;gap:1rem;">
            <div class="form-grid-2">
              <div class="col-span-2">
                <label class="form-label">Nama Vendor / Perusahaan <span class="req">*</span></label>
                <input v-model="form.name" type="text" class="form-input" placeholder="PT. / CV. ..." maxlength="150" required />
              </div>
              <div>
                <label class="form-label">Nama PIC</label>
                <input v-model="form.pic_name" type="text" class="form-input" placeholder="Nama penanggung jawab" maxlength="100" />
              </div>
              <div>
                <label class="form-label">No. Telepon</label>
                <input v-model="form.phone" type="text" class="form-input" placeholder="08xx-xxxx-xxxx" maxlength="40" />
              </div>
              <div>
                <label class="form-label">Email</label>
                <input v-model="form.email" type="email" class="form-input" placeholder="vendor@email.com" maxlength="100" />
              </div>
              <div>
                <label class="form-label">Spesialisasi</label>
                <input v-model="form.specialty" type="text" class="form-input" placeholder="Cth: Elektronik, Konstruksi" maxlength="100" />
              </div>
              <div class="col-span-2">
                <label class="form-label">Alamat</label>
                <textarea v-model="form.address" class="form-input form-textarea" placeholder="Alamat lengkap vendor..." rows="2" maxlength="500"></textarea>
              </div>
              <div v-if="isEditing" class="col-span-2">
                <label class="form-label">Status</label>
                <div style="display:flex;gap:0.65rem;margin-top:0.25rem;">
                  <label class="radio-option" :class="{ active: form.is_active }">
                    <input type="radio" :value="true" v-model="form.is_active" />
                    <span class="status-dot dot-green"></span>
                    <span>Aktif</span>
                  </label>
                  <label class="radio-option" :class="{ active: !form.is_active }">
                    <input type="radio" :value="false" v-model="form.is_active" />
                    <span class="status-dot dot-red"></span>
                    <span>Nonaktif</span>
                  </label>
                </div>
              </div>
            </div>

            <div class="modal-footer-actions">
              <button type="button" class="btn btn-outline" @click="closeModal" :disabled="masterStore.isSubmitting">Batal</button>
              <button type="submit" class="btn btn-primary" :disabled="masterStore.isSubmitting">
                <span v-if="masterStore.isSubmitting" class="spinner"></span>
                {{ masterStore.isSubmitting ? 'Menyimpan...' : (isEditing ? 'Simpan Perubahan' : 'Tambah Vendor') }}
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
  Plus, Building2, CheckCircle2, Ban, Search, Filter, RotateCcw,
  ArrowUp, ArrowDown, ArrowUpDown, Pencil, XCircle, Check, Trash2,
  MapPin, Pause, Play, X,
} from 'lucide-vue-next';
import { useMasterStore } from '@/stores/master';
import { useAuthStore }   from '@/stores/auth';
import { useToast }       from '@/composables/useToast';
import { useConfirm }     from '@/composables/useConfirm';
import { useTableControls } from '@/composables/useTableControls';
import TablePagination    from '@/components/TablePagination.vue';
import SearchableSelect   from '@/components/SearchableSelect.vue';

const vendorStatusFilterOptions = [
  { value: '', label: 'Semua Status' },
  { value: '1', label: 'Aktif', keywords: 'aktif ya' },
  { value: '0', label: 'Nonaktif', keywords: 'nonaktif tidak' },
];

const masterStore = useMasterStore();
const authStore   = useAuthStore();
const toast       = useToast();
const { confirm } = useConfirm();

const search           = ref('');
const filterStatus     = ref('');
const showMobileFilter = ref(false);
const showModal        = ref(false);
const isEditing    = ref(false);
const editingId    = ref(null);

const FORM_DEFAULT = { name: '', pic_name: '', phone: '', email: '', address: '', specialty: '', is_active: true };
const form = ref({ ...FORM_DEFAULT });

const canEdit   = computed(() => ['superadmin', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role));
const canDelete = computed(() => ['superadmin', 'admin_sarpras'].includes(authStore.user?.role));
const activeCount   = computed(() => masterStore.vendors.filter(v => v.is_active).length);
const inactiveCount = computed(() => masterStore.vendors.filter(v => !v.is_active).length);

const filtered = computed(() => {
  const q = search.value.toLowerCase();
  return masterStore.vendors.filter(v => {
    const matchSearch = !q || v.name?.toLowerCase().includes(q) || v.pic_name?.toLowerCase().includes(q) || v.specialty?.toLowerCase().includes(q);
    const matchStatus = filterStatus.value === '' || String(Number(v.is_active)) === filterStatus.value;
    return matchSearch && matchStatus;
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
  paginatedItems: paginatedVendors,
  toggleSort,
} = useTableControls(filtered, {
  defaultSortBy: 'name',
  defaultSortDir: 'asc',
  defaultPerPage: 25,
  resetWatchers: [search, filterStatus],
  sorters: {
    is_active: (a, b) => Number(b.is_active) - Number(a.is_active),
  },
});

const extraInfoText = computed(() =>
  filtered.value.length < masterStore.vendors.length
    ? `(total ${masterStore.vendors.length} vendor)`
    : ''
);

function reset() {
  search.value = '';
  filterStatus.value = '';
  masterStore.fetchVendors();
}

function openCreate() {
  isEditing.value = false;
  editingId.value = null;
  form.value = { ...FORM_DEFAULT };
  showModal.value = true;
}

function openEdit(vendor) {
  isEditing.value = true;
  editingId.value = vendor.id;
  form.value = {
    name:      vendor.name      || '',
    pic_name:  vendor.pic_name  || '',
    phone:     vendor.phone     || '',
    email:     vendor.email     || '',
    address:   vendor.address   || '',
    specialty: vendor.specialty || '',
    is_active: vendor.is_active ?? true,
  };
  showModal.value = true;
}

function closeModal() { showModal.value = false; }

async function submitForm() {
  try {
    if (isEditing.value) {
      await masterStore.updateVendor(editingId.value, form.value);
      toast.success('Vendor berhasil diperbarui.');
    } else {
      await masterStore.createVendor(form.value);
      toast.success('Vendor baru berhasil ditambahkan!');
    }
    closeModal();
    masterStore.fetchVendors();
  } catch (e) {
    const msg = e?.errors ? Object.values(e.errors).flat().join(', ') : (e?.message || 'Gagal menyimpan vendor.');
    toast.error(msg, 'Kesalahan');
  }
}

async function handleToggle(vendor) {
  try {
    await masterStore.toggleVendorActive(vendor.id);
    const label = !vendor.is_active ? 'diaktifkan' : 'dinonaktifkan';
    toast.success(`Vendor "${vendor.name}" berhasil ${label}.`);
  } catch (e) {
    toast.error(e?.message || 'Gagal mengubah status vendor.');
  }
}

async function handleDelete(vendor) {
  const ok = await confirm({
    title: `Hapus Vendor: ${vendor.name}`,
    message: `Yakin ingin menghapus vendor "${vendor.name}"? Tindakan ini tidak dapat dibatalkan.`,
    confirmLabel: 'Ya, Hapus',
    type: 'danger',
  });
  if (!ok) return;
  try {
    await masterStore.deleteVendor(vendor.id);
    toast.success(`Vendor "${vendor.name}" berhasil dihapus.`);
  } catch (e) {
    toast.error(e?.message || 'Gagal menghapus vendor.');
  }
}

onMounted(() => masterStore.fetchVendors());
</script>

<style scoped>
.vendor-stats-strip {
  display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem; margin-bottom: 1rem;
}
.vstat-cell {
  --vstat-accent: var(--color-primary);
  --vstat-ring: rgba(26, 58, 107, 0.14);
  --vstat-bg-tint: rgba(26, 58, 107, 0.03);
  padding: 0.8rem 1rem; display: flex; flex-direction: column; gap: 0.4rem;
  background: var(--bg-card); border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px); box-shadow: var(--shadow-sm);
  cursor: pointer; text-align: left; font-family: inherit;
  transition: border-color 0.14s ease, box-shadow 0.14s ease, background-color 0.14s ease, transform 0.1s ease;
}
.vstat-cell--success { --vstat-accent: var(--color-success); --vstat-ring: rgba(21, 128, 61, 0.14); --vstat-bg-tint: rgba(21, 128, 61, 0.035); }
.vstat-cell--danger  { --vstat-accent: var(--color-error);   --vstat-ring: rgba(220, 38, 38, 0.14); --vstat-bg-tint: rgba(220, 38, 38, 0.035); }
.vstat-cell:hover,
.vstat-cell:focus-visible,
.vstat-cell.is-active {
  outline: none;
  border-color: var(--vstat-accent);
  box-shadow: 0 0 0 2px var(--vstat-ring), var(--shadow-sm);
}
.vstat-cell.is-active {
  background: var(--vstat-bg-tint);
}
.vstat-cell:active {
  transform: scale(0.99);
}
.vstat-top { display: flex; align-items: center; gap: 0.4rem; }
.vstat-dot, .status-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
.dot-navy  { background: var(--color-primary, #1a3a6b); }
.dot-green { background: #16a34a; }
.dot-red   { background: #dc2626; }
.vstat-label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-muted); flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.vstat-icon-box { width: 26px; height: 26px; }
.vstat-num { font-size: 1.45rem; font-weight: 700; color: var(--text-primary); line-height: 1.15; }

.vendor-filter-bar { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
.vendor-filter-top { display: contents; }
.vendor-filter-secondary { display: contents; }
.vendor-mobile-filter-btn { display: none; }
.vendor-mobile-list { display: none; }
.filter-search-wrap { position: relative; flex: 1; min-width: 200px; }
.filter-search-icon { position: absolute; left: 0.72rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); pointer-events: none; }

.filter-select {
  height: 36px; width: auto; min-width: 140px;
  padding: 0 2.25rem 0 0.875rem;
  font-size: 0.84rem; font-family: inherit;
  background: var(--bg-input); border: 1px solid var(--border-input);
  border-radius: var(--radius-md); color: var(--text-primary);
  outline: none; cursor: pointer; appearance: none; flex-shrink: 0;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
  background-repeat: no-repeat; background-position: right 0.625rem center;
}
.filter-select:focus { border-color: var(--color-primary); box-shadow: 0 0 0 2px rgba(26,58,107,0.1); }
.filter-refresh-btn { height: 36px; padding: 0 0.85rem; display: inline-flex; align-items: center; gap: 0.375rem; font-size: 0.8125rem; white-space: nowrap; flex-shrink: 0; }

.vendor-name    { font-weight: 600; font-size: 0.84rem; color: var(--text-primary); }
.vendor-address { font-size: 0.74rem; color: var(--text-muted); margin-top: 0.1rem; }
.vendor-pic     { font-size: 0.84rem; color: var(--text-secondary); }
.vendor-phone   { font-size: 0.84rem; font-family: var(--font-mono); font-variant-numeric: tabular-nums; color: var(--text-secondary); }
.specialty-tag  { display: inline-block; font-size: 0.72rem; font-weight: 600; background: rgba(124,58,237,0.08); color: #7c3aed; border: 1px solid rgba(124,58,237,0.2); border-radius: 4px; padding: 0.15rem 0.55rem; white-space: normal; word-break: break-word; line-height: 1.4; }
:global(.dark) .specialty-tag { background: rgba(139, 92, 246, 0.16); color: #c4b5fd; border-color: rgba(139, 92, 246, 0.32); }
.text-muted     { color: var(--text-muted); font-size: 0.8rem; }
.row-num        { font-size: 0.8rem; color: var(--text-muted); text-align: center; }
.empty-state    { text-align: center; padding: 3rem 1rem; }
.empty-icon-wrap { color: var(--text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.5rem; }
.table-footer   { padding: 0.75rem 1rem; font-size: 0.8rem; color: var(--text-muted); border-top: 1px solid var(--border-color); }

.btn-danger-ghost  { background: var(--color-error-bg,#fef2f2); color: var(--color-error,#dc2626); border: 1px solid var(--color-error-border,#fecaca); }
.btn-danger-ghost:hover:not(:disabled)  { background: var(--color-error,#dc2626); color: #fff; }
.btn-warning-ghost { background: rgba(217,119,6,0.08); color: #d97706; border: 1px solid rgba(217,119,6,0.25); }
.btn-warning-ghost:hover:not(:disabled) { background: #d97706; color: #fff; }
.btn-success-ghost { background: rgba(22,163,74,0.08); color: #16a34a; border: 1px solid rgba(22,163,74,0.25); }
.btn-success-ghost:hover:not(:disabled) { background: #16a34a; color: #fff; }

/* Modal */
.modal-overlay   { position: fixed; inset: 0; background: rgba(15,23,42,0.58); backdrop-filter: blur(2px); z-index: 900; display: flex; align-items: center; justify-content: center; padding: 1rem; }
.modal-card-wide { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg, 6px); padding: 1.5rem; width: 100%; max-width: 560px; box-shadow: 0 20px 50px rgba(0,0,0,0.22); max-height: 90vh; overflow-y: auto; }
.modal-header    { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.1rem; }
.modal-header h2 { font-size: 1.05rem; font-weight: 700; color: var(--text-primary); }
.modal-close-btn { width: 28px; height: 28px; border: 1px solid var(--border-color); background: var(--bg-page); border-radius: 4px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--text-muted); }
.modal-close-btn:hover { background: var(--bg-hover); color: var(--text-primary); }
.modal-footer-actions { display: flex; justify-content: flex-end; gap: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--border-color); margin-top: 0.25rem; }

.form-grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
.col-span-2  { grid-column: 1 / -1; }
.req         { color: var(--color-error); }
.form-textarea { resize: vertical; min-height: 60px; }

.radio-option { display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; border: 1.5px solid var(--border-color); border-radius: var(--radius-md); cursor: pointer; font-size: 0.875rem; color: var(--text-secondary); transition: all 0.2s; }
.radio-option.active { border-color: var(--color-primary); background: rgba(26,58,107,0.05); color: var(--color-primary); font-weight: 600; }
.radio-option input { display: none; }

.spinner { width: 14px; height: 14px; border: 2px solid rgba(255,255,255,0.3); border-top-color: #fff; border-radius: 50%; animation: spin 0.7s linear infinite; display: inline-block; margin-right: 0.375rem; }
@keyframes spin { to { transform: rotate(360deg); } }

.modal-enter-active { animation: modal-in 0.25s cubic-bezier(0.34,1.56,0.64,1); }
.modal-leave-active { animation: modal-out 0.18s ease forwards; }
@keyframes modal-in  { from { opacity: 0; transform: scale(0.9) translateY(16px); } to { opacity: 1; transform: none; } }
@keyframes modal-out { from { opacity: 1; } to { opacity: 0; transform: scale(0.94); } }

@media (max-width: 768px) {
  .vendor-page-header {
    gap: 0.65rem;
  }
  .vendor-add-btn {
    padding: 0.48rem 0.85rem;
    font-size: 0.8rem;
  }
  .vendor-stats-strip {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    margin-bottom: 0.85rem;
  }
  .vstat-cell {
    padding: 0.65rem 0.65rem;
  }
  .vstat-num {
    font-size: 1.15rem;
  }
  .vstat-label {
    font-size: 0.66rem;
  }
  .vendor-filter-card {
    padding: 0.75rem 0.85rem !important;
    margin-bottom: 0.85rem !important;
  }
  .vendor-filter-bar {
    flex-direction: column;
    align-items: stretch;
    gap: 0.55rem;
  }
  .vendor-filter-top {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    width: 100%;
  }
  .filter-search-wrap {
    min-width: 0;
    flex: 1;
  }
  .vendor-mobile-filter-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    height: 38px;
    padding: 0 0.7rem !important;
    flex-shrink: 0;
    font-weight: 600;
    font-size: 0.78rem;
  }
  .vendor-mobile-filter-btn.is-open,
  .vendor-mobile-filter-btn.has-active {
    border-color: var(--color-primary);
    color: var(--color-primary);
    background: rgba(26, 58, 107, 0.06);
  }
  .mobile-filter-dot {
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
  .vendor-filter-secondary {
    display: none;
    grid-template-columns: 1fr auto;
    gap: 0.5rem;
    padding-top: 0.55rem;
    border-top: 1px dashed var(--border-color);
  }
  .vendor-filter-secondary.is-mobile-open {
    display: grid;
  }
  .vendor-filter-select {
    width: 100% !important;
  }
  .filter-refresh-btn {
    height: 36px;
    padding: 0 0.85rem;
    font-size: 0.8rem;
  }
  .vendor-list-card {
    padding: 0.75rem !important;
  }
  .vendor-desktop-table {
    display: none;
  }
  .vendor-mobile-list {
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
  }
  .vendor-mobile-card {
    background: var(--bg-page);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-md);
    padding: 0.85rem;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }
  .vmc-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.5rem;
  }
  .vmc-title-wrap {
    display: flex;
    align-items: baseline;
    gap: 0.4rem;
    min-width: 0;
  }
  .vmc-index {
    font-family: var(--font-mono);
    font-variant-numeric: tabular-nums;
    font-size: 0.74rem;
    font-weight: 700;
    color: var(--text-muted);
    flex-shrink: 0;
  }
  .vmc-name {
    font-size: 0.9rem;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0;
    line-height: 1.3;
    word-break: break-word;
  }
  .vmc-specialty-wrap {
    display: flex;
    flex-wrap: wrap;
  }
  .vmc-meta-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.5rem;
    padding-top: 0.25rem;
  }
  .vmc-meta-item {
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
    min-width: 0;
  }
  .vmc-meta-label {
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--text-muted);
  }
  .vmc-meta-val {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--text-secondary);
    word-break: break-word;
  }
  .vmc-phone {
    font-family: var(--font-mono);
    font-variant-numeric: tabular-nums;
  }
  .vmc-address {
    display: flex;
    align-items: flex-start;
    gap: 0.3rem;
    font-size: 0.76rem;
    color: var(--text-muted);
    margin: 0;
    line-height: 1.35;
  }
  .vmc-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    padding-top: 0.45rem;
    border-top: 1px solid var(--border-color);
  }
  .vmc-btn {
    flex: 1 1 auto;
    justify-content: center;
    padding: 0.35rem 0.6rem !important;
    font-size: 0.76rem !important;
  }
  .vmc-btn--warn { color: #d97706; border-color: rgba(217,119,6,0.3); }
  .vmc-btn--ok { color: #16a34a; border-color: rgba(22,163,74,0.3); }
  .vmc-btn--danger { color: #dc2626; border-color: rgba(220,38,38,0.3); }
  .modal-card-wide { padding: 1.25rem; }
}
@media (max-width: 520px) {
  .form-grid-2 { grid-template-columns: 1fr; }
  .col-span-2 { grid-column: auto; }
}
</style>
