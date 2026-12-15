<template>
  <div>
    <!-- Page Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">Buat Tiket Baru</h1>
        <p class="page-subtitle">Isi formulir sesuai jenis prosedur yang akan diajukan.</p>
      </div>
    </div>

    <div class="card">
      <form @submit.prevent="submitTicket" novalidate>

        <!-- ════════════════════════════════════════════
             BAGIAN 1: KATEGORI PROSEDUR
        ════════════════════════════════════════════ -->
        <section class="form-section">
          <div class="form-section-header">
            <span class="form-section-num tabular-nums">1</span>
            <div>
              <h3 class="form-section-title">Kategori Prosedur</h3>
              <p class="form-section-sub">Pilih jenis prosedur pengajuan.</p>
            </div>
          </div>

          <div class="procedure-cards">
            <label
              v-for="proc in procedures"
              :key="proc.value"
              class="procedure-card"
              :class="{ selected: form.procedure_type === proc.value }"
            >
              <input type="radio" v-model="form.procedure_type" :value="proc.value" class="sr-only" />
              <div class="procedure-head">
                <component :is="proc.icon" :size="16" :stroke-width="1.75" class="procedure-icon" />
                <span class="procedure-label">{{ proc.label }}</span>
              </div>
              <span class="procedure-desc">{{ proc.desc }}</span>
            </label>
          </div>
        </section>

        <!-- ════════════════════════════════════════════
             BAGIAN 2: LOKASI (UMUM — semua tipe)
        ════════════════════════════════════════════ -->
        <section class="form-section" v-if="form.procedure_type !== 'mutasi'">
          <div class="form-section-header">
            <span class="form-section-num tabular-nums">2</span>
            <div>
              <h3 class="form-section-title">Lokasi</h3>
              <p class="form-section-sub">Unit kerja dan ruangan lokasi kebutuhan.</p>
            </div>
          </div>
          <SmartCascadingLocation
            v-model:unitId="form.unit_id"
            v-model:roomId="form.room_id"
            v-model:isCustomLocation="form.is_custom_location"
            v-model:locationName="form.location_name"
            v-model:specificLoc="form.specific_location"
          />
        </section>

        <!-- ════════════════════════════════════════════
             BAGIAN 3A: FORM PERBAIKAN (Korektif)
        ════════════════════════════════════════════ -->
        <template v-if="form.procedure_type === 'perbaikan'">
          <section class="form-section">
            <div class="form-section-header">
              <span class="form-section-num tabular-nums">3</span>
              <div><h3 class="form-section-title">Detail Kendala &amp; Perbaikan</h3></div>
            </div>
            <div class="form-grid-2">
              <div class="col-span-2">
                <label class="form-label">Judul Kendala <span class="req">*</span></label>
                <input v-model="form.title" type="text" class="form-input" placeholder="Cth: AC Ruang Guru bocor dan tidak dingin" required />
              </div>
              <div class="col-span-2">
                <label class="form-label">Kategori Objek <span class="req">*</span></label>
                <div class="radio-group">
                  <label class="radio-option" :class="{ active: form.target_object_category === 'fasilitas_ruangan' }">
                    <input type="radio" v-model="form.target_object_category" value="fasilitas_ruangan" />
                    <Building2 :size="15" :stroke-width="1.75" />
                    <span>Fasilitas Ruangan (dinding, atap, lantai, instalasi listrik)</span>
                  </label>
                  <label class="radio-option" :class="{ active: form.target_object_category === 'barang_inventaris' }">
                    <input type="radio" v-model="form.target_object_category" value="barang_inventaris" />
                    <Package :size="15" :stroke-width="1.75" />
                    <span>Barang Inventaris (AC, komputer, proyektor, meja)</span>
                  </label>
                </div>
              </div>
              <div v-if="form.target_object_category === 'barang_inventaris'">
                <label class="form-label">Nama Barang <span class="req">*</span></label>
                <input v-model="form.item_name" type="text" class="form-input" placeholder="Cth: AC Panasonic 2 PK" />
              </div>
              <div v-if="form.target_object_category === 'barang_inventaris'">
                <label class="form-label">Kode Inventaris / Label Aset</label>
                <input v-model="form.inventory_code" type="text" class="form-input" placeholder="Cth: INV-AC-2023-001 atau -" />
              </div>
              <div class="col-span-2">
                <label class="form-label">Akar Masalah / Uraian Kerusakan <span class="req">*</span></label>
                <textarea v-model="form.problem_cause" rows="3" class="form-input" placeholder="Jelaskan penyebab kerusakan atau kondisi yang ditemukan..."></textarea>
              </div>
              <div>
                <label class="form-label">Tingkat Urgensi <span class="req">*</span></label>
                <SearchableSelect
                  v-model="form.urgency_level"
                  :options="urgencyDetailedOptions"
                  :clearable="false"
                  required
                  placeholder="Pilih tingkat urgensi..."
                  no-data-text="Urgensi tidak ditemukan"
                />
              </div>
              <div>
                <label class="form-label">Estimasi Biaya Perbaikan (Rp)</label>
                <input v-model="form.estimated_cost" type="number" min="0" step="1000" class="form-input tabular-nums" placeholder="0" />
              </div>
              <div class="col-span-2">
                <label class="form-label">Rencana Pengerjaan</label>
                <textarea v-model="form.action_plan" rows="3" class="form-input" placeholder="Jelaskan rencana teknis pengerjaan, estimasi waktu, atau pelaksana (opsional)..."></textarea>
              </div>
            </div>
          </section>
        </template>

        <!-- ════════════════════════════════════════════
             BAGIAN 3B: FORM PENGADAAN Barang Baru
        ════════════════════════════════════════════ -->
        <template v-if="form.procedure_type === 'pengadaan'">
          <section class="form-section">
            <div class="form-section-header">
              <span class="form-section-num tabular-nums">3</span>
              <div><h3 class="form-section-title">Detail Usulan Pengadaan</h3></div>
            </div>
            <div class="form-grid-2">
              <div class="col-span-2">
                <label class="form-label">Judul Usulan Pengadaan <span class="req">*</span></label>
                <input v-model="form.title" type="text" class="form-input" placeholder="Cth: Pengadaan AC untuk Lab Komputer Lantai 2" required />
              </div>
              <div class="col-span-2">
                <label class="form-label">Justifikasi / Urgensi Kebutuhan <span class="req">*</span></label>
                <textarea v-model="form.problem_cause" rows="3" class="form-input" placeholder="Jelaskan alasan kebutuhan, dampak operasional, dan dasar pertimbangan..."></textarea>
              </div>
              <div>
                <label class="form-label">Tingkat Urgensi <span class="req">*</span></label>
                <SearchableSelect
                  v-model="form.urgency_level"
                  :options="urgencyProcurementOptions"
                  :clearable="false"
                  required
                  placeholder="Pilih tingkat urgensi..."
                  no-data-text="Urgensi tidak ditemukan"
                />
              </div>
              <div>
                <label class="form-label">Ruangan Tujuan Penerimaan Barang</label>
                <input v-model="form.specific_location" type="text" class="form-input" placeholder="Cth: Lab Komputer Lt. 2" />
              </div>
            </div>
          </section>

          <!-- Tabel Dinamis Item Belanja -->
          <section class="form-section">
            <div class="form-section-header">
              <span class="form-section-num tabular-nums">4</span>
              <div>
                <h3 class="form-section-title">Daftar Item Belanja</h3>
                <p class="form-section-sub">Tambahkan barang yang diajukan beserta estimasi harganya.</p>
              </div>
            </div>

            <div class="item-table-wrapper">
              <table class="item-table">
                <thead>
                  <tr>
                    <th style="width:35%">Nama Barang / Spesifikasi</th>
                    <th style="width:8%">Jumlah</th>
                    <th style="width:10%">Satuan</th>
                    <th style="width:17%">Harga Satuan (Rp)</th>
                    <th style="width:17%">Subtotal (Rp)</th>
                    <th style="width:13%">Catatan</th>
                    <th style="width:5%"></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, idx) in form.items" :key="idx">
                    <td><input v-model="item.item_description" type="text" class="table-input" placeholder="Nama barang &amp; spek" required /></td>
                    <td><input v-model.number="item.quantity" type="number" min="1" class="table-input tabular-nums" @input="calcSubtotal(idx)" /></td>
                    <td>
                      <SearchableSelect
                        v-model="item.unit_metric"
                        :options="itemMetricOptions"
                        size="table"
                        :clearable="false"
                        :show-error-message="false"
                        menu-min-width="150px"
                        placeholder="Satuan..."
                        required
                      />
                    </td>
                    <td><input v-model.number="item.estimated_unit_price" type="number" min="0" step="1000" class="table-input tabular-nums" @input="calcSubtotal(idx)" placeholder="0" /></td>
                    <td class="subtotal-cell tabular-nums">{{ formatRp(item.estimated_subtotal) }}</td>
                    <td><input v-model="item.item_notes" type="text" class="table-input" placeholder="Opsional" /></td>
                    <td>
                      <button type="button" class="action-btn action-btn-danger" @click="removeItem(idx)" :disabled="form.items.length === 1" title="Hapus baris" aria-label="Hapus baris">
                        <X :size="14" :stroke-width="1.75" />
                      </button>
                    </td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="4" style="padding:0.6rem 0.5rem;font-weight:700;color:var(--text-secondary);">Total Estimasi Biaya</td>
                    <td class="tabular-nums" style="padding:0.6rem 0.5rem;font-weight:700;font-size:0.95rem;color:var(--color-primary);">{{ formatRp(totalEstimate) }}</td>
                    <td colspan="2"></td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <button type="button" class="btn btn-outline btn-sm" style="margin-top:0.65rem;" @click="addItem">
              <Plus :size="14" :stroke-width="1.75" />
              <span>Tambah Baris Item</span>
            </button>
          </section>
        </template>

        <!-- ════════════════════════════════════════════
             BAGIAN 3C: FORM MUTASI Barang
        ════════════════════════════════════════════ -->
        <template v-if="form.procedure_type === 'mutasi'">
          <section class="form-section">
            <div class="form-section-header">
              <span class="form-section-num tabular-nums">2</span>
              <div><h3 class="form-section-title">Lokasi Asal &amp; Tujuan Pemindahan</h3></div>
            </div>
            <div class="mutasi-pair-grid">
              <div class="mutasi-pair-box">
                <div class="mutasi-pair-title">
                  <ArrowUpRight :size="15" :stroke-width="1.75" />
                  <span>Lokasi Asal Aset</span>
                </div>
                <div>
                  <label class="form-label">Unit Asal <span class="req">*</span></label>
                  <!-- Kepsek / Dept YGPKB: unit terkunci -->
                  <div v-if="isUnitLocked" class="mutasi-unit-locked" title="Unit dikunci sesuai akun">
                    <Building2 :size="15" :stroke-width="1.75" class="mutasi-unit-icon" />
                    <span class="mutasi-unit-name">{{ units.find(u => u.id == form.unit_id)?.name || '...' }}</span>
                    <Lock :size="14" :stroke-width="1.75" class="mutasi-lock-icon" />
                  </div>
                  <!-- Role lain: dropdown -->
                  <SearchableSelect
                    v-else
                    v-model="form.unit_id"
                    :options="sourceUnitOptions"
                    placeholder="-- Pilih Unit Asal --"
                    no-data-text="Unit asal tidak ditemukan"
                    required
                    @change="onSourceUnitChange"
                  />
                </div>
                <div>
                  <RoomSelectorField
                    :unit-id="form.unit_id"
                    v-model:room-id="form.room_id"
                    v-model:is-custom-location="form.is_custom_location"
                    v-model:location-name="form.location_name"
                    label="Ruangan / Lokasi Asal"
                    placeholder-custom="Cth: Gudang Luar Asal, Halaman Barat..."
                    compact
                  />
                </div>
              </div>

              <div class="mutasi-pair-box">
                <div class="mutasi-pair-title">
                  <ArrowDownLeft :size="15" :stroke-width="1.75" />
                  <span>Lokasi Tujuan Pemindahan</span>
                </div>
                <div>
                  <label class="form-label">Unit Tujuan <span class="req">*</span></label>
                  <SearchableSelect
                    v-model="form.target_unit_id"
                    :options="targetUnitOptions"
                    placeholder="-- Pilih Unit Tujuan --"
                    no-data-text="Unit tujuan tidak ditemukan"
                    required
                    @change="onTargetUnitChange"
                  />
                </div>
                <div>
                  <RoomSelectorField
                    :unit-id="form.target_unit_id"
                    v-model:room-id="form.target_room_id"
                    v-model:is-custom-location="form.is_custom_target_location"
                    v-model:location-name="form.target_location_name"
                    label="Ruangan / Lokasi Tujuan"
                    placeholder-custom="Cth: Area Penempatan Sementara..."
                    compact
                  />
                </div>
              </div>
            </div>
          </section>

          <section class="form-section">
            <div class="form-section-header">
              <span class="form-section-num tabular-nums">3</span>
              <div><h3 class="form-section-title">Detail Pemindahan</h3></div>
            </div>
            <div class="form-grid-2">
              <div class="col-span-2">
                <label class="form-label">Judul Permohonan Mutasi <span class="req">*</span></label>
                <input v-model="form.title" type="text" class="form-input" placeholder="Cth: Pemindahan 3 Unit Komputer dari Lab A ke Lab B" required />
              </div>
              <div class="col-span-2">
                <label class="form-label">Alasan Pemindahan <span class="req">*</span></label>
                <textarea v-model="form.problem_cause" rows="3" class="form-input" placeholder="Jelaskan alasan pemindahan barang ini..."></textarea>
              </div>
              <div>
                <label class="form-label">Tingkat Urgensi</label>
                <SearchableSelect
                  v-model="form.urgency_level"
                  :options="urgencyMutationOptions"
                  :clearable="false"
                  placeholder="Pilih tingkat urgensi..."
                  no-data-text="Urgensi tidak ditemukan"
                />
              </div>
            </div>
          </section>

          <!-- Tabel Inventaris Mutasi -->
          <section class="form-section">
            <div class="form-section-header">
              <span class="form-section-num tabular-nums">4</span>
              <div>
                <h3 class="form-section-title">Daftar Inventaris yang Dipindahkan</h3>
                <p class="form-section-sub">Cantumkan barang yang dimutasi beserta kondisi fisiknya.</p>
              </div>
            </div>

            <div class="item-table-wrapper">
              <table class="item-table">
                <thead>
                  <tr>
                    <th>Kode Aset / Label</th>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th>Kondisi</th>
                    <th>Catatan</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, idx) in form.items" :key="idx">
                    <td><input v-model="item.inventory_code" type="text" class="table-input" placeholder="INV-001 atau -" /></td>
                    <td><input v-model="item.item_description" type="text" class="table-input" placeholder="Nama barang" required /></td>
                    <td><input v-model.number="item.quantity" type="number" min="1" class="table-input tabular-nums" /></td>
                    <td>
                      <SearchableSelect
                        v-model="item.condition_status"
                        :options="conditionStatusOptions"
                        size="table"
                        :clearable="false"
                        :show-error-message="false"
                        menu-min-width="175px"
                        placeholder="Kondisi..."
                        required
                      />
                    </td>
                    <td><input v-model="item.item_notes" type="text" class="table-input" placeholder="Opsional" /></td>
                    <td>
                      <button type="button" class="action-btn action-btn-danger" @click="removeItem(idx)" :disabled="form.items.length === 1" title="Hapus baris" aria-label="Hapus baris">
                        <X :size="14" :stroke-width="1.75" />
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <button type="button" class="btn btn-outline btn-sm" style="margin-top:0.65rem;" @click="addItem">
              <Plus :size="14" :stroke-width="1.75" />
              <span>Tambah Baris Inventaris</span>
            </button>
          </section>
        </template>

        <!-- ════════════════════════════════════════════
             BAGIAN 3D: FORM PEMUTIHAN (Disposal)
        ════════════════════════════════════════════ -->
        <template v-if="form.procedure_type === 'pemutihan'">
          <section class="form-section">
            <div class="form-section-header">
              <span class="form-section-num tabular-nums">3</span>
              <div><h3 class="form-section-title">Detail Pemutihan Aset</h3></div>
            </div>
            <div class="form-grid-2">
              <div class="col-span-2">
                <label class="form-label">Judul / Nama Aset yang Diusulkan <span class="req">*</span></label>
                <input v-model="form.title" type="text" class="form-input" placeholder="Cth: Pemutihan 5 Unit Komputer Rusak Berat" required />
              </div>
              <div class="col-span-2">
                <label class="form-label">Alasan Pemutihan / Kondisi Aset <span class="req">*</span></label>
                <textarea v-model="form.problem_cause" rows="3" class="form-input" placeholder="Jelaskan kondisi aset dan alasan penghapusan..."></textarea>
              </div>
              <div :class="form.disposal_action === 'dijual' ? '' : 'col-span-2'">
                <label class="form-label">Tindakan yang Diusulkan <span class="req">*</span></label>
                <SearchableSelect
                  v-model="form.disposal_action"
                  :options="disposalActionOptions"
                  :clearable="false"
                  required
                  placeholder="Pilih tindakan yang diusulkan..."
                  no-data-text="Tindakan tidak ditemukan"
                />
              </div>
              <div v-if="form.disposal_action === 'dijual'">
                <label class="form-label">Estimasi Nilai Sisa / Lelang (Rp) <span class="req">*</span></label>
                <input v-model.number="form.estimated_salvage_value" type="number" min="0" step="1000" class="form-input tabular-nums" placeholder="0" />
                <span class="form-hint" style="font-size:0.74rem; color:var(--text-muted); margin-top:0.25rem; display:block;">Perkiraan penerimaan kas dari penjualan aset</span>
              </div>
              <div class="col-span-2">
                <label class="form-label">{{ disposalDestinationLabel }}</label>
                <textarea v-model="form.disposal_destination_or_notes" rows="2" class="form-input" :placeholder="disposalDestinationPlaceholder"></textarea>
              </div>
            </div>
          </section>
        </template>

        <!-- ════════════════════════════════════════════
             BAGIAN FOTO (semua tipe)
        ════════════════════════════════════════════ -->
        <section class="form-section">
          <div class="form-section-header">
            <span class="form-section-num tabular-nums">{{ photoSectionNum }}</span>
            <div>
              <h3 class="form-section-title">Lampiran Foto</h3>
              <p class="form-section-sub">Unggah foto kondisi atau barang (maks. 5 foto, per file maks. 2MB).</p>
            </div>
          </div>
          <ImageCompressorUploader v-model="form.photos" :maxFiles="5" label="" />
        </section>

        <!-- ════════════════════════════════════════════
             TOMBOL SUBMIT
        ════════════════════════════════════════════ -->
        <div class="form-actions">
          <button type="button" class="btn btn-outline" @click="$router.push('/dashboard')">
            Batal
          </button>
          <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner"></span>
            <Send v-else :size="15" :stroke-width="1.75" />
            <span>{{ isSubmitting ? 'Mengajukan...' : 'Ajukan Tiket' }}</span>
          </button>
        </div>

      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  Wrench,
  ShoppingCart,
  Truck,
  Trash2,
  Building2,
  Package,
  ArrowUpRight,
  ArrowDownLeft,
  Lock,
  X,
  Plus,
  Send,
} from 'lucide-vue-next';
import { useTicketStore } from '@/stores/ticket';
import { useToast } from '@/composables/useToast';
import { useAuthStore } from '@/stores/auth';
import SmartCascadingLocation from '@/components/SmartCascadingLocation.vue';
import RoomSelectorField from '@/components/RoomSelectorField.vue';
import ImageCompressorUploader from '@/components/ImageCompressorUploader.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import api from '@/services/api';

