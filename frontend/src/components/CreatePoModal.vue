<template>
  <div v-if="show" class="po-modal-overlay" @click.self="emitClose">
    <div class="po-modal-lg">
      <div class="po-modal-header">
        <div>
          <h2 class="po-modal-title">Buat Draf Purchase Order (PO)</h2>
          <p class="po-modal-sub">Susun rincian belanja vendor berdasarkan pengajuan yang telah disetujui.</p>
        </div>
        <button type="button" class="po-modal-close" @click="emitClose">✕</button>
      </div>

      <form @submit.prevent="handleSubmit(false)" class="po-modal-body">
        <!-- 1. Sumber Tiket / Unit -->
        <div class="po-section">
          <div class="po-section-title">1. Rujukan Tiket & Unit Kerja</div>

          <div v-if="ticket" class="po-ticket-locked">
            <div>
              <strong>Tiket #{{ String(ticket.id).padStart(4, '0') }}</strong> — {{ ticket.title }}
              <div class="po-ticket-meta">
                🏢 {{ ticket.unit?.name || '—' }} · Prosedur: {{ formatType(ticket.procedure_type) }}
              </div>
            </div>
            <span class="badge badge-success">{{ ticket.status }}</span>
          </div>

          <!-- Jika modal dibuka umum (dari Manajemen PO) -->
          <div v-else>
            <!-- Pilihan Sumber PO -->
            <div style="margin-bottom: 0.85rem;">
              <label class="form-label">Sumber PO</label>
              <select v-model="sourceMode" class="form-input" @change="onSourceModeChange">
                <option value="ticket">Berdasarkan Tiket Approved / Diproses</option>
                <option v-if="canDirectPo" value="direct">PO Langsung (Di Luar Tiket)</option>
              </select>
            </div>

            <!-- MODE 1: BERDASARKAN TIKET -->
            <div v-if="sourceMode === 'ticket'">
              <!-- Sub-state 1A: Tiket SUDAH Dipilih -> Tampilkan Card Ringkasan Tiket -->
              <div v-if="selectedTicketObj" class="po-selected-ticket-card">
                <div class="po-selected-ticket-left">
                  <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
                    <span class="badge" :class="procedureBadge(selectedTicketObj.procedure_type)">
                      {{ formatType(selectedTicketObj.procedure_type) }}
                    </span>
                    <strong style="font-size: 0.95rem; color: var(--color-primary);">
                      Tiket #{{ String(selectedTicketObj.id).padStart(4, '0') }}
                    </strong>
                    <span class="badge badge-success" style="font-size: 0.72rem;">
                      ✓ {{ selectedTicketObj.status }}
                    </span>
                  </div>
                  <div class="po-selected-ticket-title">
                    {{ selectedTicketObj.title }}
                  </div>
                  <div class="po-selected-ticket-meta">
                    <span>🏢 Unit: <strong>{{ selectedTicketObj.unit?.name || '—' }}</strong></span>
                    <span v-if="selectedTicketObj.estimated_cost"> · Estimasi Biaya: <strong>{{ formatRp(selectedTicketObj.estimated_cost) }}</strong></span>
                  </div>
                </div>
                <button
                  type="button"
                  class="btn btn-outline btn-xs"
                  style="white-space: nowrap; margin-top: 0.2rem;"
                  @click="clearSelectedTicket"
                  title="Ganti atau cari tiket lain"
                >
                  🔄 Ganti Tiket
                </button>
              </div>

              <!-- Sub-state 1B: BELUM Memilih Tiket -> Tampilkan Filter, Live Search & Dropdown -->
              <div v-else class="po-ticket-picker-box">
                <!-- Baris Filter Prosedur & Filter Unit Kerja -->
                <div class="po-grid-2" style="margin-bottom: 0.65rem;">
                  <div>
                    <label class="form-label" style="font-size: 0.78rem;">Filter Prosedur Tiket</label>
                    <select v-model="ticketProcedureFilter" class="form-input form-input-sm">
                      <option value="all">Semua Prosedur ({{ eligibleTickets.length }})</option>
                      <option value="pengadaan">📦 Pengadaan ({{ countTicketsByProcedure('pengadaan') }})</option>
                      <option value="perbaikan">🔧 Perbaikan ({{ countTicketsByProcedure('perbaikan') }})</option>
                      <option value="pemeliharaan">🧹 Pemeliharaan ({{ countTicketsByProcedure('pemeliharaan') }})</option>
                      <option value="mutasi">🚚 Mutasi ({{ countTicketsByProcedure('mutasi') }})</option>
                      <option value="pemutihan">🗑️ Pemutihan ({{ countTicketsByProcedure('pemutihan') }})</option>
                    </select>
                  </div>
                  <div>
                    <label class="form-label" style="font-size: 0.78rem;">Filter Unit Kerja</label>
                    <select v-model="ticketUnitFilter" class="form-input form-input-sm">
                      <option value="all">Semua Unit Kerja</option>
                      <option v-for="u in units" :key="u.id" :value="u.id">{{ u.name }}</option>
                    </select>
                  </div>
                </div>

                <!-- Input Pencarian Cepat (Live Search) -->
                <div style="margin-bottom: 0.65rem;">
                  <div class="po-search-input-wrap">
                    <span class="po-search-icon">🔍</span>
                    <input
                      v-model="ticketSearchQuery"
                      type="text"
                      class="form-input po-search-ticket-input"
                      placeholder="Cari nomor ID tiket (#87), judul barang / masalah, atau unit..."
                    />
                    <button
                      v-if="ticketSearchQuery"
                      type="button"
                      class="po-search-clear-btn"
                      @click="ticketSearchQuery = ''"
                      title="Hapus kata kunci pencarian"
                    >
                      ✕
                    </button>
                  </div>
                </div>

                <!-- Dropdown Pemilih Tiket yang Otomatis Terfilter -->
                <div>
                  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                    <label class="form-label" style="margin-bottom: 0;">
                      Pilih Tiket Rujukan <span class="req">*</span>
                    </label>
                    <span style="font-size: 0.74rem; color: var(--text-muted);">
                      Ditemukan <strong>{{ filteredEligibleTickets.length }}</strong> dari {{ eligibleTickets.length }} tiket
                    </span>
                  </div>

                  <select
                    v-model="selectedTicketId"
                    class="form-input"
                    required
                    @change="onSelectTicket"
                  >
                    <option value="" disabled>
                      {{ isLoadingRefs ? 'Memuat daftar tiket...' : (eligibleTickets.length === 0 ? 'Tidak ada tiket berstatus Approved' : (filteredEligibleTickets.length === 0 ? '— Tidak ada tiket yang cocok dengan filter / pencarian —' : '— Klik untuk memilih tiket yang sesuai —')) }}
                    </option>
                    <option v-for="t in filteredEligibleTickets" :key="t.id" :value="t.id">
                      #{{ String(t.id).padStart(4, '0') }} · [{{ formatType(t.procedure_type) }}] {{ t.unit?.name || '-' }} — {{ t.title }}
                    </option>
                  </select>

                  <div v-if="filteredEligibleTickets.length === 0 && (ticketSearchQuery || ticketProcedureFilter !== 'all' || ticketUnitFilter !== 'all')" style="margin-top: 0.4rem; display: flex; align-items: center; justify-content: space-between;">
                    <span style="font-size: 0.76rem; color: var(--color-warning);">
                      ⚠️ Tidak ada tiket yang sesuai kriteria filter saat ini.
                    </span>
                    <button type="button" class="btn btn-ghost btn-xs" style="font-size: 0.75rem;" @click="resetTicketFilters">
                      ↺ Reset Filter
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- MODE 2: PO LANGSUNG DI LUAR TIKET -->
            <div v-else>
              <label class="form-label">Unit Kerja Pemesan <span class="req">*</span></label>
              <select v-model="selectedUnitId" class="form-input" required>
                <option value="" disabled>
                  {{ isLoadingRefs ? 'Memuat daftar unit...' : '— Pilih Unit Kerja —' }}
                </option>
                <option v-for="u in units" :key="u.id" :value="u.id">{{ u.name }}</option>
              </select>
            </div>
          </div>

          <div v-if="!ticket && sourceMode === 'direct'" class="po-mode-hint">
            <span class="po-mode-hint-icon">ℹ️</span>
            <span>
              <strong>PO Di Luar Tiket:</strong> Digunakan untuk pengadaan atau pekerjaan mendadak/operasional langsung tanpa rujukan tiket pengajuan. Pada dokumen PDF PO akan tercetak sebagai <em>Pengadaan Langsung (Di Luar Tiket)</em>.
            </span>
          </div>
        </div>

        <!-- 2. Pemilihan Vendor (3 Mode) -->
        <div class="po-section">
          <div class="po-section-title">2. Rekanan / Vendor</div>
          <div class="vendor-mode-tabs">
            <button
              type="button"
              :class="['vendor-mode-btn', { active: vendorMode === 'master' }]"
              @click="setVendorMode('master')"
            >
              🏢 Vendor Master
            </button>
            <button
              type="button"
              :class="['vendor-mode-btn', { active: vendorMode === 'proposal' }]"
              @click="setVendorMode('proposal')"
            >
              🆕 Usulan Vendor Baru
            </button>
            <button
              type="button"
              :class="['vendor-mode-btn', { active: vendorMode === 'incidental' }]"
              @click="setVendorMode('incidental')"
            >
              🛒 Toko Insidental
            </button>
          </div>

          <!-- Deskripsi Singkat Opsi Vendor -->
          <div class="vendor-mode-desc" :class="`vendor-desc--${vendorMode}`">
            <span class="vendor-mode-desc-icon">{{ vendorModeInfo.icon }}</span>
            <div>
              <strong>{{ vendorModeInfo.title }}:</strong> {{ vendorModeInfo.desc }}
            </div>
          </div>

          <div v-if="vendorMode === 'master'" style="margin-bottom:0.75rem;">
            <label class="form-label">Pilih Vendor Terdaftar <span class="req">*</span></label>
            <select v-model="selectedVendorId" class="form-input" required @change="onSelectVendor">
              <option value="" disabled>{{ isLoadingRefs ? 'Memuat vendor...' : '— Pilih Vendor Master —' }}</option>
              <option v-for="v in activeVendors" :key="v.id" :value="v.id">
                {{ v.name }} {{ v.specialty ? `(${v.specialty})` : '' }}
              </option>
            </select>
          </div>

          <div class="po-grid-2">
            <div>
              <label class="form-label">Nama Vendor / Toko <span class="req">*</span></label>
              <input v-model="form.vendor_name_snapshot" type="text" class="form-input" required maxlength="150" placeholder="Cth: PT. Sarana Mandiri" :readonly="vendorMode === 'master' && !!selectedVendorId" />
            </div>
            <div>
              <label class="form-label">PIC / Nama Kontak</label>
              <input v-model="form.vendor_pic_snapshot" type="text" class="form-input" maxlength="100" placeholder="Cth: Budi Santoso" />
            </div>
            <div>
              <label class="form-label">Telepon / WhatsApp</label>
              <input v-model="form.vendor_phone_snapshot" type="text" class="form-input" maxlength="40" placeholder="Cth: 081234567890" />
            </div>
            <div v-if="vendorMode === 'proposal'">
              <label class="form-label">Bidang Spesialisasi Vendor <span class="req">*</span></label>
              <input v-model="form.proposed_vendor_specialty" type="text" class="form-input" required maxlength="100" placeholder="Cth: Instalasi AC & Listrik" />
            </div>
            <div v-else>
              <label class="form-label">Alamat Vendor</label>
              <input v-model="form.vendor_address_snapshot" type="text" class="form-input" placeholder="Alamat toko / kantor vendor" />
            </div>
          </div>

          <div v-if="vendorMode === 'proposal'" style="margin-top:0.625rem;">
            <label class="form-label">Alamat Vendor Baru</label>
            <input v-model="form.vendor_address_snapshot" type="text" class="form-input" placeholder="Alamat lengkap vendor usulan" />
          </div>
        </div>

        <!-- 3. Rincian Item PO -->
        <div class="po-section">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.625rem;">
            <div class="po-section-title" style="margin-bottom:0;">3. Rincian Barang / Jasa</div>
            <button type="button" class="btn btn-outline btn-sm" @click="addItem">+ Tambah Baris</button>
          </div>

          <div class="po-items-table-wrap">
            <table class="po-items-table">
              <thead>
                <tr>
                  <th style="width:38%;">Deskripsi Barang / Jasa</th>
                  <th style="width:12%;">Qty</th>
                  <th style="width:15%;">Satuan</th>
                  <th style="width:18%;">Harga Satuan</th>
                  <th style="width:14%;text-align:right;">Subtotal</th>
                  <th style="width:3%;"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(item, idx) in form.items" :key="idx">
                  <td>
                    <input v-model="item.item_description" type="text" class="table-input" required placeholder="Nama barang / jasa..." />
                  </td>
                  <td>
                    <input v-model.number="item.order_quantity" type="number" min="1" class="table-input" required />
                  </td>
                  <td>
                    <select v-model="item.unit_metric" class="table-input">
                      <option>Unit</option>
                      <option>Paket</option>
                      <option>Lot</option>
                      <option>Pcs</option>
                      <option>Set</option>
                      <option>Buah</option>
                      <option>Meter</option>
                      <option>Lembar</option>
                      <option>Kaleng</option>
                      <option>Box</option>
                    </select>
                  </td>
                  <td>
                    <input v-model.number="item.unit_price" type="number" min="0" step="500" class="table-input" required />
                  </td>
                  <td style="text-align:right;font-weight:700;font-size:0.82rem;white-space:nowrap;">
                    {{ formatRp((item.order_quantity || 0) * (item.unit_price || 0)) }}
                  </td>
                  <td>
                    <button
                      type="button"
                      class="btn btn-ghost btn-sm"
                      style="padding:0.2rem 0.45rem;color:var(--color-error);"
                      :disabled="form.items.length <= 1"
                      @click="removeItem(idx)"
                      title="Hapus baris"
                    >
                      ✕
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="po-summary-box">
            <div class="po-summary-row">
              <span>Subtotal</span>
              <strong>{{ formatRp(subtotal) }}</strong>
            </div>
            <div class="po-summary-row">
              <span>Potongan Diskon (Rp)</span>
              <input v-model.number="form.discount_amount" type="number" min="0" step="1000" class="table-input" style="width:140px;text-align:right;" @input="onDiscountOrSubtotalChange" />
            </div>
            <!-- PPN Setting & Perhitungan -->
            <div class="po-summary-row" style="background: rgba(var(--color-primary-rgb, 26, 58, 107), 0.04); border-radius: 6px; padding: 0.35rem 0.5rem; margin: 0.15rem 0;">
              <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                <span style="font-weight:600;">Pajak (PPN)</span>
                <select v-model="ppnRateOption" class="table-input" style="width:auto;padding:0.2rem 0.45rem;font-size:0.78rem;font-weight:600;" @change="onPpnOptionChange">
                  <option value="0">Tanpa PPN (0%)</option>
                  <option value="11">PPN 11%</option>
                  <option value="12">PPN 12%</option>
                  <option value="custom">Kustom (%)</option>
                </select>
                <div v-if="ppnRateOption === 'custom'" style="display:inline-flex;align-items:center;gap:0.2rem;">
                  <input
                    v-model.number="form.ppn_percent"
                    type="number"
                    min="0"
                    max="100"
                    step="0.1"
                    class="table-input"
                    style="width:58px;text-align:right;padding:0.2rem 0.3rem;"
                    @input="recalculatePpnFromPercent"
                  />
                  <span style="font-size:0.78rem;font-weight:600;">%</span>
                </div>
              </div>
              <div style="display:flex;align-items:center;gap:0.35rem;">
                <span v-if="form.ppn_percent > 0 && ppnRateOption !== 'custom'" style="font-size:0.75rem;color:var(--text-muted);">
                  ({{ form.ppn_percent }}%)
                </span>
                <input
                  v-model.number="form.ppn_amount"
                  type="number"
                  min="0"
                  step="500"
                  class="table-input"
                  style="width:140px;text-align:right;font-weight:600;"
                  :disabled="ppnRateOption === '0'"
                  placeholder="0"
                />
              </div>
            </div>
            <div class="po-summary-row po-grand-row">
              <span>Grand Total</span>
              <strong>{{ formatRp(grandTotal) }}</strong>
            </div>
            <div class="po-terbilang-preview">
              <strong>Terbilang:</strong> <em>{{ terbilangText }}</em>
            </div>
          </div>
        </div>

        <!-- 4. Catatan / Syarat Khusus PO -->
        <div class="po-section">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;flex-wrap:wrap;gap:0.5rem;">
            <div>
              <div class="po-section-title" style="margin-bottom:0.15rem;">4. Catatan / Syarat Khusus PO (Opsional)</div>
              <p style="font-size:0.75rem;color:var(--text-muted);margin:0;">
                Catatan ini khusus identik untuk PO ini saja (tidak disimpan ke master vendor). Pas dicetak ke PO otomatis diurut nomor 1, 2, 3...
              </p>
            </div>
            <button type="button" class="btn btn-outline btn-sm" @click="addNoteRow">+ Tambah Baris Catatan</button>
          </div>

          <div class="po-notes-list" style="display:flex;flex-direction:column;gap:0.5rem;margin-top:0.5rem;">
            <div v-for="(note, nIdx) in form.notes" :key="nIdx" style="display:flex;align-items:center;gap:0.5rem;">
              <span style="font-weight:700;font-size:0.85rem;color:var(--color-primary);width:24px;text-align:right;">
                {{ nIdx + 1 }}.
              </span>
              <input
                v-model="form.notes[nIdx]"
                type="text"
                class="form-input"
                style="flex:1;padding:0.4rem 0.65rem;font-size:0.83rem;"
                :placeholder="nIdx === 0 ? 'Cth: Waktu penyelesaian pekerjaan maksimal 7 hari kerja sejak PO diterbitkan' : (nIdx === 1 ? 'Cth: Pembayaran 100% setelah penandatanganan Berita Acara Serah Terima (BAST)' : 'Tuliskan catatan / syarat PO tambahan...')"
              />
              <button
                type="button"
                class="btn btn-ghost btn-sm"
                style="padding:0.25rem 0.5rem;color:var(--color-error);"
                @click="removeNoteRow(nIdx)"
                title="Hapus baris catatan"
              >
                ✕
              </button>
            </div>
          </div>
        </div>

        <div class="po-modal-footer">
          <button type="button" class="btn btn-outline" @click="emitClose" :disabled="isSubmitting">Batal</button>
          <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
            <span v-if="isSubmitting && !issueImmediately" class="spinner-sm"></span>
            💾 Simpan Draf PO
          </button>
          <button
            v-if="canIssuePo"
            type="button"
            class="btn btn-success"
            :disabled="isSubmitting"
            @click="handleSubmit(true)"
          >
            <span v-if="isSubmitting && issueImmediately" class="spinner-sm"></span>
            ✅ Simpan & Terbitkan No. PO
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { terbilangRupiah } from '@/utils/terbilang';
import api from '@/services/api';

