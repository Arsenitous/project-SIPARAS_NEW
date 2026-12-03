<template>
  <div class="rsf-wrap" :class="{ 'rsf-wrap--compact': compact }">
    <div v-if="label" class="rsf-header-row">
      <label class="rsf-label">
        {{ label }} <span v-if="required" class="rsf-req">*</span>
      </label>
    </div>

    <div class="rsf-panel" :class="{ 'rsf-panel--compact': compact }">
      <!-- 2-Mode Selector Tabs (gaya Rekanan PO) -->
      <div class="rsf-modes" :class="{ 'rsf-modes--compact': compact }">
        <button
          type="button"
          class="rsf-mode-btn"
          :class="{ active: !isCustomLocation }"
          :disabled="disabled"
          @click="setMode(false)"
        >
          <span>🏢</span>
          <span>Ruangan Terdaftar</span>
        </button>
        <button
          type="button"
          class="rsf-mode-btn"
          :class="{ active: isCustomLocation }"
          :disabled="disabled"
          @click="setMode(true)"
        >
          <span>📍</span>
          <span>Di Luar Terdaftar (Lain-lain)</span>
        </button>
      </div>

      <!-- Catatan Informasi Singkat Sesuai Mode Aktif -->
      <div
        class="rsf-mode-note"
        :class="isCustomLocation ? 'rsf-note--custom' : 'rsf-note--registered'"
      >
        <span class="rsf-note-icon">{{ isCustomLocation ? '✏️' : 'ℹ️' }}</span>
        <div class="rsf-note-text">
          <template v-if="!isCustomLocation">
            <strong>Ruangan Terdaftar:</strong>
            Memilih ruangan atau area luar/selasar resmi dari Master Data unit kerja ini. Jika belum ada di daftar, pilih <em>Di Luar Terdaftar (Lain-lain)</em>.
          </template>
          <template v-else>
            <strong>Di Luar Terdaftar (Lain-lain):</strong>
            Digunakan untuk titik lokasi di luar daftar Master Ruangan (misalnya area baru, halaman luar, atau pos sementara). Ketikkan nama lokasi secara jelas.
          </template>
        </div>
      </div>

      <!-- Mode 1: Ruangan Terdaftar dari Master Data -->
      <template v-if="!isCustomLocation">
        <SearchableSelect
          :model-value="roomId ?? ''"
          :options="roomOptions"
          :disabled="disabled || !unitId || isLoading"
          :required="required && !isCustomLocation"
          :clearable="!required"
          :size="compact ? 'sm' : 'default'"
          :placeholder="
            !unitId
              ? '— Pilih Unit Kerja terlebih dahulu —'
              : isLoading
                ? 'Memuat daftar ruangan unit...'
                : rooms.length === 0
                  ? '— Belum ada ruangan terdaftar di unit ini —'
                  : '— Ketik atau pilih Ruangan / Area Lokasi —'
          "
          no-data-text="Ruangan tidak ditemukan"
          @update:modelValue="onSelectRoom"
        >
          <template #prefix>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
              <path d="M3 21h18" />
              <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16" />
              <path d="M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4" />
              <path d="M9 7h1m4 0h1M9 11h1m4 0h1" />
            </svg>
          </template>
        </SearchableSelect>

        <div v-if="selectedRoom" class="rsf-selected-meta">
          <span
            class="rsf-cat-chip"
            :class="selectedRoom.area_category === 'area_luar' ? 'is-outdoor' : 'is-indoor'"
          >
            {{ selectedRoom.area_category === 'area_luar' ? '🌿 Area Luar / Selasar' : '🏢 Ruangan' }}
          </span>
          <span v-if="selectedRoom.floor_level" class="rsf-floor-chip">
            {{ selectedRoom.floor_level }}
          </span>
          <span v-if="selectedRoom.notes" class="rsf-notes-chip">{{ selectedRoom.notes }}</span>
        </div>

        <p v-else-if="unitId && !isLoading && rooms.length === 0" class="rsf-hint rsf-hint--warn">
          Unit ini belum memiliki master ruangan aktif. Silakan klik tab <strong>Di Luar Terdaftar (Lain-lain)</strong> di atas untuk mengisi lokasi secara manual.
        </p>
      </template>

      <!-- Mode 2: Di Luar Ruangan Terdaftar (Lain-lain) -->
      <template v-else>
        <div
          class="rsf-control rsf-control--custom"
          :class="{
            'rsf-control--compact': compact,
            'is-waiting-unit': !unitId,
            disabled: disabled,
          }"
        >
          <span class="rsf-icon rsf-icon--custom" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
              <circle cx="12" cy="10" r="3" />
            </svg>
          </span>
          <input
            type="text"
            :value="locationName"
            class="rsf-input"
            :disabled="disabled || !unitId"
            :required="required && isCustomLocation"
            :placeholder="unitId ? placeholderCustom : 'Pilih Unit Kerja terlebih dahulu lalu ketik lokasi...'"
            maxlength="150"
            @input="onCustomInput($event.target.value)"
          />
          <span v-if="locationName" class="rsf-char">{{ locationName.length }}/150</span>
        </div>
        <p v-if="!unitId" class="rsf-hint rsf-hint--warn">
          Pilih <strong>Unit Kerja</strong> terlebih dahulu agar kolom input lokasi ini aktif.
        </p>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import api from '@/services/api';

