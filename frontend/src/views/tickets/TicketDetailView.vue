<template>
  <div>
    <!-- Back button + Actions (Hapus Tiket & Unduh PDF) -->
    <div class="detail-topbar">
      <button class="btn btn-ghost btn-sm" @click="$router.back()">
        <ChevronLeft :size="15" :stroke-width="1.75" />
        <span>Kembali</span>
      </button>
      <div v-if="ticket" class="detail-topbar-actions">
        <button
          v-if="canDeleteCurrentTicket"
          class="btn btn-outline btn-sm btn-delete-ticket"
          @click="handleDeleteTicket"
          :disabled="isDeleting"
          title="Hapus Tiket Ini"
        >
          <span v-if="isDeleting" class="spinner-sm"></span>
          <Trash2 v-else :size="14" :stroke-width="1.75" />
          <span>{{ isDeleting ? 'Menghapus...' : 'Hapus Tiket' }}</span>
        </button>

        <button class="btn btn-outline btn-sm" @click="downloadPdf" :disabled="isPdfLoading">
          <span v-if="isPdfLoading" class="spinner-sm"></span>
          <Download v-else :size="14" :stroke-width="1.75" />
          <span>{{ isPdfLoading ? 'Menyiapkan PDF...' : 'Unduh PDF' }}</span>
        </button>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="card" style="padding:2rem;text-align:center;color:var(--text-muted);">
      <div class="skeleton" style="height:280px;border-radius:6px;"></div>
    </div>

    <!-- Not Found -->
    <div v-else-if="!ticket" class="card detail-not-found">
      <Search :size="28" :stroke-width="1.5" style="color:var(--text-muted);" />
      <p style="font-weight:700;margin-top:0.5rem;">Tiket tidak ditemukan</p>
      <p style="color:var(--text-muted);font-size:0.84rem;margin-top:0.25rem;">ID tiket ini tidak ada atau Anda tidak memiliki akses.</p>
    </div>

    <!-- Ticket Detail -->
    <div v-else class="detail-container">
      <!-- Compact Header Summary Card -->
      <div class="card detail-header-card">
        <div class="detail-header-top">
          <div class="detail-header-main">
            <div class="detail-meta-tags">
              <code class="ticket-id-code tabular-nums">
                #{{ String(ticket.id).padStart(4,'0') }}
              </code>
              <span class="badge" :class="typeBadge(ticket.procedure_type)">{{ formatType(ticket.procedure_type) }}</span>
              <span class="badge" :class="urgencyBadge(ticket.urgency_level)">{{ formatUrgency(ticket.urgency_level) }}</span>
              <span class="badge badge-info">
                <GitBranch :size="12" :stroke-width="1.75" />
                <span>{{ formatRouting(ticket.routing_path) }}</span>
              </span>
            </div>
            <h1 class="detail-page-title">{{ ticket.title }}</h1>
            <div class="detail-sub-meta">
              <span class="detail-sub-item tabular-nums">
                <Calendar :size="14" :stroke-width="1.75" />
                <span>{{ formatDate(ticket.created_at) }}</span>
              </span>
              <span class="detail-sub-item">
                <User :size="14" :stroke-width="1.75" />
                <span>{{ ticket.user?.name || '—' }}</span>
              </span>
              <span class="detail-sub-item" v-if="ticket.unit">
                <Building2 :size="14" :stroke-width="1.75" />
                <span>{{ ticket.unit.name }}</span>
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- ── BANNER ALASAN REVISI / PENOLAKAN + FORM PERBAIKAN PEMOHON ── -->
      <div v-if="ticket.status === 'revision_required'" class="card notice-banner notice-revision">
        <div class="notice-banner-head">
          <div>
            <h2 class="notice-title">
              <Pencil :size="15" :stroke-width="1.75" />
              <span>Tiket Memerlukan Revisi</span>
            </h2>
            <p class="notice-meta">
              Diminta oleh <strong>{{ revisionRequesterLabel }}</strong>
              <span v-if="latestRevisionNotes"> — Alasan: <em>"{{ latestRevisionNotes }}"</em></span>
            </p>
          </div>
          <span class="badge badge-warning">Menunggu Perbaikan Pemohon</span>
        </div>

        <form v-if="canSubmitRevision" @submit.prevent="handleSubmitRevision" class="revision-form">
          <div class="revision-grid">
            <div class="rev-span-2">
              <label class="form-label">Judul Pengajuan <span style="color:var(--color-error);">*</span></label>
              <input v-model="revisionForm.title" type="text" class="form-input" required maxlength="200" placeholder="Judul tiket pengajuan..." />
            </div>

            <div>
              <label class="form-label">Tingkat Urgensi <span style="color:var(--color-error);">*</span></label>
              <SearchableSelect
                v-model="revisionForm.urgency_level"
                :options="urgencyRevisionOptions"
                :clearable="false"
                required
                placeholder="Pilih tingkat urgensi..."
                no-data-text="Urgensi tidak ditemukan"
              />
            </div>

            <div v-if="ticket.procedure_type === 'perbaikan' || ticket.procedure_type === 'pemeliharaan'">
              <label class="form-label">Estimasi Biaya (Rp)</label>
              <input v-model.number="revisionForm.estimated_cost" type="number" min="0" step="1000" class="form-input tabular-nums" placeholder="0" />
            </div>

            <div v-else-if="ticket.procedure_type === 'pengadaan'">
              <label class="form-label">Total Estimasi Biaya</label>
              <div class="form-input tabular-nums" style="background:var(--bg-page);font-weight:700;color:var(--color-primary);display:flex;align-items:center;">
                {{ formatRp(revisionForm.estimated_cost) }}
              </div>
            </div>

            <div class="rev-span-2">
              <RoomSelectorField
                :unit-id="ticket.unit_id"
                v-model:room-id="revisionForm.room_id"
                v-model:is-custom-location="revisionForm.is_custom_location"
                v-model:location-name="revisionForm.location_name"
                :label="ticket.procedure_type === 'mutasi' ? 'Ruangan / Lokasi Asal' : 'Ruangan / Area Lokasi'"
                compact
              />
            </div>

            <div v-if="ticket.procedure_type === 'mutasi'" class="rev-span-2 revision-mutasi-target">
              <div style="margin-bottom:0.65rem;">
                <label class="form-label">Unit Kerja Tujuan Mutasi <span style="color:var(--color-error);">*</span></label>
                <SearchableSelect
                  v-model="revisionForm.target_unit_id"
                  :options="revisionTargetUnitOptions"
                  :clearable="false"
                  required
                  placeholder="-- Pilih Unit Tujuan Mutasi --"
                  no-data-text="Unit tujuan tidak ditemukan"
                  @change="onRevisionTargetUnitChange"
                />
              </div>
              <RoomSelectorField
                v-if="revisionForm.target_unit_id"
                :unit-id="revisionForm.target_unit_id"
                v-model:room-id="revisionForm.target_room_id"
                v-model:is-custom-location="revisionForm.is_custom_target_location"
                v-model:location-name="revisionForm.target_location_name"
                label="Ruangan / Lokasi Tujuan Mutasi"
                compact
              />
            </div>

            <div v-if="ticket.procedure_type !== 'mutasi' || revisionForm.specific_location" class="rev-span-2">
              <label class="form-label">{{ ticket.procedure_type === 'pengadaan' ? 'Ruangan / Titik Tujuan Penerimaan' : 'Detail Titik Lokasi' }}</label>
              <input v-model="revisionForm.specific_location" type="text" class="form-input" maxlength="255" placeholder="Contoh: Lantai 2 Sayap Barat, Meja 12..." />
            </div>

            <template v-if="ticket.procedure_type === 'perbaikan'">
              <div>
                <label class="form-label">Kategori Objek</label>
                <SearchableSelect
                  v-model="revisionForm.target_object_category"
                  :options="targetObjectCategoryOptions"
                  :clearable="false"
                  placeholder="Pilih kategori objek..."
                  no-data-text="Kategori tidak ditemukan"
                />
              </div>
              <div v-if="revisionForm.target_object_category === 'barang_inventaris'">
                <label class="form-label">Nama Barang <span style="color:var(--color-error);">*</span></label>
                <input v-model="revisionForm.item_name" type="text" class="form-input" maxlength="150" placeholder="Cth: AC Panasonic 2 PK" />
              </div>
              <div v-if="revisionForm.target_object_category === 'barang_inventaris'" class="rev-span-2">
                <label class="form-label">Kode Inventaris / Label Aset</label>
                <input v-model="revisionForm.inventory_code" type="text" class="form-input" maxlength="80" placeholder="Cth: INV-AC-2023-001 atau -" />
              </div>
            </template>

            <template v-if="ticket.procedure_type === 'pemeliharaan'">
              <div>
                <label class="form-label">Fasilitas / Mesin yang Dirawat <span style="color:var(--color-error);">*</span></label>
                <input v-model="revisionForm.item_name" type="text" class="form-input" required maxlength="150" placeholder="Contoh: AC Split Daikin 2 PK" />
              </div>
              <div>
                <label class="form-label">Kode Inventaris / Plat</label>
                <input v-model="revisionForm.inventory_code" type="text" class="form-input" maxlength="80" placeholder="Contoh: AC-LAB-01" />
              </div>
            </template>

            <template v-if="ticket.procedure_type === 'pemutihan'">
              <div :class="revisionForm.disposal_action !== 'dijual' ? 'rev-span-2' : ''">
                <label class="form-label">Tindakan Pemutihan</label>
                <SearchableSelect
                  v-model="revisionForm.disposal_action"
                  :options="disposalActionOptions"
                  :clearable="false"
                  placeholder="Pilih tindakan..."
                  no-data-text="Tindakan tidak ditemukan"
                />
              </div>
              <div v-if="revisionForm.disposal_action === 'dijual'">
                <label class="form-label">Estimasi Nilai Sisa (Rp)</label>
                <input v-model.number="revisionForm.estimated_salvage_value" type="number" min="0" step="1000" class="form-input tabular-nums" placeholder="0" />
              </div>
              <div class="rev-span-2">
                <label class="form-label">{{ revisionDisposalNotesLabel }}</label>
                <input v-model="revisionForm.disposal_destination_or_notes" type="text" class="form-input" maxlength="1000" :placeholder="revisionDisposalNotesPlaceholder" />
              </div>
            </template>
          </div>

          <!-- REVISI DAFTAR ITEM BELANJA (PENGADAAN) -->
          <div v-if="ticket.procedure_type === 'pengadaan'" class="revision-items-section">
            <div class="revision-section-header">
              <div>
                <h3 class="revision-section-title">
                  <ShoppingCart :size="15" :stroke-width="1.75" />
                  <span>Daftar Item Belanja (Revisi)</span>
                </h3>
                <p style="font-size:0.74rem;color:var(--text-muted);margin:0.15rem 0 0 0;">Sesuaikan jumlah atau barang sesuai catatan pemeriksa</p>
              </div>
              <button type="button" class="btn btn-outline btn-xs" @click="addRevisionItem">
                <Plus :size="13" :stroke-width="1.75" />
                <span>Tambah Baris</span>
              </button>
            </div>
            <div class="table-wrapper">
              <table class="data-table revision-table">
                <thead>
                  <tr>
                    <th style="min-width:200px;">Nama Barang / Jasa &amp; Spek <span style="color:var(--color-error);">*</span></th>
                    <th style="width:90px;">Jumlah <span style="color:var(--color-error);">*</span></th>
                    <th style="width:105px;">Satuan</th>
                    <th style="min-width:130px;text-align:right;">Harga Satuan (Rp)</th>
                    <th style="min-width:135px;text-align:right;">Subtotal (Rp)</th>
                    <th style="min-width:130px;">Catatan</th>
                    <th style="width:44px;text-align:center;"></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, idx) in revisionForm.items" :key="idx">
                    <td>
                      <input v-model="item.item_description" type="text" class="table-input" placeholder="Nama barang & spek" required />
                    </td>
                    <td>
                      <input v-model.number="item.quantity" type="number" min="1" class="table-input tabular-nums" @input="calcRevisionSubtotal(idx)" required />
                    </td>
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
                    <td>
                      <input v-model.number="item.estimated_unit_price" type="number" min="0" step="1000" class="table-input text-right tabular-nums" @input="calcRevisionSubtotal(idx)" placeholder="0" />
                    </td>
                    <td class="subtotal-cell text-right tabular-nums">
                      {{ formatRp(item.estimated_subtotal) }}
                    </td>
                    <td>
                      <input v-model="item.item_notes" type="text" class="table-input" placeholder="Catatan / varian" />
                    </td>
                    <td style="text-align:center;">
                      <button type="button" class="action-btn action-btn-danger" @click="removeRevisionItem(idx)" :disabled="revisionForm.items.length === 1" title="Hapus baris" aria-label="Hapus baris">
                        <X :size="14" :stroke-width="1.75" />
                      </button>
                    </td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="4" style="text-align:right;font-weight:700;color:var(--text-secondary);padding:0.6rem 0.75rem;">
                      Total Estimasi Biaya Pengadaan:
                    </td>
                    <td class="tabular-nums" style="text-align:right;font-weight:700;font-size:0.95rem;color:var(--color-primary);white-space:nowrap;padding:0.6rem 0.75rem;">
                      {{ formatRp(revisionForm.estimated_cost) }}
                    </td>
                    <td colspan="2"></td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <!-- REVISI DAFTAR ITEM INVENTARIS (MUTASI) -->
          <div v-if="ticket.procedure_type === 'mutasi'" class="revision-items-section">
            <div class="revision-section-header">
              <div>
                <h3 class="revision-section-title">
                  <Package :size="15" :stroke-width="1.75" />
                  <span>Daftar Barang Inventaris yang Dimutasi</span>
                </h3>
                <p style="font-size:0.74rem;color:var(--text-muted);margin:0.15rem 0 0 0;">Ubah rincian barang, jumlah, atau kondisi</p>
              </div>
              <button type="button" class="btn btn-outline btn-xs" @click="addRevisionItem">
                <Plus :size="13" :stroke-width="1.75" />
                <span>Tambah Baris</span>
              </button>
            </div>
            <div class="table-wrapper">
              <table class="data-table revision-table">
                <thead>
                  <tr>
                    <th style="width:130px;">Kode Aset</th>
                    <th style="min-width:190px;">Nama Barang / Aset <span style="color:var(--color-error);">*</span></th>
                    <th style="width:90px;">Jumlah <span style="color:var(--color-error);">*</span></th>
                    <th style="width:135px;">Kondisi</th>
                    <th style="min-width:130px;">Catatan</th>
                    <th style="width:44px;text-align:center;"></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, idx) in revisionForm.items" :key="idx">
                    <td>
                      <input v-model="item.inventory_code" type="text" class="table-input" placeholder="INV-001 atau -" />
                    </td>
                    <td>
                      <input v-model="item.item_description" type="text" class="table-input" placeholder="Nama barang" required />
                    </td>
                    <td>
                      <input v-model.number="item.quantity" type="number" min="1" class="table-input tabular-nums" required />
                    </td>
                    <td>
                      <SearchableSelect
                        v-model="item.condition_status"
                        :options="mutationConditionOptions"
                        size="table"
                        :clearable="false"
                        :show-error-message="false"
                        menu-min-width="175px"
                        placeholder="Kondisi..."
                        required
                      />
                    </td>
                    <td>
                      <input v-model="item.item_notes" type="text" class="table-input" placeholder="Catatan spesifik" />
                    </td>
                    <td style="text-align:center;">
                      <button type="button" class="action-btn action-btn-danger" @click="removeRevisionItem(idx)" :disabled="revisionForm.items.length === 1" title="Hapus baris" aria-label="Hapus baris">
                        <X :size="14" :stroke-width="1.75" />
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Uraian & Solusi -->
          <div>
            <label class="form-label">Deskripsi / Penyebab / Justifikasi <span style="color:var(--color-error);">*</span></label>
            <textarea v-model="revisionForm.problem_cause" rows="2" class="form-input" required maxlength="2000" placeholder="Uraikan alasan atau penjelasan revisi..."></textarea>
          </div>
          <div>
            <label class="form-label">Rencana Pengerjaan / Solusi Teknis</label>
            <textarea v-model="revisionForm.action_plan" rows="2" class="form-input" maxlength="2000" placeholder="Rencana tindak lanjut atau spesifikasi teknis..."></textarea>
          </div>

          <!-- REVISI LAMPIRAN FOTO DOKUMENTASI -->
          <div class="revision-photos-section">
            <div class="revision-photos-head">
              <div>
                <h3 class="revision-photos-title">
                  <Camera :size="15" :stroke-width="1.75" />
                  <span>Lampiran Foto Dokumentasi</span>
                </h3>
                <p class="revision-photos-subtitle">
                  Kelola foto lampiran (maks. 5 foto, per file maks. 5 MB JPG/PNG)
                </p>
              </div>
              <div>
                <label
                  class="btn btn-outline btn-xs revision-photo-upload-btn"
                  style="position:relative;overflow:hidden;cursor:pointer;"
                  :class="{ 'btn-disabled': isUploadingRevisionPhotos || (beforePhotos && beforePhotos.length >= 5) }"
                >
                  <input
                    type="file"
                    accept="image/*"
                    multiple
                    style="position:absolute;inset:0;width:100%;height:100%;opacity:0;margin:0;cursor:pointer;font-size:0;"
                    @change="handleUploadRevisionPhotos"
                    :disabled="isUploadingRevisionPhotos || (beforePhotos && beforePhotos.length >= 5)"
                  />
                  <span v-if="isUploadingRevisionPhotos" class="spinner-sm"></span>
                  <Plus v-else :size="13" :stroke-width="1.75" />
                  <span>Tambah Foto Baru</span>
                </label>
              </div>
            </div>

            <div v-if="beforePhotos && beforePhotos.length > 0" class="revision-photos-grid">
              <div
                v-for="photo in beforePhotos"
                :key="photo.id"
                class="revision-photo-card"
              >
                <div class="revision-photo-preview" @click="openPhotoPreview(photo)">
                  <img
                    v-if="getPhotoSrc(photo)"
                    :src="getPhotoSrc(photo)"
                    :alt="photo.caption || 'Foto tiket'"
                  />
                  <div v-else class="photo-loading">Memuat...</div>
                  <div class="revision-photo-overlay">
                    <Search :size="13" :stroke-width="1.75" />
                    <span>Perbesar</span>
                  </div>
                </div>
                <div class="revision-photo-meta">
                  <span class="revision-photo-tag">{{ photo.caption || formatPhotoType(photo.photo_type) }}</span>
                  <button
                    type="button"
                    class="btn-delete-revision-photo"
                    @click.stop="handleDeleteRevisionPhoto(photo)"
                    :disabled="isDeletingPhotoId === photo.id"
                    title="Hapus foto ini"
                  >
                    <span v-if="isDeletingPhotoId === photo.id" class="spinner-sm"></span>
                    <Trash2 v-else :size="12" :stroke-width="1.75" />
                    <span>Hapus</span>
                  </button>
                </div>
              </div>
            </div>

            <div v-else class="revision-no-photos">
              <p>Belum ada foto lampiran kondisi awal. Klik <strong>Tambah Foto Baru</strong> untuk mengunggah.</p>
            </div>
          </div>

          <div class="revision-actions-bar">
            <button type="button" class="btn btn-outline btn-sm" @click="syncRevisionForm(ticket)" :disabled="isSubmittingRevision">
              <RotateCcw :size="14" :stroke-width="1.75" />
              <span>Atur Ulang</span>
            </button>
            <button type="submit" class="btn btn-primary btn-sm" :disabled="isSubmittingRevision">
              <span v-if="isSubmittingRevision" class="spinner-sm"></span>
              <Upload v-else :size="14" :stroke-width="1.75" />
              <span>Simpan &amp; Kirim Ulang Revisi</span>
            </button>
          </div>
        </form>
      </div>

      <div v-else-if="ticket.status === 'rejected' && (ticket.kd_notes || ticket.asp_notes)" class="card notice-banner notice-rejected">
        <h2 class="notice-title">
          <XCircle :size="15" :stroke-width="1.75" />
          <span>Tiket Ditolak</span>
        </h2>
        <p class="notice-meta">
          Alasan penolakan: <strong>"{{ ticket.kd_notes || ticket.asp_notes }}"</strong>
        </p>
      </div>

      <!-- ════════════════════════════════════════════════════════════════
           2-COLUMN BALANCED ERP LAYOUT (>= 1024px)
           Kolom Kiri : Informasi Tiket, Daftar Barang, Foto Hasil/BAST, Panel Keputusan, Dokumen PO & BAST
           Kolom Kanan: Status, Pelacakan SLO, Riwayat Aktivitas (Collapsible)
           ════════════════════════════════════════════════════════════════ -->
      <div class="detail-two-col">

        <!-- ── KOLOM KIRI ── -->
        <div class="detail-col-left">

          <!-- 1. Informasi Tiket -->
          <div class="card">
            <div class="card-header detail-card-head">
              <h2 class="section-card-title">
                <ClipboardList :size="15" :stroke-width="1.75" />
                <span>Informasi Tiket</span>
              </h2>
            </div>
            <dl class="detail-list">
              <div v-if="ticket.procedure_type === 'mutasi'" class="detail-row">
                <dt>Unit Kerja Asal</dt>
                <dd style="font-weight:600;">{{ ticket.unit?.name || '—' }}</dd>
              </div>
              <div class="detail-row">
                <dt>{{ ticket.procedure_type === 'mutasi' ? 'Ruangan / Lokasi Asal' : 'Ruangan / Area Lokasi' }}</dt>
                <dd>
                  <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                    <span style="font-weight:600;">{{ ticket.room?.name || ticket.location_name || '—' }}</span>
                    <span
                      v-if="ticket.room"
                      class="badge"
                      :class="ticket.room.area_category === 'area_luar' ? 'badge-success' : 'badge-info'"
                    >
                      {{ ticket.room.area_category === 'area_luar' ? 'Area Luar' : 'Ruangan' }}{{ ticket.room.floor_level ? ` · ${ticket.room.floor_level}` : '' }}
                    </span>
                    <span v-else-if="ticket.is_custom_location" class="badge badge-warning">
                      Lokasi Lain-lain
                    </span>
                  </div>
                  <div v-if="ticket.specific_location && ticket.specific_location !== ticket.location_name" style="font-size:0.78rem;color:var(--text-muted);margin-top:2px;">
                    {{ ticket.procedure_type === 'pengadaan' ? 'Tujuan penerimaan: ' : 'Detail titik: ' }}{{ ticket.specific_location }}
                  </div>
                </dd>
              </div>

              <div v-if="ticket.procedure_type === 'perbaikan' && ticket.target_object_category" class="detail-row">
                <dt>Kategori Objek</dt>
                <dd>
                  <span class="badge badge-neutral">
                    {{ ticket.target_object_category === 'barang_inventaris' ? 'Barang Inventaris' : 'Fasilitas Ruangan' }}
                  </span>
                </dd>
              </div>

              <template v-if="showItemIdentityRows">
                <div class="detail-row">
                  <dt>{{ ticket.procedure_type === 'pemeliharaan' ? 'Fasilitas / Mesin' : 'Nama Barang' }}</dt>
                  <dd style="font-weight:600;">{{ ticket.item_name || '—' }}</dd>
                </div>
                <div class="detail-row">
                  <dt>{{ ticket.procedure_type === 'pemeliharaan' ? 'Kode Inventaris / Plat' : 'Kode Inventaris' }}</dt>
                  <dd>
                    <code v-if="ticket.inventory_code && ticket.inventory_code !== '-'" class="inv-code-pill">
                      {{ ticket.inventory_code }}
                    </code>
                    <span v-else style="color:var(--text-muted);font-style:italic;">—</span>
                  </dd>
                </div>
              </template>

              <div v-if="ticket.procedure_type === 'pemeliharaan' && preventiveMeta" class="detail-row">
                <dt>Jadwal Preventif</dt>
                <dd>
                  <span class="badge badge-info tabular-nums">
                    Rutin {{ preventiveMeta.frequency_months }} Bulan
                    <template v-if="preventiveMeta.quantity">
                      · {{ preventiveMeta.quantity }} {{ preventiveMeta.unit_metric || 'Unit' }}
                    </template>
                  </span>
                </dd>
              </div>

              <div class="detail-row" v-if="ticket.problem_cause">
                <dt>{{ causeFieldLabel }}</dt>
                <dd style="white-space:pre-wrap;">{{ ticket.problem_cause }}</dd>
              </div>
              <div class="detail-row" v-if="ticket.procedure_type === 'perbaikan' || ticket.procedure_type === 'pemeliharaan' || ticket.action_plan">
                <dt>{{ ticket.procedure_type === 'pemeliharaan' ? 'Rencana Tindakan Servis' : 'Rencana Pengerjaan' }}</dt>
                <dd style="white-space:pre-wrap;">{{ ticket.action_plan || '—' }}</dd>
              </div>
              <div class="detail-row" v-if="['perbaikan', 'pengadaan', 'pemeliharaan'].includes(ticket.procedure_type)">
                <dt>Estimasi Biaya</dt>
                <dd class="tabular-nums" style="font-weight:700;color:var(--color-primary);">
                  {{ formatRp(ticket.estimated_cost || 0) }}
                  <span v-if="ticket.procedure_type === 'pengadaan'" style="font-size:0.74rem;font-weight:500;color:var(--text-muted);"> (Total Item)</span>
                </dd>
              </div>
              <div class="detail-row" v-if="ticket.actual_cost != null && Number(ticket.actual_cost) > 0">
                <dt>Biaya Aktual (Arsip)</dt>
                <dd class="tabular-nums" style="font-weight:700;color:var(--color-success);">{{ formatRp(ticket.actual_cost) }}</dd>
              </div>

              <template v-if="ticket.procedure_type === 'mutasi'">
                <div class="detail-row">
                  <dt>Unit Kerja Tujuan</dt>
                  <dd style="font-weight:600;">{{ ticket.target_unit?.name || ticket.targetUnit?.name || '—' }}</dd>
                </div>
                <div class="detail-row">
                  <dt>Ruangan / Lokasi Tujuan</dt>
                  <dd>
                    <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                      <span style="font-weight:600;">{{ targetRoomObj?.name || ticket.target_location_name || '—' }}</span>
                      <span
                        v-if="targetRoomObj"
                        class="badge"
                        :class="targetRoomObj.area_category === 'area_luar' ? 'badge-success' : 'badge-info'"
                      >
                        {{ targetRoomObj.area_category === 'area_luar' ? 'Area Luar' : 'Ruangan' }}{{ targetRoomObj.floor_level ? ` · ${targetRoomObj.floor_level}` : '' }}
                      </span>
                      <span v-else-if="ticket.is_custom_target_location" class="badge badge-warning">
                        Lokasi Lain-lain
                      </span>
                    </div>
                  </dd>
                </div>
              </template>

              <template v-if="ticket.procedure_type === 'pemutihan'">
                <div class="detail-row">
                  <dt>Tindakan Pemutihan</dt>
                  <dd>
                    <span class="badge" :class="ticket.disposal_action === 'dijual' ? 'badge-success' : (ticket.disposal_action === 'dialihkan_disumbangkan' ? 'badge-info' : 'badge-error')">
                      {{ formatDisposalAction(ticket.disposal_action) }}
                    </span>
                  </dd>
                </div>
                <div class="detail-row" v-if="ticket.disposal_action === 'dijual'">
                  <dt>Estimasi Nilai Sisa / Lelang</dt>
                  <dd class="tabular-nums" style="font-weight: 700; color: var(--color-success);">{{ formatRp(ticket.estimated_salvage_value || 0) }}</dd>
                </div>
                <div class="detail-row" v-if="ticket.disposal_destination_or_notes">
                  <dt>{{ ticket.disposal_action === 'dialihkan_disumbangkan' ? 'Penerima Sumbangan / Hibah' : (ticket.disposal_action === 'dijual' ? 'Calon Pembeli / Penampung' : 'Lokasi / Keterangan Pemusnahan') }}</dt>
                  <dd style="white-space:pre-wrap;">{{ ticket.disposal_destination_or_notes }}</dd>
                </div>
              </template>

              <div class="detail-row detail-row-photos">
                <dt class="detail-dt-photos">
                  <span>{{ photoSectionLabels.beforeTitle }}</span>
                  <span
                    v-if="beforePhotos.length > 0"
                    class="badge badge-neutral info-photo-count tabular-nums"
                  >
                    {{ beforePhotos.length }} Foto
                  </span>
                </dt>
                <dd>
                  <div v-if="beforePhotos.length > 0" class="info-photos-grid">
                    <div
                      v-for="photo in beforePhotos"
                      :key="photo.id"
                      class="photo-thumb-wrapper"
                    >
                      <button
                        type="button"
                        class="photo-thumb info-photo-thumb"
                        @click="openPhotoPreview(photo)"
                        title="Klik untuk memperbesar foto"
                      >
                        <img
                          v-if="getPhotoSrc(photo)"
                          :src="getPhotoSrc(photo)"
                          :alt="photo.caption || photoSectionLabels.beforeTitle"
                        />
                        <div v-else class="photo-loading">Memuat...</div>
                        <div class="photo-hover-hint">
                          <Search :size="12" :stroke-width="1.75" />
                          <span>Perbesar</span>
                        </div>
                      </button>
                      <button
                        v-if="canDeletePhoto(photo)"
                        type="button"
                        class="photo-delete-badge"
                        @click.stop="handleDeletePhoto(photo)"
                        :disabled="isDeletingPhotoId === photo.id"
                        title="Hapus foto ini"
                        aria-label="Hapus foto"
                      >
                        <X :size="12" :stroke-width="2" />
                      </button>
                    </div>
                  </div>
                  <span v-else class="info-photo-empty">
                    {{ photoSectionLabels.beforeEmpty }}
                  </span>
                </dd>
              </div>
            </dl>
          </div>

          <!-- 2. Daftar Barang -->
          <div class="card" v-if="ticket.items?.length > 0 && !canSubmitRevision">
            <div class="card-header detail-card-head">
              <h2 class="section-card-title">
                <component :is="itemsTableIcon" :size="15" :stroke-width="1.75" />
                <span>{{ itemsTableTitle }}</span>
              </h2>
            </div>
            <div class="table-wrapper detail-items-desktop">
              <table class="data-table">
                <thead>
                  <tr>
                    <th v-if="ticket.procedure_type === 'mutasi'">Kode Aset</th>
                    <th>{{ (ticket.procedure_type === 'mutasi' || ticket.procedure_type === 'pemutihan') ? 'Nama Barang / Aset' : 'Nama Barang / Jasa' }}</th>
                    <th>Jumlah</th>
                    <th>Satuan</th>
                    <th v-if="ticket.procedure_type === 'pengadaan'" style="text-align:right;min-width:120px;white-space:nowrap;">Harga Satuan</th>
                    <th v-if="ticket.procedure_type === 'pengadaan'" style="text-align:right;min-width:130px;white-space:nowrap;">Subtotal</th>
                    <th v-if="ticket.procedure_type === 'mutasi'">Kondisi</th>
                    <th>Catatan</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="item in ticket.items" :key="item.id">
                    <td v-if="ticket.procedure_type === 'mutasi'">
                      <code v-if="item.inventory_code && item.inventory_code !== '-'" class="inv-code-pill">{{ item.inventory_code }}</code>
                      <span v-else style="font-size:0.75rem;color:var(--text-muted);font-style:italic;">—</span>
                    </td>
                    <td style="font-weight:500;">{{ item.item_description }}</td>
                    <td class="tabular-nums">{{ item.quantity }}</td>
                    <td>{{ item.unit_metric }}</td>
                    <td v-if="ticket.procedure_type === 'pengadaan'" class="tabular-nums" style="text-align:right;white-space:nowrap;">{{ formatRp(item.estimated_unit_price) }}</td>
                    <td v-if="ticket.procedure_type === 'pengadaan'" class="tabular-nums" style="text-align:right;white-space:nowrap;font-weight:700;">{{ formatRp(item.estimated_subtotal) }}</td>
                    <td v-if="ticket.procedure_type === 'mutasi'"><span class="badge" :class="item.condition_status === 'baik' ? 'badge-success' : 'badge-warning'">{{ formatConditionLabel(item.condition_status) }}</span></td>
                    <td style="color:var(--text-muted);">{{ item.item_notes || '—' }}</td>
                  </tr>
                </tbody>
                <tfoot v-if="ticket.procedure_type === 'pengadaan'">
                  <tr>
                    <td colspan="4" style="padding:0.6rem 0.75rem;font-weight:700;color:var(--text-secondary);text-align:right;">Total Estimasi</td>
                    <td class="tabular-nums" style="padding:0.6rem 0.75rem;font-weight:700;color:var(--color-primary);text-align:right;white-space:nowrap;font-size:0.9rem;">{{ formatRp(ticket.estimated_cost) }}</td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <!-- Mobile Cards untuk Daftar Item Tiket -->
            <div class="detail-items-mobile">
              <div v-for="(item, idx) in ticket.items" :key="`dm-${item.id || idx}`" class="detail-item-card">
                <div class="dic-head">
                  <strong class="dic-title tabular-nums">{{ idx + 1 }}. {{ item.item_description }}</strong>
                  <span v-if="ticket.procedure_type === 'mutasi'" class="badge" :class="item.condition_status === 'baik' ? 'badge-success' : 'badge-warning'">
                    {{ formatConditionLabel(item.condition_status) }}
                  </span>
                </div>
                <div class="dic-meta">
                  <span class="tabular-nums">Jml: <strong>{{ item.quantity }} {{ item.unit_metric }}</strong></span>
                  <span v-if="ticket.procedure_type === 'mutasi'">
                    Kode Aset: <code>{{ item.inventory_code && item.inventory_code !== '-' ? item.inventory_code : '—' }}</code>
                  </span>
                </div>
                <div v-if="ticket.procedure_type === 'pengadaan'" class="dic-price-row tabular-nums">
                  <span>Harga: {{ formatRp(item.estimated_unit_price) }}</span>
                  <strong>Subtotal: {{ formatRp(item.estimated_subtotal) }}</strong>
                </div>
                <p v-if="item.item_notes" class="dic-notes">Catatan: {{ item.item_notes }}</p>
              </div>
              <div v-if="ticket.procedure_type === 'pengadaan'" class="dic-total-bar tabular-nums">
                <span>Total Estimasi</span>
                <strong>{{ formatRp(ticket.estimated_cost) }}</strong>
              </div>
            </div>
          </div>

          <!-- Sinkronisasi Rincian Penyesuaian di BAST -->
          <div class="card bast-sync-card" v-if="bastHasCustomDetails">
            <div class="card-header detail-card-head-row">
              <div>
                <h2 class="section-card-title">
                  <FileText :size="15" :stroke-width="1.75" />
                  <span>Rincian Penyesuaian Berita Acara (BAST)</span>
                </h2>
                <p style="font-size:0.74rem;color:var(--text-muted);margin:0.15rem 0 0 0;">
                  Rincian khusus yang digunakan pada PDF Berita Acara.
                </p>
              </div>
              <button type="button" class="btn btn-outline btn-xs" @click="openBastModal('detail')">
                <Eye :size="13" :stroke-width="1.75" />
                <span>Detail BA</span>
              </button>
            </div>
            <div v-if="bastDoc.location_override" class="bast-sync-loc">
              <MapPin :size="14" :stroke-width="1.75" style="color:var(--text-muted);flex-shrink:0;" />
              <span>Lokasi di BA:</span>
              <strong>{{ bastDoc.location_override }}</strong>
            </div>
            <div v-if="Array.isArray(bastDoc.items_snapshot) && bastDoc.items_snapshot.length > 0">
              <div class="table-wrapper detail-items-desktop">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th style="width:120px;">Kode Inventaris</th>
                      <th>Nama &amp; Spesifikasi Barang (BA)</th>
                      <th style="width:100px;">Jumlah</th>
                      <th style="width:115px;">Kondisi</th>
                      <th>Catatan Terima</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(row, rIdx) in bastDoc.items_snapshot" :key="`bs-${rIdx}`">
                      <td>
                        <code v-if="row.inventory_code && row.inventory_code !== '-'" class="inv-code-pill">{{ row.inventory_code }}</code>
                        <span v-else style="font-size:0.75rem;color:var(--text-muted);">—</span>
                      </td>
                      <td style="font-weight:500;">{{ row.item_description }}</td>
                      <td class="tabular-nums">{{ row.quantity }} {{ row.unit_metric || 'Unit' }}</td>
                      <td>
                        <span class="badge" :class="row.condition_status === 'baik' ? 'badge-success' : 'badge-warning'">
                          {{ formatConditionLabel(row.condition_status) }}
                        </span>
                      </td>
                      <td style="color:var(--text-muted);">{{ row.item_notes || '—' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div class="detail-items-mobile">
                <div v-for="(row, rIdx) in bastDoc.items_snapshot" :key="`bsm-${rIdx}`" class="detail-item-card">
                  <div class="dic-head">
                    <strong class="dic-title tabular-nums">{{ rIdx + 1 }}. {{ row.item_description }}</strong>
                    <span class="badge" :class="row.condition_status === 'baik' ? 'badge-success' : 'badge-warning'">
                      {{ formatConditionLabel(row.condition_status) }}
                    </span>
                  </div>
                  <div class="dic-meta tabular-nums">
                    <span>Jml: <strong>{{ row.quantity }} {{ row.unit_metric || 'Unit' }}</strong></span>
                    <span>Kode Inv: <code>{{ row.inventory_code || '-' }}</code></span>
                  </div>
                  <p v-if="row.item_notes" class="dic-notes">Catatan: {{ row.item_notes }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- 3. Foto Hasil / BAST -->
          <div class="card" v-if="afterPhotos.length > 0 || isBastEligible">
            <div class="card-header detail-card-head-row">
              <div>
                <div style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
                  <h2 class="section-card-title">
                    <Camera :size="15" :stroke-width="1.75" />
                    <span>{{ photoSectionLabels.afterTitle }}</span>
                  </h2>
                  <span class="badge tabular-nums" :class="afterPhotos.length >= 5 ? 'badge-success' : (afterPhotos.length > 0 ? 'badge-info' : 'badge-neutral')">
                    {{ afterPhotos.length }}/5 Foto
                  </span>
                </div>
                <p style="font-size:0.74rem;color:var(--text-muted);margin:0.2rem 0 0 0;">
                  {{ photoSectionLabels.afterSub }}
                </p>
              </div>
              <span class="badge badge-neutral" title="Pratinjau saja di halaman tiket">
                <Eye :size="12" :stroke-width="1.75" />
                <span>Hanya Lihat</span>
              </span>
            </div>

            <div v-if="afterPhotos.length > 0" class="photos-grid">
              <div
                v-for="photo in afterPhotos"
                :key="photo.id"
                class="photo-thumb-wrapper"
              >
                <button
                  type="button"
                  class="photo-thumb photo-thumb-after"
                  @click="openPhotoPreview(photo)"
                  title="Klik untuk memperbesar foto (Masuk BAST)"
                >
                  <img
                    v-if="getPhotoSrc(photo)"
                    :src="getPhotoSrc(photo)"
                    :alt="photo.caption || photoSectionLabels.afterTitle"
                  />
                  <div v-else class="photo-loading">Memuat...</div>
                  <div class="photo-hover-hint">
                    <Search :size="12" :stroke-width="1.75" />
                    <span>Perbesar</span>
                  </div>
                </button>
              </div>
            </div>
            <div v-else class="empty-photo-box">
              <p>{{ photoSectionLabels.afterEmpty }}</p>
            </div>

            <p class="bast-photo-view-note">
              <template v-if="bastDoc?.status === 'signed_archived' || ticket?.status === 'signed_archived'">
                <Lock :size="13" :stroke-width="1.75" class="note-inline-icon" />
                <span>Pratinjau terkunci permanen karena dokumen BA sudah Arsip TTD.</span>
              </template>
              <template v-else-if="canGenerateBast">
                <Info :size="13" :stroke-width="1.75" class="note-inline-icon" />
                <span>Pengelolaan foto hasil dilakukan melalui menu <strong>{{ bastDoc ? 'Edit' : 'Isi &amp; Terbitkan BA' }}</strong> pada panel Dokumen PO &amp; BAST.</span>
              </template>
              <template v-else>
                <Info :size="13" :stroke-width="1.75" class="note-inline-icon" />
                <span>Pengelolaan foto hasil dilakukan oleh Sarpras melalui Edit Berita Acara.</span>
              </template>
            </p>
          </div>

          <!-- 4. Panel Keputusan -->
          <div v-if="canReviewAsp || canApproveKd" class="card decision-panel">
            <div class="decision-header">
              <div>
                <h2 class="decision-title">
                  <Search v-if="canReviewAsp" :size="15" :stroke-width="1.75" />
                  <Scale v-else :size="15" :stroke-width="1.75" />
                  <span>{{ canReviewAsp ? 'Keputusan Tinjauan ASP Wilayah' : 'Keputusan Persetujuan KD Sarpras' }}</span>
                </h2>
                <p class="decision-subtitle">
                  {{ canReviewAsp
                    ? 'Periksa kelengkapan informasi dan kondisi lapangan sebelum meneruskan ke KD Sarpras.'
                    : 'Tinjau pengajuan beserta estimasi biaya, lalu tentukan persetujuan, revisi, atau penolakan.' }}
                </p>
              </div>
              <span class="badge badge-warning">{{ canReviewAsp ? 'Tahap 1: Tinjauan ASP' : 'Tahap 2: Persetujuan KD' }}</span>
            </div>

            <div class="decision-body">
              <label for="decisionNotes" class="form-label" style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                <span>Catatan / Alasan Keputusan</span>
                <span style="font-size:0.72rem;font-weight:500;color:var(--text-muted);text-transform:none;letter-spacing:0;">* Wajib diisi jika meminta revisi atau menolak</span>
              </label>
              <textarea
                id="decisionNotes"
                ref="decisionNotesInput"
                v-model="decisionNotes"
                rows="3"
                class="form-input"
                :class="{ 'input-error': decisionError }"
                placeholder="Tuliskan catatan tinjauan, poin revisi, atau alasan penolakan..."
                maxlength="500"
                @input="decisionError = ''"
              ></textarea>
              <p v-if="decisionError" class="decision-error">{{ decisionError }}</p>

              <div class="decision-actions">
                <button
                  type="button"
                  class="btn btn-success btn-sm"
                  :disabled="isSubmittingDecision"
                  @click="submitDecision('approved')"
                >
                  <span v-if="isSubmittingDecision && activeDecision === 'approved'" class="spinner-sm"></span>
                  <CheckCircle2 v-else :size="14" :stroke-width="1.75" />
                  <span>{{ canReviewAsp ? 'Setujui & Teruskan ke KD' : 'Setujui Pengajuan' }}</span>
                </button>
                <button
                  type="button"
                  class="btn btn-warning btn-sm"
                  :disabled="isSubmittingDecision"
                  @click="submitDecision('revision_required')"
                >
                  <span v-if="isSubmittingDecision && activeDecision === 'revision_required'" class="spinner-sm"></span>
                  <Pencil v-else :size="14" :stroke-width="1.75" />
                  <span>Minta Revisi</span>
                </button>
                <button
                  type="button"
                  class="btn btn-danger btn-sm"
                  :disabled="isSubmittingDecision"
                  @click="submitDecision('rejected')"
                >
                  <span v-if="isSubmittingDecision && activeDecision === 'rejected'" class="spinner-sm"></span>
                  <XCircle v-else :size="14" :stroke-width="1.75" />
                  <span>Tolak Tiket</span>
                </button>
              </div>
            </div>
          </div>

          <!-- 5. Dokumen PO & BAST (Dipindahkan ke Kolom Kiri) -->
          <div class="card">
            <div class="card-header detail-card-head">
              <div class="detail-head-stack">
                <h2 class="section-card-title">
                  <FileText :size="15" :stroke-width="1.75" />
                  <span>Dokumen PO &amp; BAST</span>
                </h2>
                <p class="doc-flow-sub">
                  <span>Pengajuan</span>
                  <ArrowRight :size="11" :stroke-width="1.75" />
                  <span>PO</span>
                  <ArrowRight :size="11" :stroke-width="1.75" />
                  <span>BAST</span>
                </p>
              </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:0.65rem;">
              <div v-if="purchaseOrders.length === 0 && canCreatePoForTicket" class="doc-item doc-item--dashed">
                <div>
                  <p style="font-weight:700;font-size:0.84rem;">Belum ada Purchase Order (PO)</p>
                  <p style="font-size:0.74rem;color:var(--text-muted);">Buat draf PO ke vendor untuk memulai proses pengadaan.</p>
                </div>
                <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                  <button
                    type="button"
                    class="btn btn-primary btn-xs"
                    @click="showCreatePoModal = true"
                  >
                    <Plus :size="13" :stroke-width="1.75" />
                    <span>Buat Draf PO</span>
                  </button>
                </div>
              </div>

              <div v-for="po in purchaseOrders" :key="po.id" class="doc-item">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                  <p class="tabular-nums" style="font-weight:700;font-size:0.84rem;color:var(--text-primary);margin:0;">{{ po.po_number || `Draf PO #${po.id}` }}</p>
                  <span class="badge" :class="po.po_status === 'completed' || po.po_status === 'signed_archived' ? 'badge-success' : 'badge-warning'">{{ formatPoStatus(po.po_status) }}</span>
                </div>
                <div style="display:flex;align-items:center;gap:0.35rem;flex-wrap:wrap;font-size:0.77rem;color:var(--text-secondary);">
                  <span>{{ po.vendor_name_snapshot || po.vendor?.name || '—' }}</span>
                  <span
                    v-if="po.is_new_vendor_proposal"
                    class="po-badge-v-proposal"
                    :title="po.proposed_vendor_specialty ? `Usulan Rekanan Baru — Spesialisasi: ${po.proposed_vendor_specialty}` : 'Usulan Rekanan Baru'"
                  >
                    Usulan Baru
                  </span>
                  <span
                    v-else-if="po.is_incidental_vendor"
                    class="po-badge-v-incidental"
                    title="Toko Insidental / Nota Kontan"
                  >
                    Insidental
                  </span>
                  <span
                    v-else-if="po.vendor_id || po.vendor"
                    class="po-badge-v-master"
                    title="Vendor Terdaftar (Master)"
                  >
                    Master
                  </span>
                </div>
                <div v-if="po.is_new_vendor_proposal && po.proposed_vendor_specialty" class="doc-specialty-note">
                  <Target :size="12" :stroke-width="1.75" />
                  <span><em>Spesialisasi: {{ po.proposed_vendor_specialty }}</em></span>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.45rem;flex-wrap:wrap;margin-top:0.15rem;">
                  <div style="display:flex;align-items:center;gap:0.35rem;flex-wrap:wrap;">
                    <span class="tabular-nums doc-amount-val">{{ formatRp(po.grand_total) }}</span>
                    <span v-if="po.ppn_amount > 0 || po.ppn_percent > 0" class="badge badge-neutral tabular-nums" title="Sudah termasuk PPN">
                      PPN {{ po.ppn_percent > 0 ? `${Number(po.ppn_percent)}%` : 'Ada' }}
                    </span>
                  </div>
                  <div style="display:flex;align-items:center;gap:0.3rem;flex-wrap:wrap;">
                    <button
                      v-if="canIssuePo && po.po_status === 'draft'"
                      type="button"
                      class="btn btn-primary btn-xs"
                      @click="issuePoNumber(po)"
                      :disabled="issuingPoId === po.id"
                    >
                      <Check v-if="issuingPoId !== po.id" :size="13" :stroke-width="1.75" />
                      <span>{{ issuingPoId === po.id ? 'Proses...' : 'Terbitkan' }}</span>
                    </button>
                    <button
                      v-if="canUploadScan && po.po_number && po.po_status !== 'signed_archived'"
                      type="button"
                      class="btn btn-success btn-xs"
                      @click="openScanModal('po', po)"
                      title="Unggah Scan TTD PO"
                    >
                      <Upload :size="13" :stroke-width="1.75" />
                      <span>Unggah</span>
                    </button>
                    <button
                      v-if="po.scan_document_path"
                      type="button"
                      class="btn btn-info btn-xs"
                      @click="downloadPoScan(po)"
                      :disabled="downloadingDocId === `po-scan-${po.id}`"
                      title="Cek & unduh berkas scan fisik PO bertanda tangan"
                    >
                      <FileSearch :size="13" :stroke-width="1.75" />
                      <span>{{ downloadingDocId === `po-scan-${po.id}` ? '...' : 'Cek Scan' }}</span>
                    </button>
                    <button
                      v-if="po.po_status !== 'rejected' && !(po.po_status === 'signed_archived' && po.scan_document_path)"
                      class="btn btn-pdf btn-xs"
                      @click="downloadPoPdf(po)"
                      :disabled="downloadingDocId === `po-${po.id}`"
                      title="Unduh PDF PO"
                    >
                      <Download :size="13" :stroke-width="1.75" />
                      <span>{{ downloadingDocId === `po-${po.id}` ? '...' : 'PDF' }}</span>
                    </button>
                    <button
                      v-if="canManagePoDraft && po.po_status === 'draft'"
                      type="button"
                      class="action-btn action-btn-danger"
                      @click="deleteDraftPo(po)"
                      :disabled="deletingPoId === po.id"
                      title="Hapus Draf PO"
                      aria-label="Hapus Draf PO"
                    >
                      <span v-if="deletingPoId === po.id" class="spinner-sm" style="width:12px;height:12px;"></span>
                      <Trash2 v-else :size="13" :stroke-width="1.75" />
                    </button>
                  </div>
                </div>
              </div>

              <div v-if="purchaseOrders.length > 0 && canCreatePoForTicket" style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                <button
                  type="button"
                  class="btn btn-outline btn-xs"
                  @click="showCreatePoModal = true"
                >
                  <Plus :size="13" :stroke-width="1.75" />
                  <span>Buat Draf PO</span>
                </button>
              </div>

              <div v-if="bastDoc" class="doc-item">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                  <div>
                    <p style="font-weight:700;font-size:0.84rem;margin:0;">{{ bastCategoryMeta.shortTitle }}</p>
                    <p class="tabular-nums" style="font-size:0.74rem;color:var(--text-muted);margin:2px 0 0 0;">{{ formatDateOnly(bastDoc.handover_date) }}</p>
                  </div>
                  <span class="badge" :class="bastDoc.status === 'signed_archived' ? 'badge-success' : 'badge-warning'">
                    {{ formatBastStatusLabel(bastDoc.status) }}
                  </span>
                </div>
                <div class="doc-bast-summary">
                  <div v-if="bastDoc.bast_type !== 'pemutihan'" style="display:flex;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                    <span>Pelaksana: <strong>{{ bastDoc.executor_or_vendor_name || 'Tim Internal Sarpras' }}</strong></span>
                    <strong class="tabular-nums doc-amount-val">{{ formatRp(bastDoc.actual_cost) }}</strong>
                  </div>
                  <div v-else style="display:flex;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                    <span v-if="bastDoc.disposal_recipient">Pihak/Lokasi: <strong>{{ bastDoc.disposal_recipient }}</strong></span>
                    <strong v-if="Number(bastDoc.actual_salvage_value || 0) > 0" class="tabular-nums" style="color:var(--color-success);">{{ formatRp(bastDoc.actual_salvage_value) }}</strong>
                  </div>
                  <div v-if="bastDoc.result_status" style="color:var(--text-muted);">
                    Hasil: <strong>{{ bastDoc.result_status }}</strong>
                  </div>
                  <div v-if="bastDoc.work_details" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" :title="bastDoc.work_details">
                    {{ bastDoc.work_details }}
                  </div>
                </div>
                <div style="display:flex;align-items:center;gap:0.3rem;flex-wrap:wrap;">
                  <button
                    type="button"
                    class="btn btn-outline btn-xs"
                    @click="openBastModal('detail')"
                    title="Lihat rincian dan foto Berita Acara"
                  >
                    <Eye :size="13" :stroke-width="1.75" />
                    <span>Detail</span>
                  </button>
                  <button
                    v-if="canGenerateBast && bastDoc.status !== 'signed_archived'"
                    type="button"
                    class="btn btn-outline btn-xs"
                    @click="openBastModal('edit')"
                    title="Isi atau ubah rincian & foto Berita Acara"
                  >
                    <Pencil :size="13" :stroke-width="1.75" />
                    <span>Edit</span>
                  </button>
                  <button
                    v-if="canUploadScan && bastDoc.status !== 'signed_archived'"
                    type="button"
                    class="btn btn-success btn-xs"
                    @click="openScanModal('bast', bastDoc)"
                    title="Unggah Scan TTD BAST"
                  >
                    <Upload :size="13" :stroke-width="1.75" />
                    <span>Unggah</span>
                  </button>
                  <button
                    v-if="bastDoc.scan_document_path"
                    type="button"
                    class="btn btn-info btn-xs"
                    @click="downloadBastScan"
                    :disabled="downloadingDocId === 'bast-scan'"
                    title="Unduh berkas scan fisik BAST bertanda tangan"
                  >
                    <FileSearch :size="13" :stroke-width="1.75" />
                    <span>{{ downloadingDocId === 'bast-scan' ? '...' : 'Cek Scan' }}</span>
                  </button>
                  <button
                    v-if="!(bastDoc.status === 'signed_archived' && bastDoc.scan_document_path)"
                    class="btn btn-pdf btn-xs"
                    @click="downloadBastPdf"
                    :disabled="downloadingDocId === 'bast'"
                    title="Unduh PDF Berita Acara"
                  >
                    <Download :size="13" :stroke-width="1.75" />
                    <span>{{ downloadingDocId === 'bast' ? '...' : 'PDF' }}</span>
                  </button>
                </div>
              </div>

              <div v-else-if="isBastEligible" class="doc-item">
                <div>
                  <p style="font-weight:700;font-size:0.84rem;margin:0;">{{ bastCategoryMeta.shortTitle }}</p>
                  <p style="font-size:0.74rem;color:var(--text-muted);margin:2px 0 0 0;">
                    {{ canGenerateBast ? 'Isi rincian pengerjaan, realisasi biaya, dan foto hasil untuk menerbitkan BA.' : 'Menunggu pengelola Sarpras menerbitkan Berita Acara.' }}
                  </p>
                </div>
                <div v-if="canGenerateBast" style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                  <button class="btn btn-primary btn-xs" @click="openBastModal('edit')">
                    <Pencil :size="13" :stroke-width="1.75" />
                    <span>Isi &amp; Terbitkan BA</span>
                  </button>
                </div>
              </div>

              <div v-if="purchaseOrders.length === 0 && !bastDoc && !isBastEligible && !canCreatePoForTicket" class="monitoring-empty-note">
                Dokumen PO dan BAST belum tersedia pada tahap ini.
              </div>
            </div>
          </div>
        </div>

        <!-- ── KOLOM KANAN ── -->
        <div class="detail-col-right">

          <!-- 1. Status & Alur Persetujuan -->
          <div class="card">
            <div class="card-header detail-card-head-row">
              <h2 class="section-card-title">
                <CheckCircle2 :size="15" :stroke-width="1.75" />
                <span>Status</span>
              </h2>
              <span class="badge" :class="statusBadge(ticket.status)">{{ formatStatus(ticket.status) }}</span>
            </div>
            <div class="approval-steps">
              <!-- ASP Review -->
              <div class="approval-step" :class="aspStepClass">
                <div class="approval-step-icon">
                  <Check v-if="ticket.asp_approval_status === 'approved'" :size="15" :stroke-width="2" />
                  <X v-else-if="ticket.asp_approval_status === 'rejected'" :size="15" :stroke-width="2" />
                  <SkipForward v-else-if="ticket.asp_approval_status === 'bypass'" :size="15" :stroke-width="2" />
                  <Pencil v-else-if="ticket.asp_approval_status === 'revision_required'" :size="14" :stroke-width="2" />
                  <span v-else style="font-size:0.68rem;font-weight:700;">ASP</span>
                </div>
                <div class="approval-step-info">
                  <p class="approval-step-title">Tinjauan ASP Wilayah</p>
                  <p class="approval-step-status">{{ formatApprovalStatus(ticket.asp_approval_status) }}</p>
                  <p v-if="ticket.asp_approval_at" class="approval-step-date tabular-nums">{{ formatDate(ticket.asp_approval_at) }}</p>
                  <p v-if="ticket.asp_notes" class="approval-step-notes">{{ ticket.asp_notes }}</p>
                </div>
              </div>

              <!-- KD Approval -->
              <div class="approval-step" :class="kdStepClass">
                <div class="approval-step-icon">
                  <Check v-if="ticket.kd_approval_status === 'approved'" :size="15" :stroke-width="2" />
                  <X v-else-if="ticket.kd_approval_status === 'rejected'" :size="15" :stroke-width="2" />
                  <Pencil v-else-if="ticket.kd_approval_status === 'revision_required'" :size="14" :stroke-width="2" />
                  <span v-else style="font-size:0.68rem;font-weight:700;">KD</span>
                </div>
                <div class="approval-step-info">
                  <p class="approval-step-title">Persetujuan KD Sarpras</p>
                  <p class="approval-step-status">{{ formatApprovalStatus(ticket.kd_approval_status) }}</p>
                  <p v-if="ticket.kd_approval_at" class="approval-step-date tabular-nums">{{ formatDate(ticket.kd_approval_at) }}</p>
                  <p v-if="ticket.kd_notes" class="approval-step-notes">{{ ticket.kd_notes }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- 2. Pelacakan SLO -->
          <div class="card slo-tracking-card">
            <div class="card-header detail-card-head-row">
              <h2 class="section-card-title">
                <Clock :size="15" :stroke-width="1.75" />
                <span>Pelacakan SLO</span>
              </h2>
              <span v-if="ticket.submitted_at" :class="['slo-status-pill', 'tabular-nums', sloStatusClass]">
                <span class="slo-dot"></span>
                <span>{{ sloStatusLabel }}</span>
              </span>
            </div>
            <div v-if="ticket.submitted_at" class="slo-body">
              <div class="slo-row" v-if="sloMeta.stageLabel">
                <span class="slo-lbl">Tahap Aktif</span>
                <span class="slo-val" :style="sloMeta.isRevision ? 'color:#6d28d9;' : ''">{{ sloMeta.stageLabel }}</span>
              </div>
              <div class="slo-row">
                <span class="slo-lbl">Target Tahap Ini</span>
                <span class="slo-val tabular-nums">{{ ticket.slo_target_hours ? `${formatHoursCompact(ticket.slo_target_hours)} (${ticket.slo_target_hours} Jam)` : '—' }}</span>
              </div>
              <div class="slo-row">
                <span class="slo-lbl">Mulai Tahap Ini</span>
                <span class="slo-val tabular-nums">{{ formatDatetime(ticket.slo_started_at || ticket.submitted_at) }}</span>
              </div>
              <div class="slo-row" v-if="ticket.slo_deadline_at && !ticket.kd_decision_at && ['submitted_to_asp','submitted_to_kd','revision_required'].includes(ticket.status)">
                <span class="slo-lbl">Batas Waktu</span>
                <span class="slo-val tabular-nums" :style="sloStatusClass === 'slo-breached' ? 'color:var(--color-error);font-weight:700;' : (sloMeta.isRevision ? 'color:#6d28d9;font-weight:700;' : '')">
                  {{ formatDatetime(ticket.slo_deadline_at) }}
                  <span v-if="sloRemainingLabel" style="font-size:0.74rem;margin-left:0.25rem;font-weight:700;" :style="sloStatusClass === 'slo-breached' ? 'color:var(--color-error);' : (sloMeta.isRevision ? 'color:#6d28d9;' : 'color:var(--color-success);')">
                    ({{ sloRemainingLabel }})
                  </span>
                </span>
              </div>
              <div class="slo-row" v-if="ticket.kd_decision_at">
                <span class="slo-lbl">Keputusan KD</span>
                <span class="slo-val tabular-nums">{{ formatDatetime(ticket.kd_decision_at) }}</span>
              </div>

              <!-- Progress bar -->
              <div class="slo-progress-wrap" v-if="ticket.slo_target_hours && !ticket.kd_decision_at && ['submitted_to_asp','submitted_to_kd','revision_required'].includes(ticket.status)">
                <div class="slo-progress-bar">
                  <div
                    class="slo-progress-fill"
                    :style="{ width: sloProgressPct + '%', background: sloProgressColor }"
                  ></div>
                </div>
                <span class="slo-progress-pct tabular-nums">{{ sloProgressPct }}%</span>
              </div>

              <!-- Final state -->
              <div v-if="!['submitted_to_asp','submitted_to_kd','revision_required'].includes(ticket.status) && ticket.slo_status === 'met_sla'" class="slo-final slo-final-met">
                <CheckCircle2 :size="14" :stroke-width="1.75" />
                <span>Diselesaikan Tepat Waktu</span>
              </div>
              <div v-else-if="!['submitted_to_asp','submitted_to_kd','revision_required'].includes(ticket.status) && ticket.slo_status === 'breached_sla'" class="slo-final slo-final-breach">
                <AlertTriangle :size="14" :stroke-width="1.75" />
                <span>Melewati Batas SLO</span>
              </div>

              <!-- Riwayat Perpindahan Tahap -->
              <div v-if="ticket.slo_stages && ticket.slo_stages.length > 0" class="slo-stages-box">
                <div class="slo-stages-title">Riwayat Perpindahan Tahap</div>
                <div v-for="st in ticket.slo_stages" :key="st.id" class="slo-stage-item">
                  <div class="slo-stage-left">
                    <span class="slo-stage-name">{{ formatStageName(st.stage_key) }}</span>
                    <span class="slo-stage-meta tabular-nums">{{ st.holder_user?.name || st.holder_role }} · Target {{ formatHoursCompact(st.target_hours) }}</span>
                  </div>
                  <span
                    class="slo-stage-pill"
                    :class="st.outcome === 'active' ? 'pill-active' : (st.outcome === 'breached_sla' ? 'pill-breached' : 'pill-met')"
                  >
                    {{ st.outcome === 'active' ? 'Berjalan' : (st.outcome === 'breached_sla' ? 'Terlambat' : 'Tepat') }}
                  </span>
                </div>
              </div>
            </div>
            <p v-else class="monitoring-empty-note">Tiket ini belum memiliki catatan waktu SLO pengajuan.</p>
          </div>

          <!-- 3. Riwayat Aktivitas (Dipindahkan ke Kolom Kanan, Collapsible) -->
          <div class="card">
            <button
              type="button"
              class="timeline-collapse-btn"
              :class="{ 'is-open': showTimeline }"
              :aria-expanded="showTimeline"
              @click="showTimeline = !showTimeline"
            >
              <div class="detail-head-stack">
                <h2 class="section-card-title">
                  <History :size="15" :stroke-width="1.75" />
                  <span>Riwayat Aktivitas</span>
                </h2>
                <p class="timeline-sub-hint">
                  {{ showTimeline ? 'Klik untuk sembunyikan kronologi aktivitas' : 'Klik untuk melihat kronologi aktivitas lintas peran' }}
                </p>
              </div>
              <div class="timeline-head-right">
                <span class="timeline-count-badge tabular-nums">{{ timeline.length }} Aktivitas</span>
                <span class="timeline-chevron-wrap" :class="{ 'is-open': showTimeline }">
                  <ChevronDown :size="14" :stroke-width="1.75" />
                </span>
              </div>
            </button>

            <div v-show="showTimeline" class="timeline-body-panel">
              <div v-if="timeline.length === 0" style="text-align:center;padding:1rem;color:var(--text-muted);font-size:0.84rem;">
                <p style="margin:0;">Belum ada riwayat perubahan tiket.</p>
              </div>
              <ol class="timeline" v-else>
                <li v-for="log in timeline" :key="log.id" class="timeline-item">
                  <div class="timeline-dot" :class="actionColor(log.action)"></div>
                  <div class="timeline-content">
                    <div class="timeline-top-row">
                      <div class="timeline-actor-wrap">
                        <span class="timeline-actor">{{ log.actor_name || log.user?.name || formatRoleName(log.role) }}</span>
                        <span class="timeline-role-badge" :class="`role-badge--${log.actor_role || log.role}`">
                          {{ log.actor_role_label || formatRoleName(log.role) }}
                        </span>
                      </div>
                      <span class="timeline-date tabular-nums">{{ formatDate(log.created_at) }}</span>
                    </div>

                    <p class="timeline-action">{{ log.description }}</p>

                    <div v-if="log.status_from || log.status_to" class="timeline-transition">
                      <span v-if="log.status_from" class="timeline-status-chip chip-from">
                        {{ formatTimelineStatus(log.status_from) }}
                      </span>
                      <ArrowRight v-if="log.status_from && log.status_to" :size="12" :stroke-width="1.75" class="timeline-arrow" />
                      <span v-if="log.status_to" class="timeline-status-chip chip-to">
                        {{ formatTimelineStatus(log.status_to) }}
                      </span>
                    </div>

                    <blockquote v-if="log.notes" class="timeline-notes">
                      “{{ log.notes }}”
                    </blockquote>

                    <div v-if="log.slo_outcome" class="timeline-slo-row">
                      <span :class="['slo-inline-tag', log.slo_outcome === 'breached_sla' ? 'timeline-slo-breached' : 'timeline-slo-met']">
                        <AlertTriangle v-if="log.slo_outcome === 'breached_sla'" :size="12" :stroke-width="1.75" />
                        <Check v-else :size="12" :stroke-width="1.75" />
                        <span>{{ log.slo_outcome === 'breached_sla' ? 'Terlambat SLO' : 'Tepat Waktu SLO' }}</span>
                      </span>
                      <span v-if="log.slo_stage_key" class="timeline-slo-stage">
                        ({{ formatStageName(log.slo_stage_key) }})
                      </span>
                    </div>
                  </div>
                </li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Photo Lightbox Modal -->
    <div v-if="previewPhoto" class="photo-lightbox-overlay">
      <div class="photo-lightbox-card">
        <div class="photo-lightbox-head">
          <span class="photo-lightbox-title">
            <Camera :size="15" :stroke-width="1.75" />
            <span>{{ isAfterPhoto(previewPhoto) ? `${photoSectionLabels.afterTitle} (BAST)` : photoSectionLabels.beforeTitle }}</span>
          </span>
          <div style="display:flex;gap:0.45rem;align-items:center;">
            <a
              :href="getPhotoSrc(previewPhoto)"
              :download="`foto-tiket-${ticket?.id}-${previewPhoto.id}.jpg`"
              class="btn btn-outline btn-xs"
            >
              <Download :size="13" :stroke-width="1.75" />
              <span>Unduh</span>
            </a>
            <button type="button" class="btn btn-ghost btn-xs" @click="previewPhoto = null">
              <X :size="14" :stroke-width="1.75" />
              <span>Tutup</span>
            </button>
          </div>
        </div>
        <div class="photo-lightbox-body">
          <img :src="getPhotoSrc(previewPhoto)" :alt="previewPhoto.caption || 'Foto tiket'" />
        </div>
      </div>
    </div>

    <!-- Modal Buat Draf PO -->
    <CreatePoModal
      :show="showCreatePoModal"
      :ticket="ticket"
      @close="showCreatePoModal = false"
      @created="loadTicketDetail"
    />

    <!-- Modal Form Berita Acara (BA) -->
    <BastFormModal
      :show="showBastFormModal"
      :ticket-id="ticket?.id"
      :initial-mode="bastModalMode"
      @close="showBastFormModal = false"
      @saved="loadTicketDetail"
      @photos-updated="loadTicketDetail"
    />

    <!-- Modal Upload Scan TTD (PO / BAST Seragam) -->
    <UploadScanModal
      v-bind="activeScanModalProps"
      :loading="isUploadingScan"
      @close="scanModal.show = false"
      @submit="submitScanUpload"
      @edit-ba="switchScanToEditBast"
    />
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import {
  ChevronLeft,
  ChevronDown,
  Trash2,
  Download,
  Search,
  Calendar,
  User,
  Building2,
  GitBranch,
  Pencil,
  ShoppingCart,
  Package,
  Camera,
  Plus,
  RotateCcw,
  Upload,
  XCircle,
  ClipboardList,
  FileText,
  Eye,
  MapPin,
  Lock,
  Info,
  Scale,
  CheckCircle2,
  History,
  ArrowRight,
  AlertTriangle,
  Check,
  X,
  SkipForward,
  Clock,
  FileSearch,
  Target,
} from 'lucide-vue-next';
import { useTicketStore } from '@/stores/ticket';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';
import { canDeleteTicket } from '@/utils/ticketWorkflow';
import { downloadApiFile } from '@/utils/downloadFile';
import { computeSloMeta, formatHoursCompact, STAGE_LABELS } from '@/utils/sloFormat';
import CreatePoModal from '@/components/CreatePoModal.vue';
import BastFormModal from '@/components/BastFormModal.vue';
import UploadScanModal from '@/components/UploadScanModal.vue';
import RoomSelectorField from '@/components/RoomSelectorField.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import {
  getBastCategoryMeta,
  formatBastStatusLabel,
  buildPoScanModalProps,
  buildBastScanModalProps,
} from '@/utils/bastMeta';
import api from '@/services/api';

const urgencyRevisionOptions = [
  { value: 'rendah', label: 'Rendah (Tidak mendesak)', keywords: 'rendah' },
  { value: 'sedang', label: 'Sedang (Standar operasional)', keywords: 'sedang' },
  { value: 'tinggi_darurat', label: 'Tinggi / Darurat (Mendesak)', keywords: 'tinggi darurat' },
];
const targetObjectCategoryOptions = [
  { value: 'fasilitas_ruangan', label: 'Fasilitas / Bangunan Ruangan', keywords: 'fasilitas ruangan bangunan' },
  { value: 'barang_inventaris', label: 'Barang Inventaris / Alat', keywords: 'barang inventaris alat' },
];
const disposalActionOptions = [
  { value: 'dimusnahkan', label: 'Dimusnahkan / Dibuang', keywords: 'musnah buang' },
  { value: 'dijual', label: 'Dijual / Lelang', keywords: 'jual lelang' },
  { value: 'dialihkan_disumbangkan', label: 'Dialihkan / Disumbangkan', keywords: 'alih sumbang' },
];
const itemMetricOptions = ['Unit', 'Pcs', 'Set', 'Buah', 'Meter', 'Kg', 'Rim', 'Pak'];
const mutationConditionOptions = [
  { value: 'baik', label: 'Baik' },
  { value: 'rusak_ringan', label: 'Rusak Ringan' },
  { value: 'rusak_berat', label: 'Rusak Berat' },
  { value: 'afkir', label: 'Afkir' },
];

const router = useRouter();
const route = useRoute();
const ticketStore = useTicketStore();
const authStore = useAuthStore();
const toast = useToast();
const { confirm } = useConfirm();

const ticket = ref(null);
const timeline = ref([]);
const showTimeline = ref(false);
const isLoading = ref(true);
const isPdfLoading = ref(false);
const isDeleting = ref(false);
const downloadingDocId = ref(null);
const showBastFormModal = ref(false);
const bastModalMode = ref('edit');
const showCreatePoModal = ref(false);
const issuingPoId = ref(null);
const deletingPoId = ref(null);
const isUploadingScan = ref(false);
const scanModal = ref({ show: false, type: 'po', targetId: null, po: null });
const decisionNotes = ref('');
const decisionError = ref('');
const decisionNotesInput = ref(null);
const isSubmittingDecision = ref(false);
const activeDecision = ref('');
const isSubmittingRevision = ref(false);
const isDeletingPhotoId = ref(null);
const isUploadingRevisionPhotos = ref(false);
const photoUrls = ref({});
const photosLoaded = ref(false);
const previewPhoto = ref(null);
const revisionUnits = ref([]);
const revisionForm = ref({
  title: '',
  urgency_level: 'sedang',
  room_id: null,
  is_custom_location: false,
  location_name: '',
  target_unit_id: '',
  target_room_id: null,
  is_custom_target_location: false,
  target_location_name: '',
  specific_location: '',
  problem_cause: '',
  action_plan: '',
  estimated_cost: 0,
  target_object_category: 'fasilitas_ruangan',
  item_name: '',
  inventory_code: '',
  disposal_action: 'dimusnahkan',
  disposal_destination_or_notes: '',
  estimated_salvage_value: 0,
  items: [],
});

const revisionTargetUnitOptions = computed(() =>
  revisionUnits.value
    .filter(u => !ticket.value || Number(u.id) !== Number(ticket.value.unit_id))
    .map(u => ({
      value: u.id,
      label: u.name,
      keywords: `${u.unit_code || ''} ${u.name}`,
    }))
);

function onRevisionTargetUnitChange() {
  revisionForm.value.target_room_id = null;
  if (!revisionForm.value.is_custom_target_location) {
    revisionForm.value.target_location_name = '';
  }
}

async function loadRevisionUnits() {
  try {
    const res = await api.get('/master/units', { params: { per_page: 100 } });
    revisionUnits.value = res.data?.data || res.data || [];
  } catch {
    revisionUnits.value = [];
  }
}

const purchaseOrders = computed(() => ticket.value?.purchase_orders || ticket.value?.purchaseOrders || []);
const bastDoc = computed(() => ticket.value?.bast_document || ticket.value?.bastDocument || null);
const bastHasCustomDetails = computed(() =>
  Boolean(bastDoc.value && (bastDoc.value.location_override || (Array.isArray(bastDoc.value.items_snapshot) && bastDoc.value.items_snapshot.length > 0)))
);
const targetRoomObj = computed(() => ticket.value?.target_room || ticket.value?.targetRoom || null);
const preventiveMeta = computed(() => ticket.value?.preventive_schedule || ticket.value?.preventiveSchedule || null);
const showItemIdentityRows = computed(() => {
  const t = ticket.value;
  if (!t) return false;
  return Boolean(
    t.item_name ||
    t.target_object_category === 'barang_inventaris' ||
    (t.inventory_code && t.inventory_code !== '-') ||
    t.procedure_type === 'pemeliharaan'
  );
});
const causeFieldLabel = computed(() => ({
  perbaikan: 'Akar Masalah / Uraian Kerusakan',
  pengadaan: 'Justifikasi / Urgensi Kebutuhan',
  mutasi: 'Alasan Pemindahan',
  pemutihan: 'Alasan Pemutihan / Kondisi Aset',
  pemeliharaan: 'Alasan Perawatan / Gejala',
}[ticket.value?.procedure_type] || 'Deskripsi / Justifikasi'));

const formatDisposalAction = (act) => ({
  dimusnahkan: 'Dimusnahkan / Dibuang',
  dijual: 'Dijual / Dilelang',
  dialihkan_disumbangkan: 'Dialihkan / Disumbangkan',
}[act] || (act ? act.replace(/_/g, ' ') : '—'));

const formatConditionLabel = (c) => ({
  baik: 'Baik',
  rusak_ringan: 'Rusak Ringan',
  rusak_berat: 'Rusak Berat',
  afkir: 'Afkir',
}[c] || (c ? c.replace(/_/g, ' ') : '—'));
const bastCategoryMeta = computed(() => getBastCategoryMeta(ticket.value?.procedure_type));
const isBastEligible = computed(() =>
  ['approved', 'in_progress', 'completed', 'signed_archived'].includes(ticket.value?.status)
);
const canGenerateBast = computed(() =>
  isBastEligible.value &&
  ['superadmin', 'asp_wilayah', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role)
);

function openBastModal(mode = 'edit') {
  bastModalMode.value = mode;
  showBastFormModal.value = true;
}

const canCreatePoForTicket = computed(() =>
  ['superadmin', 'asp_wilayah', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role) &&
  ['approved', 'in_progress'].includes(ticket.value?.status)
);
const canIssuePo = computed(() =>
  ['superadmin', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role)
);
const canManagePoDraft = computed(() =>
  ['superadmin', 'asp_wilayah', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role)
);
const canUploadScan = computed(() => {
  const role = authStore.user?.role;
  if (['superadmin', 'admin_sarpras', 'kd_sarpras'].includes(role)) return true;
  if (role === 'asp_wilayah') {
    const userTerritory = authStore.user?.asp_territory;
    const ticketTerritory = ticket.value?.unit?.asp_territory;
    if (!userTerritory || !ticketTerritory) return true;
    return userTerritory === ticketTerritory;
  }
  return false;
});

const canReviewAsp = computed(() => {
  if (!ticket.value || authStore.user?.role !== 'asp_wilayah') return false;
  if (ticket.value.status !== 'submitted_to_asp') return false;
  const userTerritory = authStore.user?.asp_territory;
  const ticketTerritory = ticket.value.unit?.asp_territory;
  if (userTerritory && ticketTerritory && userTerritory !== ticketTerritory) return false;
  return true;
});

const canApproveKd = computed(() => {
  return !!ticket.value && authStore.user?.role === 'kd_sarpras' && ticket.value.status === 'submitted_to_kd';
});

const canSubmitRevision = computed(() => {
  if (!ticket.value || ticket.value.status !== 'revision_required') return false;
  const role = authStore.user?.role;
  if (role === 'kepsek') {
    return Number(ticket.value.unit_id) === Number(authStore.user?.unit_id) ||
           Number(ticket.value.user_id) === Number(authStore.user?.id);
  }
  if (role === 'dept_ygpkb') {
    return Number(ticket.value.user_id) === Number(authStore.user?.id);
  }
  if (role === 'asp_wilayah') {
    return Number(ticket.value.user_id) === Number(authStore.user?.id);
  }
  return ['superadmin', 'admin_sarpras'].includes(role);
});

function isAfterPhoto(photo) {
  return ['photo_after', 'photo_handover', 'sesudah', 'serah_terima'].includes(photo?.photo_type);
}

const beforePhotos = computed(() => {
  if (!ticket.value?.photos) return [];
  return ticket.value.photos.filter(p => !isAfterPhoto(p));
});

const afterPhotos = computed(() => {
  if (!ticket.value?.photos) return [];
  return ticket.value.photos.filter(p => isAfterPhoto(p));
});

const photoSectionLabels = computed(() => {
  const type = ticket.value?.procedure_type;
  switch (type) {
    case 'pengadaan':
      return {
        beforeTitle: 'Foto Usulan / Referensi Barang',
        beforeSub: 'Dokumentasi spesifikasi atau referensi barang saat pengajuan.',
        beforeEmpty: 'Belum ada foto usulan barang.',
        afterTitle: 'Foto Fisik Barang Tiba (BAST)',
        afterSub: 'Dokumentasi fisik barang yang tiba di lokasi (otomatis masuk BAST).',
        afterEmpty: 'Belum ada foto fisik barang tiba.',
      };
    case 'perbaikan':
      return {
        beforeTitle: 'Foto Kondisi Kerusakan (Sebelum)',
        beforeSub: 'Dokumentasi awal kerusakan saat pengajuan.',
        beforeEmpty: 'Belum ada foto kondisi kerusakan awal.',
        afterTitle: 'Foto Hasil Perbaikan (BAST)',
        afterSub: 'Dokumentasi kondisi setelah selesai diperbaiki (otomatis masuk BAST).',
        afterEmpty: 'Belum ada foto hasil perbaikan.',
      };
    case 'pemeliharaan':
      return {
        beforeTitle: 'Foto Kondisi Awal (Sebelum Servis)',
        beforeSub: 'Dokumentasi kondisi fisik aset sebelum diservis.',
        beforeEmpty: 'Belum ada foto kondisi awal.',
        afterTitle: 'Foto Hasil Pemeliharaan (BAST)',
        afterSub: 'Dokumentasi fisik aset setelah diservis (otomatis masuk BAST).',
        afterEmpty: 'Belum ada foto hasil pemeliharaan.',
      };
    case 'mutasi':
      return {
        beforeTitle: 'Foto Aset di Unit Asal',
        beforeSub: 'Dokumentasi kondisi aset sebelum dipindahkan.',
        beforeEmpty: 'Belum ada foto aset di unit asal.',
        afterTitle: 'Foto Aset Tiba di Unit Tujuan (BAST)',
        afterSub: 'Dokumentasi kondisi aset setelah diterima di unit tujuan.',
        afterEmpty: 'Belum ada foto aset di unit tujuan.',
      };
    case 'pemutihan':
      return {
        beforeTitle: 'Foto Kondisi Aset yang Diusulkan',
        beforeSub: 'Dokumentasi fisik aset yang diusulkan untuk pemutihan.',
        beforeEmpty: 'Belum ada foto kondisi aset.',
        afterTitle: 'Foto Pelaksanaan Pemutihan (BAST)',
        afterSub: 'Dokumentasi pelaksanaan pemutihan aset.',
        afterEmpty: 'Belum ada foto pelaksanaan pemutihan.',
      };
    default:
      return {
        beforeTitle: 'Foto Kondisi Awal (Sebelum)',
        beforeSub: 'Dokumentasi kondisi fisik awal saat pengajuan.',
        beforeEmpty: 'Belum ada foto kondisi awal.',
        afterTitle: 'Foto Selesai Pengerjaan (BAST)',
        afterSub: 'Dokumentasi fisik serah terima hasil pekerjaan.',
        afterEmpty: 'Belum ada foto serah terima.',
      };
  }
});

function canDeletePhoto(photo) {
  if (isAfterPhoto(photo)) return false;
  if (canSubmitRevision.value) return true;
  return ['superadmin', 'admin_sarpras'].includes(authStore.user?.role);
}

const revisionRequesterLabel = computed(() => {
  if (!ticket.value) return '';
  if (ticket.value.kd_approval_status === 'revision_required') return 'KD Sarpras';
  if (ticket.value.asp_approval_status === 'revision_required') return 'ASP Wilayah';
  return 'Pemeriksa';
});

const latestRevisionNotes = computed(() => {
  if (!ticket.value) return '';
  if (ticket.value.kd_approval_status === 'revision_required') return ticket.value.kd_notes || '';
  return ticket.value.asp_notes || ticket.value.kd_notes || '';
});

watch(() => revisionForm.value.disposal_action, (newAction) => {
  if (newAction !== 'dijual') {
    revisionForm.value.estimated_salvage_value = 0;
  }
});

const revisionDisposalNotesLabel = computed(() => {
  if (revisionForm.value.disposal_action === 'dialihkan_disumbangkan') {
    return 'Lembaga / Pihak Penerima Hibah';
  }
  if (revisionForm.value.disposal_action === 'dijual') {
    return 'Calon Pembeli / Catatan Penjualan';
  }
  return 'Lokasi Pemusnahan / Keterangan Tambahan';
});

const revisionDisposalNotesPlaceholder = computed(() => {
  if (revisionForm.value.disposal_action === 'dialihkan_disumbangkan') {
    return 'Contoh: Panti Asuhan Kasih Mandiri, penanggung jawab...';
  }
  if (revisionForm.value.disposal_action === 'dijual') {
    return 'Contoh: Rekanan pembeli, sistem lelang...';
  }
  return 'Contoh: Dihancurkan dan dibuang ke TPS...';
});

function defaultRevisionItem() {
  return {
    inventory_code: '-',
    item_description: '',
    quantity: 1,
    unit_metric: 'Unit',
    condition_status: 'baik',
    estimated_unit_price: 0,
    estimated_subtotal: 0,
    item_notes: '',
  };
}

function addRevisionItem() {
  revisionForm.value.items.push(defaultRevisionItem());
}

function removeRevisionItem(idx) {
  if (revisionForm.value.items.length > 1) {
    revisionForm.value.items.splice(idx, 1);
    recalcRevisionCost();
  }
}

function calcRevisionSubtotal(idx) {
  const item = revisionForm.value.items[idx];
  if (!item) return;
  item.estimated_subtotal = (Number(item.quantity) || 0) * (Number(item.estimated_unit_price) || 0);
  recalcRevisionCost();
}

function recalcRevisionCost() {
  if (ticket.value?.procedure_type === 'pengadaan') {
    revisionForm.value.estimated_cost = revisionForm.value.items.reduce(
      (s, i) => s + (Number(i.estimated_subtotal) || 0), 0
    );
  }
}

function syncRevisionForm(t) {
  if (!t) return;
  const isItemProcedure = ['pengadaan', 'mutasi'].includes(t.procedure_type);
  const rawItems = (t.items && t.items.length > 0)
    ? t.items.map(i => ({
        id: i.id,
        inventory_code: i.inventory_code || '-',
        item_description: i.item_description || '',
        quantity: Number(i.quantity || 1),
        unit_metric: i.unit_metric || 'Unit',
        condition_status: i.condition_status || 'baik',
        estimated_unit_price: Number(i.estimated_unit_price || 0),
        estimated_subtotal: Number(i.estimated_subtotal || ((i.quantity || 1) * (i.estimated_unit_price || 0))),
        item_notes: i.item_notes || '',
      }))
    : (isItemProcedure ? [defaultRevisionItem()] : []);

  revisionForm.value = {
    title: t.title || '',
    urgency_level: t.urgency_level || 'sedang',
    room_id: t.room_id || null,
    is_custom_location: t.room_id ? false : Boolean(t.is_custom_location || t.location_name),
    location_name: t.location_name || '',
    target_unit_id: t.target_unit_id || '',
    target_room_id: t.target_room_id || null,
    is_custom_target_location: t.target_room_id ? false : Boolean(t.is_custom_target_location || t.target_location_name),
    target_location_name: t.target_location_name || '',
    specific_location: t.specific_location || '',
    problem_cause: t.problem_cause || '',
    action_plan: t.action_plan || '',
    estimated_cost: ['pemutihan', 'mutasi'].includes(t.procedure_type) ? 0 : Number(t.estimated_cost || 0),
    target_object_category: t.target_object_category || 'fasilitas_ruangan',
    item_name: t.item_name || '',
    inventory_code: t.inventory_code || '',
    disposal_action: t.disposal_action || 'dimusnahkan',
    disposal_destination_or_notes: t.disposal_destination_or_notes || '',
    estimated_salvage_value: (t.disposal_action === 'dijual') ? Number(t.estimated_salvage_value || 0) : 0,
    items: rawItems,
  };

  if (t.procedure_type === 'pengadaan') {
    recalcRevisionCost();
  }
}

const canDeleteCurrentTicket = computed(() => {
  return canDeleteTicket(ticket.value, authStore.user);
});

async function handleDeleteTicket() {
  if (!ticket.value || !canDeleteCurrentTicket.value) return;

  const confirmed = await confirm({
    title: 'Hapus Tiket #' + String(ticket.value.id).padStart(4, '0'),
    message: `Apakah Anda yakin ingin menghapus tiket "${ticket.value.title}"? Seluruh berkas lampiran dan riwayat audit tiket ini akan dihapus secara permanen.`,
    confirmLabel: 'Ya, Hapus Tiket',
    cancelLabel: 'Batal',
    type: 'danger',
  });

  if (!confirmed) return;

  isDeleting.value = true;
  try {
    const res = await ticketStore.deleteTicket(ticket.value.id);
    toast.success(res?.message || 'Tiket berhasil dihapus.');
    router.push('/dashboard');
  } catch (err) {
    const msg = err?.message || err?.response?.data?.message || 'Gagal menghapus tiket.';
    toast.error(msg);
  } finally {
    isDeleting.value = false;
  }
}

function clearPhotoUrls() {
  Object.values(photoUrls.value).forEach((url) => {
    if (url && url.startsWith('blob:')) URL.revokeObjectURL(url);
  });
  photoUrls.value = {};
}

async function loadPhotoBlobs(t) {
  photosLoaded.value = false;
  clearPhotoUrls();
  if (!t?.photos?.length) {
    photosLoaded.value = true;
    return;
  }
  await Promise.all(
    t.photos.map(async (photo) => {
      try {
        const blob = await api.get(`/tickets/${t.id}/photos/${photo.id}`, { responseType: 'blob' });
        if (blob instanceof Blob && blob.type !== 'application/json') {
          photoUrls.value = { ...photoUrls.value, [photo.id]: URL.createObjectURL(blob) };
          return;
        }
      } catch {
        // Fallback to static storage URL if API stream fails
      }
      photoUrls.value = { ...photoUrls.value, [photo.id]: `/storage/${photo.file_path}` };
    })
  );
  photosLoaded.value = true;
}

function getPhotoSrc(photo) {
  return photoUrls.value[photo.id] || (photosLoaded.value ? `/storage/${photo.file_path}` : '');
}

function openPhotoPreview(photo) {
  previewPhoto.value = photo;
}

const formatPhotoType = (t) => ({
  photo_before: 'Kondisi Awal / Rusak',
  photo_after: 'Selesai Pengerjaan (BAST)',
  photo_evidence: 'Kondisi Awal / Bukti',
  photo_handover: 'Selesai Pengerjaan (BAST)',
}[t] || 'Kondisi Awal');

async function loadTicketDetail() {
  const id = route.params.id;
  try {
    ticket.value = await ticketStore.fetchTicket(id);
    syncRevisionForm(ticket.value);
    if (ticket.value?.status === 'revision_required' && ticket.value?.procedure_type === 'mutasi' && revisionUnits.value.length === 0) {
      loadRevisionUnits();
    }
    timeline.value = await ticketStore.fetchAuditTimeline(id);
    await loadPhotoBlobs(ticket.value);
  } catch {
    ticket.value = null;
  } finally {
    isLoading.value = false;
  }
}

watch(() => route.params.id, () => {
  loadTicketDetail();
});

let sloTickTimer = null;
onMounted(() => {
  loadTicketDetail();
  sloTickTimer = setInterval(() => {
    nowMs.value = Date.now();
  }, 30000);
});
onUnmounted(() => {
  clearPhotoUrls();
  if (sloTickTimer) clearInterval(sloTickTimer);
});

async function submitDecision(decision) {
  if (!ticket.value) return;
  const trimmedNotes = decisionNotes.value.trim();

  if (['revision_required', 'rejected'].includes(decision) && !trimmedNotes) {
    decisionError.value = decision === 'revision_required'
      ? 'Alasan revisi wajib diisi sebelum mengembalikan tiket ke pemohon.'
      : 'Alasan penolakan wajib diisi sebelum menolak tiket.';
    decisionNotesInput.value?.focus();
    toast.warning(decisionError.value);
    return;
  }

  if (decision === 'rejected') {
    const confirmed = await confirm({
      title: 'Tolak Tiket #' + String(ticket.value.id).padStart(4, '0'),
      message: `Tiket "${ticket.value.title}" akan ditolak permanen dengan alasan: "${trimmedNotes}". Lanjutkan?`,
      confirmLabel: 'Ya, Tolak Tiket',
      cancelLabel: 'Batal',
      type: 'danger',
    });
    if (!confirmed) return;
  }

  isSubmittingDecision.value = true;
  activeDecision.value = decision;
  try {
    const payload = { decision, notes: trimmedNotes || null };
    const res = canReviewAsp.value
      ? await ticketStore.reviewAsp(ticket.value.id, payload)
      : await ticketStore.approvalKd(ticket.value.id, payload);

    const labels = {
      approved: canReviewAsp.value
        ? 'Tinjauan ASP selesai — tiket diteruskan ke meja KD Sarpras.'
        : 'Tiket disetujui oleh KD Sarpras.',
      revision_required: 'Tiket dikembalikan ke pemohon untuk direvisi.',
      rejected: 'Tiket telah ditolak.',
    };
    toast.success(res?.message || labels[decision]);
    decisionNotes.value = '';
    decisionError.value = '';
    await loadTicketDetail();
  } catch (err) {
    const msg = err?.errors?.notes?.[0] || err?.message || err?.response?.data?.message || 'Gagal menyimpan keputusan.';
    decisionError.value = msg;
    toast.error(msg);
  } finally {
    isSubmittingDecision.value = false;
    activeDecision.value = '';
  }
}

async function handleSubmitRevision() {
  if (!ticket.value) return;

  const isItemProcedure = ['pengadaan', 'mutasi'].includes(ticket.value.procedure_type);

  if (isItemProcedure) {
    if (!revisionForm.value.items || revisionForm.value.items.length === 0) {
      toast.error('Daftar item tidak boleh kosong.');
      return;
    }
    const emptyDesc = revisionForm.value.items.some(i => !i.item_description?.trim());
    if (emptyDesc) {
      toast.error('Semua baris item wajib memiliki nama barang / uraian.');
      return;
    }
  }

  if (!revisionForm.value.is_custom_location && !revisionForm.value.room_id) {
    toast.error('Pilih Ruangan Terdaftar atau aktifkan opsi Lokasi Lain-lain.');
    return;
  }
  if (revisionForm.value.is_custom_location && !revisionForm.value.location_name?.trim()) {
    toast.error('Nama ruangan/lokasi wajib diisi.');
    return;
  }

  isSubmittingRevision.value = true;
  try {
    const payload = {
      title: revisionForm.value.title,
      urgency_level: revisionForm.value.urgency_level,
      room_id: revisionForm.value.is_custom_location ? null : (revisionForm.value.room_id || null),
      is_custom_location: Boolean(revisionForm.value.is_custom_location),
      location_name: revisionForm.value.location_name,
      specific_location: revisionForm.value.specific_location,
      problem_cause: revisionForm.value.problem_cause,
      action_plan: revisionForm.value.action_plan,
      estimated_cost: ['pemutihan', 'mutasi'].includes(ticket.value?.procedure_type) ? 0 : revisionForm.value.estimated_cost,
      target_object_category: revisionForm.value.target_object_category,
      item_name: ticket.value?.procedure_type === 'perbaikan' && revisionForm.value.target_object_category !== 'barang_inventaris'
        ? null
        : revisionForm.value.item_name,
      inventory_code: ticket.value?.procedure_type === 'perbaikan' && revisionForm.value.target_object_category !== 'barang_inventaris'
        ? '-'
        : revisionForm.value.inventory_code,
      disposal_action: revisionForm.value.disposal_action,
      disposal_destination_or_notes: revisionForm.value.disposal_destination_or_notes,
      estimated_salvage_value: revisionForm.value.disposal_action === 'dijual' ? (Number(revisionForm.value.estimated_salvage_value) || 0) : 0,
    };
    if (ticket.value?.procedure_type === 'mutasi') {
      if (!revisionForm.value.target_unit_id) {
        toast.error('Unit tujuan mutasi wajib dipilih.');
        isSubmittingRevision.value = false;
        return;
      }
      if (!revisionForm.value.is_custom_target_location && !revisionForm.value.target_room_id) {
        toast.error('Pilih Ruangan Tujuan Terdaftar atau aktifkan opsi Lokasi Lain-lain.');
        isSubmittingRevision.value = false;
        return;
      }
      if (revisionForm.value.is_custom_target_location && !revisionForm.value.target_location_name?.trim()) {
        toast.error('Nama ruangan/lokasi tujuan wajib diisi.');
        isSubmittingRevision.value = false;
        return;
      }
      payload.target_unit_id = Number(revisionForm.value.target_unit_id);
      payload.target_room_id = revisionForm.value.is_custom_target_location ? null : (revisionForm.value.target_room_id || null);
      payload.is_custom_target_location = Boolean(revisionForm.value.is_custom_target_location);
      payload.target_location_name = revisionForm.value.target_location_name;
    }

    if (isItemProcedure && revisionForm.value.items?.length > 0) {
      payload.items = revisionForm.value.items.map(i => ({
        inventory_code: i.inventory_code || '-',
        item_description: i.item_description,
        quantity: Number(i.quantity) || 1,
        unit_metric: i.unit_metric || 'Unit',
        condition_status: i.condition_status || null,
        estimated_unit_price: Number(i.estimated_unit_price) || 0,
        estimated_subtotal: (Number(i.quantity) || 1) * (Number(i.estimated_unit_price) || 0),
        item_notes: i.item_notes || null,
      }));
    }

    const res = await ticketStore.submitRevision(ticket.value.id, payload);
    toast.success(res?.message || 'Revisi berhasil disimpan dan dikirim ulang.');
    await loadTicketDetail();
  } catch (err) {
    toast.error(err?.message || err?.response?.data?.message || 'Gagal mengirim revisi.');
  } finally {
    isSubmittingRevision.value = false;
  }
}

async function handleDeletePhoto(photo) {
  if (!photo?.id || !ticket.value?.id) return;
  const isAfter = isAfterPhoto(photo);
  const ok = await confirm({
    title: isAfter ? 'Hapus Foto Serah Terima' : 'Hapus Foto Lampiran',
    message: `Apakah Anda yakin ingin menghapus foto "${photo.caption || (isAfter ? 'Foto Serah Terima' : formatPhotoType(photo.photo_type))}"?`,
    confirmLabel: 'Ya, Hapus Foto',
    cancelLabel: 'Batal',
    type: 'danger',
  });
  if (!ok) return;

  isDeletingPhotoId.value = photo.id;
  try {
    const res = await api.delete(`/tickets/${ticket.value.id}/photos/${photo.id}`);
    toast.success(res?.message || 'Foto berhasil dihapus.');
    if (ticket.value.photos) {
      ticket.value.photos = ticket.value.photos.filter(p => p.id !== photo.id);
    }
    if (photoUrls.value[photo.id]) {
      URL.revokeObjectURL(photoUrls.value[photo.id]);
      const next = { ...photoUrls.value };
      delete next[photo.id];
      photoUrls.value = next;
    }
  } catch (err) {
    toast.error(err?.message || err?.response?.data?.message || 'Gagal menghapus foto.');
  } finally {
    isDeletingPhotoId.value = null;
  }
}

const handleDeleteRevisionPhoto = handleDeletePhoto;

async function handleUploadRevisionPhotos(event) {
  const files = event.target.files;
  if (!files || files.length === 0 || !ticket.value?.id) return;

  const currentCount = beforePhotos.value?.length || 0;
  if (currentCount + files.length > 5) {
    toast.error(`Maksimal 5 foto untuk tahap kondisi awal. Saat ini sudah ada ${currentCount} foto.`);
    event.target.value = '';
    return;
  }

  isUploadingRevisionPhotos.value = true;
  try {
    const formData = new FormData();
    for (let i = 0; i < files.length; i++) {
      const file = files[i];
      if (file.size > 5 * 1024 * 1024) {
        toast.error(`Ukuran file "${file.name}" melebihi 5 MB.`);
        isUploadingRevisionPhotos.value = false;
        event.target.value = '';
        return;
      }
      formData.append(`photos[${i}]`, file);
    }
    formData.append('photo_type', 'photo_before');

    const res = await api.post(`/tickets/${ticket.value.id}/photos`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    toast.success(res?.message || 'Foto lampiran baru berhasil diunggah.');
    await loadTicketDetail();
  } catch (err) {
    toast.error(err?.message || err?.response?.data?.message || 'Gagal mengunggah foto lampiran.');
  } finally {
    isUploadingRevisionPhotos.value = false;
    event.target.value = '';
  }
}

async function downloadPdf() {
  if (!ticket.value) return;
  isPdfLoading.value = true;
  try {
    await downloadApiFile(
      `/tickets/${ticket.value.id}/pdf`,
      {},
      `Tiket-SIPARAS-${String(ticket.value.id).padStart(4, '0')}.pdf`
    );
  } catch (err) {
    toast.error(err.message || 'Gagal mengunduh PDF. Coba lagi.');
  } finally {
    isPdfLoading.value = false;
  }
}

async function downloadPoPdf(po) {
  downloadingDocId.value = `po-${po.id}`;
  try {
    const baseName = (po.po_number || `DRAF-PO-${String(po.id).padStart(4, '0')}`).replace(/[/\\]+/g, '-');
    await downloadApiFile(`/purchase-orders/${po.id}/pdf`, {}, `${baseName}.pdf`);
  } catch (err) {
    toast.error(err.message || 'Gagal mengunduh PDF PO.');
  } finally {
    downloadingDocId.value = null;
  }
}

async function downloadPoScan(po) {
  if (!po?.scan_document_path) return;
  downloadingDocId.value = `po-scan-${po.id}`;
  try {
    const ext = po.scan_document_path.split('.').pop() || 'pdf';
    const baseName = (po.po_number || `PO-${String(po.id).padStart(4, '0')}`).replace(/[/\\]+/g, '-');
    await downloadApiFile(`/purchase-orders/${po.id}/scan`, {}, `SCAN-${baseName}.${ext}`);
  } catch (err) {
    toast.error(err.message || 'Gagal mengunduh berkas scan PO.');
  } finally {
    downloadingDocId.value = null;
  }
}

async function downloadBastPdf() {
  if (!ticket.value) return;
  downloadingDocId.value = 'bast';
  try {
    const type = (bastDoc.value?.bast_type || ticket.value.procedure_type || 'DOKUMEN').toUpperCase();
    await downloadApiFile(
      `/bast-documents/${ticket.value.id}/pdf`,
      {},
      `BAST-${type}-Tiket-${String(ticket.value.id).padStart(4, '0')}.pdf`
    );
  } catch (err) {
    toast.error(err.message || 'Gagal mengunduh PDF BAST.');
  } finally {
    downloadingDocId.value = null;
  }
}

async function downloadBastScan() {
  if (!ticket.value || !bastDoc.value?.scan_document_path) return;
  downloadingDocId.value = 'bast-scan';
  try {
    const ext = bastDoc.value.scan_document_path.split('.').pop() || 'pdf';
    const type = (bastDoc.value.bast_type || ticket.value.procedure_type || 'DOKUMEN').toUpperCase();
    await downloadApiFile(
      `/bast-documents/${ticket.value.id}/scan`,
      {},
      `SCAN-BAST-${type}-Tiket-${String(ticket.value.id).padStart(4, '0')}.${ext}`
    );
  } catch (err) {
    toast.error(err.message || 'Gagal mengunduh berkas scan BAST.');
  } finally {
    downloadingDocId.value = null;
  }
}

async function issuePoNumber(po) {
  issuingPoId.value = po.id;
  try {
    const res = await api.post(`/purchase-orders/${po.id}/issue-number`);
    toast.success(res?.message || 'Nomor PO resmi berhasil diterbitkan.');
    await loadTicketDetail();
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal menerbitkan nomor PO.');
  } finally {
    issuingPoId.value = null;
  }
}

async function deleteDraftPo(po) {
  if (!po || po.po_status !== 'draft') return;
  const vendorLabel = po.vendor_name_snapshot || po.vendor?.name || 'Vendor';
  const confirmed = await confirm({
    title: `Hapus Draf PO #${po.id}`,
    message: `Apakah Anda yakin ingin menghapus Draf PO untuk "${vendorLabel}" (${formatRp(po.grand_total)})?`,
    confirmLabel: 'Ya, Hapus Draf',
    cancelLabel: 'Batal',
    type: 'danger',
  });
  if (!confirmed) return;

  deletingPoId.value = po.id;
  try {
    const res = await api.delete(`/purchase-orders/${po.id}`);
    toast.success(res?.message || `Draf PO #${po.id} berhasil dihapus.`);
    await loadTicketDetail();
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal menghapus Draf PO.');
  } finally {
    deletingPoId.value = null;
  }
}

const activeScanModalProps = computed(() => {
  if (!scanModal.value.show) return { show: false };
  if (scanModal.value.type === 'po') {
    return buildPoScanModalProps(scanModal.value.po, ticket.value);
  }
  return {
    ...buildBastScanModalProps(bastDoc.value, ticket.value, purchaseOrders.value),
    showEditBaButton: canGenerateBast.value,
  };
});

function switchScanToEditBast() {
  scanModal.value.show = false;
  openBastModal('edit');
}

function openScanModal(type, item) {
  scanModal.value = {
    show: true,
    type,
    targetId: type === 'po' ? item.id : ticket.value?.id,
    po: type === 'po' ? item : null,
  };
}

async function submitScanUpload(file) {
  if (!file || !scanModal.value.targetId) return;
  isUploadingScan.value = true;
  try {
    const formData = new FormData();
    formData.append('scan', file);
    const endpoint = scanModal.value.type === 'po'
      ? `/purchase-orders/${scanModal.value.targetId}/upload-scan`
      : `/bast-documents/${scanModal.value.targetId}/upload-scan`;

    await api.post(endpoint, formData, { headers: { 'Content-Type': 'multipart/form-data' } });
    toast.success('Berkas scan bertanda tangan berhasil diunggah dan diarsipkan.');
    scanModal.value.show = false;
    await loadTicketDetail();
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal mengunggah scan.');
  } finally {
    isUploadingScan.value = false;
  }
}

const formatPoStatus = (s) => ({
  draft: 'Draf',
  pending_approval: 'Menunggu TTD',
  pending_signature: 'Menunggu TTD',
  signed_archived: 'Arsip TTD',
  completed: 'Selesai',
  rejected: 'Ditolak',
}[s] || s || '—');

const itemsTableTitle = computed(() => {
  const pt = ticket.value?.procedure_type;
  if (pt === 'pengadaan') return 'Daftar Item Belanja';
  if (pt === 'mutasi') return 'Daftar Aset / Inventaris Mutasi';
  if (pt === 'pemutihan') return 'Daftar Aset / Inventaris Dihapus';
  return 'Daftar Barang / Jasa';
});
const itemsTableIcon = computed(() => {
  const pt = ticket.value?.procedure_type;
  if (pt === 'pengadaan') return ShoppingCart;
  if (pt === 'pemutihan') return Trash2;
  return Package;
});

const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' }) : '—';
const formatDateOnly = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' }) : '—';
const formatDatetime = (d) => d ? new Date(d).toLocaleString('id-ID', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' }) : '—';

// ── SLO Computed ──
const nowMs = ref(Date.now());
const sloMeta = computed(() => computeSloMeta(ticket.value, nowMs.value));
const sloStatusClass = computed(() => sloMeta.value.chipClass);
const sloStatusLabel = computed(() => sloMeta.value.detailLabel);
const sloRemainingLabel = computed(() => sloMeta.value.subLabel);
const sloProgressPct = computed(() => sloMeta.value.pct);
const formatStageName = (key) => STAGE_LABELS[key] || key;

const sloProgressColor = computed(() => {
  const st = sloMeta.value.state;
  if (st === 'breached' || sloProgressPct.value >= 100) return '#dc2626';
  if (sloMeta.value.isRevision) return '#7c3aed';
  return '#15803d';
});
const formatRp = (v) => v != null ? 'Rp ' + Number(v).toLocaleString('id-ID') : 'Rp 0';
const formatType = (t) => ({ perbaikan:'Perbaikan', pengadaan:'Pengadaan', mutasi:'Mutasi', pemutihan:'Pemutihan', pemeliharaan:'Pemeliharaan' }[t] || t);
const formatUrgency = (u) => ({ rendah:'Rendah', sedang:'Sedang', tinggi_darurat:'Darurat' }[u] || u);
const urgencyBadge = (u) => ({ rendah:'badge-info', sedang:'badge-warning', tinggi_darurat:'badge-error' }[u] || 'badge-neutral');
const typeBadge = () => 'badge-neutral';
const formatStatus = (s) => ({ submitted_to_asp:'Menunggu ASP', submitted_to_kd:'Menunggu KD', revision_required:'Perlu Revisi', approved:'Disetujui', in_progress:'Diproses', signed_archived:'Selesai', completed:'Selesai', rejected:'Ditolak' }[s] || s);
const statusBadge = (s) => ({ approved:'badge-success', completed:'badge-success', signed_archived:'badge-success', rejected:'badge-error', revision_required:'badge-warning', submitted_to_asp:'badge-info', submitted_to_kd:'badge-info', in_progress:'badge-info' }[s] || 'badge-neutral');
const formatRouting = (r) => ({ jalur_1_sekolah:'Jalur 1 — Via ASP', jalur_2_kantor_pusat:'Jalur 2 — Kantor Pusat', jalur_3_temuan_asp:'Jalur 3 — Temuan ASP', jalur_4_direct_kd:'Jalur 4 — Langsung KD' }[r] || r || '—');
const formatApprovalStatus = (s) => ({ pending:'Menunggu', approved:'Disetujui', revision_required:'Perlu Revisi', rejected:'Ditolak', bypass:'Dilewati' }[s] || s);
const formatRoleName = (r) => ({
  superadmin: 'Super Admin',
  kepsek: 'Kepala Sekolah',
  dept_ygpkb: 'Dept. YGPKB',
  asp_wilayah: 'ASP Wilayah',
  kd_sarpras: 'KD Sarpras',
  admin_sarpras: 'Admin Sarpras',
  koordinator_ski: 'Koordinator SKI',
  koordinator_utama: 'Koordinator Utama',
}[r] || (r ? r.replace(/_/g, ' ') : 'Sistem'));
const formatTimelineStatus = (s) => ({
  draft: 'Draf PO',
  pending_approval: 'Nomor PO Terbit',
  po_issued: 'PO Diterbitkan',
}[s] || formatStatus(s));
const actionColor = (action) => {
  if (['ASP_APPROVE','KD_APPROVE','COMPLETED','BAST_ISSUED','UPLOAD_SCAN','ISSUE_PO_NUMBER'].includes(action)) return 'dot-green';
  if (['ASP_REJECT','KD_REJECT'].includes(action)) return 'dot-red';
  if (['REVISE','ASP_REVISION','KD_REVISION'].includes(action)) return 'dot-yellow';
  return 'dot-blue';
};

const aspStepClass = computed(() => {
  if (!ticket.value) return '';
  const s = ticket.value.asp_approval_status;
  if (s === 'approved' || s === 'bypass') return 'step-done';
  if (s === 'rejected') return 'step-rejected';
  if (s === 'revision_required') return 'step-revision';
  return 'step-pending';
});
const kdStepClass = computed(() => {
  if (!ticket.value) return '';
  const s = ticket.value.kd_approval_status;
  if (s === 'approved' || s === 'bypass') return 'step-done';
  if (s === 'rejected') return 'step-rejected';
  if (s === 'revision_required') return 'step-revision';
  return 'step-pending';
});
</script>

<style scoped>
.detail-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.85rem;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.detail-topbar-actions {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}
.detail-not-found {
  text-align: center;
  padding: 2.5rem 1.5rem;
  display: flex;
  flex-direction: column;
  align-items: center;
}
.detail-container {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

/* Header Card */
.detail-header-card {
  padding: 0.9rem 1.15rem;
}
.detail-header-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem;
}
.detail-header-main {
  min-width: 0;
  flex: 1;
}
.detail-meta-tags {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  margin-bottom: 0.4rem;
  flex-wrap: wrap;
}
.ticket-id-code {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--color-primary);
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  padding: 0.14rem 0.42rem;
  border-radius: 4px;
}
.dark .ticket-id-code {
  color: var(--color-info);
}
.detail-page-title {
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--text-primary);
  line-height: 1.3;
  margin: 0;
}
.detail-sub-meta {
  display: flex;
  align-items: center;
  gap: 0.4rem 1rem;
  margin-top: 0.45rem;
  flex-wrap: wrap;
}
.detail-sub-item {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.78rem;
  color: var(--text-muted);
}

/* 2-Column Balanced Layout (>= 1024px) */
.detail-two-col {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
  align-items: start;
}
@media (min-width: 1024px) {
  .detail-two-col {
    grid-template-columns: minmax(0, 1.55fr) minmax(320px, 1fr);
    gap: 1rem;
    align-items: start;
  }
}
.detail-col-left,
.detail-col-right {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  min-width: 0;
}

.detail-card-head {
  padding-bottom: 0.65rem;
  margin-bottom: 0.85rem;
}
.detail-card-head-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  flex-wrap: wrap;
  padding-bottom: 0.65rem;
  margin-bottom: 0.85rem;
}
.section-card-title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.9rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}
.detail-head-stack {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  min-width: 0;
}
.doc-flow-sub {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.72rem;
  color: var(--text-muted);
  margin: 0;
}
.doc-amount-val {
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--color-primary);
  white-space: nowrap;
}
.dark .doc-amount-val {
  color: var(--color-info);
}

