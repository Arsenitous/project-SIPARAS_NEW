<template>
  <div class="uploader">
    <!-- Drop Zone / Upload Trigger -->
    <div
      class="uploader-dropzone"
      :class="{
        'is-dragging': isDragging,
        'is-full': totalCount >= maxFiles,
        'is-compact': compact,
        'is-busy': isBusy
      }"
      @dragover.prevent="!isBusy && totalCount < maxFiles && (isDragging = true)"
      @dragleave.prevent="isDragging = false"
      @drop.prevent="handleDrop"
      @click="handleDropzoneClick"
    >
      <!-- Input tersembunyi khusus dropzone & slot '+' (bukan display:none agar tetap andal) -->
      <input
        type="file"
        accept="image/jpeg,image/png,image/jpg,image/webp,image/*"
        multiple
        class="uploader-sr-input"
        ref="fileInput"
        @change="handleFileUpload"
      />

      <div v-if="isUploading" class="uploader-state">
        <div class="uploader-spinner"></div>
        <p class="uploader-state-text">Mengompresi gambar...</p>
      </div>

      <div v-else-if="busy" class="uploader-state">
        <div class="uploader-spinner"></div>
        <p class="uploader-state-text">Mengunggah foto ke server...</p>
      </div>

      <div v-else-if="totalCount >= maxFiles" class="uploader-state">
        <span class="uploader-icon">✅</span>
        <p class="uploader-state-text">Maksimal {{ maxFiles }} foto sudah terpenuhi</p>
      </div>

      <div v-else class="uploader-state">
        <span class="uploader-icon">📸</span>
        <p class="uploader-state-title">
          {{ isDragging ? 'Lepaskan untuk upload' : title }}
        </p>
        <p class="uploader-state-sub">
          {{ subtitleText }}
        </p>
        <!-- Dua Tombol: Galeri & Kamera (native overlaid input untuk mobile Chrome / Google WebView) -->
        <div class="uploader-actions" @click.stop>
          <label
            class="btn btn-outline btn-sm uploader-native-btn"
            :class="{ 'is-disabled': isBusy || totalCount >= maxFiles }"
            @click.stop
          >
            <input
              ref="galleryInput"
              type="file"
              accept="image/jpeg,image/png,image/jpg,image/webp,image/*"
              multiple
              class="uploader-overlay-input"
              :disabled="isBusy || totalCount >= maxFiles"
              @change="handleFileUpload"
            />
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;flex-shrink:0;"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            <span>Pilih dari Galeri</span>
            <span style="opacity:0.6;font-size:0.75rem;flex-shrink:0;">({{ totalCount }}/{{ maxFiles }})</span>
          </label>

          <!-- Desktop HTTPS/localhost: buka popup Live Webcam -->
          <button
            v-if="useLiveCameraModal"
            type="button"
            class="btn btn-primary btn-sm uploader-camera-btn"
            @click.stop="showCameraModal = true"
            :disabled="isBusy || totalCount >= maxFiles"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;flex-shrink:0;"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg>
            <span>Ambil Foto</span>
          </button>

          <!-- Mobile / Non-HTTPS: input kamera native menempel langsung pada tombol tanpa JS .click() -->
          <label
            v-else
            class="btn btn-primary btn-sm uploader-native-btn uploader-camera-btn"
            :class="{ 'is-disabled': isBusy || totalCount >= maxFiles }"
            @click.stop
          >
            <input
              ref="cameraInput"
              type="file"
              accept="image/*"
              capture="environment"
              class="uploader-overlay-input"
              :disabled="isBusy || totalCount >= maxFiles"
              @change="handleFileUpload"
            />
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;flex-shrink:0;"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg>
            <span>Ambil Foto</span>
          </label>
        </div>

        <!-- Opsi cadangan kamera browser bila dibuka di perangkat sentuh melalui HTTPS -->
        <p v-if="!useLiveCameraModal && canUseWebCamera" class="uploader-cam-fallback" @click.stop>
          Kamera bawaan tidak terbuka?
          <button type="button" class="uploader-inline-link" @click.stop="showCameraModal = true" :disabled="isBusy">
            📷 Buka Kamera Browser
          </button>
        </p>
      </div>
    </div>

    <!-- Error Message -->
    <div v-if="errorMessage" class="uploader-error">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      {{ errorMessage }}
    </div>

    <!-- Preview Grid (mode pengajuan lokal) -->
    <div v-if="!hidePreviews && files.length > 0" class="uploader-previews">
      <div
        v-for="(file, index) in files"
        :key="index"
        class="preview-card"
      >
        <div class="preview-img-wrap">
          <img :src="file.preview" :alt="file.name" class="preview-img" />
          <button
            type="button"
            class="preview-remove"
            @click="removeFile(index)"
            title="Hapus foto"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:12px;height:12px;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>
          <div class="preview-badge">
            {{ formatSize(file.file.size) }}
          </div>
        </div>
        <p class="preview-name">{{ file.name }}</p>
      </div>

      <!-- Add more slot (if not full) -->
      <div
        v-if="totalCount < maxFiles"
        class="preview-add"
        @click="triggerFileInput"
        title="Tambah foto"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:22px;height:22px;color:var(--text-muted);"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      </div>
    </div>

    <!-- Modal Live Webcam Desktop -->
    <LiveCameraModal
      :show="showCameraModal"
      :title="cameraTitle"
      @close="showCameraModal = false"
      @capture="handleWebcamCapture"
    />
  </div>