const props = defineProps({
  unitId: { type: [Number, String], default: '' },
  roomId: { type: [Number, String], default: null },
  isCustomLocation: { type: Boolean, default: false },
  locationName: { type: String, default: '' },
  label: { type: String, default: 'Ruangan / Area Lokasi' },
  required: { type: Boolean, default: true },
  disabled: { type: Boolean, default: false },
  compact: { type: Boolean, default: false },
  placeholderCustom: {
    type: String,
    default: 'Cth: Pos Satpam Gerbang Timur, Halaman Depan...',
  },
});

const emit = defineEmits([
  'update:roomId',
  'update:isCustomLocation',
  'update:locationName',
  'change',
]);

const rooms = ref([]);
const isLoading = ref(false);

const fetchUnitRooms = async (uId) => {
  if (!uId) {
    rooms.value = [];
    return;
  }
  isLoading.value = true;
  try {
    const res = await api.get(`/master/units/${uId}/rooms`, {
      params: { active_only: 1 },
    });
    rooms.value = res?.data || [];
  } catch {
    rooms.value = [];
  } finally {
    isLoading.value = false;
  }
};

watch(
  () => props.unitId,
  (newId) => {
    fetchUnitRooms(newId);
  },
  { immediate: true }
);

const groupedRooms = computed(() => {
  const groups = {};
  for (const r of rooms.value) {
    const catLabel = r.area_category === 'area_luar' ? '🌿 Area Luar / Selasar' : '🏢 Ruangan';
    if (!groups[catLabel]) groups[catLabel] = [];
    groups[catLabel].push(r);
  }
  return groups;
});

const roomOptions = computed(() => {
  const out = [];
  for (const [groupLabel, groupRooms] of Object.entries(groupedRooms.value)) {
    for (const r of groupRooms) {
      out.push({
        value: r.id,
        label: `${r.name}${r.floor_level ? ` (${r.floor_level})` : ''}`,
        keywords: `${r.name} ${r.floor_level || ''} ${r.notes || ''} ${groupLabel}`,
        group: groupLabel,
      });
    }
  }
  return out;
});

const selectedRoom = computed(() => {
  if (!props.roomId) return null;
  return rooms.value.find((r) => String(r.id) === String(props.roomId)) || null;
});

const setMode = (custom) => {
  if (props.disabled) return;
  emit('update:isCustomLocation', custom);
  if (custom) {
    emit('update:roomId', null);
    if (selectedRoom.value && props.locationName === selectedRoom.value.name) {
      emit('update:locationName', '');
    }
  } else {
    emit('update:locationName', '');
    emit('update:roomId', null);
  }
  emit('change');
};

const onSelectRoom = (rawId) => {
  const idNum = rawId ? Number(rawId) : null;
  const found = rooms.value.find((r) => r.id === idNum) || null;
  emit('update:isCustomLocation', false);
  emit('update:roomId', idNum);
  emit('update:locationName', found?.name || '');
  emit('change', found);
};

const onCustomInput = (val) => {
  emit('update:roomId', null);
  emit('update:isCustomLocation', true);
  emit('update:locationName', val);
  emit('change');
};
</script>