const props = defineProps({
  show: { type: Boolean, default: false },
  ticket: { type: Object, default: null },
});

const emit = defineEmits(['close', 'created']);

const authStore = useAuthStore();
const toast = useToast();

const isLoadingRefs = ref(false);
const isSubmitting = ref(false);
const issueImmediately = ref(false);
const sourceMode = ref('ticket');
const selectedTicketId = ref('');
const selectedTicketObj = ref(null);
const selectedUnitId = ref('');
const ticketSearchQuery = ref('');
const ticketProcedureFilter = ref('all');
const ticketUnitFilter = ref('all');
const vendorMode = ref('master');
const selectedVendorId = ref('');
const ppnRateOption = ref('0');
const eligibleTickets = ref([]);
const vendors = ref([]);
const units = ref([]);

function defaultForm() {
  return {
    vendor_name_snapshot: '',
    vendor_pic_snapshot: '',
    vendor_phone_snapshot: '',
    vendor_address_snapshot: '',
    proposed_vendor_specialty: '',
    discount_amount: 0,
    ppn_percent: 0,
    ppn_amount: 0,
    items: [{ item_description: '', order_quantity: 1, unit_metric: 'Paket', unit_price: 0 }],
    notes: [''],
  };
}

const form = ref(defaultForm());

const canDirectPo = computed(() =>
  ['superadmin', 'admin_sarpras', 'kd_sarpras', 'asp_wilayah'].includes(authStore.user?.role)
);

