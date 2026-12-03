<template>
  <div class="scloc-wrapper">
    <!-- Step A: Unit Operasional -->
    <div class="scloc-field">
      <label class="scloc-label">
        Unit Kerja <span class="scloc-req">*</span>
      </label>
      <!-- Jika unit terkunci (kepsek / dept_ygpkb) → tampilkan read-only -->
      <div v-if="isUnitLocked" class="scloc-select-wrap locked">
        <span class="scloc-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 21h18" />
            <path d="M5 21V7l8-4v18" />
            <path d="M19 21V11l-6-4" />
            <path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01" />
          </svg>
        </span>
        <span class="scloc-locked-text">{{ lockedUnitName }}</span>
        <span class="scloc-lock-badge" title="Unit dikunci sesuai akun Anda">🔒</span>
        <input type="hidden" :value="selectedUnit" />
      </div>

      <!-- Jika bebas → dropdown ketik-able -->
      <template v-else>
        <SearchableSelect
          v-model="selectedUnit"
          :options="unitOptions"
          :disabled="isLoadingUnits"
          :placeholder="isLoadingUnits ? 'Memuat daftar unit...' : '— Ketik atau pilih Unit Kerja —'"
          no-data-text="Unit kerja tidak ditemukan"
          required
          @change="handleUnitChange"
        >
          <template #prefix>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:17px;height:17px;">
              <path d="M3 21h18" />
              <path d="M5 21V7l8-4v18" />
              <path d="M19 21V11l-6-4" />
              <path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01" />
            </svg>
          </template>
        </SearchableSelect>
      </template>
      <p v-if="isUnitLocked" class="scloc-hint">🔒 Unit kerja terkunci otomatis sesuai akun Anda.</p>
      <p v-else-if="isAspWilayah" class="scloc-hint">📍 Terbatas pada unit di wilayah kerja ASP Anda.</p>
    </div>

    <!-- Step B: Pemilih Ruangan 2-Mode (Terdaftar vs Di Luar Terdaftar / Lain-lain) -->
    <div class="scloc-field">
      <RoomSelectorField
        :unit-id="selectedUnit"
        :room-id="roomId"
        :is-custom-location="isCustomLocation"
        :location-name="locationName"
        label="Ruangan / Area Lokasi"
        @update:roomId="val => emit('update:roomId', val)"
        @update:isCustomLocation="val => emit('update:isCustomLocation', val)"
        @update:locationName="val => { emit('update:locationName', val); emit('update:specificLoc', val); }"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';
import RoomSelectorField from '@/components/RoomSelectorField.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';

const props = defineProps({
  unitId: [Number, String],
  roomId: { type: [Number, String], default: null },
  isCustomLocation: { type: Boolean, default: false },
  locationName: String,
  specificLoc: String,
});

const emit = defineEmits([
  'update:unitId',
  'update:roomId',
  'update:isCustomLocation',
  'update:locationName',
  'update:specificLoc',
]);

const authStore = useAuthStore();
const units = ref([]);
const selectedUnit = ref('');
const isLoadingUnits = ref(false);

const unitOptions = computed(() =>
  units.value.map((u) => ({
    value: u.id,
    label: u.name,
    keywords: `${u.unit_code || ''} ${u.name}`,
  }))
);

const isUnitLocked = computed(() => {
  const role = authStore.user?.role;
  return (role === 'kepsek' || role === 'dept_ygpkb') && !!authStore.user?.unit_id;
});

const isAspWilayah = computed(() =>
  authStore.user?.role === 'asp_wilayah' && !!authStore.user?.asp_territory
);

const lockedUnitName = computed(() => {
  if (!isUnitLocked.value) return '';
  const found = units.value.find(u => u.id === authStore.user?.unit_id);
  return found?.name || `Unit #${authStore.user?.unit_id}`;
});

const fetchUnits = async () => {
  isLoadingUnits.value = true;
  try {
    const params = isAspWilayah.value
      ? { asp_territory: authStore.user.asp_territory }
      : {};
    const res = await api.get('/master/units', { params });
    units.value = res.data || [];
  } catch (error) {
    console.error('Failed to fetch units', error);
  } finally {
    isLoadingUnits.value = false;
  }
};

const handleUnitChange = () => {
  emit('update:unitId', selectedUnit.value);
  emit('update:roomId', null);
  if (!props.isCustomLocation) {
    emit('update:locationName', '');
    emit('update:specificLoc', '');
  }
};

onMounted(async () => {
  await fetchUnits();

  if (isUnitLocked.value) {
    selectedUnit.value = authStore.user.unit_id;
    emit('update:unitId', selectedUnit.value);
  } else if (props.unitId) {
    selectedUnit.value = props.unitId;
  }
});
</script>

<style scoped>
.scloc-wrapper {
  display: flex;
  flex-direction: column;
  gap: 1.1rem;
}

.scloc-field {
  display: flex;
  flex-direction: column;
  gap: 0.42rem;
}

.scloc-label {
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--text-secondary);
  letter-spacing: 0.01em;
}

.scloc-req {
  color: var(--color-error, #e53e3e);
  margin-left: 2px;
}

.scloc-select-wrap {
  position: relative;
  display: flex;
  align-items: center;
  background: var(--bg-input, #fff);
  border: 1.5px solid var(--border-input, #e2e8f0);
  border-radius: var(--radius-md, 10px);
  transition: border-color 0.2s, box-shadow 0.2s;
  overflow: hidden;
  min-height: 46px;
}

.scloc-select-wrap.focused {
  border-color: var(--color-primary, #1a3a6b);
  box-shadow: 0 0 0 3px rgba(26, 58, 107, 0.12);
}

.scloc-select-wrap.locked {
  background: var(--bg-page, #f7f8fc);
  border-color: var(--border-color, #e2e8f0);
  cursor: default;
}

.scloc-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 0.2rem 0 0.875rem;
  color: var(--text-muted);
  flex-shrink: 0;
}

.scloc-icon svg {
  width: 17px;
  height: 17px;
  display: block;
}

.scloc-locked-text {
  flex: 1;
  padding: 0.72rem 0.5rem;
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--text-primary, #1a202c);
}

.scloc-lock-badge {
  padding-right: 0.875rem;
  font-size: 0.9rem;
  flex-shrink: 0;
}

.scloc-select {
  flex: 1;
  appearance: none;
  -webkit-appearance: none;
  background: transparent;
  border: none;
  outline: none;
  padding: 0.72rem 2.5rem 0.72rem 0.5rem;
  font-size: 0.9rem;
  font-family: inherit;
  color: var(--text-primary, #1a202c);
  cursor: pointer;
  width: 100%;
}

.scloc-select option {
  color: var(--text-primary, #1a202c);
  background: var(--bg-card, #ffffff);
}

.scloc-chevron {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  pointer-events: none;
  color: var(--text-muted, #a0aec0);
}

.scloc-chevron svg {
  width: 16px;
  height: 16px;
  display: block;
}

.scloc-loader {
  position: absolute;
  right: 0.75rem;
  width: 16px;
  height: 16px;
  border: 2px solid var(--border-color, #e2e8f0);
  border-top-color: var(--color-primary, #1a3a6b);
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}

.scloc-hint {
  font-size: 0.75rem;
  color: var(--text-muted, #a0aec0);
  margin: 0;
}

@keyframes spin { to { transform: rotate(360deg); } }
</style>
