<template>
  <div v-if="show" class="po-modal-overlay">
    <div class="bast-modal">
      <!-- Header -->
      <div class="bast-modal-header">
        <div>
          <div class="bast-modal-kicker">
            <template v-if="ticketData">
              <button
                type="button"
                class="bast-kicker-link"
                @click="goToTicketDetail"
                title="Buka halaman Detail Tiket"
              >
                <Ticket :size="13" :stroke-width="1.75" />
                <span class="tabular-nums">Tiket #{{ String(ticketData.id).padStart(4, '0') }}</span>
                <ArrowUpRight :size="12" :stroke-width="1.75" />
              </button>
              <span> · {{ ticketData.unit?.name || '—' }}</span>
            </template>
            <span v-else>Memuat Data Tiket...</span>
          </div>
          <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-top:0.2rem;">
            <h2 class="bast-modal-title" style="margin:0;">
              <component :is="categoryIconComponent" :size="16" :stroke-width="1.75" />
              <span>{{ categoryMeta.title }}</span>
            </h2>
            <span
              v-if="ticketData && isLocked"
              class="badge badge-success"
            >
              Arsip Scan
            </span>
            <span
              v-else-if="ticketData && modalMode === 'detail'"
              class="badge badge-info"
            >
              Pratinjau BA
            </span>
          </div>
        </div>
        <button type="button" class="bast-modal-close" @click="emitClose" :disabled="isSubmitting || isUploadingPhoto" aria-label="Tutup">
          <X :size="15" :stroke-width="1.75" />
        </button>
      </div>

      <!-- Loading -->
      <div v-if="isLoading" class="bast-loading-state">
        <span class="spinner"></span>
        <span>Memuat rincian tiket, PO, dan dokumentasi foto...</span>
      </div>

      <!-- Form -->
      <form v-else-if="ticketData" @submit.prevent="handleSubmit(false)" class="bast-modal-body">
        <!-- Banner Locked -->
        <div v-if="isLocked" class="bast-lock-banner">
          <Lock :size="15" :stroke-width="1.75" style="flex-shrink:0;margin-top:1px;" />
          <div>
            <strong>Dokumen Terkunci Permanen (Arsip TTD):</strong>
            Scan bertanda tangan basah sudah diunggah sehingga isi Berita Acara dan foto hasil tidak dapat diubah lagi.
          </div>
        </div>
        <!-- Banner Mode Lihat Detail BA -->
        <div v-else-if="modalMode === 'detail'" class="bast-detail-banner">
          <Eye :size="15" :stroke-width="1.75" style="flex-shrink:0;" />
          <div style="flex:1;">
            <strong>Mode Pratinjau Detail Berita Acara:</strong>
            Anda dapat meninjau rincian Berita Acara dan memperbesar foto hasil.
            <span v-if="!canEditModal">Hubungi admin/pengelola Sarpras jika perlu pembaruan data atau foto.</span>
          </div>
          <button
            v-if="canEditModal"
            type="button"
            class="btn btn-primary btn-xs"
            @click="modalMode = 'edit'"
          >
            <Pencil :size="13" :stroke-width="1.75" />
            <span>Edit BA &amp; Foto</span>
          </button>
        </div>

        <!-- Ringkasan Referensi Tiket (Read-Only) -->
        <div class="bast-ref-box">
          <div class="bast-ref-item">
            <span class="bast-ref-label">Kegiatan Tiket:</span>
            <strong>{{ ticketData.title }}</strong>
          </div>
          <div class="bast-ref-item">
            <span class="bast-ref-label">Lokasi Awal:</span>
            <strong>{{ defaultLocationText }}</strong>
          </div>
          <div v-if="procedureType === 'mutasi' && ticketData.target_unit" class="bast-ref-item">
            <span class="bast-ref-label">Unit Tujuan:</span>
            <strong>{{ ticketData.target_unit?.name || ticketData.targetUnit?.name || '—' }}<span v-if="ticketData.target_location_name"> — {{ ticketData.target_location_name }}</span></strong>
          </div>
          <div v-if="procedureType === 'pemutihan'" class="bast-ref-item">
            <span class="bast-ref-label">Tindakan Pemutihan:</span>
            <span class="badge badge-info">{{ disposalMeta.badge }}</span>
          </div>
        </div>

        <!-- Baris 1: Tanggal & Pelaksana -->
        <div class="bast-grid-2">
          <div>
            <label class="form-label">Tanggal Berita Acara <span class="req">*</span></label>
            <input
              type="date"
              v-model="form.handover_date"
              class="form-input"
              required
              :disabled="isViewOnly"
            />
          </div>

          <div v-if="categoryMeta.showExecutor">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
              <label class="form-label" style="margin-bottom:0.35rem;">Pelaksana / Teknisi / Vendor <span class="req">*</span></label>
              <button
                v-if="!isViewOnly && form.executor_or_vendor_name !== autoExecutorDefault"
                type="button"
                class="bast-link-btn"
                @click="resetExecutorToDefault"
                title="Kembalikan ke pelaksana bawaan PO / Tim Internal Sarpras"
              >
                <RotateCcw :size="12" :stroke-width="1.75" />
                <span>Bawaan ({{ autoExecutorDefault }})</span>
              </button>
            </div>
            <input
              type="text"
              v-model="form.executor_or_vendor_name"
              class="form-input"
              maxlength="150"
              required
              :disabled="isViewOnly"
              placeholder="Contoh: Tim Internal Sarpras / CV Karya Teknik"
            />
          </div>
        </div>

        <!-- Detail Pekerjaan / Pelaksanaan (Utama) -->
        <div>
          <label class="form-label">{{ categoryMeta.workLabel }} <span class="req">*</span></label>
          <textarea
            v-model="form.work_details"
            class="form-input"
            rows="3"
            maxlength="4000"
            required
            :disabled="isViewOnly"
            :placeholder="categoryMeta.workPlaceholder"
          ></textarea>
        </div>

        <!-- Baris Biaya (Non-Pemutihan) + Status Hasil Akhir -->
        <div class="bast-grid-2">
            <div v-if="categoryMeta.showCost">
              <label class="form-label">Realisasi Biaya Riil (Rp)</label>
              <input
                type="number"
                min="0"
                step="1000"
                v-model.number="form.actual_cost"
                class="form-input"
                :disabled="isViewOnly"
                placeholder="0"
              />
              <div class="bast-cost-hints">
                <span class="bast-hint-pill tabular-nums">Est. Tiket: {{ formatRp(ticketData.estimated_cost) }}</span>
                <span v-if="poTotal > 0" class="bast-hint-pill tabular-nums">Total PO: {{ formatRp(poTotal) }}</span>
                <button
                  v-if="!isViewOnly && poTotal > 0 && Number(form.actual_cost || 0) !== poTotal"
                  type="button"
                  class="bast-link-btn"
                  @click="form.actual_cost = poTotal"
                  title="Samakan biaya BA dengan total PO aktif"
                >
                  <RotateCcw :size="12" :stroke-width="1.75" />
                  <span>Samakan dgn Total PO</span>
                </button>
                <span v-if="costDiffLabel" :class="['bast-hint-pill', 'tabular-nums', costDiff > 0 ? 'pill-warn' : 'pill-ok']">
                  Selisih vs Est: {{ costDiffLabel }}
                </span>
              </div>
            </div>

          <div>
            <label class="form-label">Status / Kondisi Hasil Akhir</label>
            <select v-model="resultPresetChoice" class="form-select" :disabled="isViewOnly">
              <option value="">— Opsional / Pilih Status —</option>
              <option v-for="opt in categoryMeta.resultOptions" :key="opt" :value="opt">{{ opt }}</option>
              <option value="__custom__">Ketik status khusus...</option>
            </select>
            <input
              v-if="resultPresetChoice === '__custom__'"
              type="text"
              v-model="customResultStatus"
              class="form-input"
              style="margin-top:0.45rem;"
              maxlength="100"
              :disabled="isViewOnly"
              placeholder="Tuliskan status hasil akhir..."
            />
          </div>
        </div>

        <!-- Khusus Pemutihan -->
        <div v-if="procedureType === 'pemutihan'" class="bast-grid-2">
          <div v-if="disposalMeta.showSalvage">
            <label class="form-label">Nominal Hasil Penjualan / Lelang Riil (Rp)</label>
            <input
              type="number"
              min="0"
              step="1000"
              v-model.number="form.actual_salvage_value"
              class="form-input"
              :disabled="isViewOnly"
              placeholder="Contoh: 4250000"
            />
            <div class="bast-cost-hints" v-if="Number(ticketData.estimated_salvage_value || 0) > 0">
              <span class="bast-hint-pill">Estimasi awal: {{ formatRp(ticketData.estimated_salvage_value) }}</span>
            </div>
          </div>

          <div :style="!disposalMeta.showSalvage ? 'grid-column: 1 / -1;' : ''">
            <label class="form-label">{{ disposalMeta.recipientLabel }}</label>
            <input
              type="text"
              v-model="form.disposal_recipient"
              class="form-input"
              maxlength="255"
              :disabled="isViewOnly"
              :placeholder="disposalMeta.recipientPlaceholder"
            />
          </div>
        </div>

        <!-- Catatan Tambahan -->
        <div>
          <label class="form-label">Catatan Tambahan Berita Acara (Opsional)</label>
          <textarea
            v-model="form.general_notes"
            class="form-input"
            rows="2"
            maxlength="2000"
            :disabled="isViewOnly"
            placeholder="Catatan tambahan, masa garansi, kelengkapan nota/kwitansi fisik, dll..."
          ></textarea>
        </div>

        <!-- PANEL COLLAPSE: SESUAIKAN DAFTAR BARANG / LOKASI DARI TIKET -->
        <div class="bast-collapse-card">
          <button type="button" class="bast-collapse-trigger" @click="toggleCollapse">
            <div class="bast-collapse-head-left">
              <ChevronRight :size="15" :stroke-width="1.75" class="bast-collapse-arrow" :class="{ open: isCollapseOpen }" />
              <div>
                <div class="bast-collapse-title">
                  Sesuaikan Daftar Barang / Lokasi dari Pengajuan Tiket
                  <span class="badge" :class="useCustomDetails ? 'badge-warning' : 'badge-success'" style="font-size:0.7rem;">
                    {{ useCustomDetails ? 'Diedit Khusus BA' : 'Ikut Tiket Asli' }}
                  </span>
                </div>
                <div class="bast-collapse-sub">
                  <template v-if="isViewOnly">
                    {{ useCustomDetails ? 'Berita Acara ini menggunakan rincian lokasi/daftar barang yang disesuaikan.' : 'Daftar barang &amp; lokasi mengikuti pengajuan awal tiket.' }}
                  </template>
                  <template v-else>
                    Biarkan tertutup jika daftar barang &amp; lokasi di PDF cukup mengikuti pengajuan tiket. Buka jika ingin menyesuaikan khusus Berita Acara.
                  </template>
                </div>
              </div>
            </div>
          </button>

          <div v-if="isCollapseOpen" class="bast-collapse-body">
            <div class="bast-collapse-toolbar">
              <span class="bast-collapse-note">
                <Pencil :size="13" :stroke-width="1.75" />
                <span>Perubahan di sini hanya berlaku pada PDF Berita Acara (pengajuan awal tiket tidak berubah).</span>
              </span>
              <button
                v-if="!isViewOnly"
                type="button"
                class="btn btn-outline btn-xs"
                @click="resetCustomToTicket"
              >
                <RotateCcw :size="13" :stroke-width="1.75" />
                <span>Atur Ulang &amp; Tutup (Ikut Tiket)</span>
              </button>
            </div>

            <div>
              <label class="form-label">Keterangan Lokasi Spesifik di PDF BA (Opsional)</label>
              <input
                type="text"
                v-model="customLocation"
                class="form-input"
                maxlength="255"
                :disabled="isViewOnly"
                placeholder="Contoh: Ruang Kelas 11 IPA 2 (Lt. 2) — Unit AC Sisi Kanan"
              />
            </div>

            <div>
              <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.45rem;flex-wrap:wrap;">
                <label class="form-label" style="margin-bottom:0;">Daftar Barang / Komponen di PDF Berita Acara</label>
                <button v-if="!isViewOnly" type="button" class="btn btn-outline btn-xs" @click="addCustomItemRow">
                  + Tambah Baris
                </button>
              </div>

              <div v-if="customItems.length === 0" class="bast-empty-items">
                Belum ada baris barang. <template v-if="!isViewOnly">Klik <strong>+ Tambah Baris</strong> jika ingin menampilkan tabel rincian di PDF BA, atau biarkan kosong.</template>
              </div>

              <div v-else class="bast-items-list">
                <div v-for="(row, idx) in customItems" :key="idx" class="bast-item-row">
                  <div class="bast-item-grid">
                    <div>
                      <label class="bast-mini-lbl">Kode Inv.</label>
                      <input type="text" v-model="row.inventory_code" class="form-input bast-input-sm" maxlength="80" :disabled="isViewOnly" placeholder="-" />
                    </div>
                    <div>
                      <label class="bast-mini-lbl">Nama &amp; Spesifikasi Barang *</label>
                      <input type="text" v-model="row.item_description" class="form-input bast-input-sm" maxlength="255" required :disabled="isViewOnly" placeholder="Nama barang / jasa..." />
                    </div>
                    <div>
                      <label class="bast-mini-lbl">Jml *</label>
                      <input type="number" min="1" v-model.number="row.quantity" class="form-input bast-input-sm" required :disabled="isViewOnly" />
                    </div>
                    <div>
                      <label class="bast-mini-lbl">Satuan</label>
                      <input type="text" v-model="row.unit_metric" class="form-input bast-input-sm" maxlength="30" :disabled="isViewOnly" placeholder="Unit" />
                    </div>
                    <div>
                      <label class="bast-mini-lbl">Kondisi</label>
                      <select v-model="row.condition_status" class="form-select bast-input-sm" :disabled="isViewOnly">
                        <option value="baik">Baik</option>
                        <option value="rusak_ringan">Rusak Ringan</option>
                        <option value="rusak_berat">Rusak Berat</option>
                        <option value="afkir">Afkir</option>
                      </select>
                    </div>
                    <div>
                      <label class="bast-mini-lbl">Catatan Terima</label>
                      <input type="text" v-model="row.item_notes" class="form-input bast-input-sm" maxlength="255" :disabled="isViewOnly" placeholder="Opsional..." />
                    </div>
                  </div>
                  <button
                    v-if="!isViewOnly"
                    type="button"
                    class="bast-row-del"
                    @click="removeCustomItemRow(idx)"
                    title="Hapus baris"
                    aria-label="Hapus baris"
                  >
                    <X :size="13" :stroke-width="1.75" />
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- BAGIAN SATU SET: FOTO HASIL / DOKUMENTASI BAST -->
        <div class="bast-photos-box">
          <div class="bast-photos-head">
            <div>
              <div class="bast-photos-title">
                <Camera :size="15" :stroke-width="1.75" />
                <span class="tabular-nums">Foto Dokumentasi Hasil / Serah Terima ({{ afterPhotos.length }}/5)</span>
              </div>
              <div class="bast-photos-sub">
                Otomatis ditampilkan di Detail Tiket (mode pratinjau) dan dilampirkan pada PDF Berita Acara.
              </div>
            </div>
            <button
              v-if="modalMode === 'detail' && canEditModal && !isLocked"
              type="button"
              class="btn btn-outline btn-xs"
              @click="modalMode = 'edit'"
            >
              <Pencil :size="13" :stroke-width="1.75" />
              <span>Kelola / Tambah Foto</span>
            </button>
          </div>

          <!-- Uploader Kamera & Galeri dengan Kompresi Otomatis (Hanya Mode Edit) -->
          <ImageCompressorUploader
            v-if="!isViewOnly && afterPhotos.length < 5"
            title="Tambahkan foto hasil pengerjaan / serah terima"
            camera-title="Ambil Foto Hasil Pekerjaan"
            :max-files="5"
            :external-count="afterPhotos.length"
            :hide-previews="true"
            :compact="true"
            :busy="isUploadingPhoto"
            @files-selected="handleUploadSelectedPhotos"
          />

          <div v-if="afterPhotos.length > 0" class="bast-photos-grid">
            <div v-for="photo in afterPhotos" :key="photo.id" class="bast-photo-item">
              <button
                type="button"
                class="bast-photo-zoom"
                @click="previewPhoto = photo"
                title="Klik untuk memperbesar foto"
              >
                <img v-if="photoUrls[photo.id]" :src="photoUrls[photo.id]" :alt="photo.caption || 'Foto BAST'" class="bast-photo-img" />
                <div v-else class="bast-photo-placeholder">Memuat...</div>
              </button>
              <button
                v-if="!isViewOnly"
                type="button"
                class="bast-photo-del"
                @click.stop="handleDeletePhoto(photo)"
                :disabled="deletingPhotoId === photo.id"
                title="Hapus foto ini"
                aria-label="Hapus foto"
              >
                <X :size="12" :stroke-width="2" />
              </button>
            </div>
          </div>
          <div v-else class="bast-photos-empty">
            <span v-if="!isViewOnly">Belum ada foto hasil BAST. Gunakan tombol <strong>Pilih dari Galeri</strong> atau <strong>Ambil Foto</strong> (kamera) di atas (maks. 5 foto).</span>
            <span v-else>Belum ada foto dokumentasi hasil yang dilampirkan pada Berita Acara ini.</span>
          </div>
        </div>

        <!-- Footer -->
        <div class="bast-modal-footer">
          <div class="bast-footer-status">
            Status saat ini: <strong>{{ formatBastStatusLabel(existingBast?.status || 'draft') }}</strong>
          </div>
          <div class="bast-footer-btns">
            <button type="button" class="btn btn-outline btn-sm" @click="emitClose" :disabled="isSubmitting || isUploadingPhoto">
              {{ isViewOnly ? 'Tutup' : 'Batal' }}
            </button>
            <button
              v-if="!isViewOnly"
              type="submit"
              class="btn btn-outline btn-sm"
              :disabled="isSubmitting || isUploadingPhoto"
            >
              {{ isSubmitting && !downloadAfterSave ? 'Menyimpan...' : 'Simpan Berita Acara' }}
            </button>
            <button
              v-if="!isViewOnly"
              type="button"
              class="btn btn-primary btn-sm"
              @click="handleSubmit(true)"
              :disabled="isSubmitting || isUploadingPhoto"
            >
              {{ isSubmitting && downloadAfterSave ? 'Memproses PDF...' : 'Simpan & Unduh PDF' }}
            </button>
            <button
              v-if="isViewOnly && modalMode === 'detail' && canEditModal && !isLocked"
              type="button"
              class="btn btn-primary btn-sm"
              @click="modalMode = 'edit'"
            >
              <Pencil :size="14" :stroke-width="1.75" />
              <span>Edit BA &amp; Foto</span>
            </button>
            <button
              v-if="isViewOnly && existingBast?.scan_document_path"
              type="button"
              class="btn btn-info btn-sm"
              @click="downloadCurrentScan"
              :disabled="isDownloadingScan"
            >
              <FileSearch :size="14" :stroke-width="1.75" />
              <span>{{ isDownloadingScan ? 'Mengunduh...' : 'Cek Scan' }}</span>
            </button>
            <button
              v-else-if="isViewOnly && existingBast"
              type="button"
              class="btn btn-pdf btn-sm"
              @click="downloadCurrentPdf"
              :disabled="isDownloadingPdf"
            >
              <Download :size="14" :stroke-width="1.75" />
              <span>{{ isDownloadingPdf ? 'Mengunduh...' : 'Unduh PDF' }}</span>
            </button>
          </div>
        </div>
      </form>
    </div>

    <!-- Lightbox Pratinjau Foto BA -->
    <div v-if="previewPhoto" class="bast-lightbox-overlay">
      <div class="bast-lightbox-card">
        <div class="bast-lightbox-head">
          <span class="bast-lightbox-title">
            <Camera :size="15" :stroke-width="1.75" />
            <span>Foto Dokumentasi Berita Acara</span>
          </span>
          <div style="display:flex;gap:0.45rem;align-items:center;">
            <a
              v-if="photoUrls[previewPhoto.id]"
              :href="photoUrls[previewPhoto.id]"
              :download="`foto-bast-tiket-${ticketData?.id || 0}-${previewPhoto.id}.jpg`"
              class="btn btn-outline btn-sm"
            >
              <Download :size="14" :stroke-width="1.75" />
              <span>Unduh</span>
            </a>
            <button type="button" class="btn btn-ghost btn-sm" @click="previewPhoto = null">
              <X :size="14" :stroke-width="1.75" />
              <span>Tutup</span>
            </button>
          </div>
        </div>
        <div class="bast-lightbox-body">
          <img
            v-if="photoUrls[previewPhoto.id]"
            :src="photoUrls[previewPhoto.id]"
            :alt="previewPhoto.caption || 'Foto BA'"
          />
          <div v-else class="bast-photo-placeholder" style="color:#fff;">Memuat foto...</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  Ticket,
  ArrowUpRight,
  Lock,
  Eye,
  X,
  Pencil,
  RotateCcw,
  ChevronRight,
  Camera,
  FileSearch,
  Download,
  ShoppingCart,
  Wrench,
  Settings,
  Truck,
  Trash2,
  FileText,
} from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';
import { downloadApiFile } from '@/utils/downloadFile';
import ImageCompressorUploader from '@/components/ImageCompressorUploader.vue';
import {
  getBastCategoryMeta,
  getDisposalContextMeta,
  isAfterPhotoType,
  formatBastStatusLabel,
} from '@/utils/bastMeta';
import api from '@/services/api';

