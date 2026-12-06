<template>
  <div v-if="show" class="cam-modal-overlay">
    <div class="cam-modal" role="dialog" aria-modal="true" :aria-label="title">
      <div class="cam-modal-head">
        <div>
          <h3 class="cam-modal-title">📷 {{ title }}</h3>
          <p class="cam-modal-sub">Arahkan objek ke kamera lalu tekan tombol Jepret Foto.</p>
        </div>
        <button type="button" class="cam-modal-close" @click="handleClose" :disabled="isProcessing" title="Tutup kamera">
          ✕
        </button>
      </div>

      <div class="cam-modal-body">
        <!-- Viewfinder / Preview -->
        <div class="cam-stage">
          <div v-if="cameraError" class="cam-error-box">
            <div class="cam-error-icon">📷</div>
            <p class="cam-error-title">Kamera Tidak Dapat Diakses</p>
            <p class="cam-error-msg">{{ cameraError }}</p>
            <div class="cam-error-actions">
              <button type="button" class="btn btn-outline btn-sm" @click="startCamera()">
                🔄 Coba Lagi
              </button>
              <label class="btn btn-primary btn-sm cam-fallback-btn" style="position:relative;overflow:hidden;cursor:pointer;">
                <input
                  type="file"
                  accept="image/*"
                  capture="environment"
                  style="position:absolute;inset:0;width:100%;height:100%;opacity:0;margin:0;cursor:pointer;font-size:16px;"
                  @change="handleFallbackFile"
                />
                📁 Pilih Foto dari Perangkat
              </label>
            </div>
          </div>

          <template v-else-if="capturedPreviewUrl">
            <img :src="capturedPreviewUrl" alt="Preview hasil kamera" class="cam-video-preview" />
          </template>

          <template v-else>
            <video
              ref="videoRef"
              autoplay
              playsinline
              muted
              class="cam-video-preview"
            ></video>
            <div v-if="isStarting" class="cam-starting-overlay">
              <span class="cam-spinner"></span>
              <span>Membuka kamera...</span>
            </div>
          </template>
        </div>

        <p v-if="processError" class="cam-inline-error">{{ processError }}</p>
      </div>

      <div class="cam-modal-foot">
        <template v-if="capturedPreviewUrl">
          <button type="button" class="btn btn-outline btn-sm" @click="retakePhoto" :disabled="isProcessing">
            🔄 Foto Ulang
          </button>
          <button type="button" class="btn btn-primary btn-sm" @click="confirmCapture" :disabled="isProcessing">
            {{ isProcessing ? 'Mengompresi...' : '✅ Gunakan Foto' }}
          </button>
        </template>
        <template v-else-if="!cameraError">
          <button
            v-if="hasMultipleCameras"
            type="button"
            class="btn btn-outline btn-sm"
            @click="switchCamera"
            :disabled="isStarting || isProcessing"
            title="Ganti kamera depan / belakang"
          >
            🔄 Balik Kamera
          </button>
          <div style="display:flex;gap:0.5rem;margin-left:auto;">
            <button type="button" class="btn btn-outline btn-sm" @click="handleClose" :disabled="isProcessing">
              Batal
            </button>
            <button
              type="button"
              class="btn btn-primary btn-sm"
              @click="takeSnapshot"
              :disabled="isStarting || isProcessing"
            >
              📸 Jepret Foto
            </button>
          </div>
        </template>
        <template v-else>
          <button type="button" class="btn btn-outline btn-sm" @click="handleClose" style="margin-left:auto;">
            Tutup
          </button>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, nextTick, onUnmounted } from 'vue';
import { compressImageFile } from '@/utils/compressImage';

const props = defineProps({
  show: { type: Boolean, default: false },
  title: { type: String, default: 'Ambil Foto via Kamera' },
});

const emit = defineEmits(['close', 'capture']);

const videoRef = ref(null);
const activeStream = ref(null);
const isStarting = ref(false);
const isProcessing = ref(false);
const cameraError = ref('');
const processError = ref('');
const facingMode = ref('environment');
const videoDevices = ref([]);
const currentDeviceIndex = ref(0);
const hasMultipleCameras = ref(false);