/* Detail list */
.detail-list { display: flex; flex-direction: column; gap: 0.7rem; }
.detail-row { display: grid; grid-template-columns: 155px 1fr; gap: 0.5rem; font-size: 0.84rem; }
.detail-row dt { font-weight: 600; color: var(--text-muted); }
.detail-row dd { color: var(--text-primary); min-width: 0; word-break: break-word; }
@media (max-width: 540px) { .detail-row { grid-template-columns: 1fr; gap: 0.15rem; } }

.inv-code-pill {
  display: inline-block;
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  font-size: 0.76rem;
  font-weight: 700;
  color: var(--color-primary);
  background: rgba(26, 58, 107, 0.08);
  border: 1px solid rgba(26, 58, 107, 0.16);
  padding: 0.12rem 0.42rem;
  border-radius: 4px;
}
.dark .inv-code-pill {
  color: var(--color-info);
  background: var(--color-info-bg);
  border-color: var(--color-info-border);
}

.detail-items-mobile { display: none; }
.bast-sync-card { border-color: rgba(26, 58, 107, 0.28); }
.bast-sync-loc {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.35rem;
  font-size: 0.8rem;
  padding: 0.5rem 0.7rem;
  margin-bottom: 0.65rem;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  border-radius: 4px;
}
@media (max-width: 640px) {
  .detail-items-desktop { display: none; }
  .detail-items-mobile {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }
  .detail-item-card {
    background: var(--bg-surface-subtle);
    border: 1px solid var(--border-color);
    border-radius: 5px;
    padding: 0.65rem 0.75rem;
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    font-size: 0.8rem;
  }
  .dic-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.45rem;
  }
  .dic-title { font-size: 0.82rem; color: var(--text-primary); line-height: 1.3; }
  .dic-meta,
  .dic-price-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 0.25rem 0.6rem;
    font-size: 0.76rem;
    color: var(--text-secondary);
  }
  .dic-notes { font-size: 0.73rem; color: var(--text-muted); margin: 0; }
  .dic-total-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.55rem 0.75rem;
    background: rgba(26, 58, 107, 0.06);
    border: 1px solid var(--border-color);
    border-radius: 5px;
    font-size: 0.82rem;
    color: var(--color-primary);
  }
}