const props = defineProps({
  show: { type: Boolean, default: false },
  ticketId: { type: [Number, String], default: null },
  initialMode: { type: String, default: 'edit' }, // 'detail' | 'edit'
});

const emit = defineEmits(['close', 'saved', 'photos-updated']);

const router = useRouter();
const authStore = useAuthStore();
const toast = useToast();
const { confirm } = useConfirm();

const isLoading = ref(false);
const isSubmitting = ref(false);
const downloadAfterSave = ref(false);
const isDownloadingPdf = ref(false);
const isDownloadingScan = ref(false);
const isUploadingPhoto = ref(false);
const deletingPhotoId = ref(null);
const modalMode = ref('edit');
const previewPhoto = ref(null);

const ticketData = ref(null);
const photoUrls = ref({});
const isCollapseOpen = ref(false);
const useCustomDetails = ref(false);
const customLocation = ref('');
const customItems = ref([]);

const resultPresetChoice = ref('');
const customResultStatus = ref('');

const form = ref({
  handover_date: '',
  executor_or_vendor_name: '',
  work_details: '',
  actual_cost: 0,
  actual_salvage_value: 0,
  disposal_recipient: '',
  general_notes: '',
});

const canEditModal = computed(() =>
  ['superadmin', 'asp_wilayah', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role)
);