const urgencyDetailedOptions = [
  { value: 'rendah', label: 'Rendah — Tidak mengganggu operasional', keywords: 'rendah' },
  { value: 'sedang', label: 'Sedang — Mengganggu sebagian', keywords: 'sedang' },
  { value: 'tinggi_darurat', label: 'Darurat — Segera ditangani', keywords: 'tinggi darurat' },
];
const urgencyProcurementOptions = [
  { value: 'rendah', label: 'Rendah', keywords: 'rendah' },
  { value: 'sedang', label: 'Sedang', keywords: 'sedang' },
  { value: 'tinggi_darurat', label: 'Darurat / Prioritas Tinggi', keywords: 'tinggi darurat' },
];
const urgencyMutationOptions = [
  { value: 'rendah', label: 'Rendah', keywords: 'rendah' },
  { value: 'sedang', label: 'Sedang', keywords: 'sedang' },
  { value: 'tinggi_darurat', label: 'Segera / Mendesak', keywords: 'tinggi darurat' },
];
const itemMetricOptions = ['Unit', 'Pcs', 'Set', 'Buah', 'Meter', 'Kg', 'Rim', 'Pak'];
const conditionStatusOptions = [
  { value: 'baik', label: 'Baik' },
  { value: 'rusak_ringan', label: 'Rusak Ringan' },
];
const disposalActionOptions = [
  { value: 'dimusnahkan', label: 'Dimusnahkan', keywords: 'musnah buang' },
  { value: 'dijual', label: 'Dijual / Dilelang', keywords: 'jual lelang' },
  { value: 'dialihkan_disumbangkan', label: 'Dialihkan / Disumbangkan', keywords: 'alih sumbang' },
];