</template>

<script setup>
import { ref, computed, onUnmounted } from 'vue';
import LiveCameraModal from '@/components/LiveCameraModal.vue';
import {
  compressImageFile,
  isImageFile,
  isLikelyMobileDevice,
  supportsLiveCamera,
} from '@/utils/compressImage';

const props = defineProps({
  label: { type: String, default: 'Lampiran Foto' },
  title: { type: String, default: 'Tambahkan foto temuan' },
  subtitle: { type: String, default: '' },
  cameraTitle: { type: String, default: 'Ambil Foto via Kamera' },
  maxFiles: { type: Number, default: 5 },
  externalCount: { type: Number, default: 0 },
  hidePreviews: { type: Boolean, default: false },
  compact: { type: Boolean, default: false },
  busy: { type: Boolean, default: false },
  modelValue: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'files-selected']);

const fileInput       = ref(null);
const galleryInput    = ref(null);
const cameraInput     = ref(null);
const files           = ref([]);
const isUploading     = ref(false);
const isDragging      = ref(false);
const errorMessage    = ref('');
const showCameraModal = ref(false);

const totalCount = computed(() =>
  (props.hidePreviews ? 0 : files.value.length) + Number(props.externalCount || 0)
);
const isBusy = computed(() => isUploading.value || props.busy);
const canUseWebCamera = computed(() => supportsLiveCamera());
const useLiveCameraModal = computed(() => !isLikelyMobileDevice() && canUseWebCamera.value);
const subtitleText = computed(() =>
  props.subtitle || `JPG, PNG, WebP · Maks ${props.maxFiles} foto · Auto-kompresi ≤500KB`
);

const triggerFileInput = () => {
  if (isBusy.value || totalCount.value >= props.maxFiles) return;
  fileInput.value?.click();
};

const handleDropzoneClick = (event) => {
  if (isBusy.value || totalCount.value >= props.maxFiles) return;
  if (event?.target?.closest?.('.uploader-actions, .uploader-cam-fallback')) return;
  fileInput.value?.click();
};

const formatSize = (bytes) => {
  if (bytes < 1024) return bytes + ' B';
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
  return (bytes / 1024 / 1024).toFixed(1) + ' MB';
};