const procedureType = computed(() => ticketData.value?.procedure_type || 'perbaikan');
const categoryMeta = computed(() => getBastCategoryMeta(procedureType.value));
const categoryIconComponent = computed(() => ({
  'shopping-cart': ShoppingCart,
  wrench: Wrench,
  settings: Settings,
  truck: Truck,
  trash: Trash2,
  'file-text': FileText,
}[categoryMeta.value?.iconKey] || FileText));
const disposalMeta = computed(() => getDisposalContextMeta(ticketData.value?.disposal_action));

const existingBast = computed(() =>
  ticketData.value?.bast_document || ticketData.value?.bastDocument || null
);

const isLocked = computed(() => existingBast.value?.status === 'signed_archived');
const isViewOnly = computed(() =>
  isLocked.value || !canEditModal.value || modalMode.value === 'detail'
);

const purchaseOrders = computed(() =>
  ticketData.value?.purchase_orders || ticketData.value?.purchaseOrders || []
);

const activePos = computed(() =>
  purchaseOrders.value.filter(po => po.po_status !== 'rejected')
);

const poTotal = computed(() =>
  activePos.value.reduce((sum, po) => sum + Number(po.grand_total || 0), 0)
);

const autoExecutorDefault = computed(() => {
  const poVendor = String(activePos.value[0]?.vendor_name_snapshot || '').trim();
  return poVendor !== '' ? poVendor : 'Tim Internal Sarpras';
});