const sourceUnitOptions = computed(() =>
  sourceUnits.value.map((u) => ({
    value: u.id,
    label: u.name,
    keywords: `${u.unit_code || ''} ${u.name}`,
  }))
);
const targetUnitOptions = computed(() =>
  units.value.map((u) => ({
    value: u.id,
    label: u.name,
    keywords: `${u.unit_code || ''} ${u.name}`,
  }))
);

const router = useRouter();
const ticketStore = useTicketStore();
const toast = useToast();
const authStore = useAuthStore();

// Unit terkunci untuk kepsek & dept_ygpkb
const isUnitLocked = computed(() => {
  const role = authStore.user?.role;
  return (role === 'kepsek' || role === 'dept_ygpkb') && !!authStore.user?.unit_id;
});

const procedures = [
  { value: 'perbaikan',   icon: Wrench,       label: 'Perbaikan',    desc: 'Kerusakan fasilitas atau inventaris' },
  { value: 'pengadaan',   icon: ShoppingCart, label: 'Pengadaan',    desc: 'Pembelian barang atau aset baru' },
  { value: 'mutasi',      icon: Truck,        label: 'Mutasi',       desc: 'Pemindahan aset antar unit/ruangan' },
  { value: 'pemutihan',   icon: Trash2,       label: 'Pemutihan',    desc: 'Penghapusan aset tidak layak' },
];

