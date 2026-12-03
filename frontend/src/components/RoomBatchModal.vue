<template>
  <div v-if="show" class="rm-modal-overlay">
    <div class="rm-modal-lg">
      <div class="rm-modal-header">
        <div>
          <h2 class="rm-modal-title">Tambah Master Ruangan &amp; Area (Batch)</h2>
          <p class="rm-modal-sub">Pilih unit lalu input banyak ruangan maupun area luar/selasar sekaligus.</p>
        </div>
        <button type="button" class="rm-modal-close" @click="emitClose">✕</button>
      </div>

      <form @submit.prevent="handleSubmit" class="rm-modal-body">
        <!-- 1. Pilih Unit Kerja -->
        <div class="rm-section">
          <div class="rm-section-title">1. Unit Operasional Tujuan</div>
          <div class="rm-unit-grid">
            <div>
              <label class="form-label">Pilih Unit Kerja <span class="req">*</span></label>
              <SearchableSelect
                v-model="unitId"
                :options="unitOptions"
                placeholder="— Ketik atau pilih Unit (14 Unit YGPKB) —"
                no-data-text="Unit tidak ditemukan"
                required
              />
            </div>
            <div class="rm-unit-hint">
              <span class="rm-hint-badge">ℹ️ Tips Input Cepat</span>
              <span>Klik <strong>+ Tambah Baris</strong> untuk menambah beberapa ruangan &amp; area selasar sekaligus dalam 1 simpan.</span>
            </div>
          </div>
        </div>

        <!-- 2. Tabel Rincian Ruangan & Area Luar -->
        <div class="rm-section">
          <div class="rm-items-head">
            <div class="rm-section-title" style="margin-bottom:0;">
              2. Daftar Ruangan &amp; Area Luar ({{ rows.length }} baris)
            </div>
            <button type="button" class="btn btn-outline btn-sm" @click="addRow" :disabled="!unitId">
              + Tambah Baris
            </button>
          </div>

          <div class="rm-table-wrap">
            <table class="rm-batch-table">
              <thead>
                <tr>
                  <th style="width:22%;">Kategori Area <span class="req">*</span></th>
                  <th style="width:36%;">Nama Ruangan / Area <span class="req">*</span></th>
                  <th style="width:18%;">Lantai / Zona</th>
                  <th style="width:20%;">Keterangan</th>
                  <th style="width:4%;"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(row, idx) in rows" :key="idx">
                  <td>
                    <SearchableSelect
                      v-model="row.area_category"
                      :options="areaCategoryOptions"
                      size="table"
                      :clearable="false"
                      :show-error-message="false"
                      menu-min-width="185px"
                      placeholder="Pilih kategori..."
                      required
                    />
                  </td>
                  <td>
                    <input
                      v-model="row.name"
                      type="text"
                      class="table-input"
                      maxlength="120"
                      :placeholder="row.area_category === 'area_luar' ? 'Cth: Selasar Lt.1 / Halaman Depan' : 'Cth: Ruang Kelas 3A / Lab Komp'"
                      required
                    />
                  </td>
                  <td>
                    <input
                      v-model="row.floor_level"
                      type="text"
                      class="table-input"
                      maxlength="40"
                      :placeholder="row.area_category === 'area_luar' ? 'Area Terbuka' : 'Lt. 1'"
                    />
                  </td>
                  <td>
                    <input
                      v-model="row.notes"
                      type="text"
                      class="table-input"
                      maxlength="255"
                      placeholder="Opsional..."
                    />
                  </td>
                  <td style="text-align:center;">
                    <button
                      type="button"
                      class="btn btn-ghost btn-sm"
                      style="padding:0.2rem 0.45rem;color:var(--color-error);"
                      :disabled="rows.length <= 1"
                      @click="removeRow(idx)"
                      title="Hapus baris"
                    >
                      ✕
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="rm-modal-footer">
          <button type="button" class="btn btn-outline" @click="emitClose" :disabled="masterStore.isSubmitting">
            Batal
          </button>
          <button type="submit" class="btn btn-primary" :disabled="masterStore.isSubmitting || !unitId">
            <span v-if="masterStore.isSubmitting" class="spinner"></span>
            {{ masterStore.isSubmitting ? 'Menyimpan...' : `Simpan ${rows.length} Ruangan / Area` }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { useMasterStore } from '@/stores/master';
import { useToast } from '@/composables/useToast';

const props = defineProps({
  show: { type: Boolean, default: false },
  units: { type: Array, default: () => [] },
  preselectedUnitId: { type: [Number, String], default: '' },
});

const emit = defineEmits(['close', 'saved']);

const masterStore = useMasterStore();
const toast = useToast();

const unitId = ref('');

const unitOptions = computed(() =>
  (props.units || []).map((u) => ({
    value: u.id,
    label: u.name,
    keywords: `${u.unit_code || ''} ${u.name}`,
  }))
);

const areaCategoryOptions = [
  { value: 'ruangan', label: '🏢 Ruangan', keywords: 'ruangan indoor' },
  { value: 'area_luar', label: '🌿 Area Luar / Selasar', keywords: 'area luar outdoor selasar' },
];

const makeRow = (copyFrom = null) => ({
  area_category: copyFrom?.area_category || 'ruangan',
  name: '',
  floor_level: copyFrom?.floor_level || '',
  notes: '',
});

const rows = ref([makeRow()]);

watch(() => props.show, (isOpen) => {
  if (!isOpen) return;
  unitId.value = props.preselectedUnitId ? Number(props.preselectedUnitId) : '';
  rows.value = [makeRow()];
});

const addRow = () => {
  const lastRow = rows.value[rows.value.length - 1] || null;
  rows.value.push(makeRow(lastRow));
};

const removeRow = (idx) => {
  if (rows.value.length > 1) {
    rows.value.splice(idx, 1);
  }
};

const emitClose = () => {
  if (!masterStore.isSubmitting) {
    emit('close');
  }
};

const handleSubmit = async () => {
  if (!unitId.value) {
    toast.error('Pilih unit kerja terlebih dahulu.');
    return;
  }

  const preparedItems = [];
  for (let i = 0; i < rows.value.length; i++) {
    const r = rows.value[i];
    const roomName = (r.name || '').trim();
    if (!roomName) {
      toast.error(`Nama Ruangan / Area pada baris ke-${i + 1} wajib diisi.`);
      return;
    }

    preparedItems.push({
      area_category: r.area_category,
      name: roomName,
      floor_level: (r.floor_level || '').trim() || null,
      notes: (r.notes || '').trim() || null,
    });
  }

  try {
    const res = await masterStore.createRoomBatch({
      unit_id: Number(unitId.value),
      items: preparedItems,
    });
    toast.success(res?.message || `${preparedItems.length} ruangan/area berhasil disimpan.`);
    emit('saved', { unitId: Number(unitId.value), items: res?.data || [] });
    emit('close');
  } catch (err) {
    toast.error(err?.message || 'Gagal menyimpan data ruangan batch.');
  }
};
</script>

<style scoped>
.rm-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  backdrop-filter: blur(4px);
  z-index: 220;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}