const processFiles = async (selectedFiles, alreadyCompressed = false) => {
  errorMessage.value = '';
  if (isBusy.value || !selectedFiles?.length) return;

  const remaining = props.maxFiles - totalCount.value;
  if (remaining <= 0) {
    errorMessage.value = `Maksimal ${props.maxFiles} foto sudah terpenuhi.`;
    return;
  }

  let queue = selectedFiles;
  if (queue.length > remaining) {
    errorMessage.value = `Hanya bisa menambah ${remaining} foto lagi (maks. ${props.maxFiles}).`;
    queue = queue.slice(0, remaining);
  }

  isUploading.value = true;
  const acceptedFiles = [];

  try {
    for (const file of queue) {
      if (!isImageFile(file)) {
        errorMessage.value = 'Hanya format gambar (JPG/PNG/WebP) yang diperbolehkan.';
        continue;
      }
      const processedFile = alreadyCompressed ? file : await compressImageFile(file);
      acceptedFiles.push(processedFile);

      if (!props.hidePreviews) {
        const previewUrl = URL.createObjectURL(processedFile);
        files.value.push({ file: processedFile, preview: previewUrl, name: processedFile.name });
      }
    }

    if (acceptedFiles.length > 0) {
      if (!props.hidePreviews) {
        emit('update:modelValue', files.value.map(f => f.file));
      }
      emit('files-selected', acceptedFiles);
    }
  } catch (err) {
    errorMessage.value = err?.message || 'Gagal memproses gambar. Coba file lain.';
  } finally {
    isUploading.value = false;
    if (fileInput.value) fileInput.value.value = '';
    if (galleryInput.value) galleryInput.value.value = '';
    if (cameraInput.value) cameraInput.value.value = '';
  }
};

const handleFileUpload = (event) => {
  processFiles(Array.from(event.target.files || []), false);
};

const handleWebcamCapture = (capturedFile) => {
  if (capturedFile) {
    processFiles([capturedFile], true);
  }
};

const handleDrop = (event) => {
  isDragging.value = false;
  if (isBusy.value || totalCount.value >= props.maxFiles) return;
  const droppedFiles = Array.from(event.dataTransfer?.files || []);
  processFiles(droppedFiles, false);
};

const removeFile = (index) => {
  URL.revokeObjectURL(files.value[index].preview);
  files.value.splice(index, 1);
  emit('update:modelValue', files.value.map(f => f.file));
};

onUnmounted(() => {
  files.value.forEach((f) => {
    try { URL.revokeObjectURL(f.preview); } catch { /* noop */ }
  });
});
</script>

<style scoped>
.uploader { display: flex; flex-direction: column; gap: 0.875rem; }