const capturedBlob = ref(null);
const capturedPreviewUrl = ref('');

function stopStream() {
  if (activeStream.value) {
    activeStream.value.getTracks().forEach((track) => {
      try { track.stop(); } catch { /* noop */ }
    });
    activeStream.value = null;
  }
  if (videoRef.value) {
    videoRef.value.srcObject = null;
  }
}

function clearCaptured() {
  if (capturedPreviewUrl.value) {
    URL.revokeObjectURL(capturedPreviewUrl.value);
  }
  capturedPreviewUrl.value = '';
  capturedBlob.value = null;
}

async function refreshDeviceList() {
  try {
    const devices = await navigator.mediaDevices.enumerateDevices();
    const cams = devices.filter((d) => d.kind === 'videoinput');
    videoDevices.value = cams;
    hasMultipleCameras.value = cams.length > 1;
  } catch {
    videoDevices.value = [];
    hasMultipleCameras.value = false;
  }
}

async function startCamera(useSpecificDevice = false) {
  stopStream();
  clearCaptured();
  cameraError.value = '';
  processError.value = '';

  if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
    cameraError.value = 'Browser atau koneksi saat ini belum mendukung akses kamera langsung. Gunakan tombol Pilih Foto dari Perangkat di bawah.';
    return;
  }

  isStarting.value = true;
  try {
    const selectedDevice = useSpecificDevice && videoDevices.value[currentDeviceIndex.value];
    const videoConstraint = selectedDevice?.deviceId
      ? { deviceId: { exact: selectedDevice.deviceId }, width: { ideal: 1920 }, height: { ideal: 1080 } }
      : { facingMode: { ideal: facingMode.value }, width: { ideal: 1920 }, height: { ideal: 1080 } };

    let stream;
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: videoConstraint, audio: false });
    } catch {
      stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
    }

    if (!props.show) {
      stream.getTracks().forEach((t) => t.stop());
      return;
    }

    activeStream.value = stream;
    await nextTick();
    if (videoRef.value) {
      videoRef.value.srcObject = stream;
      await videoRef.value.play().catch(() => {});
    }
    await refreshDeviceList();
  } catch (err) {
    if (err?.name === 'NotAllowedError' || err?.name === 'PermissionDeniedError') {
      cameraError.value = 'Izin kamera ditolak oleh browser. Izinkan akses kamera di address bar atau pilih foto dari perangkat.';
    } else if (err?.name === 'NotFoundError' || err?.name === 'DevicesNotFoundError') {
      cameraError.value = 'Tidak ada perangkat kamera/webcam yang terdeteksi di perangkat ini.';
    } else {
      cameraError.value = 'Gagal membuka kamera. Pastikan kamera tidak sedang dipakai aplikasi lain.';
    }
  } finally {
    isStarting.value = false;
  }
}

async function switchCamera() {
  if (videoDevices.value.length > 1) {
    currentDeviceIndex.value = (currentDeviceIndex.value + 1) % videoDevices.value.length;
    await startCamera(true);
    return;
  }
  facingMode.value = facingMode.value === 'environment' ? 'user' : 'environment';
  await startCamera(false);
}

function takeSnapshot() {
  const video = videoRef.value;
  if (!video || !video.videoWidth || !video.videoHeight) {
    processError.value = 'Kamera belum siap, tunggu sebentar lalu coba jepret lagi.';
    return;
  }

  processError.value = '';
  const canvas = document.createElement('canvas');
  canvas.width = video.videoWidth;
  canvas.height = video.videoHeight;
  const ctx = canvas.getContext('2d');
  ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

  canvas.toBlob(
    (blob) => {
      if (!blob) {
        processError.value = 'Gagal mengambil gambar dari kamera.';
        return;
      }
      clearCaptured();
      capturedBlob.value = blob;
      capturedPreviewUrl.value = URL.createObjectURL(blob);
      stopStream();
    },
    'image/jpeg',
    0.92
  );
}

function retakePhoto() {
  startCamera(videoDevices.value.length > 1);
}

