<template>
  <div class="preventive-page">
    <!-- Header Page -->
    <div class="page-header">
      <div>
        <h1 class="page-title">🛠️ Jadwal Pemeliharaan Preventif</h1>
        <p class="page-subtitle">
          Monitoring siklus servis berkala fasilitas & mesin (AC, Genset, Pompa Air) di unit operasional YGPKB dengan kalkulasi otomatis tanggal jatuh tempo.
        </p>
      </div>
      <button
        v-if="canAddSchedule"
        type="button"
        class="btn btn-primary btn-sm"
        @click="openModalCreate"
      >
        <span>+ Daftarkan Fasilitas Servis</span>
      </button>
    </div>

    <!-- 4 Executive Stat Cards -->
    <div class="stats-grid">
      <div class="stat-card stat-card--navy" @click="setStatusFilter('')" :class="{ 'stat-card--active': !statusFilter }">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
          <p class="stat-label">Total Fasilitas</p>
          <h3 class="stat-value">{{ summary.total || 0 }}</h3>
          <span class="stat-hint">Proyeksi: {{ formatRp(summary.total_projected_cost || 0) }}</span>
        </div>
      </div>

      <div class="stat-card stat-card--green" @click="setStatusFilter('safe')" :class="{ 'stat-card--active': statusFilter === 'safe' }">
        <div class="stat-icon">🟢</div>
        <div class="stat-info">
          <p class="stat-label">Kondisi Prima (Aman)</p>
          <h3 class="stat-value">{{ summary.safe || 0 }}</h3>
          <span class="stat-hint">&gt; 30 hari ke jatuh tempo</span>
        </div>
      </div>

      <div class="stat-card stat-card--amber" @click="setStatusFilter('due')" :class="{ 'stat-card--active': statusFilter === 'due' }">
        <div class="stat-icon">🟡</div>
        <div class="stat-info">
          <p class="stat-label">Jatuh Tempo Bulan Ini</p>
          <h3 class="stat-value">{{ summary.due || 0 }}</h3>
          <span class="stat-hint">0 s.d. 30 hari mendatang</span>
        </div>
      </div>

      <div class="stat-card stat-card--red" @click="setStatusFilter('overdue')" :class="{ 'stat-card--active': statusFilter === 'overdue' }">
        <div class="stat-icon">🔴</div>
        <div class="stat-info">
          <p class="stat-label">Terlewat Jadwal (Overdue)</p>
          <h3 class="stat-value">{{ summary.overdue || 0 }}</h3>
          <span class="stat-hint">Segera lakukan servis</span>
        </div>
      </div>
    </div>

    <!-- Filter & Toolbar -->
    <div class="card toolbar-card">
      <div class="toolbar-left">
        <!-- Filter Unit (role-scoped) -->
        <div class="filter-item">
          <label class="filter-label">Unit Kerja</label>
          <select v-model="selectedUnitId" class="form-input form-input-sm" @change="loadData" :disabled="isUnitLocked">
            <option value="semua">Semua Unit Kerja</option>
            <option v-for="u in availableUnits" :key="u.id" :value="u.id">{{ u.name }}</option>
          </select>
        </div>

        <!-- Filter Status Chips -->
        <div class="filter-item">
          <label class="filter-label">Status Jatuh Tempo</label>
          <div class="status-chips">
            <button
              type="button"
              class="chip-btn"
              :class="{ active: !statusFilter }"
              @click="setStatusFilter('')"
            >
              Semua ({{ summary.total || 0 }})
            </button>
            <button
              type="button"
              class="chip-btn chip-btn--green"
              :class="{ active: statusFilter === 'safe' }"
              @click="setStatusFilter('safe')"
            >
              🟢 Aman ({{ summary.safe || 0 }})
            </button>
            <button
              type="button"
              class="chip-btn chip-btn--amber"
              :class="{ active: statusFilter === 'due' }"
              @click="setStatusFilter('due')"
            >
              🟡 Jatuh Tempo ({{ summary.due || 0 }})
            </button>
            <button
              type="button"
              class="chip-btn chip-btn--red"
              :class="{ active: statusFilter === 'overdue' }"
              @click="setStatusFilter('overdue')"
            >
              🔴 Overdue ({{ summary.overdue || 0 }})
            </button>
          </div>
        </div>
      </div>

      <!-- Search Input -->
      <div class="toolbar-right">
        <div class="search-box">
          <span class="search-icon">🔍</span>
          <input
            v-model="searchQuery"
            type="text"
            class="form-input form-input-sm search-input"
            placeholder="Cari fasilitas, ruangan, kode aset..."
            @input="debounceSearch"
          />
          <button v-if="searchQuery" type="button" class="search-clear" @click="searchQuery = ''; loadData()">✕</button>
        </div>
      </div>
    </div>

    <!-- Data Table Card -->
    <div class="card table-card">
      <div v-if="isLoading" class="loading-state">
        <div class="spinner"></div>
        <p>Memuat jadwal pemeliharaan preventif...</p>
      </div>

      <div v-else-if="schedules.length === 0" class="empty-state">
        <div class="empty-icon">🛠️</div>
        <h3>Tidak Ada Jadwal Servis</h3>
        <p>Belum ada fasilitas preventif yang sesuai dengan kriteria filter saat ini.</p>
        <button v-if="canAddSchedule" type="button" class="btn btn-outline btn-sm" style="margin-top:0.75rem;" @click="openModalCreate">
          + Daftarkan Fasilitas Sekarang
        </button>
      </div>

      <div v-else class="table-wrapper">
        <table class="preventive-table">
          <thead>
            <tr>
              <th style="width:42px;" class="text-center">#</th>
              <th style="min-width:170px;">Unit &amp; Lokasi</th>
              <th style="min-width:230px;">Fasilitas / Mesin</th>
              <th style="min-width:130px;">Estimasi Biaya</th>
              <th style="min-width:110px;" class="text-center">Siklus</th>
              <th style="min-width:130px;">Servis Terakhir</th>
              <th style="min-width:190px;">Jatuh Tempo &amp; Status</th>
              <th style="min-width:150px;">Tiket Terkait</th>
              <th style="min-width:150px;" class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, idx) in schedules" :key="item.id" :class="`row--${item.status_indicator}`">
              <td class="text-center text-muted">{{ idx + 1 }}</td>
              <td>
                <div class="unit-badge">{{ item.unit?.name || '—' }}</div>
                <div class="location-text">📍 {{ item.location_name }}</div>
              </td>
              <td>
                <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                  <span class="facility-name">{{ item.facility_name }}</span>
                  <span class="qty-pill">{{ item.quantity || 1 }} {{ item.unit_metric || 'Unit' }}</span>
                </div>
                <div v-if="item.inventory_code && item.inventory_code !== '-'" class="inventory-code">
                  <code>{{ item.inventory_code }}</code>
                </div>
                <div v-if="item.service_scope" class="scope-text" :title="item.service_scope">
                  📋 {{ item.service_scope }}
                </div>
                <div v-if="item.default_vendor" class="vendor-tag">
                  🏢 {{ item.default_vendor.name }}
                </div>
              </td>
              <td>
                <div class="cost-value">{{ formatRp(item.estimated_cost) }}</div>
                <span class="cost-sub">per siklus</span>
              </td>
              <td class="text-center">
                <span class="freq-pill">Tiap {{ item.frequency_months }} Bln</span>
              </td>
              <td>
                <span class="date-text">{{ formatDate(item.last_service_date) }}</span>
              </td>
              <td>
                <div class="due-date-row">
                  <span class="due-date">{{ formatDate(item.next_due_date) }}</span>
                  <span class="status-indicator-badge" :class="`badge--${item.status_indicator}`">
                    <template v-if="item.status_indicator === 'overdue'">
                      🔴 Terlewat {{ Math.abs(item.days_remaining) }} Hari
                    </template>
                    <template v-else-if="item.status_indicator === 'due'">
                      🟡 Sisa {{ item.days_remaining }} Hari
                    </template>
                    <template v-else>
                      🟢 Aman ({{ item.days_remaining }} Hari)
                    </template>
                  </span>
                </div>
              </td>
              <td>
                <div v-if="item.active_ticket" class="active-ticket-pill">
                  <span class="active-dot"></span>
                  <router-link :to="`/tickets/${item.active_ticket.id}`" class="active-ticket-link">
                    #{{ item.active_ticket.id }} ({{ formatTicketStatus(item.active_ticket.status) }}) ↗
                  </router-link>
                </div>
                <span v-else class="text-muted text-xs">— Belum ada tiket —</span>
              </td>
              <td class="text-center">
                <div class="action-buttons">
                  <!-- Tombol ⚡ Proses Servis (jika belum ada tiket aktif) -->
                  <button
                    v-if="!item.active_ticket"
                    type="button"
                    class="btn btn-xs"
                    :class="item.status_indicator === 'overdue' ? 'btn-danger' : item.status_indicator === 'due' ? 'btn-warning' : 'btn-primary'"
                    :disabled="triggeringId === item.id"
                    @click="handleTriggerService(item)"
                    title="Buat tiket servis pemeliharaan otomatis"
                  >
                    <span v-if="triggeringId === item.id" class="spinner-sm"></span>
                    <span v-else>⚡ Proses Servis</span>
                  </button>

                  <router-link
                    v-else
                    :to="`/tickets/${item.active_ticket.id}`"
                    class="btn btn-outline btn-xs"
                    title="Buka tiket servis yang sedang berjalan"
                  >
                    🔍 Buka Tiket
                  </router-link>

                  <!-- Tombol Edit & Hapus -->
                  <button
                    v-if="canManageSchedule"
                    type="button"
                    class="btn btn-ghost btn-xs btn-icon"
                    title="Ubah rincian fasilitas"
                    @click="openModalEdit(item)"
                  >
                    ✏️
                  </button>
                  <button
                    v-if="canManageSchedule"
                    type="button"
                    class="btn btn-ghost btn-xs btn-icon text-error"
                    title="Hapus jadwal"
                    @click="handleDelete(item)"
                  >
                    🗑️
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ═══════════════════════════════════════════════
         MODAL DAFTARKAN / EDIT FASILITAS PREVENTIF
    ════════════════════════════════════════════════ -->
    <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
      <div class="modal-card">
        <div class="modal-header">
          <div class="modal-header-info">
            <h3 class="modal-title">
              {{ isEditMode ? '✏️ Edit Fasilitas Servis' : '➕ Daftarkan Fasilitas Servis Rutin' }}
            </h3>
            <p class="modal-subtitle">Jadwalkan pemeliharaan berkala sarpras & mesin untuk perawatan preventif.</p>
          </div>
          <button type="button" class="modal-close-btn" @click="showModal = false" aria-label="Tutup">✕</button>
        </div>

        <form @submit.prevent="submitFormSchedule" class="modal-form">
          <div class="modal-body-scroll">
            <!-- Row 1: Unit Kerja & Ruangan / Titik Lokasi -->
            <div class="modal-grid-2">
              <div>
                <label class="form-label">Unit Kerja <span class="req">*</span></label>
                <select v-model="formSchedule.unit_id" class="form-input form-input-compact" required :disabled="isEditMode || isUnitLocked">
                  <option value="">-- Pilih Unit Kerja --</option>
                  <option v-for="u in availableUnits" :key="u.id" :value="u.id">{{ u.name }}</option>
                </select>
              </div>
              <div>
                <label class="form-label">Ruangan / Titik Lokasi <span class="req">*</span></label>
                <input
                  v-model="formSchedule.location_name"
                  type="text"
                  class="form-input form-input-compact"
                  placeholder="Cth: Ruang Guru Lt.1, Lab Komputer"
                  required
                  maxlength="150"
                />
              </div>
            </div>

            <!-- Row 2: Nama Fasilitas / Mesin -->
            <div>
              <label class="form-label">Nama Fasilitas / Mesin <span class="req">*</span></label>
              <input
                v-model="formSchedule.facility_name"
                type="text"
                class="form-input form-input-compact"
                placeholder="Cth: AC Split Panasonic 2 PK, Genset Perkins 60 KVA"
                required
                maxlength="150"
              />
            </div>

            <!-- Row 3: Jumlah Unit & Satuan -->
            <div class="modal-grid-2">
              <div>
                <label class="form-label">Jumlah Unit (Qty) <span class="req">*</span></label>
                <input
                  v-model.number="formSchedule.quantity"
                  type="number"
                  min="1"
                  class="form-input form-input-compact"
                  placeholder="Cth: 4"
                  required
                />
              </div>
              <div>
                <label class="form-label">Satuan <span class="req">*</span></label>
                <select v-model="formSchedule.unit_metric" class="form-input form-input-compact" required>
                  <option value="Unit">Unit</option>
                  <option value="Titik">Titik</option>
                  <option value="Set">Set</option>
                  <option value="Pcs">Pcs</option>
                  <option value="Paket">Paket</option>
                </select>
              </div>
            </div>

            <!-- Row 4: Estimasi Biaya & Kode Inventaris -->
            <div class="modal-grid-2">
              <div>
                <label class="form-label">Estimasi Biaya Servis (Rp) <span class="req">*</span></label>
                <input
                  v-model.number="formSchedule.estimated_cost"
                  type="number"
                  min="0"
                  step="5000"
                  class="form-input form-input-compact"
                  placeholder="0"
                  required
                />
              </div>
              <div>
                <label class="form-label">Kode Inventaris (Opsional)</label>
                <input
                  v-model="formSchedule.inventory_code"
                  type="text"
                  class="form-input form-input-compact"
                  placeholder="Cth: INV-AC-001 atau -"
                  maxlength="80"
                />
              </div>
            </div>

            <!-- Row 5: Siklus Interval & Tanggal Servis Terakhir -->
            <div class="modal-grid-2">
              <div>
                <label class="form-label">Interval Servis Rutin <span class="req">*</span></label>
                <select v-model.number="formSchedule.frequency_months" class="form-input form-input-compact" required>
                  <option :value="1">Tiap 1 Bulan</option>
                  <option :value="2">Tiap 2 Bulan</option>
                  <option :value="3">Tiap 3 Bulan (Standar AC)</option>
                  <option :value="4">Tiap 4 Bulan</option>
                  <option :value="6">Tiap 6 Bulan (Standar Genset/Pompa)</option>
                  <option :value="12">Tiap 12 Bulan (Tahunan)</option>
                </select>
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

            <!-- Row 6: Vendor Rekanan Default -->
            <div>
              <label class="form-label">Vendor Langganan (Opsional)</label>
              <select v-model="formSchedule.default_vendor_id" class="form-input form-input-compact">
                <option :value="null">-- Belum Ditentukan --</option>
                <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }}</option>
              </select>
            </div>

            <!-- Row 7: Lingkup Pekerjaan / SOP Servis Standar (Saran A) -->
            <div>
              <label class="form-label">Lingkup Pekerjaan / SOP Servis Standar (Opsional)</label>
              <textarea
                v-model="formSchedule.service_scope"
                rows="2"
                class="form-input form-input-compact"
                placeholder="Cth: Cuci filter & evaporator indoor, pembersihan kondensor outdoor, cek tekanan freon, dan pembersihan drainase air."
                maxlength="1000"
              ></textarea>
            </div>
          </div>

          <!-- Fixed Modal Footer -->
          <div class="modal-footer">
            <button type="button" class="btn btn-outline btn-sm" @click="showModal = false" :disabled="isSubmittingModal">
              Batal
            </button>
            <button type="submit" class="btn btn-primary btn-sm" :disabled="isSubmittingModal">
              <span v-if="isSubmittingModal" class="spinner-sm"></span>
              <span>{{ isEditMode ? 'Simpan Perubahan' : 'Daftarkan Jadwal' }}</span>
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
import { usePreventiveStore } from '@/stores/preventive';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';
import api from '@/services/api';