const form = ref({
  procedure_type: 'perbaikan',
  unit_id: '', room_id: null, is_custom_location: false, location_name: '', specific_location: '',
  target_unit_id: '', target_room_id: null, is_custom_target_location: false, target_location_name: '',
  title: '', urgency_level: 'sedang', problem_cause: '', action_plan: '',
  target_object_category: 'fasilitas_ruangan',
  item_name: '', inventory_code: '',
  estimated_cost: 0,
  disposal_action: 'dimusnahkan',
  disposal_destination_or_notes: '',
  estimated_salvage_value: 0,
  items: [defaultItem()],
  photos: [],
});

const units = ref([]);
const sourceUnits = computed(() => {
  if (authStore.user?.role === 'asp_wilayah' && authStore.user?.asp_territory) {
    return units.value.filter(u => u.asp_territory === authStore.user.asp_territory);
  }
  return units.value;
});
const isSubmitting = ref(false);

const onSourceUnitChange = () => {
  form.value.room_id = null;
  if (!form.value.is_custom_location) {
    form.value.location_name = '';
  }
};

const onTargetUnitChange = () => {
  form.value.target_room_id = null;
  if (!form.value.is_custom_target_location) {
    form.value.target_location_name = '';
  }
};

function defaultItem() {
  return { inventory_code: '-', item_description: '', quantity: 1, unit_metric: 'Unit', estimated_unit_price: 0, estimated_subtotal: 0, condition_status: 'baik', item_notes: '' };
}