/* Photos */
.detail-row-photos { align-items: start; }
.detail-dt-photos { display: flex; flex-direction: column; align-items: flex-start; gap: 0.25rem; }
.info-photo-count { font-size: 0.68rem; }
.info-photos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); gap: 0.5rem; }
.info-photo-thumb { border-radius: 5px; }
.info-photo-empty { font-size: 0.8rem; color: var(--text-muted); font-style: italic; }
.empty-photo-box {
  border: 1px dashed var(--border-color);
  border-radius: 5px;
  padding: 1.1rem 0.85rem;
  text-align: center;
  color: var(--text-muted);
  font-size: 0.75rem;
  background: var(--bg-surface-subtle);
}
.empty-photo-box p { margin: 0; line-height: 1.4; }
.photo-hover-hint {
  position: absolute;
  inset: 0;
  background: rgba(15, 23, 42, 0.5);
  color: #ffffff;
  font-size: 0.7rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  opacity: 0;
  transition: opacity 0.12s ease;
  border-radius: 5px;
}
.photo-thumb:hover .photo-hover-hint { opacity: 1; }
.photo-thumb-after { border-color: var(--color-success-border); }

.photos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 0.55rem; }
.photo-thumb {
  position: relative;
  border-radius: 5px;
  overflow: hidden;
  aspect-ratio: 1;
  display: block;
  width: 100%;
  padding: 0;
  cursor: pointer;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
}
.photo-thumb img { width: 100%; height: 100%; object-fit: cover; }
.photo-loading { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 0.74rem; color: var(--text-muted); }