const router = useRouter();
const preventiveStore = usePreventiveStore();
const authStore = useAuthStore();
const toast = useToast();
const { confirm } = useConfirm();

const schedules = computed(() => preventiveStore.schedules);
const summary = computed(() => preventiveStore.summary);
const isLoading = computed(() => preventiveStore.isLoading);

const selectedUnitId = ref('semua');
const statusFilter = ref('');
const searchQuery = ref('');
const searchTimer = ref(null);

const units = ref([]);
const vendors = ref([]);
const triggeringId = ref(null);

// Modal state
const showModal = ref(false);
const isEditMode = ref(false);
const editingId = ref(null);
const isSubmittingModal = ref(false);

const formSchedule = ref({
  unit_id: '',
  facility_name: '',
  quantity: 1,
  unit_metric: 'Unit',
  estimated_cost: 0,
  service_scope: '',
  location_name: '',
  inventory_code: '-',
  frequency_months: 3,
  last_service_date: new Date().toISOString().split('T')[0],
  default_vendor_id: null,
});

// Role permissions
const userRole = computed(() => authStore.user?.role);
const isUnitLocked = computed(() => ['kepsek', 'dept_ygpkb'].includes(userRole.value) && !!authStore.user?.unit_id);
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

const formatRp = (val) => {
  if (!val) return 'Rp 0';
  return 'Rp ' + Number(val).toLocaleString('id-ID');
};