const canIssuePo = computed(() =>
  ['superadmin', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role)
);

const vendorModeInfo = computed(() => {
  const map = {
    master: {
      icon: '🏢',
      title: 'Vendor Master',
      desc: 'Rekanan resmi yang sudah terdaftar & diverifikasi dalam database Master Vendor YGPKB. Data kontak & alamat terisi otomatis.',
    },
    proposal: {
      icon: '🆕',
      title: 'Usulan Vendor Baru',
      desc: 'Rekanan baru yang belum ada di Master Vendor dan diusulkan untuk didaftarkan menjadi mitra tetap YGPKB untuk pengadaan selanjutnya.',
    },
    incidental: {
      icon: '🛒',
      title: 'Toko Insidental',
      desc: 'Pembelian langsung / nota kontan pada toko atau penyedia sekali pakai (tidak perlu didaftarkan ke Master Vendor tetap).',
    },
  };
  return map[vendorMode.value] || map.master;
});

const activeVendors = computed(() =>
  vendors.value.filter(v => v.is_active !== false && v.is_active !== 0)
);

const subtotal = computed(() =>
  form.value.items.reduce((sum, item) => sum + ((Number(item.order_quantity) || 0) * (Number(item.unit_price) || 0)), 0)
);

const dpp = computed(() =>
  Math.max(0, subtotal.value - (Number(form.value.discount_amount) || 0))
);