function addItem() { form.value.items.push(defaultItem()); }
function removeItem(idx) { if (form.value.items.length > 1) form.value.items.splice(idx, 1); }
function calcSubtotal(idx) {
  const item = form.value.items[idx];
  item.estimated_subtotal = (item.quantity || 0) * (item.estimated_unit_price || 0);
}
const totalEstimate = computed(() => form.value.items.reduce((s, i) => s + (i.estimated_subtotal || 0), 0));

const photoSectionNum = computed(() => {
  if (form.value.procedure_type === 'perbaikan') return 4;
  if (form.value.procedure_type === 'pengadaan') return 5;
  if (form.value.procedure_type === 'mutasi') return 5;
  return 4;
});

function formatRp(val) {
  if (!val) return 'Rp 0';
  return 'Rp ' + Number(val).toLocaleString('id-ID');
}

onMounted(async () => {
  try {
    const res = await api.get('/master/units');
    units.value = res.data || [];
  } catch { /* ignore */ }

  if (isUnitLocked.value && authStore.user?.unit_id) {
    form.value.unit_id = authStore.user.unit_id;
  }
});

watch(() => form.value.procedure_type, (newType) => {
  form.value.items = [defaultItem()];
  form.value.title = '';
  form.value.problem_cause = '';
  form.value.action_plan = '';
  if (['pemutihan', 'mutasi'].includes(newType)) {
    form.value.estimated_cost = 0;
  }
  if (newType !== 'pemutihan') {
    form.value.estimated_salvage_value = 0;
    form.value.disposal_action = 'dimusnahkan';
    form.value.disposal_destination_or_notes = '';
  }
});