const defaultLocationText = computed(() => {
  const t = ticketData.value;
  if (!t) return '—';
  const base = t.location_name || 'Area Non-Permanen / Luar Ruangan';
  const floor = t.room?.floor_level ? ` (${t.room.floor_level})` : '';
  const spec = t.specific_location ? ` — ${t.specific_location}` : '';
  return `${base}${floor}${spec}`;
});

const afterPhotos = computed(() => {
  const photos = ticketData.value?.photos || [];
  return photos.filter(p => isAfterPhotoType(p.photo_type));
});

const costDiff = computed(() => {
  if (!ticketData.value) return 0;
  return Number(form.value.actual_cost || 0) - Number(ticketData.value.estimated_cost || 0);
});

const costDiffLabel = computed(() => {
  const diff = costDiff.value;
  if (!diff) return '';
  const abs = Math.abs(diff).toLocaleString('id-ID');
  return diff > 0 ? `+Rp ${abs}` : `-Rp ${abs}`;
});

const formatRp = (v) => v != null ? 'Rp ' + Number(v).toLocaleString('id-ID') : 'Rp 0';

function revokeAllBlobUrls() {
  Object.values(photoUrls.value).forEach((url) => {
    try { URL.revokeObjectURL(url); } catch { /* noop */ }
  });
  photoUrls.value = {};
}