<style scoped>
.rsf-wrap {
  display: flex;
  flex-direction: column;
  gap: 0.42rem;
}
.rsf-header-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}
.rsf-label {
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--text-secondary);
}
.rsf-req {
  color: var(--color-error, #dc2626);
  margin-left: 2px;
}

.rsf-panel {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
  padding: 0.875rem;
  background: var(--bg-page, #f8fafc);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 12px);
}
.rsf-panel--compact {
  padding: 0.65rem 0.75rem;
  gap: 0.5rem;
  border-radius: var(--radius-md, 10px);
}

/* Segmented Tabs gaya Rekanan PO */
.rsf-modes {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.5rem;
}
.rsf-mode-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  padding: 0.48rem 0.75rem;
  border-radius: var(--radius-md, 8px);
  border: 1.5px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-secondary);
  font-size: 0.8rem;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  transition: all 0.15s ease;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.rsf-modes--compact .rsf-mode-btn {
  padding: 0.38rem 0.55rem;
  font-size: 0.74rem;
}
.rsf-mode-btn:hover:not(:disabled):not(.active) {
  border-color: var(--color-primary);
  color: var(--text-primary);
}
.rsf-mode-btn.active {
  border-color: var(--color-primary, #1a3a6b);
  background: var(--color-primary, #1a3a6b);
  color: #fff;
  font-weight: 700;
  box-shadow: 0 2px 6px rgba(26, 58, 107, 0.18);
}
.rsf-mode-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

/* Info / Note Singkat Sesuai Mode */
.rsf-mode-note {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  padding: 0.55rem 0.75rem;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  font-size: 0.76rem;
  line-height: 1.45;
  color: var(--text-primary);
}
.rsf-panel--compact .rsf-mode-note {
  padding: 0.45rem 0.65rem;
  font-size: 0.72rem;
}
.rsf-note--registered {
  border-left: 3px solid var(--color-primary, #1a3a6b);
  background: rgba(26, 58, 107, 0.05);
}
.rsf-note--custom {
  border-left: 3px solid #d97706;
  background: rgba(217, 119, 6, 0.08);
}
.rsf-note-icon {
  flex-shrink: 0;
  font-size: 0.85rem;
  line-height: 1.3;
}
.rsf-note-text {
  flex: 1;
}

/* Select / Input Field */
.rsf-control {
  position: relative;
  display: flex;
  align-items: center;
  background: var(--bg-input, #fff);
  border: 1.5px solid var(--border-input, #e2e8f0);
  border-radius: var(--radius-md, 10px);
  min-height: 44px;
  overflow: hidden;
  transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.rsf-control:focus-within {
  border-color: var(--color-primary, #1a3a6b);
  box-shadow: 0 0 0 3px rgba(26, 58, 107, 0.12);
}
.rsf-control--compact {
  min-height: 40px;
  border-radius: 8px;
}
.rsf-control--custom {
  border-color: rgba(217, 119, 6, 0.45);
}
.rsf-control--custom:focus-within {
  border-color: #d97706;
  box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.14);
}
.rsf-control.is-waiting-unit,
.rsf-control.disabled {
  background: var(--bg-card);
  border-style: dashed;
}
.rsf-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 0.25rem 0 0.8rem;
  color: var(--text-muted);
  flex-shrink: 0;
}
.rsf-icon svg {
  width: 17px;
  height: 17px;
  display: block;
}
.rsf-icon--custom {
  color: #d97706;
}
.rsf-select,
.rsf-input {
  flex: 1;
  width: 100%;
  background: transparent;
  border: none;
  outline: none;
  font-family: inherit;
  font-size: 0.88rem;
  color: var(--text-primary);
  padding: 0.62rem 0.55rem;
}
.rsf-select option {
  color: var(--text-primary);
  background: var(--bg-card, #ffffff);
}
.rsf-select option[disabled] {
  color: var(--text-muted);
}
.rsf-select optgroup {
  color: var(--text-primary);
  font-weight: 700;
  background: var(--bg-page, #f8fafc);
}
.rsf-control--compact .rsf-select,
.rsf-control--compact .rsf-input {
  font-size: 0.83rem;
  padding: 0.45rem 0.5rem;
}
.rsf-select {
  appearance: none;
  -webkit-appearance: none;
  padding-right: 2.3rem;
  cursor: pointer;
}
.rsf-select:disabled,
.rsf-input:disabled {
  cursor: not-allowed;
  color: var(--text-muted);
}
.rsf-chevron {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  pointer-events: none;
  color: var(--text-muted);
}
.rsf-chevron svg {
  width: 15px;
  height: 15px;
  display: block;
}
.rsf-char {
  font-size: 0.7rem;
  color: var(--text-muted);
  padding-right: 0.75rem;
  flex-shrink: 0;
}

/* Metadata ruangan terpilih */
.rsf-selected-meta {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.4rem;
}
.rsf-cat-chip {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 999px;
}
.rsf-cat-chip.is-indoor {
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
}
.rsf-cat-chip.is-outdoor {
  background: #ecfdf5;
  color: #047857;
  border: 1px solid #a7f3d0;
}
.rsf-floor-chip {
  font-size: 0.72rem;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
}
.rsf-notes-chip {
  font-size: 0.72rem;
  color: var(--text-muted);
}

.rsf-hint {
  font-size: 0.74rem;
  color: var(--text-muted);
  margin: 0;
  line-height: 1.4;
}
.rsf-hint--warn {
  color: #b45309;
}

@media (max-width: 540px) {
  .rsf-modes {
    grid-template-columns: 1fr;
  }
}
</style>