watch(() => form.value.disposal_action, (newAction) => {
  if (newAction !== 'dijual') {
    form.value.estimated_salvage_value = 0;
  }
});

const disposalDestinationLabel = computed(() => {
  if (form.value.disposal_action === 'dialihkan_disumbangkan') {
    return 'Lembaga / Pihak Penerima Hibah';
  }
  if (form.value.disposal_action === 'dijual') {
    return 'Calon Pembeli / Catatan Penjualan';
  }
  return 'Lokasi Pemusnahan / Keterangan Tambahan';
});

const disposalDestinationPlaceholder = computed(() => {
  if (form.value.disposal_action === 'dialihkan_disumbangkan') {
    return 'Cth: Panti Asuhan Kasih Mandiri, nama penanggung jawab, kontak...';
  }
  if (form.value.disposal_action === 'dijual') {
    return 'Cth: Rekanan pembeli, sistem timbang...';
  }
  return 'Cth: Dihancurkan dan dibuang ke TPS akhir...';
});

const submitTicket = async () => {
  if (!form.value.unit_id) {
    toast.error('Unit kerja wajib dipilih.', 'Validasi Gagal');
    return;
  }
  if (!form.value.is_custom_location && !form.value.room_id) {
    toast.error('Pilih Ruangan Terdaftar atau Di Luar Terdaftar (Lain-lain).', 'Validasi Gagal');
    return;
  }
  if (form.value.is_custom_location && !form.value.location_name?.trim()) {
    toast.error('Nama ruangan/lokasi wajib diisi.', 'Validasi Gagal');
    return;
  }
  if (form.value.procedure_type === 'mutasi') {
    if (!form.value.target_unit_id) {
      toast.error('Unit tujuan mutasi wajib dipilih.', 'Validasi Gagal');
      return;
    }
    if (!form.value.is_custom_target_location && !form.value.target_room_id) {
      toast.error('Pilih Ruangan Tujuan Terdaftar atau Di Luar Terdaftar.', 'Validasi Gagal');
      return;
    }
    if (form.value.is_custom_target_location && !form.value.target_location_name?.trim()) {
      toast.error('Nama ruangan/lokasi tujuan wajib diisi.', 'Validasi Gagal');
      return;
    }
  }

  if (!form.value.title.trim()) {
    toast.error('Judul tiket wajib diisi.', 'Validasi Gagal');
    return;
  }

  if (!form.value.problem_cause?.trim()) {
    toast.error('Uraian masalah atau alasan pengajuan wajib diisi.', 'Validasi Gagal');
    return;
  }

  if (form.value.procedure_type === 'pemutihan') {
    form.value.estimated_cost = 0;
    if (form.value.disposal_action !== 'dijual') {
      form.value.estimated_salvage_value = 0;
    }
  } else if (form.value.procedure_type === 'mutasi') {
    form.value.estimated_cost = 0;
  }

  isSubmitting.value = true;
  try {
    const payload = new FormData();
    const fields = ['procedure_type', 'unit_id', 'location_name', 'specific_location', 'title', 'urgency_level', 'problem_cause', 'action_plan', 'estimated_cost', 'target_object_category', 'item_name', 'inventory_code', 'target_unit_id', 'target_location_name', 'disposal_action', 'disposal_destination_or_notes', 'estimated_salvage_value', 'preventive_schedule_id'];
    fields.forEach(k => { if (form.value[k] !== undefined && form.value[k] !== null) payload.append(k, form.value[k]); });
    payload.append('is_custom_location', form.value.is_custom_location ? 1 : 0);
    if (form.value.room_id) payload.append('room_id', form.value.room_id);
    if (form.value.procedure_type === 'mutasi') {
      payload.append('is_custom_target_location', form.value.is_custom_target_location ? 1 : 0);
      if (form.value.target_room_id) payload.append('target_room_id', form.value.target_room_id);
    }

    form.value.items.forEach((item, i) => {
      Object.keys(item).forEach(k => payload.append(`items[${i}][${k}]`, item[k] ?? ''));
    });

    form.value.photos.forEach((photo, i) => payload.append(`photos[${i}]`, photo));

    await ticketStore.createTicket(payload);
    toast.success('Tiket berhasil diajukan dan menunggu proses tinjauan.', 'Tiket Dikirim');
    router.push('/dashboard');
  } catch (error) {
    const msg = error?.message || error?.errors ? Object.values(error.errors || {}).flat().join(', ') : 'Gagal mengajukan tiket. Periksa kembali isian formulir.';
    toast.error(msg, 'Pengajuan Gagal');
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<style scoped>
/* ── FORM SECTION ── */
.form-section {
  padding: 1.15rem 0;
  border-bottom: 1px solid var(--border-subtle);
}
.form-section:first-of-type { padding-top: 0.25rem; }
.form-section:last-of-type { border-bottom: none; padding-bottom: 0.75rem; }

.form-section-header {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  margin-bottom: 0.875rem;
}
.form-section-num {
  width: 24px;
  height: 24px;
  border-radius: 4px;
  background: var(--color-primary);
  color: #fff;
  font-size: 0.78rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 1px;
}
.form-section-title { font-size: 0.9375rem; font-weight: 700; color: var(--text-primary); }
.form-section-sub { font-size: 0.78rem; color: var(--text-muted); margin-top: 1px; }

/* ── PROCEDURE CARDS ── */
.procedure-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
  gap: 0.65rem;
}
.procedure-card {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  text-align: left;
  padding: 0.75rem 0.9rem;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px);
  cursor: pointer;
  transition: border-color 0.12s, background-color 0.12s;
  background: var(--bg-card);
}
.procedure-card:hover {
  border-color: var(--color-primary);
  background: var(--bg-surface-subtle);
}
.procedure-card.selected {
  border-color: var(--color-primary);
  background: rgba(26, 58, 107, 0.06);
  box-shadow: inset 3px 0 0 var(--color-primary);
}
.dark .procedure-card.selected {
  border-color: var(--color-info);
  background: var(--color-info-bg);
  box-shadow: inset 3px 0 0 var(--color-info);
}
.procedure-head {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  margin-bottom: 0.25rem;
}
.procedure-icon {
  color: var(--color-primary);
  flex-shrink: 0;
}
.dark .procedure-icon {
  color: var(--color-info);
}
.procedure-label { font-size: 0.85rem; font-weight: 700; color: var(--text-primary); }
.procedure-desc { font-size: 0.73rem; color: var(--text-muted); line-height: 1.35; }

