<template>
  <div v-if="show" class="scan-modal-overlay">
    <div class="scan-modal" role="dialog" aria-modal="true">
      <div class="scan-modal-header">
        <h2 class="scan-modal-title">
          <Upload :size="16" :stroke-width="1.75" />
          <span>{{ isPo ? 'Unggah Scan PO Fisik' : 'Unggah Scan BAST Fisik' }}</span>
        </h2>
        <button type="button" class="scan-modal-close" @click="emitClose" :disabled="loading" aria-label="Tutup">
          <X :size="15" :stroke-width="1.75" />
        </button>
      </div>

      <form @submit.prevent="handleSubmit">
        <div class="scan-modal-body">
          <!-- Ringkasan Dokumen -->
          <div class="scan-modal-info">
            <div class="scan-info-top">
              <span class="scan-info-icon">
                <Package v-if="isPo" :size="16" :stroke-width="1.75" />
                <FileText v-else :size="16" :stroke-width="1.75" />
              </span>
              <div style="min-width:0;">
                <strong class="scan-info-title">{{ title }}</strong>
                <p v-if="subtitle" class="scan-info-sub">{{ subtitle }}</p>
              </div>
            </div>

            <div v-if="amountText || note || warning" class="scan-info-meta">
              <div v-if="amountText" class="scan-info-row">
                <span>{{ amountLabel }}</span>
                <strong class="tabular-nums" :style="{ color: amountColor || 'var(--color-primary)' }">{{ amountText }}</strong>
              </div>
              <div v-if="note" class="scan-info-note">
                {{ note }}
              </div>
              <div v-if="warning" class="scan-info-warning">
                <AlertTriangle :size="14" :stroke-width="1.75" style="flex-shrink:0;margin-top:1px;" />
                <span>{{ warning }}</span>
              </div>
            </div>
          </div>

          <!-- Input Berkas Scan -->
          <div>
            <label class="form-label">
              {{ isPo
                ? 'Berkas Scan PO Fisik (PDF/JPG/PNG, maks. 10 MB)'
                : 'Berkas Scan BAST Fisik (PDF/JPG/PNG, maks. 10 MB)' }}
              <span style="color:var(--color-error);">*</span>
            </label>
            <input
              ref="fileInputRef"
              type="file"
              accept=".pdf,.jpg,.jpeg,.png"
              class="form-input"
              required
              @change="onFileChange"
            />
            <p class="scan-field-hint">
              <template v-if="isPo">
                Wajib memuat tanda tangan basah pejabat berwenang serta stempel resmi sesuai PO yang diterbitkan.
              </template>
              <template v-else>
                Wajib memuat tanda tangan basah pihak terkait dan stempel resmi sesuai data Berita Acara terakhir.
              </template>
            </p>
          </div>
        </div>

        <div class="scan-modal-footer">
          <button
            v-if="!isPo && showEditBaButton"
            type="button"
            class="btn btn-outline btn-sm"
            @click="$emit('edit-ba')"
            :disabled="loading"
            title="Sesuaikan biaya, pelaksana, foto, atau catatan di Edit BA terlebih dahulu"
          >
            <Pencil :size="14" :stroke-width="1.75" />
            <span>Edit BA</span>
          </button>
          <div class="scan-footer-right">
            <button type="button" class="btn btn-outline btn-sm" @click="emitClose" :disabled="loading">
              Batal
            </button>
            <button type="submit" class="btn btn-primary btn-sm" :disabled="loading || !selectedFile">
              <Upload :size="14" :stroke-width="1.75" />
              <span>{{ loading
                ? 'Mengunggah...'
                : (isPo ? 'Unggah & Arsipkan PO' : 'Unggah & Arsipkan BAST') }}</span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { Upload, X, Package, FileText, AlertTriangle, Pencil } from 'lucide-vue-next';