.photo-lightbox-overlay {
  position: fixed;
  inset: 0;
  z-index: 1000;
  background: rgba(15, 23, 42, 0.72);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}
.photo-lightbox-card {
  background: var(--bg-card);
  border-radius: 6px;
  border: 1px solid var(--border-color);
  max-width: 880px;
  width: 100%;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  box-shadow: var(--shadow-lg);
}
.photo-lightbox-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
}
.photo-lightbox-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-weight: 700;
  font-size: 0.875rem;
}
.photo-lightbox-body {
  padding: 0.85rem;
  overflow: auto;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--bg-page);
}
.photo-lightbox-body img { max-width: 100%; max-height: 75vh; border-radius: 4px; object-fit: contain; }

/* Approval steps */
.approval-steps { display: flex; flex-direction: column; gap: 0.65rem; }
.approval-step {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  padding: 0.65rem 0.75rem;
  border-radius: 5px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
}
.step-done     { border-color: var(--color-success-border); background: var(--color-success-bg); }
.step-rejected { border-color: var(--color-error-border);   background: var(--color-error-bg); }
.step-revision { border-color: var(--color-warning-border); background: var(--color-warning-bg); }
.approval-step-icon {
  width: 28px; height: 28px; border-radius: 4px;
  display: flex; align-items: center; justify-content: center;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  flex-shrink: 0;
  font-weight: 700;
  color: var(--text-muted);
}
.step-done .approval-step-icon     { background: var(--color-success-bg); border-color: var(--color-success-border); color: var(--color-success); }
.step-rejected .approval-step-icon { background: var(--color-error-bg);   border-color: var(--color-error-border);   color: var(--color-error); }
.step-revision .approval-step-icon { background: var(--color-warning-bg); border-color: var(--color-warning-border); color: var(--color-warning); }
.approval-step-title  { font-size: 0.82rem; font-weight: 700; color: var(--text-primary); margin: 0; }
.approval-step-status { font-size: 0.76rem; color: var(--text-secondary); margin: 1px 0 0 0; }
.approval-step-date   { font-size: 0.72rem; color: var(--text-muted); margin: 2px 0 0 0; }
.approval-step-notes  { font-size: 0.75rem; color: var(--text-secondary); margin: 4px 0 0 0; font-style: italic; background: rgba(15, 23, 42, 0.04); padding: 0.25rem 0.45rem; border-radius: 4px; }
.dark .approval-step-notes { background: rgba(255, 255, 255, 0.05); }