/* ── FORM GRID ── */
.form-grid-2 {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.9rem 1rem;
}
.col-span-2 { grid-column: 1 / -1; }
@media (max-width: 600px) { .form-grid-2 { grid-template-columns: 1fr; } .col-span-2 { grid-column: auto; } }

.req { color: var(--color-error); }

/* ── RADIO GROUP ── */
.radio-group { display: flex; gap: 0.55rem; flex-wrap: wrap; }
.radio-option {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  padding: 0.48rem 0.75rem;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-sm, 4px);
  cursor: pointer;
  font-size: 0.8125rem;
  color: var(--text-secondary);
  background: var(--bg-card);
  transition: border-color 0.12s, background-color 0.12s, color 0.12s;
}
.radio-option.active {
  border-color: var(--color-primary);
  background: rgba(26, 58, 107, 0.06);
  color: var(--color-primary);
  font-weight: 600;
}
.dark .radio-option.active {
  border-color: var(--color-info);
  background: var(--color-info-bg);
  color: var(--color-info);
}
.radio-option input { display: none; }

/* ── ITEM TABLE ── */
.item-table-wrapper { overflow-x: auto; border: 1px solid var(--border-color); border-radius: var(--radius-lg, 6px); }
.item-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; min-width: 700px; }
.item-table thead tr { background: var(--bg-surface-subtle); }
.item-table thead th {
  padding: 0.5rem 0.5rem;
  text-align: left;
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.03em;
  white-space: nowrap;
  border-bottom: 1px solid var(--border-color);
}
.item-table tbody tr { border-bottom: 1px solid var(--border-subtle); }
.item-table tbody tr:last-child { border-bottom: none; }
.item-table td { padding: 0.35rem 0.4rem; vertical-align: middle; }
.item-table tfoot td { border-top: 1px solid var(--border-color); background: var(--bg-surface-subtle); }
.table-input {
  width: 100%;
  padding: 0.38rem 0.5rem;
  font-size: 0.82rem;
  font-family: inherit;
  background: var(--bg-input);
  border: 1px solid var(--border-input);
  border-radius: 4px;
  color: var(--text-primary);
  outline: none;
}
.table-input:focus { border-color: var(--color-primary); box-shadow: 0 0 0 2px rgba(26, 58, 107, 0.12); }
.subtotal-cell { font-weight: 700; color: var(--color-primary); white-space: nowrap; padding: 0.35rem 0.5rem; }
.dark .subtotal-cell { color: var(--color-info); }