const props = defineProps({
  show: { type: Boolean, default: false },
  type: { type: String, default: 'po' }, // 'po' | 'bast'
  title: { type: String, default: '' },
  subtitle: { type: String, default: '' },
  amountLabel: { type: String, default: '' },
  amountText: { type: String, default: '' },
  amountColor: { type: String, default: '' },
  note: { type: String, default: '' },
  warning: { type: String, default: '' },
  showEditBaButton: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit', 'edit-ba']);

const fileInputRef = ref(null);
const selectedFile = ref(null);
const isPo = computed(() => props.type === 'po');

watch(
  () => props.show,
  (open) => {
    selectedFile.value = null;
    if (!open && fileInputRef.value) {
      fileInputRef.value.value = '';
    }
  }
);

function onFileChange(e) {
  selectedFile.value = e.target.files?.[0] || null;
}

function handleSubmit() {
  if (!selectedFile.value || props.loading) return;
  emit('submit', selectedFile.value);
}

function emitClose() {
  if (props.loading) return;
  emit('close');
}
</script>

<style scoped>
.scan-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.5);
  z-index: 950;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.scan-modal {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 6px;
  width: 100%;
  max-width: 500px;
  box-shadow: var(--shadow-lg);
  overflow: hidden;
  animation: scan-modal-in 0.15s ease;
}

@keyframes scan-modal-in {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}

.scan-modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.9rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
}

.scan-modal-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}

.scan-modal-close {
  width: 28px;
  height: 28px;
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  border-radius: 4px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  transition: background-color 0.12s, color 0.12s;
  flex-shrink: 0;
}
.scan-modal-close:hover { background: var(--bg-page); color: var(--text-primary); }

.scan-modal-body {
  padding: 1.15rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.scan-modal-info {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  border-radius: 5px;
  padding: 0.75rem 0.9rem;
  border-left: 3px solid var(--color-primary);
}

.scan-info-top {
  display: flex;
  align-items: center;
  gap: 0.55rem;
}

.scan-info-icon {
  color: var(--color-primary);
  display: inline-flex;
  align-items: center;
  flex-shrink: 0;
}
.dark .scan-info-icon {
  color: var(--color-info);
}

.scan-info-title {
  display: block;
  font-size: 0.875rem;
  color: var(--text-primary);
}

.scan-info-sub {
  font-size: 0.76rem;
  color: var(--text-muted);
  margin: 2px 0 0 0;
  line-height: 1.35;
}

.scan-info-meta {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  border-top: 1px dashed var(--border-color);
  padding-top: 0.45rem;
  font-size: 0.78rem;
  color: var(--text-secondary);
}

.scan-info-row {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
}

.scan-info-note {
  color: var(--text-muted);
  line-height: 1.35;
}

.scan-info-warning {
  display: flex;
  align-items: flex-start;
  gap: 0.375rem;
  margin-top: 0.2rem;
  padding: 0.4rem 0.55rem;
  border-radius: 4px;
  background: var(--color-warning-bg);
  border: 1px solid var(--color-warning-border);
  color: var(--color-warning);
  font-size: 0.74rem;
  line-height: 1.35;
}

.scan-field-hint {
  font-size: 0.74rem;
  color: var(--text-muted);
  margin: 0.3rem 0 0 0;
  line-height: 1.4;
}

.scan-modal-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.65rem;
  padding: 0.8rem 1.25rem;
  border-top: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
}

.scan-footer-right {
  display: flex;
  gap: 0.45rem;
  margin-left: auto;
}

@media (max-width: 600px) {
  .scan-modal { max-width: calc(100vw - 1.5rem); }
  .scan-modal-header,
  .scan-modal-body { padding: 0.9rem 1rem; }
  .scan-modal-footer {
    padding: 0.8rem 1rem;
    flex-direction: column-reverse;
    align-items: stretch;
  }
  .scan-footer-right {
    margin-left: 0;
    flex-direction: column-reverse;
  }
  .scan-modal-footer .btn { width: 100%; justify-content: center; }
}
</style>
