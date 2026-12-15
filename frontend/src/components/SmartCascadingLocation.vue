<template>
  <div class="scloc-wrapper">
    <!-- Step A: Unit Operasional -->
    <div class="scloc-field">
      <label class="scloc-label">
        Unit Kerja <span class="scloc-req">*</span>
      </label>
      <!-- Jika unit terkunci (kepsek / dept_ygpkb) -> tampilkan nama unit + ikon Lock -->
      <div v-if="isUnitLocked" class="scloc-select-wrap locked" title="Unit dikunci sesuai akun">
        <span class="scloc-icon" aria-hidden="true">
          <Building2 :size="15" :stroke-width="1.75" />
        </span>
        <span class="scloc-locked-text">{{ lockedUnitName }}</span>
        <span class="scloc-lock-badge" aria-label="Terkunci">
          <Lock :size="14" :stroke-width="1.75" />
        </span>
        <input type="hidden" :value="selectedUnit" />
      </div>

      <!-- Jika bebas -> dropdown ketik-able -->
      <template v-else>
        <SearchableSelect
          v-model="selectedUnit"
          :options="unitOptions"
          :disabled="isLoadingUnits"
          :placeholder="isLoadingUnits ? 'Memuat daftar unit...' : '— Pilih Unit Kerja —'"
          no-data-text="Unit kerja tidak ditemukan"
          required
          @change="handleUnitChange"
        >
          <template #prefix>
            <Building2 :size="15" :stroke-width="1.75" />
          </template>
        </SearchableSelect>
      </template>
      <p v-if="!isUnitLocked && isAspWilayah" class="scloc-hint">
        <MapPin :size="13" :stroke-width="1.75" />
        <span>Wilayah kerja ASP Anda.</span>
      </p>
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
import { Building2, Lock, MapPin } from 'lucide-vue-next';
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
  return found?.name || authStore.user?.unit?.name || `Unit #${authStore.user?.unit_id}`;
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
  gap: 0.85rem;
}

.scloc-field {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.scloc-label {
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  color: var(--text-secondary);
}

.scloc-req {
  color: var(--color-error, #dc2626);
  margin-left: 2px;
}

.scloc-select-wrap {
  position: relative;
  display: flex;
  align-items: center;
  background: var(--bg-input);
  border: 1px solid var(--border-input);
  border-radius: var(--radius-sm, 4px);
  overflow: hidden;
  min-height: 38px;
}

.scloc-select-wrap.locked {
  background: var(--bg-surface-subtle);
  border-color: var(--border-color);
  cursor: default;
}

.scloc-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 0.2rem 0 0.7rem;
  color: var(--text-muted);
  flex-shrink: 0;
}

.scloc-locked-text {
  flex: 1;
  padding: 0.45rem 0.5rem;
  font-size: 0.875rem;
  font-weight: 600;
  color: var(--text-primary);
}

.scloc-lock-badge {
  display: inline-flex;
  align-items: center;
  padding-right: 0.7rem;
  color: var(--text-muted);
  flex-shrink: 0;
}

.scloc-hint {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.74rem;
  color: var(--text-muted);
  margin: 0;
}
</style>