async function loadPhotoBlobs() {
  if (!ticketData.value?.id) return;
  const photos = afterPhotos.value;
  await Promise.all(
    photos.map(async (photo) => {
      if (photoUrls.value[photo.id]) return;
      try {
        const blob = await api.get(`/tickets/${ticketData.value.id}/photos/${photo.id}`, { responseType: 'blob' });
        if (blob instanceof Blob && blob.type !== 'application/json') {
          photoUrls.value = { ...photoUrls.value, [photo.id]: URL.createObjectURL(blob) };
        }
      } catch {
        // Ignore single broken thumbnail
      }
    })
  );
}

function todayLocalDate() {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

function populateFormFromTicket(t) {
  const bast = t.bast_document || t.bastDocument || null;
  const today = todayLocalDate();

  const rawDate = bast?.handover_date
    ? String(bast.handover_date).slice(0, 10)
    : (t.completed_at ? String(t.completed_at).slice(0, 10) : today);

  const poSum = (t.purchase_orders || t.purchaseOrders || [])
    .filter(po => po.po_status !== 'rejected')
    .reduce((sum, po) => sum + Number(po.grand_total || 0), 0);

  const defaultCost = bast?.actual_cost != null
    ? Number(bast.actual_cost)
    : (poSum > 0 ? poSum : Number(t.estimated_cost || 0));

  const firstVendor = (t.purchase_orders || t.purchaseOrders || [])
    .find(po => po.po_status !== 'rejected')?.vendor_name_snapshot?.trim();
  const fallbackExec = firstVendor || 'Tim Internal Sarpras';

  form.value = {
    handover_date: rawDate,
    executor_or_vendor_name: bast?.executor_or_vendor_name || fallbackExec,
    work_details: bast?.work_details || t.action_plan || '',
    actual_cost: defaultCost,
    actual_salvage_value: bast?.actual_salvage_value != null
      ? Number(bast.actual_salvage_value)
      : Number(t.estimated_salvage_value || 0),
    disposal_recipient: bast?.disposal_recipient || t.disposal_destination_or_notes || '',
    general_notes: bast?.general_notes || '',
  };

  // Result status preset vs custom
  const presets = getBastCategoryMeta(t.procedure_type).resultOptions;
  const savedResult = (bast?.result_status || '').trim();
  if (!savedResult) {
    resultPresetChoice.value = '';
    customResultStatus.value = '';
  } else if (presets.includes(savedResult)) {
    resultPresetChoice.value = savedResult;
    customResultStatus.value = '';
  } else {
    resultPresetChoice.value = '__custom__';
    customResultStatus.value = savedResult;
  }

  // Collapse override state
  const hasSnapshot = Array.isArray(bast?.items_snapshot);
  const hasLocOverride = Boolean(bast?.location_override && String(bast.location_override).trim() !== '');
  useCustomDetails.value = hasSnapshot || hasLocOverride;
  isCollapseOpen.value = useCustomDetails.value;

  if (useCustomDetails.value) {
    customLocation.value = bast?.location_override || '';
    customItems.value = hasSnapshot
      ? bast.items_snapshot.map(item => ({
          inventory_code: item.inventory_code || '-',
          item_description: item.item_description || '',
          quantity: Number(item.quantity || 1),
          unit_metric: item.unit_metric || 'Unit',
          condition_status: item.condition_status || 'baik',
          item_notes: item.item_notes || '',
        }))
      : buildDefaultItemsFromTicket(t);
  } else {
    customLocation.value = '';
    customItems.value = [];
  }
}

function buildDefaultItemsFromTicket(t) {
  const rows = t.items || [];
  if (rows.length > 0) {
    return rows.map(item => ({
      inventory_code: item.inventory_code || '-',
      item_description: item.item_description || '',
      quantity: Number(item.quantity || 1),
      unit_metric: item.unit_metric || 'Unit',
      condition_status: item.condition_status || 'baik',
      item_notes: item.item_notes || '',
    }));
  }
  const poItems = (t.purchase_orders || t.purchaseOrders || [])
    .filter(po => po.po_status !== 'rejected')
    .flatMap(po => po.items || []);
  if (poItems.length > 0) {
    return poItems.map(item => ({
      inventory_code: '-',
      item_description: item.item_description || '',
      quantity: Number(item.order_quantity || 1),
      unit_metric: item.unit_metric || 'Unit',
      condition_status: 'baik',
      item_notes: item.notes || '',
    }));
  }
  const prevSchedule = t.preventive_schedule || t.preventiveSchedule || null;
  if (t.item_name && (t.procedure_type === 'pemeliharaan' || (t.procedure_type === 'perbaikan' && t.target_object_category === 'barang_inventaris'))) {
    return [{
      inventory_code: t.inventory_code || '-',
      item_description: t.item_name,
      quantity: Number(prevSchedule?.quantity || 1),
      unit_metric: prevSchedule?.unit_metric || 'Unit',
      condition_status: 'baik',
      item_notes: '',
    }];
  }
  return [];
}

async function fetchTicketData() {
  if (!props.ticketId) return;
  isLoading.value = true;
  try {
    const res = await api.get(`/tickets/${props.ticketId}`);
    const t = res.data?.data || res.data;
    ticketData.value = t;
    populateFormFromTicket(t);
    await loadPhotoBlobs();
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal memuat data Berita Acara.');
    emitClose();
  } finally {
    isLoading.value = false;
  }
}

watch(
  () => [props.show, props.ticketId, props.initialMode],
  ([show, id, initMode]) => {
    if (show && id) {
      modalMode.value = (initMode === 'detail' || !canEditModal.value) ? 'detail' : 'edit';
      previewPhoto.value = null;
      revokeAllBlobUrls();
      fetchTicketData();
    } else if (!show) {
      previewPhoto.value = null;
      revokeAllBlobUrls();
      ticketData.value = null;
    }
  },
  { immediate: true }
);

onUnmounted(() => {
  revokeAllBlobUrls();
});

function toggleCollapse() {
  isCollapseOpen.value = !isCollapseOpen.value;
  if (!isViewOnly.value && isCollapseOpen.value && !useCustomDetails.value && ticketData.value) {
    useCustomDetails.value = true;
    customLocation.value = defaultLocationText.value;
    customItems.value = buildDefaultItemsFromTicket(ticketData.value);
  }
}

function goToTicketDetail() {
  if (!ticketData.value?.id || isSubmitting.value || isUploadingPhoto.value) return;
  const targetId = ticketData.value.id;
  emit('close');
  router.push(`/tickets/${targetId}`);
}

function resetCustomToTicket() {
  useCustomDetails.value = false;
  isCollapseOpen.value = false;
  customLocation.value = '';
  customItems.value = [];
}

function addCustomItemRow() {
  useCustomDetails.value = true;
  customItems.value.push({
    inventory_code: '-',
    item_description: '',
    quantity: 1,
    unit_metric: 'Unit',
    condition_status: procedureType.value === 'pemutihan' ? 'afkir' : 'baik',
    item_notes: '',
  });
}

function removeCustomItemRow(idx) {
  customItems.value.splice(idx, 1);
}

function resetExecutorToDefault() {
  form.value.executor_or_vendor_name = autoExecutorDefault.value;
}

async function handleUploadSelectedPhotos(files) {
  if (!files || files.length === 0 || !ticketData.value?.id || isViewOnly.value) return;

  const currentCount = afterPhotos.value.length;
  if (currentCount + files.length > 5) {
    toast.error(`Maksimal 5 foto hasil BAST. Saat ini sudah ada ${currentCount} foto.`);
    return;
  }

  isUploadingPhoto.value = true;
  try {
    const formData = new FormData();
    for (let i = 0; i < files.length; i++) {
      if (files[i].size > 5 * 1024 * 1024) {
        toast.error(`Ukuran file "${files[i].name}" melebihi 5 MB.`);
        return;
      }
      formData.append(`photos[${i}]`, files[i]);
    }
    formData.append('photo_type', 'photo_after');

    const res = await api.post(`/tickets/${ticketData.value.id}/photos`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    const added = res.data?.data || res.data || [];
    if (Array.isArray(added) && added.length > 0) {
      ticketData.value.photos = [...(ticketData.value.photos || []), ...added];
      await loadPhotoBlobs();
    } else {
      await fetchTicketData();
    }
    toast.success('Foto hasil BAST berhasil diunggah.');
    emit('photos-updated');
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal mengunggah foto.');
  } finally {
    isUploadingPhoto.value = false;
  }
}

async function handleDeletePhoto(photo) {
  if (!photo?.id || !ticketData.value?.id) return;
  const ok = await confirm({
    title: 'Hapus Foto Hasil BAST',
    message: 'Apakah Anda yakin ingin menghapus foto hasil ini?',
    confirmLabel: 'Ya, Hapus',
    cancelLabel: 'Batal',
    type: 'danger',
  });
  if (!ok) return;

  deletingPhotoId.value = photo.id;
  try {
    await api.delete(`/tickets/${ticketData.value.id}/photos/${photo.id}`);
    ticketData.value.photos = (ticketData.value.photos || []).filter(p => p.id !== photo.id);
    if (photoUrls.value[photo.id]) {
      URL.revokeObjectURL(photoUrls.value[photo.id]);
      const copy = { ...photoUrls.value };
      delete copy[photo.id];
      photoUrls.value = copy;
    }
    toast.success('Foto berhasil dihapus.');
    emit('photos-updated');
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal menghapus foto.');
  } finally {
    deletingPhotoId.value = null;
  }
}

async function handleSubmit(withPdf = false) {
  if (!ticketData.value?.id || isViewOnly.value) return;

  if (!form.value.work_details?.trim()) {
    toast.error(`${categoryMeta.value.workLabel} wajib diisi.`);
    return;
  }

  const finalResultStatus = resultPresetChoice.value === '__custom__'
    ? customResultStatus.value.trim()
    : resultPresetChoice.value;

  const cleanedItems = customItems.value
    .filter(row => row.item_description && row.item_description.trim() !== '')
    .map(row => ({
      inventory_code: (row.inventory_code || '-').trim() || '-',
      item_description: row.item_description.trim(),
      quantity: Math.max(1, Number(row.quantity || 1)),
      unit_metric: (row.unit_metric || 'Unit').trim() || 'Unit',
      condition_status: row.condition_status || 'baik',
      item_notes: row.item_notes?.trim() || null,
    }));

  const payload = {
    ticket_id: ticketData.value.id,
    handover_date: form.value.handover_date,
    work_details: form.value.work_details.trim(),
    result_status: finalResultStatus || null,
    general_notes: form.value.general_notes?.trim() || null,
  };

  if (categoryMeta.value.showExecutor) {
    const execName = form.value.executor_or_vendor_name?.trim() || autoExecutorDefault.value;
    payload.executor_or_vendor_name = execName;
    payload.is_executor_manual = execName !== autoExecutorDefault.value;
  }

  if (categoryMeta.value.showCost) {
    payload.actual_cost = Math.max(0, Number(form.value.actual_cost || 0));
  }

  if (procedureType.value === 'pemutihan') {
    payload.disposal_recipient = form.value.disposal_recipient?.trim() || null;
    if (disposalMeta.value.showSalvage) {
      payload.actual_salvage_value = Math.max(0, Number(form.value.actual_salvage_value || 0));
    }
  }

  if (useCustomDetails.value) {
    const defaultItemCount = buildDefaultItemsFromTicket(ticketData.value).length;
    payload.location_override = customLocation.value?.trim() || null;
    payload.items_snapshot = (cleanedItems.length === 0 && defaultItemCount === 0) ? null : cleanedItems;
    payload.reset_custom_details = false;
  } else {
    payload.reset_custom_details = true;
  }

  isSubmitting.value = true;
  downloadAfterSave.value = withPdf;

  try {
    const res = await api.post('/bast-documents/generate', payload);
    const savedBast = res.data?.data || res.data;
    toast.success(res.data?.message || 'Berita Acara berhasil disimpan.');

    if (withPdf) {
      await downloadCurrentPdf();
    }

    emit('saved', savedBast);
    emitClose();
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal menyimpan Berita Acara.');
  } finally {
    isSubmitting.value = false;
    downloadAfterSave.value = false;
  }
}

async function downloadCurrentPdf() {
  if (!ticketData.value?.id) return;
  isDownloadingPdf.value = true;
  try {
    const type = procedureType.value.toUpperCase();
    await downloadApiFile(
      `/bast-documents/${ticketData.value.id}/pdf`,
      {},
      `BAST-${type}-Tiket-${String(ticketData.value.id).padStart(4, '0')}.pdf`
    );
  } catch (err) {
    toast.error(err?.message || 'Gagal mengunduh PDF Berita Acara.');
  } finally {
    isDownloadingPdf.value = false;
  }
}

async function downloadCurrentScan() {
  if (!ticketData.value?.id || !existingBast.value?.scan_document_path) return;
  isDownloadingScan.value = true;
  try {
    const ext = existingBast.value.scan_document_path.split('.').pop() || 'pdf';
    const type = procedureType.value.toUpperCase();
    await downloadApiFile(
      `/bast-documents/${ticketData.value.id}/scan`,
      {},
      `SCAN-BAST-${type}-Tiket-${String(ticketData.value.id).padStart(4, '0')}.${ext}`
    );
  } catch (err) {
    toast.error(err?.message || 'Gagal mengunduh berkas scan BAST.');
  } finally {
    isDownloadingScan.value = false;
  }
}

function emitClose() {
  if (isSubmitting.value || isUploadingPhoto.value) return;
  emit('close');
}
</script>

<style scoped>
.po-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  backdrop-filter: blur(4px);
  z-index: 950;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.bast-modal {
  background: var(--bg-card);
  border-radius: 6px;
  width: 100%;
  max-width: 780px;
  max-height: 92dvh;
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow-lg);
  overflow: hidden;
  border: 1px solid var(--border-color);
}

.bast-modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.9rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
}