/* Timeline (Collapsible in Right Column) */
.timeline-collapse-btn {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  background: transparent;
  border: none;
  padding: 0;
  margin: 0;
  text-align: left;
  font-family: inherit;
  cursor: pointer;
  color: inherit;
}
.timeline-collapse-btn.is-open {
  padding-bottom: 0.65rem;
  margin-bottom: 0.85rem;
  border-bottom: 1px solid var(--border-subtle);
}
.timeline-sub-hint {
  font-size: 0.72rem;
  color: var(--text-muted);
  margin: 0;
}
.timeline-head-right {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-shrink: 0;
}
.timeline-chevron-wrap {
  width: 24px;
  height: 24px;
  border-radius: 4px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: transform 0.16s ease, color 0.14s ease, border-color 0.14s ease;
}
.timeline-collapse-btn:hover .timeline-chevron-wrap {
  color: var(--text-primary);
  border-color: var(--color-primary);
}
.dark .timeline-collapse-btn:hover .timeline-chevron-wrap {
  border-color: var(--color-info);
}
.timeline-chevron-wrap.is-open {
  transform: rotate(180deg);
}
.timeline-body-panel {
  padding-top: 0.1rem;
}
.timeline { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0; }
.timeline-item { display: flex; gap: 0.65rem; padding-bottom: 0.85rem; position: relative; }
.timeline-item:last-child { padding-bottom: 0; }
.timeline-item::before { content: ''; position: absolute; left: 9px; top: 20px; bottom: 0; width: 1.5px; background: var(--border-color); }
.timeline-item:last-child::before { display: none; }
.timeline-dot { width: 19px; height: 19px; border-radius: 50%; flex-shrink: 0; border: 3px solid var(--bg-card); box-shadow: 0 0 0 1.5px var(--border-color); margin-top: 2px; }
.dot-green  { background: var(--color-success); box-shadow: 0 0 0 1.5px var(--color-success-border); }
.dot-red    { background: var(--color-error);   box-shadow: 0 0 0 1.5px var(--color-error-border); }
.dot-yellow { background: var(--color-warning); box-shadow: 0 0 0 1.5px var(--color-warning-border); }
.dot-blue   { background: var(--color-info);    box-shadow: 0 0 0 1.5px var(--color-info-border); }
.timeline-count-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 4px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
}
.timeline-content { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 0.22rem; }
.timeline-top-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.35rem; }
.timeline-actor-wrap { display: flex; align-items: center; flex-wrap: wrap; gap: 0.35rem; }
.timeline-actor { font-size: 0.8rem; font-weight: 700; color: var(--text-primary); }
.timeline-role-badge {
  font-size: 0.68rem;
  font-weight: 600;
  padding: 1px 6px;
  border-radius: 4px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
}
.role-badge--kd_sarpras    { background: var(--color-info-bg); border-color: var(--color-info-border); color: var(--color-info); }
.role-badge--asp_wilayah   { background: var(--color-warning-bg); border-color: var(--color-warning-border); color: var(--color-warning); }
.role-badge--admin_sarpras { background: var(--color-success-bg); border-color: var(--color-success-border); color: var(--color-success); }
.role-badge--kepsek,
.role-badge--dept_ygpkb    { background: rgba(124, 58, 237, 0.08); border-color: rgba(124, 58, 237, 0.25); color: #6d28d9; }
.dark .role-badge--kepsek,
.dark .role-badge--dept_ygpkb { color: #c4b5fd; }

.timeline-date { font-size: 0.72rem; color: var(--text-muted); }
.timeline-action { font-size: 0.8rem; font-weight: 500; color: var(--text-primary); line-height: 1.4; margin: 0; }
.timeline-transition { display: flex; align-items: center; flex-wrap: wrap; gap: 0.3rem; margin-top: 1px; }
.timeline-status-chip {
  font-size: 0.68rem;
  font-weight: 600;
  padding: 1px 6px;
  border-radius: 4px;
}
.chip-from { background: var(--bg-surface-subtle); border: 1px solid var(--border-color); color: var(--text-muted); }
.chip-to   { background: var(--color-info-bg); border: 1px solid var(--color-info-border); color: var(--color-info); }
.timeline-arrow { color: var(--text-muted); flex-shrink: 0; }
.timeline-notes {
  margin: 0.15rem 0 0;
  padding: 0.35rem 0.55rem;
  border-left: 2.5px solid var(--color-info);
  background: var(--bg-surface-subtle);
  border-radius: 0 4px 4px 0;
  font-size: 0.75rem;
  color: var(--text-secondary);
  font-style: italic;
}
.timeline-slo-row { display: flex; align-items: center; gap: 0.35rem; font-size: 0.72rem; margin-top: 1px; }
.slo-inline-tag { display: inline-flex; align-items: center; gap: 0.25rem; font-weight: 600; }
.timeline-slo-met { color: var(--color-success); }
.timeline-slo-breached { color: var(--color-error); }
.timeline-slo-stage { color: var(--text-muted); }

/* Doc items */
.doc-item {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  gap: 0.4rem;
  padding: 0.7rem 0.8rem;
  border: 1px solid var(--border-color);
  border-radius: 5px;
  background: var(--bg-surface-subtle);
}
.doc-item--dashed { border-style: dashed; }
.doc-specialty-note {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.72rem;
  color: var(--color-warning);
}
.doc-bast-summary {
  font-size: 0.75rem;
  color: var(--text-secondary);
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 4px;
  padding: 0.45rem 0.6rem;
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

/* Decision & Revision Panels */
.decision-panel {
  border: 1px solid var(--color-primary);
  background: var(--bg-card);
}
.dark .decision-panel {
  border-color: var(--color-info);
}
.decision-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-bottom: 0.75rem;
}
.decision-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.92rem;
  font-weight: 700;
  color: var(--color-primary);
  margin: 0;
}
.dark .decision-title { color: var(--color-info); }
.decision-subtitle {
  font-size: 0.78rem;
  color: var(--text-secondary);
  margin: 0.2rem 0 0 0;
}
.decision-body { display: flex; flex-direction: column; gap: 0.55rem; }
.decision-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 0.25rem; }
.decision-error { font-size: 0.78rem; color: var(--color-error); font-weight: 600; margin: 0; }
.input-error { border-color: var(--color-error) !important; }
.btn-warning {
  background: #b45309;
  border-color: #b45309;
  color: #fff;
}
.btn-warning:hover:not(:disabled) {
  background: #92400e;
  border-color: #92400e;
}