function onPpnOptionChange() {
  if (ppnRateOption.value === '0') {
    form.value.ppn_percent = 0;
    form.value.ppn_amount = 0;
  } else if (ppnRateOption.value === '11') {
    form.value.ppn_percent = 11;
    form.value.ppn_amount = Math.round(dpp.value * 0.11);
  } else if (ppnRateOption.value === '12') {
    form.value.ppn_percent = 12;
    form.value.ppn_amount = Math.round(dpp.value * 0.12);
  } else if (ppnRateOption.value === 'custom') {
    if (!form.value.ppn_percent) form.value.ppn_percent = 11;
    recalculatePpnFromPercent();
  }
}

function recalculatePpnFromPercent() {
  const pct = Number(form.value.ppn_percent) || 0;
  form.value.ppn_amount = Math.round(dpp.value * (pct / 100));
}

function onDiscountOrSubtotalChange() {
  if (ppnRateOption.value === '0') {
    form.value.ppn_amount = 0;
  } else {
    const pct = Number(form.value.ppn_percent) || 0;
    form.value.ppn_amount = Math.round(dpp.value * (pct / 100));
  }
}

watch(subtotal, () => {
  onDiscountOrSubtotalChange();
});

const grandTotal = computed(() =>
  Math.max(0, dpp.value + (Number(form.value.ppn_amount) || 0))
);