.bast-modal-kicker {
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--text-muted);
  display: flex;
  align-items: center;
  gap: 0.3rem;
  flex-wrap: wrap;
}

.bast-kicker-link {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  border: 1px solid rgba(26, 58, 107, 0.22);
  background: rgba(26, 58, 107, 0.08);
  color: var(--color-primary);
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.12rem 0.45rem;
  border-radius: 4px;
  cursor: pointer;
  transition: background-color 0.12s;
}
.dark .bast-kicker-link {
  color: var(--color-info);
  background: var(--color-info-bg);
  border-color: var(--color-info-border);
}
.bast-kicker-link:hover {
  background: rgba(26, 58, 107, 0.16);
}

.bast-detail-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.6rem;
  padding: 0.65rem 0.85rem;
  border-radius: 5px;
  background: var(--color-info-bg);
  border: 1px solid var(--color-info-border);
  color: var(--color-info);
  font-size: 0.78rem;
  line-height: 1.4;
}

.bast-modal-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  margin: 0.15rem 0 0 0;
  font-size: 0.98rem;
  font-weight: 700;
  color: var(--color-primary);
}
.dark .bast-modal-title {
  color: var(--color-info);
}

.bast-modal-close {
  width: 28px;
  height: 28px;
  border: 1px solid var(--border-color);
  border-radius: 4px;
  background: var(--bg-card);
  color: var(--text-muted);
  cursor: pointer;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}