.notice-banner { border-left-width: 3px; }
.notice-revision {
  border-color: var(--color-warning-border);
  border-left-color: var(--color-warning);
  background: var(--color-warning-bg);
}
.notice-rejected {
  border-color: var(--color-error-border);
  border-left-color: var(--color-error);
  background: var(--color-error-bg);
}
.notice-banner-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
}
.notice-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.92rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}
.notice-meta { font-size: 0.82rem; color: var(--text-secondary); margin: 0.2rem 0 0 0; }
.revision-form {
  margin-top: 0.85rem;
  padding-top: 0.85rem;
  border-top: 1px solid var(--color-warning-border);
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}
.revision-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.7rem;
}
.rev-span-2 { grid-column: span 2; }
.revision-actions-bar {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin-top: 0.35rem;
  padding-top: 0.7rem;
  border-top: 1px solid var(--color-warning-border);
}

@media (max-width: 640px) {
  .revision-grid { grid-template-columns: 1fr; }
  .rev-span-2 { grid-column: auto; }
  .decision-actions .btn,
  .revision-actions-bar .btn { width: 100%; justify-content: center; }
  .photo-lightbox-head { padding: 0.7rem 0.85rem; flex-wrap: wrap; }
}

.revision-items-section,
.revision-photos-section {
  background: var(--bg-card);
  border: 1px solid var(--color-warning-border);
  border-radius: 5px;
  padding: 0.85rem;
}
.revision-section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.65rem;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.revision-section-title,
.revision-photos-title {
  display: inline-flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.85rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}