const terbilangText = computed(() => terbilangRupiah(grandTotal.value));

const countTicketsByProcedure = (proc) => {
  if (!eligibleTickets.value) return 0;
  return eligibleTickets.value.filter(t => t.procedure_type === proc).length;
};

const filteredEligibleTickets = computed(() => {
  let list = eligibleTickets.value || [];

  // Filter jenis prosedur tiket
  if (ticketProcedureFilter.value !== 'all') {
    list = list.filter(t => t.procedure_type === ticketProcedureFilter.value);
  }

  // Filter unit kerja
  if (ticketUnitFilter.value !== 'all') {
    list = list.filter(t => Number(t.unit_id) === Number(ticketUnitFilter.value));
  }

  // Live search pencarian nomor (#87), judul, unit, atau jenis prosedur
  const q = ticketSearchQuery.value.trim().toLowerCase();
  if (q) {
    const qClean = q.replace(/^#/, '');
    list = list.filter(t => {
      const idMatch = String(t.id).includes(qClean) || `#${String(t.id).padStart(4, '0')}`.toLowerCase().includes(q);
      const titleMatch = (t.title || '').toLowerCase().includes(q);
      const unitMatch = (t.unit?.name || '').toLowerCase().includes(q);
      const procMatch = (formatType(t.procedure_type) || '').toLowerCase().includes(q);
      return idMatch || titleMatch || unitMatch || procMatch;
    });
  }

  return list;
});

function resetTicketFilters() {
  ticketSearchQuery.value = '';
  ticketProcedureFilter.value = 'all';
  ticketUnitFilter.value = 'all';
}

function clearSelectedTicket() {
  selectedTicketId.value = '';
  selectedTicketObj.value = null;
  selectedUnitId.value = '';
  populateItemsFromTicket(null);
}

function populateItemsFromTicket(t) {
  if (!t) {
    form.value.items = [{ item_description: '', order_quantity: 1, unit_metric: 'Paket', unit_price: 0 }];
    return;
  }

  if (t.items && t.items.length > 0) {
    form.value.items = t.items.map(it => ({
      item_description: it.item_description || '',
      order_quantity: Number(it.quantity) || 1,
      unit_metric: it.unit_metric || 'Unit',
      unit_price: Number(it.estimated_unit_price) || 0,
    }));
  } else {
    form.value.items = [{
      item_description: t.title || 'Pekerjaan / Pengadaan Sarpras',
      order_quantity: 1,
      unit_metric: t.procedure_type === 'pengadaan' ? 'Unit' : 'Paket',
      unit_price: Number(t.estimated_cost) || 0,
    }];
  }
}

async function initModal() {
  form.value = defaultForm();
  ppnRateOption.value = '0';
  vendorMode.value = 'master';
  selectedVendorId.value = '';
  sourceMode.value = 'ticket';
  ticketSearchQuery.value = '';
  ticketProcedureFilter.value = 'all';
  ticketUnitFilter.value = 'all';
  selectedTicketObj.value = null;

  isLoadingRefs.value = true;
  try {
    const requests = [
      api.get('/master/vendors'),
      api.get('/master/units'),
    ];
    if (!props.ticket) {
      requests.push(api.get('/tickets', { params: { status: 'approved,in_progress', per_page: 250 } }));
    }

    const responses = await Promise.all(requests);
    vendors.value = responses[0]?.data || [];
    units.value = responses[1]?.data || [];

    if (!props.ticket) {
      eligibleTickets.value = responses[2]?.data || [];
      selectedTicketId.value = '';
      selectedTicketObj.value = null;
      selectedUnitId.value = '';
    } else {
      selectedTicketId.value = props.ticket.id;
      selectedTicketObj.value = props.ticket;
      selectedUnitId.value = props.ticket.unit_id;
      populateItemsFromTicket(props.ticket);
    }
  } catch {
    toast.error('Gagal memuat data referensi PO.');
  } finally {
    isLoadingRefs.value = false;
  }
}

watch(() => props.show, (val) => {
  if (val) initModal();
});

function onSourceModeChange() {
  selectedTicketId.value = '';
  selectedTicketObj.value = null;
  selectedUnitId.value = '';
  ticketSearchQuery.value = '';
  ticketProcedureFilter.value = 'all';
  ticketUnitFilter.value = 'all';
  populateItemsFromTicket(null);
}

async function onSelectTicket() {
  if (!selectedTicketId.value) {
    selectedTicketObj.value = null;
    return;
  }
  const fallback = eligibleTickets.value.find(t => Number(t.id) === Number(selectedTicketId.value));
  if (fallback) {
    selectedTicketObj.value = fallback;
    selectedUnitId.value = fallback.unit_id;
    populateItemsFromTicket(fallback);
  }
  try {
    const res = await api.get(`/tickets/${selectedTicketId.value}`);
    const fullTicket = res?.data;
    if (fullTicket) {
      selectedTicketObj.value = fullTicket;
      selectedUnitId.value = fullTicket.unit_id;
      populateItemsFromTicket(fullTicket);
    }
  } catch {
    // fallback sudah dijalankan
  }
}

function setVendorMode(mode) {
  vendorMode.value = mode;
  selectedVendorId.value = '';
  form.value.vendor_name_snapshot = '';
  form.value.vendor_pic_snapshot = '';
  form.value.vendor_phone_snapshot = '';
  form.value.vendor_address_snapshot = '';
  form.value.proposed_vendor_specialty = '';
}

function onSelectVendor() {
  const v = activeVendors.value.find(item => Number(item.id) === Number(selectedVendorId.value));
  if (!v) return;
  form.value.vendor_name_snapshot = v.name || '';
  form.value.vendor_pic_snapshot = v.pic_name || '';
  form.value.vendor_phone_snapshot = v.phone || '';
  form.value.vendor_address_snapshot = v.address || '';
}

function addItem() {
  form.value.items.push({ item_description: '', order_quantity: 1, unit_metric: 'Unit', unit_price: 0 });
}

function removeItem(idx) {
  if (form.value.items.length > 1) {
    form.value.items.splice(idx, 1);
  }
}

function addNoteRow() {
  if (!form.value.notes) form.value.notes = [];
  form.value.notes.push('');
}

function removeNoteRow(idx) {
  if (!form.value.notes) return;
  if (form.value.notes.length > 1) {
    form.value.notes.splice(idx, 1);
  } else {
    form.value.notes[0] = '';
  }
}

async function handleSubmit(withIssueNumber = false) {
  const unitId = props.ticket ? props.ticket.unit_id : selectedUnitId.value;
  const ticketId = props.ticket ? props.ticket.id : (sourceMode.value === 'ticket' ? selectedTicketId.value : null);

  if (!unitId) {
    toast.warning('Pilih tiket sumber atau unit kerja terlebih dahulu.');
    return;
  }
  if (!form.value.vendor_name_snapshot.trim()) {
    toast.warning('Nama vendor / toko wajib diisi.');
    return;
  }
  if (vendorMode.value === 'proposal' && !form.value.proposed_vendor_specialty?.trim()) {
    toast.warning('Bidang spesialisasi untuk vendor usulan baru wajib diisi.');
    return;
  }
  if (form.value.items.some(i => !i.item_description.trim())) {
    toast.warning('Deskripsi barang/jasa tidak boleh kosong.');
    return;
  }

  issueImmediately.value = withIssueNumber;
  isSubmitting.value = true;
  try {
    const payload = {
      ticket_id: ticketId || null,
      unit_id: unitId,
      vendor_id: vendorMode.value === 'master' ? (selectedVendorId.value || null) : null,
      vendor_name_snapshot: form.value.vendor_name_snapshot.trim(),
      vendor_pic_snapshot: form.value.vendor_pic_snapshot.trim() || null,
      vendor_phone_snapshot: form.value.vendor_phone_snapshot.trim() || null,
      vendor_address_snapshot: form.value.vendor_address_snapshot.trim() || null,
      is_incidental_vendor: vendorMode.value === 'incidental',
      is_new_vendor_proposal: vendorMode.value === 'proposal',
      proposed_vendor_specialty: vendorMode.value === 'proposal' ? (form.value.proposed_vendor_specialty.trim() || null) : null,
      discount_amount: Number(form.value.discount_amount) || 0,
      ppn_percent: Number(form.value.ppn_percent) || 0,
      ppn_amount: Number(form.value.ppn_amount) || 0,
      subtotal: subtotal.value,
      grand_total: grandTotal.value,
      terbilang_text: terbilangText.value,
      notes: (form.value.notes || []).map(n => (typeof n === 'string' ? n.trim() : '')).filter(n => n !== ''),
      items: form.value.items.map(it => ({
        item_description: it.item_description.trim(),
        order_quantity: Number(it.order_quantity) || 1,
        unit_metric: it.unit_metric || 'Unit',
        unit_price: Number(it.unit_price) || 0,
      })),
    };

    const draftRes = await api.post('/purchase-orders/draft', payload);
    let createdPo = draftRes?.data;

    if (withIssueNumber && createdPo?.id) {
      const issueRes = await api.post(`/purchase-orders/${createdPo.id}/issue-number`);
      createdPo = issueRes?.data || createdPo;
      toast.success(`PO resmi ${createdPo.po_number || ''} berhasil dibuat dan diterbitkan!`);
    } else {
      toast.success('Draf Purchase Order berhasil disimpan.');
    }

    emit('created', createdPo);
    emit('close');
  } catch (err) {
    toast.error(err?.message || err?.response?.data?.message || 'Gagal menyimpan Purchase Order.');
  } finally {
    isSubmitting.value = false;
    issueImmediately.value = false;
  }
}

function emitClose() {
  if (!isSubmitting.value) emit('close');
}

const formatRp = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');
const formatType = (t) => ({ perbaikan:'Perbaikan', pengadaan:'Pengadaan', mutasi:'Mutasi', pemutihan:'Pemutihan', pemeliharaan:'Pemeliharaan' }[t] || t);
const procedureBadge = (t) => ({
  perbaikan: 'badge-info',
  pengadaan: 'badge-primary',
  pemeliharaan: 'badge-warning',
  mutasi: 'badge-neutral',
  pemutihan: 'badge-error',
}[t] || 'badge-neutral');
</script>

<style scoped>
.po-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.52);
  backdrop-filter: blur(4px);
  z-index: 950;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}
