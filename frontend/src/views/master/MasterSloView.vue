<template>
  <div>
    <!-- Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">Target SLO Tiket</h1>
        <p class="page-subtitle">
          Konfigurasi batas waktu per perpindahan tahapan (Tinjauan ASP, Persetujuan KD, &amp; Revisi Pemohon).
        </p>
      </div>
    </div>

    <!-- Info Banner -->
    <div class="info-banner">
      <Info :size="15" :stroke-width="1.75" class="info-icon" />
      <span>
        SLO dihitung <strong>per perpindahan tahapan</strong>: waktu target baru mulai saat masuk meja <strong>ASP Wilayah</strong>, diatur ulang saat berpindah ke meja <strong>KD Sarpras</strong>, dan berjalan kembali untuk <strong>Pemohon</strong> setiap kali tiket dikembalikan dengan status Revisi.
      </span>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="card loading-state">
      <div class="spinner"></div>
      <p>Memuat konfigurasi SLO…</p>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="card error-state">
      <p>{{ error }}</p>
      <button type="button" class="btn btn-primary btn-sm" @click="fetchSlos">Coba Lagi</button>
    </div>

    <!-- Table -->
    <div v-else class="card table-card">
      <div class="table-wrapper" style="border:none;border-radius:0;">
        <table class="data-table slo-table">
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
                    {{ formatUrgencyLabel(row.urgency_level, row.urgency_label) }}
                  </span>
                </td>
                <td class="target-cell tabular-nums">
                  <strong>{{ formatHoursCompact(row.asp_target_hours) }}</strong>
                  <span class="sub-text">({{ row.asp_target_hours }} jam)</span>
                </td>
                <td class="target-cell tabular-nums">
                  <strong>{{ formatHoursCompact(row.kd_target_hours) }}</strong>
                  <span class="sub-text">({{ row.kd_target_hours }} jam)</span>
                </td>
                <td class="target-cell tabular-nums">
                  <strong>{{ formatHoursCompact(row.revision_target_hours) }}</strong>
                  <span class="sub-text">({{ row.revision_target_hours }} jam)</span>
                </td>
                <td class="desc-cell">{{ row.description || '—' }}</td>
                <td>
                  <span class="status-pill" :class="row.is_active ? 'active' : 'inactive'">
                    <span class="status-dot" :class="row.is_active ? 'dot-active' : 'dot-inactive'"></span>
                    <span>{{ row.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                  </span>
                </td>
                <td class="col-action">
                  <div class="action-buttons-row">
                    <button type="button" class="action-btn action-btn-edit" @click="openEdit(row)" title="Edit">
                      <Pencil :size="14" :stroke-width="1.75" />
                    </button>
                    <button
                      type="button"
                      class="action-btn"
                      :class="row.is_active ? 'action-btn-warn' : 'action-btn-success'"
                      @click="toggleActive(row)"
                      :title="row.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                    >
                      <BellOff v-if="row.is_active" :size="14" :stroke-width="1.75" />
                      <Bell v-else :size="14" :stroke-width="1.75" />
                    </button>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Edit Modal -->
    <div v-if="editModal.show" class="modal-overlay">
      <div class="modal-box">
        <div class="modal-header">
          <h3 class="modal-header-title">
            <Pencil :size="15" :stroke-width="1.75" />
            <span>Edit Target SLO per Tahapan</span>
          </h3>
          <button type="button" class="modal-close" @click="closeEdit" aria-label="Tutup">
            <X :size="15" :stroke-width="1.75" />
          </button>
        </div>
        <div class="modal-body">
          <div class="modal-info-row">
            <span class="proc-badge" :class="'proc-' + editModal.row?.procedure_type">{{ editModal.row?.procedure_label }}</span>
            <span class="urgency-badge" :class="'urg-' + editModal.row?.urgency_level">
              {{ formatUrgencyLabel(editModal.row?.urgency_level, editModal.row?.urgency_label) }}
            </span>
          </div>

          <div class="form-group">
            <label>Target Tinjauan ASP Wilayah (Jam)</label>
            <input
              v-model.number="editModal.aspTargetHours"
              type="number"
              min="1"
              max="8760"
              class="form-input tabular-nums"
            />
            <span class="form-hint tabular-nums">Tampilan ringkas: <strong>{{ formatHoursCompact(editModal.aspTargetHours) }}</strong> ({{ (editModal.aspTargetHours / 24).toFixed(1) }} hari)</span>
          </div>

          <div class="form-group">
            <label>Target Persetujuan KD Sarpras (Jam)</label>
            <input
              v-model.number="editModal.kdTargetHours"
              type="number"
              min="1"
              max="8760"
              class="form-input tabular-nums"
            />
            <span class="form-hint tabular-nums">Tampilan ringkas: <strong>{{ formatHoursCompact(editModal.kdTargetHours) }}</strong> ({{ (editModal.kdTargetHours / 24).toFixed(1) }} hari)</span>
          </div>

          <div class="form-group">
            <label>Target Revisi Pemohon (Jam)</label>
            <input
              v-model.number="editModal.revisionTargetHours"
              type="number"
              min="1"
              max="8760"
              class="form-input tabular-nums"
            />
            <span class="form-hint tabular-nums">Tampilan ringkas: <strong>{{ formatHoursCompact(editModal.revisionTargetHours) }}</strong> ({{ (editModal.revisionTargetHours / 24).toFixed(1) }} hari)</span>
          </div>

          <div class="form-group">
            <label>Keterangan</label>
            <input v-model="editModal.description" type="text" maxlength="255" class="form-input" placeholder="Catatan opsional..." />
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline btn-sm" @click="closeEdit">Batal</button>
          <button type="button" class="btn btn-primary btn-sm" :disabled="saving" @click="saveEdit">
            <Save :size="14" :stroke-width="1.75" />
            <span>{{ saving ? 'Menyimpan…' : 'Simpan' }}</span>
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
import { Info, Pencil, BellOff, Bell, X, Save } from 'lucide-vue-next'
import api from '@/services/api'
import { formatHoursCompact, formatUrgencyLabel } from '@/utils/sloFormat'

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
    showToast('Konfigurasi SLO per tahapan berhasil diperbarui.')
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
.info-banner {
  background: var(--bg-card); border: 1px solid var(--border-color); border-left: 3px solid var(--color-primary);
  border-radius: var(--radius-md, 5px); padding: 0.65rem 0.9rem; margin-bottom: 1rem;
  font-size: 0.8125rem; color: var(--text-secondary);
  display: flex; gap: 0.5rem; align-items: flex-start; line-height: 1.45;
}
.info-icon { color: var(--color-primary); flex-shrink: 0; margin-top: 2px; }

/* Loading / Error */
.loading-state, .error-state { text-align: center; padding: 3rem 1.25rem; color: var(--text-muted); }
.spinner { width: 30px; height: 30px; border: 3px solid var(--border-color); border-top-color: var(--color-primary); border-radius: 50%; animation: spin .8s linear infinite; margin: 0 auto 10px; }
@keyframes spin { to { transform: rotate(360deg); } }

/* Table Card */
.table-card {
  padding: 0;
  overflow: hidden;
}
.slo-table { min-width: 780px; }
.slo-table th { white-space: nowrap; }
.row-inactive td { opacity: .55; }

.proc-cell { vertical-align: middle; text-align: center; border-right: 1px solid var(--border-subtle, #e2e8f0); }
.proc-badge {
  display: inline-block; padding: 2px 8px; border-radius: 4px;
  font-size: 0.74rem; font-weight: 600; white-space: nowrap; border: 1px solid transparent;
}
.proc-perbaikan    { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
.proc-pengadaan    { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }
.proc-mutasi       { background: #f0fdf4; color: #065f46; border-color: #bbf7d0; }
.proc-pemutihan    { background: #fffbeb; color: #92400e; border-color: #fde68a; }
.proc-pemeliharaan { background: #f5f3ff; color: #5b21b6; border-color: #ddd6fe; }
:global(.dark) .proc-perbaikan    { background: rgba(220, 38, 38, 0.14); color: #fca5a5; border-color: rgba(220, 38, 38, 0.3); }
:global(.dark) .proc-pengadaan    { background: rgba(37, 99, 235, 0.14); color: #93c5fd; border-color: rgba(37, 99, 235, 0.3); }
:global(.dark) .proc-mutasi       { background: rgba(22, 163, 74, 0.14); color: #86efac; border-color: rgba(22, 163, 74, 0.3); }
:global(.dark) .proc-pemutihan    { background: rgba(217, 119, 6, 0.14); color: #fcd34d; border-color: rgba(217, 119, 6, 0.3); }
:global(.dark) .proc-pemeliharaan { background: rgba(124, 58, 237, 0.14); color: #c4b5fd; border-color: rgba(124, 58, 237, 0.3); }

.urgency-badge {
  display: inline-block; padding: 2px 8px; border-radius: 4px;
  font-size: 0.74rem; font-weight: 600; white-space: nowrap; border: 1px solid transparent;
}
.urg-tinggi_darurat { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
.urg-sedang         { background: #fffbeb; color: #92400e; border-color: #fde68a; }
.urg-rendah         { background: #f0fdf4; color: #065f46; border-color: #bbf7d0; }
:global(.dark) .urg-tinggi_darurat { background: rgba(220, 38, 38, 0.14); color: #fca5a5; border-color: rgba(220, 38, 38, 0.3); }
:global(.dark) .urg-sedang         { background: rgba(217, 119, 6, 0.14); color: #fcd34d; border-color: rgba(217, 119, 6, 0.3); }
:global(.dark) .urg-rendah         { background: rgba(22, 163, 74, 0.14); color: #86efac; border-color: rgba(22, 163, 74, 0.3); }

.target-cell strong { display: inline-block; font-size: 0.85rem; color: var(--text-primary); margin-right: 4px; }
.sub-text { font-size: 0.74rem; color: var(--text-muted); }

.desc-cell { max-width: 240px; color: var(--text-secondary); font-size: 0.8rem; }

.status-pill {
  display: inline-flex; align-items: center; gap: 0.35rem;
  padding: 2px 8px; border-radius: 4px; font-size: 0.74rem; font-weight: 600;
  border: 1px solid transparent; white-space: nowrap;
}
.status-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
.dot-active { background: #16a34a; }
.dot-inactive { background: #64748b; }
.status-pill.active   { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
.status-pill.inactive { background: var(--bg-surface-subtle, #f1f5f9); color: var(--text-muted); border-color: var(--border-color); }
:global(.dark) .status-pill.active { background: rgba(22, 163, 74, 0.14); color: #86efac; border-color: rgba(22, 163, 74, 0.3); }

.col-action { width: 90px; text-align: center; white-space: nowrap; }
.action-buttons-row { display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem; }
.action-btn-warn { color: #b45309; background: rgba(245, 158, 11, 0.1); border-color: rgba(245, 158, 11, 0.25); }
.action-btn-warn:hover { background: #d97706; color: #fff; border-color: #d97706; }
.action-btn-success { color: #15803d; background: rgba(22, 163, 74, 0.1); border-color: rgba(22, 163, 74, 0.25); }
.action-btn-success:hover { background: #16a34a; color: #fff; border-color: #16a34a; }

/* Modal */
.modal-overlay {
  position: fixed; inset: 0; background: rgba(15, 23, 42, 0.58);
  backdrop-filter: blur(2px);
  display: flex; align-items: center; justify-content: center; z-index: 1000;
  padding: 1rem;
}
.modal-box {
  background: var(--bg-card); border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px); width: 100%; max-width: 460px;
  box-shadow: 0 20px 50px rgba(0,0,0,.25); overflow: hidden;
}
.modal-header {
  display: flex; justify-content: space-between; align-items: center;
  padding: 14px 18px; border-bottom: 1px solid var(--border-color);
}
.modal-header-title {
  margin: 0; font-size: 0.96rem; font-weight: 700; color: var(--text-primary);
  display: inline-flex; align-items: center; gap: 0.45rem;
}
.modal-close {
  width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center;
  background: var(--bg-page); border: 1px solid var(--border-color); border-radius: 4px;
  cursor: pointer; color: var(--text-muted);
}
.modal-close:hover { color: var(--text-primary); background: var(--bg-hover); }
.modal-body { padding: 16px 18px; }
.modal-info-row { display: flex; gap: 8px; margin-bottom: 14px; flex-wrap: wrap; }
.modal-footer {
  display: flex; gap: 8px; justify-content: flex-end;
  padding: 12px 18px; border-top: 1px solid var(--border-color);
}

.form-group { margin-bottom: 12px; }
.form-group label { display: block; font-size: 0.78rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 4px; }
.form-input {
  width: 100%; padding: 7px 10px; border: 1px solid var(--border-input, var(--border-color));
  border-radius: var(--radius-md, 5px); font-size: 0.86rem; outline: none; box-sizing: border-box;
  background: var(--bg-input, var(--bg-card)); color: var(--text-primary);
  transition: border-color .15s;
}
.form-input:focus { border-color: var(--color-primary); }
.form-hint { font-size: 0.74rem; color: var(--text-muted); margin-top: 4px; display: block; }

/* Toast */
.toast {
  position: fixed; bottom: 24px; right: 24px; z-index: 9999;
  padding: 10px 16px; border-radius: var(--radius-md, 5px); font-size: 0.84rem;
  font-weight: 600; box-shadow: 0 4px 16px rgba(0,0,0,.18);
}
.toast.success { background: #15803d; color: #fff; }
.toast.error   { background: #dc2626; color: #fff; }
.toast-enter-active, .toast-leave-active { transition: opacity .3s, transform .3s; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translateY(12px); }

@media (max-width: 768px) {
  .modal-box { max-height: 90dvh; overflow-y: auto; }
}
</style>