const formatTicketStatus = (s) => ({
  submitted_to_asp: 'Review ASP',
  submitted_to_kd: 'Approval KD',
  revision_required: 'Revisi',
  approved: 'Disetujui',
  in_progress: 'Pengerjaan',
  completed: 'Selesai',
  signed_archived: 'Arsip BAST',
}[s] || s || 'Diproses');

const setStatusFilter = (val) => {
  statusFilter.value = val;
  loadData();
};

const debounceSearch = () => {
  clearTimeout(searchTimer.value);
  searchTimer.value = setTimeout(() => {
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

// Aksi ⚡ Proses Servis
const handleTriggerService = async (item) => {
  const isConfirmed = await confirm({
    title: '⚡ Terbitkan Tiket Servis Rutin?',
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
    facility_name: '',
    quantity: 1,
    unit_metric: 'Unit',
    estimated_cost: 0,
    service_scope: '',
    location_name: '',
    inventory_code: '-',
    frequency_months: 3,
    last_service_date: new Date().toISOString().split('T')[0],
    default_vendor_id: null,
  };
  showModal.value = true;
};

const openModalEdit = (item) => {
  isEditMode.value = true;
  editingId.value = item.id;
  formSchedule.value = {
    unit_id: item.unit_id,
    facility_name: item.facility_name,
    quantity: item.quantity || 1,
    unit_metric: item.unit_metric || 'Unit',
    estimated_cost: Number(item.estimated_cost || 0),
    service_scope: item.service_scope || '',
    location_name: item.location_name,
    inventory_code: item.inventory_code || '-',
    frequency_months: item.frequency_months || 3,
    last_service_date: item.last_service_date || new Date().toISOString().split('T')[0],
    default_vendor_id: item.default_vendor_id || null,
  };
  showModal.value = true;
};

const submitFormSchedule = async () => {
  isSubmittingModal.value = true;
  try {
    if (isEditMode.value) {
      await preventiveStore.updateSchedule(editingId.value, formSchedule.value);
      toast.success('Jadwal servis preventif berhasil diperbarui.', 'Tersimpan');
    } else {
      await preventiveStore.createSchedule(formSchedule.value);
      toast.success('Fasilitas baru berhasil didaftarkan ke kalender servis.', 'Berhasil');
    }
    showModal.value = false;
    await loadData();
  } catch (error) {
    const msg = error?.message || 'Gagal menyimpan data jadwal.';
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
  // Load master units & vendors
  try {
    const [unitsRes, vendorsRes] = await Promise.all([
      api.get('/master/units'),
      api.get('/master/vendors'),
    ]);
    units.value = unitsRes.data || [];
    vendors.value = vendorsRes.data || [];
  } catch { /* ignore */ }

  if (isUnitLocked.value) {
    selectedUnitId.value = authStore.user.unit_id;
  }

  await loadData();
});
</script>

<style scoped>
.preventive-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  padding-bottom: 2rem;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.page-title {
  font-size: 1.35rem;
  font-weight: 800;
  color: var(--text-primary);
  margin: 0;
}

.page-subtitle {
  font-size: 0.85rem;
  color: var(--text-secondary);
  margin-top: 0.25rem;
  max-width: 800px;
}

/* ── 4 STAT CARDS ── */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1rem;
}
@media (max-width: 1024px) {
  .stats-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 600px) {
  .stats-grid { grid-template-columns: 1fr; }
}

.stat-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1.125rem 1.25rem;
  border-radius: var(--radius-lg);
  background: var(--bg-card);
  border: 1.5px solid var(--border-color);
  box-shadow: var(--shadow-sm);
  cursor: pointer;
  transition: all 0.2s ease;
}
.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}
.stat-card--active {
  border-width: 2px;
  box-shadow: 0 0 0 3px rgba(26,58,107,0.12);
}

.stat-card--navy.stat-card--active  { border-color: #1a3a6b; }
.stat-card--green.stat-card--active { border-color: #16a34a; }
.stat-card--amber.stat-card--active { border-color: #d97706; }
.stat-card--red.stat-card--active   { border-color: #dc2626; }

.stat-icon {
  font-size: 2rem;
  line-height: 1;
}
.stat-info {
  display: flex;
  flex-direction: column;
}
.stat-label {
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin: 0;
}
.stat-value {
  font-size: 1.75rem;
  font-weight: 800;
  color: var(--text-primary);
  margin: 0.15rem 0 0.1rem;
  line-height: 1.1;
}
.stat-hint {
  font-size: 0.72rem;
  color: var(--text-secondary);
}

/* ── TOOLBAR CARD ── */
.toolbar-card {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 1.25rem;
  flex-wrap: wrap;
}
.toolbar-left {
  display: flex;
  align-items: flex-end;
  gap: 1.25rem;
  flex-wrap: wrap;
}
.filter-item {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.filter-label {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.03em;
}
.form-input-sm {
  padding: 0.375rem 0.625rem;
  font-size: 0.825rem;
  height: 34px;
}

.status-chips {
  display: flex;
  gap: 0.4rem;
  flex-wrap: wrap;
}
.chip-btn {
  padding: 0.35rem 0.65rem;
  border-radius: 9999px;
  font-size: 0.78rem;
  font-weight: 600;
  border: 1px solid var(--border-color);
  background: var(--bg-page);
  color: var(--text-secondary);
  cursor: pointer;
  transition: all 0.15s;
}
.chip-btn:hover {
  background: rgba(0,0,0,0.05);
}
.chip-btn.active {
  background: var(--color-primary);
  color: #fff;
  border-color: var(--color-primary);
}
.chip-btn--green.active { background: #16a34a; border-color: #16a34a; }
.chip-btn--amber.active { background: #d97706; border-color: #d97706; }
.chip-btn--red.active   { background: #dc2626; border-color: #dc2626; }

.toolbar-right {
  display: flex;
  align-items: center;
}
.search-box {
  position: relative;
  display: flex;
  align-items: center;
  width: 260px;
}
.search-icon {
  position: absolute;
  left: 0.625rem;
  font-size: 0.85rem;
  pointer-events: none;
}
.search-input {
  padding-left: 2rem;
  padding-right: 1.75rem;
  width: 100%;
}
.search-clear {
  position: absolute;
  right: 0.5rem;
  background: none;
  border: none;
  font-size: 0.8rem;
  color: var(--text-muted);
  cursor: pointer;
}

/* ── TABLE CARD ── */
.table-card {
  padding: 0;
  overflow: hidden;
}
.table-wrapper {
  overflow-x: auto;
}
.preventive-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.85rem;
}
.preventive-table thead tr {
  background: var(--bg-page);
  border-bottom: 1.5px solid var(--border-color);
}
.preventive-table th {
  padding: 0.75rem 0.875rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  text-align: left;
}
.preventive-table tbody tr {
  border-bottom: 1px solid var(--border-color);
  transition: background 0.15s;
}
.preventive-table tbody tr:hover {
  background: rgba(0,0,0,0.015);
}

.preventive-table td {
  padding: 0.75rem 0.875rem;
  vertical-align: middle;
}

/* Row highlights */
.row--overdue { background: rgba(220, 38, 38, 0.025); }
.row--due     { background: rgba(217, 119, 6, 0.02); }

.unit-badge {
  font-weight: 700;
  color: var(--color-primary);
  font-size: 0.85rem;
}
.location-text {
  font-size: 0.75rem;
  color: var(--text-muted);
  margin-top: 2px;
}

.facility-name {
  font-weight: 700;
  color: var(--text-primary);
  font-size: 0.875rem;
}
.qty-pill {
  display: inline-block;
  padding: 1px 6px;
  border-radius: 4px;
  background: rgba(26, 58, 107, 0.08);
  color: var(--color-primary);
  font-size: 0.72rem;
  font-weight: 700;
}
.cost-value {
  font-weight: 700;
  font-size: 0.85rem;
  color: var(--text-primary);
  white-space: nowrap;
}
.cost-sub {
  font-size: 0.7rem;
  color: var(--text-muted);
  display: block;
}
.scope-text {
  font-size: 0.72rem;
  color: var(--text-muted);
  margin-top: 3px;
  max-width: 240px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.inventory-code {
  font-size: 0.72rem;
  margin-top: 2px;
}
.inventory-code code {
  background: rgba(0,0,0,0.04);
  padding: 1px 4px;
  border-radius: 4px;
}
.vendor-tag {
  font-size: 0.72rem;
  color: var(--text-secondary);
  margin-top: 2px;
}

.freq-pill {
  display: inline-block;
  padding: 2px 7px;
  border-radius: 9999px;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--text-secondary);
  white-space: nowrap;
}

.date-text {
  font-size: 0.8rem;
  color: var(--text-secondary);
  white-space: nowrap;
}

.due-date-row {
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.due-date {
  font-weight: 700;
  font-size: 0.825rem;
  color: var(--text-primary);
  white-space: nowrap;
}
.status-indicator-badge {
  display: inline-block;
  padding: 2px 6px;
  border-radius: 4px;
  font-size: 0.72rem;
  font-weight: 700;
  width: fit-content;
  white-space: nowrap;
}
.badge--safe    { background: #dcfce7; color: #15803d; }
.badge--due     { background: #fef3c7; color: #b45309; }
.badge--overdue { background: #fee2e2; color: #b91c1c; }

.active-ticket-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 3px 8px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 6px;
  font-size: 0.75rem;
}
.active-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #2563eb;
  animation: pulse 1.5s infinite;
}
@keyframes pulse {
  0% { opacity: 0.4; }
  50% { opacity: 1; }
  100% { opacity: 0.4; }
}
.active-ticket-link {
  color: #1d4ed8;
  font-weight: 700;
  text-decoration: none;
}
.active-ticket-link:hover {
  text-decoration: underline;
}

.action-buttons {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  flex-wrap: wrap;
}
.btn-icon {
  padding: 0.25rem 0.4rem;
  font-size: 0.85rem;
}

/* Loading & Empty */
.loading-state, .empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3.5rem 1rem;
  text-align: center;
  color: var(--text-muted);
}
.empty-icon {
  font-size: 2.5rem;
  margin-bottom: 0.5rem;
}
.empty-state h3 {
  font-size: 1rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}
.empty-state p {
  font-size: 0.825rem;
  margin-top: 0.25rem;
}

/* ── MODAL ── */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.6);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1.25rem;
  z-index: 1000;
}
.modal-card {
  background: var(--bg-card);
  border-radius: var(--radius-xl, 16px);
  border: 1px solid var(--border-color);
  max-width: 580px;
  width: 100%;
  max-height: 80vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.25);
  overflow: hidden;
}
.modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  padding: 1rem 1.25rem 0.85rem;
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-card);
  flex-shrink: 0;
}
.modal-header-info {
  display: flex;
  flex-direction: column;
}
.modal-title {
  font-size: 1rem;
  font-weight: 800;
  color: var(--text-primary);
  margin: 0;
}
.modal-subtitle {
  font-size: 0.75rem;
  color: var(--text-muted);
  margin: 0.2rem 0 0 0;
}
.modal-close-btn {
  width: 28px;
  height: 28px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  border: none;
  background: var(--bg-page, #f1f5f9);
  color: var(--text-muted);
  font-size: 0.85rem;
  cursor: pointer;
  transition: all 0.15s;
}
.modal-close-btn:hover {
  background: #e2e8f0;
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
</style>