.po-modal-lg {
  background: var(--bg-card);
  border-radius: var(--radius-xl, 16px);
  width: 100%;
  max-width: 820px;
  max-height: 92vh;
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow-lg);
  overflow: hidden;
  border: 1px solid var(--border-color);
}
.po-modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  padding: 1.125rem 1.5rem;
  border-bottom: 1px solid var(--border-color);
}
.po-modal-title { font-size: 1.1rem; font-weight: 800; color: var(--text-primary); margin: 0; }
.po-modal-sub { font-size: 0.8rem; color: var(--text-muted); margin-top: 0.15rem; }
.po-modal-close {
  width: 30px; height: 30px;
  border: none;
  background: var(--bg-page);
  border-radius: 50%;
  cursor: pointer;
  color: var(--text-muted);
}
.po-modal-body {
  padding: 1.25rem 1.5rem;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}
.po-section {
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
  padding: 1rem;
}
.po-section-title {
  font-size: 0.85rem;
  font-weight: 800;
  color: var(--color-primary);
  text-transform: uppercase;
  letter-spacing: 0.03em;
  margin-bottom: 0.75rem;
}
.po-ticket-locked {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
  padding: 0.75rem 1rem;
  font-size: 0.875rem;
}
.po-ticket-meta { font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem; }
.po-grid-2 {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem;
}
@media (max-width: 640px) { .po-grid-2 { grid-template-columns: 1fr; } }
.req { color: var(--color-error); }

