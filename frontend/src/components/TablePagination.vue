<template>
  <div v-if="totalItems > 0" class="table-pagination">
    <div class="pagination-info">
      Menampilkan <strong>{{ pageStart }}</strong> - <strong>{{ pageEnd }}</strong> dari <strong>{{ totalItems }}</strong> {{ itemLabel }}
      <span v-if="extraInfo" class="pagination-extra">{{ extraInfo }}</span>
    </div>
    <div class="pagination-controls">
      <div class="per-page-wrap">
        <span class="per-page-label">Tampilkan:</span>
        <SearchableSelect
          :model-value="perPage"
          :options="pageSizeSelectOptions"
          size="compact"
          :clearable="false"
          :clear-model-on-invalid="false"
          :show-error-message="false"
          menu-min-width="140px"
          style="width:76px;"
          placeholder="Jumlah..."
          no-data-text="Opsi tidak ada"
          @change="onPerPageChange"
        />
      </div>
      <div v-if="totalPages > 1" class="page-nav">
        <button
          type="button"
          class="btn btn-outline btn-xs page-nav-btn"
          :disabled="currentPage <= 1"
          @click="$emit('update:currentPage', currentPage - 1)"
        >
          ‹ Sebelumnya
        </button>
        <span class="page-indicator">{{ currentPage }} / {{ totalPages }}</span>
        <button
          type="button"
          class="btn btn-outline btn-xs page-nav-btn"
          :disabled="currentPage >= totalPages"
          @click="$emit('update:currentPage', currentPage + 1)"
        >
          Berikutnya ›
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import SearchableSelect from '@/components/SearchableSelect.vue';

const props = defineProps({
  currentPage: { type: Number, required: true },
  perPage: { type: Number, required: true },
  totalItems: { type: Number, required: true },
  pageStart: { type: Number, required: true },
  pageEnd: { type: Number, required: true },
  totalPages: { type: Number, required: true },
  itemLabel: { type: String, default: 'data' },
  extraInfo: { type: String, default: '' },
  pageSizeOptions: { type: Array, default: () => [10, 25, 50, 100] },
});

const emit = defineEmits(['update:currentPage', 'update:perPage']);

const pageSizeSelectOptions = computed(() =>
  (props.pageSizeOptions || []).map((opt) => ({
    value: opt,
    label: String(opt),
  }))
);

function onPerPageChange(val) {
  const nextVal = Number(val) || 25;
  emit('update:perPage', nextVal);
  emit('update:currentPage', 1);
}
</script>

<style scoped>
.table-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem;
  padding: 0.875rem 1.25rem;
  border-top: 1px solid var(--border-color);
  background: var(--bg-card);
}
.pagination-info {
  font-size: 0.8rem;
  color: var(--text-secondary);
}
.pagination-extra {
  color: var(--text-muted);
  margin-left: 0.25rem;
}
.pagination-controls {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}
.per-page-wrap {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}
.per-page-label {
  font-size: 0.78rem;
  color: var(--text-muted);
  white-space: nowrap;
}
.per-page-select {
  height: 32px;
  min-width: 70px;
  width: auto !important;
  font-size: 0.78rem;
  padding: 0 1.75rem 0 0.65rem !important;
  background-position: right 0.45rem center !important;
  border-radius: var(--radius-sm);
}
.page-nav {
  display: flex;
  align-items: center;
  gap: 0.375rem;
}
.page-nav-btn {
  height: 30px;
  padding: 0 0.625rem;
  font-size: 0.78rem;
}
.page-indicator {
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--text-primary);
  padding: 0 0.375rem;
  white-space: nowrap;
}
</style>