.bast-modal-close:hover { background: var(--bg-page); color: var(--text-primary); }

.bast-loading-state {
  padding: 2.5rem 1.5rem;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  font-size: 0.88rem;
  color: var(--text-secondary);
}

.bast-modal-body {
  padding: 1.15rem 1.35rem;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 0.95rem;
}

.bast-lock-banner {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  padding: 0.75rem 0.9rem;
  border-radius: var(--radius-md);
  background: var(--color-warning-bg, #fffbeb);
  border: 1px solid var(--color-warning-border, #fed7aa);
  color: var(--color-warning, #b45309);
  font-size: 0.8rem;
  line-height: 1.4;
}

.bast-ref-box {
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
  padding: 0.75rem 0.9rem;
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem 1.25rem;
  font-size: 0.8rem;
}

.bast-ref-item {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  flex-wrap: wrap;
}

.bast-ref-label {
  color: var(--text-muted);
}

.bast-grid-2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
}

.req { color: var(--color-error); }

.bast-link-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  border: none;
  background: none;
  color: var(--color-primary);
  font-size: 0.72rem;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
  text-decoration: underline;
}
.dark .bast-link-btn { color: var(--color-info); }

.bast-cost-hints {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  margin-top: 0.4rem;
}

.bast-hint-pill {
  font-size: 0.7rem;
  font-weight: 600;
  padding: 0.12rem 0.45rem;
  border-radius: 4px;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
}
.bast-hint-pill.pill-warn {
  background: var(--color-warning-bg, #fffbeb);
  border-color: var(--color-warning-border, #fed7aa);
  color: var(--color-warning, #b45309);
}
.bast-hint-pill.pill-ok {
  background: var(--color-success-bg, #f0fdf4);
  border-color: var(--color-success-border, #bbf7d0);
  color: var(--color-success, #15803d);
}

/* Collapse Panel */
.bast-collapse-card {
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
  overflow: hidden;
  background: var(--bg-page);
}

.bast-collapse-trigger {
  width: 100%;
  padding: 0.75rem 0.9rem;
  background: transparent;
  border: none;
  text-align: left;
  cursor: pointer;
  color: var(--text-primary);
}
.bast-collapse-trigger:hover { background: rgba(0,0,0,0.02); }

.bast-collapse-head-left {
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
}

.bast-collapse-arrow {
  display: inline-block;
  font-size: 0.95rem;
  transition: transform 0.15s ease;
  margin-top: 1px;
}
.bast-collapse-arrow.open { transform: rotate(90deg); }

.bast-collapse-title {
  font-size: 0.82rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}

.bast-collapse-sub {
  font-size: 0.73rem;
  color: var(--text-muted);
  margin-top: 2px;
}

.bast-collapse-body {
  padding: 0.85rem 0.95rem;
  border-top: 1px solid var(--border-color);
  background: var(--bg-card);
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
}

.bast-collapse-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.bast-collapse-note {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.74rem;
  font-weight: 600;
  color: var(--color-warning);
}

.bast-empty-items {
  padding: 0.75rem;
  border: 1px dashed var(--border-color);
  border-radius: var(--radius-sm);
  font-size: 0.76rem;
  color: var(--text-muted);
  text-align: center;
}

.bast-items-list {
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
}

.bast-item-row {
  display: flex;
  align-items: flex-start;
  gap: 0.45rem;
  padding: 0.6rem;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-sm);
  background: var(--bg-page);
}

.bast-item-grid {
  flex: 1;
  display: grid;
  grid-template-columns: 0.85fr 1.8fr 0.55fr 0.75fr 1fr 1.2fr;
  gap: 0.45rem;
}

.bast-mini-lbl {
  display: block;
  font-size: 0.68rem;
  font-weight: 600;
  color: var(--text-muted);
  margin-bottom: 2px;
}

.bast-input-sm {
  padding: 0.35rem 0.5rem;
  font-size: 0.76rem;
}

.bast-row-del {
  width: 26px;
  height: 26px;
  border: 1px solid var(--border-color);
  border-radius: 4px;
  background: var(--bg-card);
  color: var(--color-error);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  margin-top: 1.05rem;
  flex-shrink: 0;
}

/* Photos Box */
.bast-photos-box {
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
  padding: 0.8rem 0.9rem;
  background: var(--bg-page);
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.bast-photos-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  flex-wrap: wrap;
}

.bast-photos-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.82rem;
  font-weight: 700;
}
.bast-lightbox-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-weight: 700;
  font-size: 0.9rem;
}

.bast-photos-sub {
  font-size: 0.72rem;
  color: var(--text-muted);
}

.bast-photos-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.bast-photo-item {
  position: relative;
  width: 78px;
  height: 78px;
  border-radius: 8px;
  overflow: hidden;
  border: 2px solid rgba(22, 163, 74, 0.45);
  background: var(--bg-card);
}

.bast-photo-zoom {
  width: 100%;
  height: 100%;
  border: none;
  padding: 0;
  background: transparent;
  cursor: pointer;
  display: block;
}

.bast-photo-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.bast-lightbox-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.8);
  z-index: 1200;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.bast-lightbox-card {
  background: var(--bg-card);
  border-radius: 6px;
  border: 1px solid var(--border-color);
  width: 100%;
  max-width: 780px;
  max-height: 90dvh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow-lg);
}

.bast-lightbox-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.85rem 1.15rem;
  border-bottom: 1px solid var(--border-color);
  flex-wrap: wrap;
}

.bast-lightbox-body {
  background: #0f172a;
  padding: 0.75rem;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: auto;
  max-height: 75dvh;
}

.bast-lightbox-body img {
  max-width: 100%;
  max-height: 72dvh;
  object-fit: contain;
  border-radius: 6px;
}

.bast-photo-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.68rem;
  color: var(--text-muted);
}