.table-input {
  width: 100%;
  padding: 0.36rem 0.5rem;
  font-size: 0.82rem;
  font-family: inherit;
  background: var(--bg-input);
  border: 1px solid var(--border-input);
  border-radius: 4px;
  color: var(--text-primary);
  outline: none;
}
.table-input:focus { border-color: var(--color-primary); box-shadow: 0 0 0 2px rgba(26,58,107,0.1); }
.text-right { text-align: right; }
.revision-table th {
  background: var(--bg-surface-subtle);
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--text-secondary);
  padding: 0.45rem 0.6rem;
}
.revision-table td { padding: 0.38rem 0.5rem; vertical-align: middle; }
.subtotal-cell { font-weight: 700; color: var(--color-primary); white-space: nowrap; }
.dark .subtotal-cell { color: var(--color-info); }

.revision-photos-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  flex-wrap: wrap;
  margin-bottom: 0.75rem;
  padding-bottom: 0.55rem;
  border-bottom: 1px solid var(--border-subtle);
}
.revision-photos-subtitle { font-size: 0.74rem; color: var(--text-muted); margin: 0.15rem 0 0 0; }
.revision-photos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 0.75rem; }
.revision-photo-card {
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  border-radius: 5px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}
.revision-photo-preview {
  position: relative;
  height: 92px;
  background: #0f172a;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}
.revision-photo-preview img { width: 100%; height: 100%; object-fit: cover; }
.revision-photo-overlay {
  position: absolute;
  inset: 0;
  background: rgba(15, 23, 42, 0.5);
  color: #fff;
  font-size: 0.7rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  opacity: 0;
  transition: opacity 0.12s;
}
.revision-photo-preview:hover .revision-photo-overlay { opacity: 1; }
.revision-photo-meta { padding: 0.45rem; display: flex; flex-direction: column; gap: 0.3rem; background: var(--bg-card); }
.revision-photo-tag { font-size: 0.7rem; font-weight: 600; color: var(--text-secondary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.btn-delete-revision-photo {
  padding: 0.22rem 0.45rem;
  font-size: 0.71rem;
  font-weight: 600;
  color: var(--color-error);
  background: var(--color-error-bg);
  border: 1px solid var(--color-error-border);
  border-radius: 4px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
}
.revision-no-photos {
  padding: 1.15rem 0.9rem;
  text-align: center;
  background: var(--bg-surface-subtle);
  border: 1px dashed var(--border-color);
  border-radius: 5px;
  color: var(--text-muted);
  font-size: 0.78rem;
}
.photo-thumb-wrapper { position: relative; display: inline-block; }
.photo-delete-badge {
  position: absolute;
  top: -5px;
  right: -5px;
  width: 20px;
  height: 20px;
  border-radius: 4px;
  background: #dc2626;
  color: #ffffff;
  border: 1.5px solid #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 5;
}
.photo-delete-badge:hover { background: #b91c1c; }
.btn-disabled { opacity: 0.5; pointer-events: none; cursor: not-allowed; }

.po-badge-v-master,
.po-badge-v-proposal,
.po-badge-v-incidental {
  display: inline-flex;
  align-items: center;
  font-size: 0.68rem;
  font-weight: 600;
  padding: 0.1rem 0.4rem;
  border-radius: 4px;
  white-space: nowrap;
}
.po-badge-v-master {
  background: var(--color-info-bg);
  color: var(--color-info);
  border: 1px solid var(--color-info-border);
}
.po-badge-v-proposal {
  background: var(--color-warning-bg);
  color: var(--color-warning);
  border: 1px solid var(--color-warning-border);
}
.po-badge-v-incidental {
  background: var(--bg-card);
  color: var(--text-secondary);
  border: 1px solid var(--border-color);
}

/* ── SLO Tracking Card ── */
.slo-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.16rem 0.5rem;
  border-radius: 4px;
  border: 1px solid transparent;
  font-size: 0.72rem;
  font-weight: 600;
  white-space: nowrap;
}
.slo-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
  flex-shrink: 0;
}
.slo-ok       { background: var(--color-success-bg); color: var(--color-success); border-color: var(--color-success-border); }
.slo-breached { background: var(--color-error-bg); color: var(--color-error); border-color: var(--color-error-border); }
.slo-revision { background: rgba(124, 58, 237, 0.08); color: #6d28d9; border-color: rgba(124, 58, 237, 0.25); }
.dark .slo-revision { background: rgba(167, 139, 250, 0.14); color: #c4b5fd; border-color: rgba(167, 139, 250, 0.28); }
.slo-met      { background: var(--color-info-bg); color: var(--color-info); border-color: var(--color-info-border); }

.slo-body { display: flex; flex-direction: column; gap: 0.45rem; }
.slo-row { display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; font-size: 0.8rem; }
.slo-lbl { color: var(--text-muted); font-weight: 500; }
.slo-val { color: var(--text-primary); font-weight: 600; text-align: right; }

.slo-progress-wrap { display: flex; align-items: center; gap: 0.5rem; margin-top: 2px; }
.slo-progress-bar { flex: 1; background: var(--border-subtle); border-radius: 4px; height: 7px; overflow: hidden; }
.slo-progress-fill { height: 100%; border-radius: 4px; transition: width 0.3s; }
.slo-progress-pct { font-size: 0.74rem; font-weight: 700; color: var(--text-secondary); min-width: 34px; text-align: right; }

.slo-final {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.375rem;
  margin-top: 4px;
  padding: 0.45rem 0.7rem;
  border-radius: 4px;
  font-size: 0.78rem;
  font-weight: 600;
}
.slo-final-met    { background: var(--color-success-bg); color: var(--color-success); border: 1px solid var(--color-success-border); }
.slo-final-breach { background: var(--color-error-bg); color: var(--color-error); border: 1px solid var(--color-error-border); }

.slo-stages-box {
  margin-top: 0.45rem;
  padding-top: 0.5rem;
  border-top: 1px dashed var(--border-color);
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.slo-stages-title {
  font-size: 0.71rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  color: var(--text-muted);
}
.slo-stage-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-subtle);
  padding: 0.35rem 0.55rem;
  border-radius: 4px;
}
.slo-stage-left { display: flex; flex-direction: column; min-width: 0; }
.slo-stage-name { font-size: 0.75rem; font-weight: 700; color: var(--text-primary); }
.slo-stage-meta { font-size: 0.69rem; color: var(--text-muted); }
.slo-stage-pill {
  font-size: 0.68rem;
  font-weight: 600;
  padding: 1px 6px;
  border-radius: 4px;
  white-space: nowrap;
  flex-shrink: 0;
}
.slo-stage-pill.pill-active   { background: var(--color-info-bg); color: var(--color-info); border: 1px solid var(--color-info-border); }
.slo-stage-pill.pill-met      { background: var(--color-success-bg); color: var(--color-success); border: 1px solid var(--color-success-border); }
.slo-stage-pill.pill-breached { background: var(--color-error-bg); color: var(--color-error); border: 1px solid var(--color-error-border); }

.monitoring-empty-note {
  margin: 0;
  font-size: 0.78rem;
  color: var(--text-muted);
}

.bast-photo-view-note {
  display: flex;
  align-items: flex-start;
  gap: 0.375rem;
  margin: 0.65rem 0 0 0;
  padding: 0.48rem 0.68rem;
  border-radius: 4px;
  background: var(--bg-surface-subtle);
  border: 1px dashed var(--border-color);
  font-size: 0.74rem;
  color: var(--text-secondary);
  line-height: 1.4;
}
.note-inline-icon { flex-shrink: 0; margin-top: 2px; color: var(--text-muted); }

.spinner-sm {
  width: 14px; height: 14px;
  border: 2px solid currentColor; border-top-color: transparent;
  border-radius: 50%; display: inline-block;
  animation: spin 0.7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
</style>