async function confirmCapture() {
  if (!capturedBlob.value) return;
  isProcessing.value = true;
  processError.value = '';
  try {
    const rawFile = new File([capturedBlob.value], `kamera-${Date.now()}.jpg`, {
      type: 'image/jpeg',
    });
    const compressed = await compressImageFile(rawFile);
    emit('capture', compressed);
    handleClose();
  } catch (err) {
    processError.value = err?.message || 'Gagal memproses foto hasil kamera.';
  } finally {
    isProcessing.value = false;
  }
}

async function handleFallbackFile(event) {
  const file = event.target.files?.[0];
  event.target.value = '';
  if (!file) return;

  isProcessing.value = true;
  processError.value = '';
  try {
    const compressed = await compressImageFile(file);
    emit('capture', compressed);
    handleClose();
  } catch (err) {
    processError.value = err?.message || 'Gagal memproses file foto.';
  } finally {
    isProcessing.value = false;
  }
}

function handleClose() {
  if (isProcessing.value) return;
  stopStream();
  clearCaptured();
  emit('close');
}

watch(
  () => props.show,
  (isOpen) => {
    if (isOpen) {
      facingMode.value = 'environment';
      currentDeviceIndex.value = 0;
      startCamera(false);
    } else {
      stopStream();
      clearCaptured();
    }
  },
  { immediate: true }
);

onUnmounted(() => {
  stopStream();
  clearCaptured();
});
</script>

<style scoped>
.cam-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.72);
  backdrop-filter: blur(4px);
  z-index: 1200;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.cam-modal {
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--border-color, #e2e8f0);
  border-radius: var(--radius-xl, 16px);
  width: 100%;
  max-width: 620px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: 0 25px 50px rgba(0, 0, 0, 0.35);
}

.cam-modal-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.95rem 1.25rem;
  border-bottom: 1px solid var(--border-color, #e2e8f0);
}

.cam-modal-title {
  margin: 0;
  font-size: 0.98rem;
  font-weight: 800;
  color: var(--color-primary, #1a3a6b);
}

.cam-modal-sub {
  margin: 0.15rem 0 0 0;
  font-size: 0.75rem;
  color: var(--text-muted, #64748b);
}

.cam-modal-close {
  width: 30px;
  height: 30px;
  border: none;
  border-radius: 50%;
  background: var(--bg-page, #f1f5f9);
  color: var(--text-muted, #64748b);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.cam-modal-close:hover { background: var(--border-color, #e2e8f0); }

.cam-modal-body {
  padding: 1rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.cam-stage {
  position: relative;
  width: 100%;
  min-height: 300px;
  max-height: 62dvh;
  background: #0f172a;
  border-radius: 12px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}

.cam-video-preview {
  width: 100%;
  height: 100%;
  max-height: 62dvh;
  object-fit: contain;
  display: block;
}

.cam-starting-overlay {
  position: absolute;
  inset: 0;
  background: rgba(15, 23, 42, 0.75);
  color: #f8fafc;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.65rem;
  font-size: 0.84rem;
}

.cam-spinner {
  width: 28px;
  height: 28px;
  border: 3px solid rgba(255, 255, 255, 0.25);
  border-top-color: #ffffff;
  border-radius: 50%;
  animation: cam-spin 0.7s linear infinite;
}

.cam-error-box {
  padding: 1.75rem 1.25rem;
  text-align: center;
  color: #f1f5f9;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
}

.cam-error-icon { font-size: 2rem; opacity: 0.85; }
.cam-error-title { margin: 0; font-size: 0.95rem; font-weight: 700; }
.cam-error-msg { margin: 0; font-size: 0.8rem; color: #cbd5e1; max-width: 420px; line-height: 1.45; }
.cam-error-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; justify-content: center; margin-top: 0.5rem; }

.cam-inline-error {
  margin: 0;
  font-size: 0.8rem;
  color: var(--color-error, #dc2626);
  background: var(--color-error-bg, #fef2f2);
  padding: 0.45rem 0.75rem;
  border-radius: 8px;
}

.cam-modal-foot {
  padding: 0.85rem 1.25rem;
  border-top: 1px solid var(--border-color, #e2e8f0);
  background: var(--bg-page, #f8fafc);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  flex-wrap: wrap;
}

@keyframes cam-spin { to { transform: rotate(360deg); } }
</style>