/* ── Drop Zone ── */
.uploader-dropzone {
  border: 2px dashed var(--border-color, #e2e8f0);
  border-radius: var(--radius-lg, 14px);
  padding: 2rem 1.5rem;
  text-align: center;
  cursor: pointer;
  transition: border-color 0.2s, background 0.2s;
  background: var(--bg-page, #f7f8fc);
  position: relative;
}

.uploader-dropzone:hover:not(.is-full) {
  border-color: var(--color-primary, #1a3a6b);
  background: rgba(26, 58, 107, 0.03);
}

.uploader-dropzone.is-dragging {
  border-color: var(--color-primary, #1a3a6b);
  background: rgba(26, 58, 107, 0.06);
  border-style: solid;
}

.uploader-dropzone.is-full,
.uploader-dropzone.is-busy {
  cursor: default;
  opacity: 0.7;
}

.uploader-dropzone.is-compact {
  padding: 1.1rem 1rem;
}

.uploader-dropzone.is-compact .uploader-icon {
  font-size: 1.55rem;
  margin-bottom: 0.1rem;
}

.uploader-sr-input {
  position: fixed;
  top: -9999px;
  left: -9999px;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
}

.uploader-native-btn {
  position: relative;
  overflow: hidden;
  cursor: pointer;
  user-select: none;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.375rem;
  min-width: fit-content;
}

.uploader-native-btn.is-disabled {
  opacity: 0.55;
  pointer-events: none;
}

.uploader-overlay-input {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  margin: 0;
  padding: 0;
  font-size: 0;
  line-height: 0;
  cursor: pointer;
  z-index: 2;
  -webkit-tap-highlight-color: transparent;
}

.uploader-overlay-input::file-selector-button {
  cursor: pointer;
}

.uploader-cam-fallback {
  margin: 0.35rem 0 0 0;
  font-size: 0.74rem;
  color: var(--text-muted, #64748b);
}

.uploader-inline-link {
  border: none;
  background: none;
  padding: 0;
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--color-primary, #1a3a6b);
  text-decoration: underline;
  cursor: pointer;
}

/* ── State (icon + text) ── */
.uploader-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
}

.uploader-icon {
  font-size: 2.25rem;
  line-height: 1;
  margin-bottom: 0.25rem;
}

.uploader-state-title {
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--text-primary, #1a202c);
  margin: 0;
}

.uploader-state-sub {
  font-size: 0.775rem;
  color: var(--text-muted, #a0aec0);
  margin: 0;
}

.uploader-state-text {
  font-size: 0.875rem;
  color: var(--text-secondary, #4a5568);
  margin: 0;
}

.uploader-actions {
  display: flex;
  gap: 0.5rem;
  margin-top: 0.5rem;
  flex-wrap: wrap;
  justify-content: center;
}

/* Label yang digunakan sebagai tombol kamera */
.uploader-camera-btn {
  cursor: pointer;
  user-select: none;
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
}

.uploader-btn {
  margin-top: 0.5rem;
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
}

.uploader-spinner {
  width: 32px; height: 32px;
  border: 3px solid var(--border-color, #e2e8f0);
  border-top-color: var(--color-primary, #1a3a6b);
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

/* ── Error ── */
.uploader-error {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.8125rem;
  color: var(--color-error, #e53e3e);
  background: var(--color-error-bg, #fff5f5);
  padding: 0.5rem 0.875rem;
  border-radius: var(--radius-md, 10px);
  border: 1px solid rgba(229, 62, 62, 0.2);
}

/* ── Preview Grid ── */
.uploader-previews {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
  gap: 0.75rem;
}

.preview-card {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.preview-img-wrap {
  position: relative;
  border-radius: var(--radius-md, 10px);
  overflow: hidden;
  aspect-ratio: 1;
  background: var(--bg-page, #f7f8fc);
  border: 1.5px solid var(--border-color, #e2e8f0);
}

.preview-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.preview-remove {
  position: absolute;
  top: 4px; right: 4px;
  width: 22px; height: 22px;
  border-radius: 50%;
  background: rgba(0,0,0,0.65);
  color: #fff;
  border: none;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.15s;
}

.preview-img-wrap:hover .preview-remove { opacity: 1; }

/* Di mobile (touch device), tombol hapus selalu terlihat & aksi upload anti-crop */
@media (max-width: 768px) {
  .preview-remove {
    opacity: 1;
    width: 26px;
    height: 26px;
  }

  .uploader-actions {
    width: 100%;
  }
  .uploader-actions .btn,
  .uploader-camera-btn {
    flex: 1 0 auto;
    justify-content: center;
    max-width: 100%;
  }
}

@media (max-width: 560px) {
  .uploader-actions {
    flex-direction: column;
    align-items: stretch;
  }
  .uploader-actions .btn,
  .uploader-camera-btn {
    flex: none;
    width: 100%;
  }
}

.preview-badge {
  position: absolute;
  bottom: 4px; left: 4px;
  font-size: 0.65rem;
  font-weight: 700;
  background: rgba(0,0,0,0.55);
  color: #fff;
  padding: 1px 5px;
  border-radius: 4px;
}

.preview-name {
  font-size: 0.7rem;
  color: var(--text-muted, #a0aec0);
  text-overflow: ellipsis;
  overflow: hidden;
  white-space: nowrap;
  margin: 0;
  text-align: center;
}

/* ── Add More Slot ── */
.preview-add {
  aspect-ratio: 1;
  border: 2px dashed var(--border-color, #e2e8f0);
  border-radius: var(--radius-md, 10px);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: border-color 0.2s, background 0.2s;
}

.preview-add:hover {
  border-color: var(--color-primary, #1a3a6b);
  background: rgba(26, 58, 107, 0.04);
}

@keyframes spin { to { transform: rotate(360deg); } }
</style>
