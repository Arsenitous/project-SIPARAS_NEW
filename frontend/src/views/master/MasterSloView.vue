<template>
  <div class="master-slo-view">
    <!-- Header -->
    <div class="page-header">
      <div class="header-left">
        <h1 class="page-title">
          <span class="title-icon">⏱️</span>
          Target SLO Tiket
        </h1>
        <p class="page-subtitle">
          Konfigurasi batas waktu per perpindahan tangan (Review ASP, Approval KD, &amp; Revisi Pemohon)
        </p>
      </div>
    </div>

    <!-- Info Banner -->
    <div class="info-banner">
      <span class="info-icon">ℹ️</span>
      <span>
        SLO dihitung <strong>per perpindahan tangan</strong>: clock baru mulai saat masuk meja <strong>ASP Wilayah</strong>, di-reset baru saat berpindah ke meja <strong>KD Sarpras</strong>, dan clock aktif baru dimulai untuk <strong>Pemohon</strong> setiap kali tiket dikembalikan dengan status Revisi.
      </span>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="loading-state">
      <div class="spinner"></div>
      <p>Memuat konfigurasi SLO…</p>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="error-state">
      <p>{{ error }}</p>
      <button class="btn-primary" @click="fetchSlos">Coba Lagi</button>
    </div>

    <!-- Table -->
    <div v-else class="table-card">
      <table class="slo-table">
        <thead>
          <tr>
            <th>Prosedur</th>
            <th>Tingkat Urgensi</th>
            <th>Target ASP Wilayah</th>
            <th>Target KD Sarpras</th>
            <th>Target Revisi Pemohon</th>
            <th>Keterangan</th>
            <th>Status</th>
            <th class="col-action">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <template v-for="proc in procedureOrder" :key="proc">
            <tr v-for="(row, idx) in groupedByProc[proc]" :key="row.id" :class="{ 'row-inactive': !row.is_active }">
              <!-- Prosedur — merge cell via rowspan styling -->
              <td v-if="idx === 0" :rowspan="groupedByProc[proc].length" class="proc-cell">
                <span class="proc-badge" :class="'proc-' + proc">{{ procLabels[proc] }}</span>
              </td>
              <td>
                <span class="urgency-badge" :class="'urg-' + row.urgency_level">
                  {{ row.urgency_label }}
                </span>
              </td>
              <td class="target-cell">
                <strong>{{ formatHoursCompact(row.asp_target_hours) }}</strong>
                <span class="sub-text">({{ row.asp_target_hours }} jam)</span>
              </td>
              <td class="target-cell">
                <strong>{{ formatHoursCompact(row.kd_target_hours) }}</strong>
                <span class="sub-text">({{ row.kd_target_hours }} jam)</span>
              </td>
              <td class="target-cell target-rev">
                <strong>{{ formatHoursCompact(row.revision_target_hours) }}</strong>
                <span class="sub-text">({{ row.revision_target_hours }} jam)</span>
              </td>
              <td class="desc-cell">{{ row.description || '—' }}</td>
              <td>
                <span class="status-pill" :class="row.is_active ? 'active' : 'inactive'">
                  {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="col-action">
                <button class="btn-edit" @click="openEdit(row)" title="Edit">✏️</button>
                <button
                  class="btn-toggle"
                  :class="row.is_active ? 'btn-deactivate' : 'btn-activate'"
                  @click="toggleActive(row)"
                  :title="row.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                >
                  {{ row.is_active ? '🔕' : '🔔' }}
                </button>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <!-- Edit Modal -->
    <div v-if="editModal.show" class="modal-overlay">
      <div class="modal-box">
        <div class="modal-header">
          <h3>✏️ Edit Target SLO per Tangan</h3>
          <button class="modal-close" @click="closeEdit">✕</button>
        </div>
        <div class="modal-body">
          <div class="modal-info-row">
            <span class="proc-badge" :class="'proc-' + editModal.row?.procedure_type">{{ editModal.row?.procedure_label }}</span>
            <span class="urgency-badge" :class="'urg-' + editModal.row?.urgency_level">{{ editModal.row?.urgency_label }}</span>
          </div>

          <div class="form-group">
            <label>Target Review ASP Wilayah (Jam)</label>
            <input
              v-model.number="editModal.aspTargetHours"
              type="number"
              min="1"
              max="8760"
              class="form-input"
            />
            <span class="form-hint">Tampilan ringkas: <strong>{{ formatHoursCompact(editModal.aspTargetHours) }}</strong> ({{ (editModal.aspTargetHours / 24).toFixed(1) }} hari)</span>
          </div>

          <div class="form-group">
            <label>Target Approval KD Sarpras (Jam)</label>
            <input
              v-model.number="editModal.kdTargetHours"
              type="number"
              min="1"
              max="8760"
              class="form-input"
            />
            <span class="form-hint">Tampilan ringkas: <strong>{{ formatHoursCompact(editModal.kdTargetHours) }}</strong> ({{ (editModal.kdTargetHours / 24).toFixed(1) }} hari)</span>
          </div>

          <div class="form-group">
            <label>Target Revisi Pemohon (Jam)</label>
            <input
              v-model.number="editModal.revisionTargetHours"
              type="number"
              min="1"
              max="8760"
              class="form-input"
            />
            <span class="form-hint">Tampilan ringkas: <strong>{{ formatHoursCompact(editModal.revisionTargetHours) }}</strong> ({{ (editModal.revisionTargetHours / 24).toFixed(1) }} hari)</span>
          </div>

          <div class="form-group">
            <label>Keterangan</label>
            <input v-model="editModal.description" type="text" maxlength="255" class="form-input" placeholder="Catatan opsional..." />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-cancel" @click="closeEdit">Batal</button>
          <button class="btn-primary" :disabled="saving" @click="saveEdit">
            {{ saving ? 'Menyimpan…' : '💾 Simpan' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Toast -->
    <transition name="toast">
      <div v-if="toast.show" class="toast" :class="toast.type">{{ toast.message }}</div>
    </transition>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import { formatHoursCompact } from '@/utils/sloFormat'

const loading = ref(true)
const error   = ref(null)
const slos    = ref([])
const saving  = ref(false)

const toast = ref({ show: false, message: '', type: 'success' })

const procLabels = {
  perbaikan:    'Perbaikan',
  pengadaan:    'Pengadaan',
  mutasi:       'Mutasi',
  pemutihan:    'Pemutihan',
  pemeliharaan: 'Pemeliharaan',
}
const procedureOrder = ['perbaikan', 'pengadaan', 'mutasi', 'pemutihan', 'pemeliharaan']

const groupedByProc = computed(() => {
  const groups = {}
  for (const proc of procedureOrder) {
    groups[proc] = slos.value.filter(s => s.procedure_type === proc)
  }
  return groups
})

const editModal = ref({
  show: false,
  row: null,
  aspTargetHours: 24,
  kdTargetHours: 48,
  revisionTargetHours: 24,
  description: '',
})

function openEdit(row) {
  editModal.value = {
    show: true,
    row,
    aspTargetHours: row.asp_target_hours || 24,
    kdTargetHours: row.kd_target_hours || 48,
    revisionTargetHours: row.revision_target_hours || 24,
    description: row.description || '',
  }
}

function closeEdit() {
  editModal.value.show = false
}

function showToast(message, type = 'success') {
  toast.value = { show: true, message, type }
  setTimeout(() => { toast.value.show = false }, 3000)
}

async function fetchSlos() {
  loading.value = true
  error.value   = null
  try {
    const res = await api.get('/master/slos')
    slos.value = res.data || []
  } catch (e) {
    error.value = 'Gagal memuat konfigurasi SLO: ' + (e.response?.data?.message || e.message || 'Terjadi kesalahan')
  } finally {
    loading.value = false
  }
}

async function saveEdit() {
  if (!editModal.value.row) return
  if (
    editModal.value.aspTargetHours < 1 ||
    editModal.value.kdTargetHours < 1 ||
    editModal.value.revisionTargetHours < 1
  ) {
    showToast('Target masing-masing tahap minimal 1 jam.', 'error')
    return
  }
  saving.value = true
  try {
    const res = await api.put(`/master/slos/${editModal.value.row.id}`, {
      asp_target_hours:      editModal.value.aspTargetHours,
      kd_target_hours:       editModal.value.kdTargetHours,
      revision_target_hours: editModal.value.revisionTargetHours,
      description:           editModal.value.description,
    })
    const idx = slos.value.findIndex(s => s.id === editModal.value.row.id)
    if (idx !== -1 && res.data) slos.value[idx] = res.data
    closeEdit()
    showToast('Konfigurasi SLO per tangan berhasil diperbarui.')
  } catch (e) {
    showToast('Gagal menyimpan: ' + (e.response?.data?.message || e.message || 'Terjadi kesalahan'), 'error')
  } finally {
    saving.value = false
  }
}

async function toggleActive(row) {
  try {
    const res = await api.patch(`/master/slos/${row.id}/toggle-active`)
    const idx = slos.value.findIndex(s => s.id === row.id)
    if (idx !== -1 && res.is_active !== undefined) slos.value[idx].is_active = res.is_active
    showToast(res.message || 'Status SLO diperbarui')
  } catch (e) {
    showToast('Gagal mengubah status: ' + (e.response?.data?.message || e.message || 'Terjadi kesalahan'), 'error')
  }
}

onMounted(fetchSlos)
</script>

<style scoped>
.master-slo-view { padding: 24px; max-width: 1150px; margin: 0 auto; }

.page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px; }
.page-title { font-size: 1.5rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px; margin: 0; }
.title-icon { font-size: 1.4rem; }
.page-subtitle { font-size: 0.85rem; color: #64748b; margin: 4px 0 0; }

.info-banner {
  background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px;
  padding: 10px 14px; margin-bottom: 20px; font-size: 0.85rem; color: #1e40af;
  display: flex; gap: 8px; align-items: flex-start; line-height: 1.45;
}
.info-icon { font-size: 1rem; flex-shrink: 0; margin-top: 1px; }

/* Loading / Error */
.loading-state, .error-state { text-align: center; padding: 60px 20px; color: #64748b; }
.spinner { width: 36px; height: 36px; border: 3px solid #e2e8f0; border-top-color: #3b82f6; border-radius: 50%; animation: spin .8s linear infinite; margin: 0 auto 12px; }
@keyframes spin { to { transform: rotate(360deg); } }

/* Table Card */
.table-card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 1px 4px rgba(0,0,0,.08);
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}
.slo-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
.slo-table th { background: #1e3a5f; color: #fff; padding: 11px 14px; text-align: left; font-weight: 600; font-size: 0.8rem; letter-spacing: .3px; }
.slo-table td { padding: 11px 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
.slo-table tbody tr:hover { background: #f8fafc; }
.row-inactive td { opacity: .55; }

.proc-cell { vertical-align: middle; text-align: center; }
.proc-badge {
  display: inline-block; padding: 4px 10px; border-radius: 20px;
  font-size: 0.78rem; font-weight: 600; white-space: nowrap;
}
.proc-perbaikan    { background: #fee2e2; color: #991b1b; }
.proc-pengadaan    { background: #dbeafe; color: #1e40af; }
.proc-mutasi       { background: #d1fae5; color: #065f46; }
.proc-pemutihan    { background: #fef9c3; color: #854d0e; }
.proc-pemeliharaan { background: #ede9fe; color: #5b21b6; }

.urgency-badge {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600;
}
.urg-tinggi_darurat { background: #fee2e2; color: #991b1b; }
.urg-sedang         { background: #fef3c7; color: #92400e; }
.urg-rendah         { background: #d1fae5; color: #065f46; }

.target-cell strong { display: inline-block; font-size: 0.95rem; color: #1e293b; margin-right: 4px; }
.target-rev strong { color: #6d28d9; }
.sub-text { font-size: 0.75rem; color: #94a3b8; }

.desc-cell { max-width: 240px; color: #475569; font-size: 0.82rem; }

.status-pill { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 0.78rem; font-weight: 600; }
.status-pill.active   { background: #dcfce7; color: #15803d; }
.status-pill.inactive { background: #f1f5f9; color: #94a3b8; }

.col-action { width: 90px; text-align: center; white-space: nowrap; }
.btn-edit, .btn-toggle {
  border: none; cursor: pointer; padding: 4px 7px; border-radius: 6px;
  font-size: 0.95rem; margin: 0 2px; transition: background .15s;
}
.btn-edit       { background: #eff6ff; }
.btn-edit:hover { background: #dbeafe; }
.btn-deactivate       { background: #fff7ed; }
.btn-deactivate:hover { background: #fed7aa; }
.btn-activate       { background: #f0fdf4; }
.btn-activate:hover { background: #bbf7d0; }

/* Modal */
.modal-overlay {
  position: fixed; inset: 0; background: rgba(0,0,0,.45);
  display: flex; align-items: center; justify-content: center; z-index: 1000;
  padding: 1rem;
}
.modal-box {
  background: #fff; border-radius: 14px; width: 100%; max-width: 460px;
  box-shadow: 0 20px 60px rgba(0,0,0,.2); overflow: hidden;
}
.modal-header {
  display: flex; justify-content: space-between; align-items: center;
  padding: 16px 20px; border-bottom: 1px solid #e2e8f0;
}
.modal-header h3 { margin: 0; font-size: 1.05rem; color: #1e293b; }
.modal-close { background: none; border: none; font-size: 1.1rem; cursor: pointer; color: #94a3b8; }
.modal-body { padding: 20px; }
.modal-info-row { display: flex; gap: 8px; margin-bottom: 16px; }
.modal-footer {
  display: flex; gap: 10px; justify-content: flex-end;
  padding: 14px 20px; border-top: 1px solid #e2e8f0;
}

.form-group { margin-bottom: 14px; }
.form-group label { display: block; font-size: 0.82rem; font-weight: 600; color: #374151; margin-bottom: 5px; }
.form-input {
  width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px;
  font-size: 0.9rem; outline: none; box-sizing: border-box;
  transition: border-color .2s;
}
.form-input:focus { border-color: #3b82f6; }
.form-hint { font-size: 0.75rem; color: #64748b; margin-top: 4px; display: block; }

.btn-primary {
  padding: 9px 20px; background: #1e3a5f; color: #fff; border: none;
  border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 0.875rem;
  transition: background .2s;
}
.btn-primary:hover:not(:disabled) { background: #2563eb; }
.btn-primary:disabled { opacity: .55; cursor: not-allowed; }
.btn-cancel {
  padding: 9px 16px; background: #f1f5f9; color: #374151; border: none;
  border-radius: 8px; cursor: pointer; font-size: 0.875rem;
}
.btn-cancel:hover { background: #e2e8f0; }

/* Toast */
.toast {
  position: fixed; bottom: 24px; right: 24px; z-index: 9999;
  padding: 12px 20px; border-radius: 10px; font-size: 0.875rem;
  font-weight: 600; box-shadow: 0 4px 16px rgba(0,0,0,.15);
}
.toast.success { background: #15803d; color: #fff; }
.toast.error   { background: #dc2626; color: #fff; }
.toast-enter-active, .toast-leave-active { transition: opacity .3s, transform .3s; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translateY(12px); }

@media (max-width: 768px) {
  .master-slo-view { padding: 0; }
  .page-title { font-size: 1.25rem; }
  .modal-info-row { flex-wrap: wrap; }
  .modal-box { max-height: 90dvh; overflow-y: auto; }
}
</style>