/* ── ACTIONS ── */
.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.6rem;
  flex-wrap: wrap;
  padding-top: 1rem;
  border-top: 1px solid var(--border-color);
  margin-top: 0;
}
@media (max-width: 600px) {
  .form-actions > .btn { width: 100%; justify-content: center; }
}
.spinner {
  width: 15px; height: 15px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
  display: inline-block;
}

/* ── MUTASI PAIR CARDS ── */
.mutasi-pair-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
  align-items: start;
}
.mutasi-pair-box {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  padding: 0.85rem;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px);
}
.mutasi-pair-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--color-primary);
  padding-bottom: 0.45rem;
  border-bottom: 1px solid var(--border-color);
}
.dark .mutasi-pair-title {
  color: var(--color-info);
}
@media (max-width: 760px) {
  .mutasi-pair-grid { grid-template-columns: 1fr; }
}

/* ── MUTASI UNIT LOCKED ── */
.mutasi-unit-locked {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-sm, 4px);
  padding: 0.45rem 0.7rem;
  min-height: 38px;
  font-size: 0.85rem;
}
.mutasi-unit-icon {
  color: var(--text-muted);
  flex-shrink: 0;
}
.mutasi-unit-name {
  flex: 1;
  font-weight: 600;
  color: var(--text-primary);
}
.mutasi-lock-icon {
  color: var(--text-muted);
  flex-shrink: 0;
}

@keyframes spin { to { transform: rotate(360deg); } }
</style>