.vendor-mode-tabs {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin-bottom: 0.75rem;
}
.vendor-mode-btn {
  padding: 0.45rem 0.875rem;
  font-size: 0.8rem;
  font-weight: 600;
  border-radius: var(--radius-md);
  border: 1.5px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-secondary);
  cursor: pointer;
  transition: all 0.15s;
}
.vendor-mode-btn.active {
  border-color: var(--color-primary);
  background: var(--color-primary);
  color: #fff;
}

.po-items-table-wrap { overflow-x: auto; }
.po-items-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
.po-items-table th {
  text-align: left;
  padding: 0.45rem 0.5rem;
  font-size: 0.75rem;
  color: var(--text-muted);
  border-bottom: 1px solid var(--border-color);
}
.po-items-table td { padding: 0.4rem 0.35rem; vertical-align: middle; }
.table-input {
  width: 100%;
  padding: 0.4rem 0.55rem;
  border: 1px solid var(--border-input);
  border-radius: var(--radius-sm);
  background: var(--bg-input);
  color: var(--text-primary);
  font-size: 0.82rem;
  font-family: inherit;
}

.po-summary-box {
  margin-top: 0.875rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--border-color);
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}
.po-summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.85rem;
}
.po-grand-row {
  font-size: 1rem;
  color: var(--color-primary);
  padding-top: 0.25rem;
  border-top: 1px dashed var(--border-color);
}
.po-terbilang-preview {
  background: var(--bg-card);
  border: 1px dashed var(--border-input);
  border-radius: var(--radius-sm);
  padding: 0.5rem 0.75rem;
  font-size: 0.8rem;
  color: var(--text-secondary);
}