.bast-photo-del {
  position: absolute;
  top: 2px;
  right: 2px;
  width: 20px;
  height: 20px;
  border: none;
  border-radius: 4px;
  background: rgba(220, 38, 38, 0.9);
  color: #fff;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
}

.bast-photos-empty {
  font-size: 0.74rem;
  color: var(--text-muted);
  font-style: italic;
}

/* Footer */
.bast-modal-footer {
  padding: 0.85rem 1.35rem;
  border-top: 1px solid var(--border-color);
  background: var(--bg-page);
  margin: 0.25rem -1.35rem -1.15rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.bast-footer-status {
  font-size: 0.76rem;
  color: var(--text-muted);
}

.bast-footer-btns {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

@media (max-width: 768px) {
  .bast-modal { max-height: 95dvh; }
  .bast-modal-header,
  .bast-modal-body { padding: 0.9rem 1rem; }
  .bast-modal-footer {
    margin: 0.25rem -1rem -0.9rem;
    padding: 0.85rem 1rem;
    flex-direction: column;
    align-items: stretch;
  }
  .bast-footer-btns {
    display: grid;
    grid-template-columns: 1fr;
  }
  .bast-footer-btns .btn { width: 100%; justify-content: center; }
  .bast-grid-2 { grid-template-columns: 1fr; }
  .bast-item-grid { grid-template-columns: 1fr 1fr; }
}
</style>