.rm-modal-lg {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-xl);
  width: 100%;
  max-width: 920px;
  max-height: 92vh;
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow-lg);
  overflow: hidden;
}
.rm-modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid var(--border-color);
}
.rm-modal-title { font-size: 1.05rem; font-weight: 800; color: var(--text-primary); margin: 0; }
.rm-modal-sub { font-size: 0.78rem; color: var(--text-secondary); margin-top: 0.2rem; }
.rm-modal-close {
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  border-radius: 8px;
  width: 32px;
  height: 32px;
  cursor: pointer;
  color: var(--text-secondary);
  font-size: 0.95rem;
  flex-shrink: 0;
}
.rm-modal-close:hover { background: var(--color-error-bg); color: var(--color-error); }

.rm-modal-body {
  padding: 1.25rem 1.5rem;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}
.rm-section {
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  padding: 1rem 1.15rem;
}
.rm-section-title {
  font-size: 0.88rem;
  font-weight: 700;
  color: var(--color-primary);
  margin-bottom: 0.75rem;
}
.rm-unit-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
  align-items: end;
}
.rm-unit-hint {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  font-size: 0.75rem;
  color: var(--text-secondary);
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
  padding: 0.6rem 0.75rem;
}
.rm-hint-badge { font-weight: 700; color: var(--color-info); }

.rm-items-head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.75rem;
}
.rm-table-wrap {
  overflow-x: auto;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
  background: var(--bg-card);
}
.rm-batch-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 660px;
}
.rm-batch-table th {
  padding: 0.6rem 0.65rem;
  text-align: left;
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--text-secondary);
  background: var(--bg-page);
  border-bottom: 1px solid var(--border-color);
}
.rm-batch-table td {
  padding: 0.55rem 0.5rem;
  vertical-align: middle;
  border-bottom: 1px solid var(--border-color);
}
.rm-batch-table tr:last-child td { border-bottom: none; }

.table-input {
  width: 100%;
  padding: 0.44rem 0.6rem;
  border: 1px solid var(--border-input);
  border-radius: 7px;
  background: var(--bg-input);
  color: var(--text-primary);
  font-size: 0.8rem;
  font-family: inherit;
}
.table-input:focus {
  outline: none;
  border-color: var(--color-primary);
}
.req { color: var(--color-error); }

.rm-modal-footer {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 0.75rem;
  padding-top: 0.25rem;
}

@media (max-width: 720px) {
  .rm-unit-grid { grid-template-columns: 1fr; }
}
</style>