.po-modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.625rem;
  flex-wrap: wrap;
  padding-top: 0.5rem;
}
.btn-success {
  background: linear-gradient(135deg, #16a34a, #15803d);
  color: #fff;
}
.btn-success:hover:not(:disabled) { background: linear-gradient(135deg, #15803d, #166534); }

.po-mode-hint {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  margin-top: 0.75rem;
  padding: 0.6rem 0.85rem;
  border-radius: 8px;
  background: rgba(37, 99, 235, 0.07);
  border: 1px solid rgba(37, 99, 235, 0.22);
  font-size: 0.78rem;
  color: var(--text-secondary);
  line-height: 1.45;
}
.po-mode-hint-icon { flex-shrink: 0; font-size: 0.85rem; }

.vendor-mode-desc {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  margin-top: -0.25rem;
  margin-bottom: 0.85rem;
  padding: 0.58rem 0.85rem;
  border-radius: 8px;
  font-size: 0.78rem;
  line-height: 1.45;
  color: var(--text-secondary);
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  transition: border-color 0.15s, background 0.15s;
}
.vendor-mode-desc-icon { flex-shrink: 0; font-size: 0.88rem; }
.vendor-desc--master {
  border-left: 3px solid var(--color-primary, #1a3a6b);
  background: rgba(26, 58, 107, 0.05);
}
.vendor-desc--proposal {
  border-left: 3px solid #2563eb;
  background: rgba(37, 99, 235, 0.06);
}
.vendor-desc--incidental {
  border-left: 3px solid #d97706;
  background: rgba(217, 119, 6, 0.07);
}

/* ── STYLING SELEKSI & FILTER TIKET PO ── */
.po-selected-ticket-card {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.85rem;
  background: rgba(var(--color-primary-rgb, 26, 58, 107), 0.04);
  border: 1.5px solid var(--color-primary, #1a3a6b);
  border-radius: var(--radius-md, 10px);
  padding: 0.85rem 1rem;
}
.po-selected-ticket-left { flex: 1; min-width: 0; }
.po-selected-ticket-title {
  font-size: 0.92rem;
  font-weight: 700;
  color: var(--text-primary);
  margin-bottom: 0.3rem;
  line-height: 1.4;
  word-break: break-word;
}
.po-selected-ticket-meta {
  font-size: 0.8rem;
  color: var(--text-secondary);
}
.po-ticket-picker-box {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md, 10px);
  padding: 0.85rem 1rem;
}
.po-search-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}
.po-search-icon {
  position: absolute;
  left: 0.75rem;
  font-size: 0.85rem;
  color: var(--text-muted);
  pointer-events: none;
}
.po-search-ticket-input {
  padding-left: 2.25rem !important;
  padding-right: 2rem !important;
  font-size: 0.82rem !important;
}
.po-search-clear-btn {
  position: absolute;
  right: 0.6rem;
  background: none;
  border: none;
  cursor: pointer;
  color: var(--text-muted);
  font-size: 0.85rem;
  padding: 0.2rem;
  line-height: 1;
}
.po-search-clear-btn:hover {
  color: var(--color-error, #dc2626);
}
.form-input-sm {
  padding: 0.35rem 0.6rem !important;
  font-size: 0.82rem !important;
}
</style>

