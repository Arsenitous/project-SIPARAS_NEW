<template>
  <div>
    <!-- Back button + Actions (Hapus Tiket & Unduh PDF) -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem;">
      <button class="btn btn-ghost btn-sm" @click="$router.back()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;"><polyline points="15 18 9 12 15 6"/></svg>
        Kembali
      </button>
      <div v-if="ticket" style="display:flex;align-items:center;gap:0.625rem;flex-wrap:wrap;">
        <button
          v-if="canDeleteCurrentTicket"
          class="btn btn-outline btn-sm btn-delete-ticket"
          @click="handleDeleteTicket"
          :disabled="isDeleting"
          title="Hapus Tiket Ini"
        >
          <svg v-if="!isDeleting" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
          <span v-if="isDeleting" class="spinner-sm"></span>
          {{ isDeleting ? 'Menghapus...' : 'Hapus Tiket' }}
        </button>

        <button class="btn btn-outline btn-sm" @click="downloadPdf" :disabled="isPdfLoading">
          <svg v-if="!isPdfLoading" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          <span v-if="isPdfLoading" class="spinner-sm"></span>
          {{ isPdfLoading ? 'Menyiapkan PDF...' : 'Unduh PDF' }}
        </button>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="card" style="padding:3rem;text-align:center;color:var(--text-muted);">
      <div class="skeleton" style="height:300px;border-radius:12px;"></div>
    </div>

    <!-- Not Found -->
    <div v-else-if="!ticket" class="card" style="text-align:center;padding:3rem;">
      <p style="font-size:2rem;">🔍</p>
      <p style="font-weight:700;margin-top:0.75rem;">Tiket tidak ditemukan</p>
      <p style="color:var(--text-muted);margin-top:0.375rem;">ID tiket ini tidak ada atau Anda tidak memiliki akses.</p>
    </div>

    <!-- Ticket Detail -->
    <div v-else>
      <!-- Header Card -->
      <div class="card" style="margin-bottom:1.25rem;">
        <div class="detail-header-top">
          <div class="detail-header-main">
            <div style="display:flex;align-items:center;gap:0.625rem;margin-bottom:0.5rem;flex-wrap:wrap;">
              <code style="font-size:0.8rem;color:var(--text-muted);background:var(--bg-page);padding:0.2rem 0.5rem;border-radius:6px;">
                #{{ String(ticket.id).padStart(4,'0') }}
              </code>
              <span class="badge" :class="typeBadge(ticket.procedure_type)">{{ formatType(ticket.procedure_type) }}</span>
              <span class="badge" :class="urgencyBadge(ticket.urgency_level)">{{ formatUrgency(ticket.urgency_level) }}</span>
            </div>
            <h1 style="font-size:1.375rem;font-weight:800;color:var(--text-primary);">{{ ticket.title }}</h1>
            <div style="display:flex;align-items:center;gap:1.25rem;margin-top:0.625rem;flex-wrap:wrap;">
              <span style="font-size:0.8rem;color:var(--text-muted);">
                📅 {{ formatDate(ticket.created_at) }}
              </span>
              <span style="font-size:0.8rem;color:var(--text-muted);">
                👤 {{ ticket.user?.name || '—' }}
              </span>
              <span style="font-size:0.8rem;color:var(--text-muted);" v-if="ticket.unit">
                🏢 {{ ticket.unit.name }}
              </span>
            </div>
          </div>
          <div class="detail-header-status">
            <span class="detail-status-label">Status</span>
            <span class="badge detail-status-badge" :class="statusBadge(ticket.status)">{{ formatStatus(ticket.status) }}</span>
          </div>
        </div>

        <!-- Routing Path & Monitoring Trigger -->
        <div class="header-routing-bar">
          <div class="header-routing-left">
            <span class="detail-routing-label">Jalur Routing</span>
            <span class="badge badge-info">{{ formatRouting(ticket.routing_path) }}</span>
          </div>

          <div class="header-monitoring-actions">
            <span
              v-if="ticket.submitted_at"
              :class="['slo-status-pill', sloStatusClass]"
              :title="sloRemainingLabel ? `${sloStatusLabel} (${sloRemainingLabel})` : sloStatusLabel"
            >
              ⏱️ {{ sloStatusLabel }}
            </span>
            <button
              type="button"
              class="btn btn-outline btn-sm btn-monitoring-trigger"
              @click="openMonitoringModal('all')"
            >
              <span>📊 Cek SLO, Tracking &amp; Riwayat</span>
              <span v-if="timeline.length > 0" class="monitoring-count-pill">{{ timeline.length }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- ── BANNER ALASAN REVISI / PENOLAKAN + FORM PERBAIKAN PEMOHON ── -->
      <div v-if="ticket.status === 'revision_required'" class="card notice-banner notice-revision" style="margin-bottom:1.25rem;">
        <div class="notice-banner-head">
          <div>
            <h2 class="notice-title">✏️ Tiket Memerlukan Revisi</h2>
            <p class="notice-meta">
              Diminta oleh <strong>{{ revisionRequesterLabel }}</strong>
              <span v-if="latestRevisionNotes"> — Alasan: <em>"{{ latestRevisionNotes }}"</em></span>
            </p>
          </div>
          <span class="badge badge-warning">Menunggu Perbaikan Pemohon</span>
        </div>

        <form v-if="canSubmitRevision" @submit.prevent="handleSubmitRevision" class="revision-form">
          <!-- Parameter Utama Tiket -->
          <div class="revision-grid">
            <div style="grid-column: span 2;">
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
              <input v-model.number="revisionForm.estimated_cost" type="number" min="0" step="1000" class="form-input" placeholder="0" />
            </div>

            <div v-else-if="ticket.procedure_type === 'pengadaan'">
              <label class="form-label">Total Estimasi Biaya (Otomatis dari Item)</label>
              <div class="form-input" style="background:var(--bg-page);font-weight:700;color:var(--color-primary);display:flex;align-items:center;">
                {{ formatRp(revisionForm.estimated_cost) }}
              </div>
            </div>

            <div style="grid-column: span 2;">
              <RoomSelectorField
                :unit-id="ticket.unit_id"
                v-model:room-id="revisionForm.room_id"
                v-model:is-custom-location="revisionForm.is_custom_location"
                v-model:location-name="revisionForm.location_name"
                :label="ticket.procedure_type === 'mutasi' ? 'Ruangan / Lokasi Asal' : 'Ruangan / Area Lokasi'"
                compact
              />
            </div>

            <div v-if="ticket.procedure_type === 'mutasi'" style="grid-column: span 2;" class="revision-mutasi-target">
              <div style="margin-bottom:0.75rem;">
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

            <div v-if="ticket.procedure_type !== 'mutasi' || revisionForm.specific_location" style="grid-column: span 2;">
              <label class="form-label">{{ ticket.procedure_type === 'pengadaan' ? 'Ruangan / Titik Tujuan Penerimaan' : 'Detail Titik Lokasi' }}</label>
              <input v-model="revisionForm.specific_location" type="text" class="form-input" maxlength="255" placeholder="Contoh: Lantai 2 Sayap Barat, Meja 12..." />
            </div>

            <!-- Khusus Perbaikan: Objek, Nama Barang, & Kode Inventaris -->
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
              <div v-if="revisionForm.target_object_category === 'barang_inventaris'" style="grid-column: span 2;">
                <label class="form-label">Kode Inventaris / Label Aset</label>
                <input v-model="revisionForm.inventory_code" type="text" class="form-input" maxlength="80" placeholder="Cth: INV-AC-2023-001 atau -" />
              </div>
            </template>

            <!-- Khusus Pemeliharaan: Mesin & Kode Inventaris -->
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

            <!-- Khusus Pemutihan: Tindakan Disposal & Estimasi Nilai Sisa -->
            <template v-if="ticket.procedure_type === 'pemutihan'">
              <div :style="revisionForm.disposal_action !== 'dijual' ? 'grid-column: span 2;' : ''">
                <label class="form-label">Tindakan Disposal</label>
                <SearchableSelect
                  v-model="revisionForm.disposal_action"
                  :options="disposalActionOptions"
                  :clearable="false"
                  placeholder="Pilih tindakan disposal..."
                  no-data-text="Tindakan tidak ditemukan"
                />
              </div>
              <div v-if="revisionForm.disposal_action === 'dijual'">
                <label class="form-label">Estimasi Nilai Sisa (Rp)</label>
                <input v-model.number="revisionForm.estimated_salvage_value" type="number" min="0" step="1000" class="form-input" placeholder="0" />
              </div>
              <div style="grid-column: span 2;">
                <label class="form-label">{{ revisionDisposalNotesLabel }}</label>
                <input v-model="revisionForm.disposal_destination_or_notes" type="text" class="form-input" maxlength="1000" :placeholder="revisionDisposalNotesPlaceholder" />
              </div>
            </template>
          </div>

          <!-- REVISI DAFTAR ITEM BELANJA (PENGADAAN) -->
          <div v-if="ticket.procedure_type === 'pengadaan'" class="revision-items-section">
            <div class="revision-section-header">
              <div>
                <h3 class="revision-section-title">🛒 Daftar Item Belanja (Revisi Qty, Harga, Spesifikasi, atau Tambah/Hapus)</h3>
                <p style="font-size:0.75rem;color:var(--text-muted);margin:0.2rem 0 0 0;">Sesuaikan jumlah atau barang sesuai catatan verifikator</p>
              </div>
              <button type="button" class="btn btn-outline btn-sm" @click="addRevisionItem">
                + Tambah Baris Barang
              </button>
            </div>
            <div class="table-wrapper">
              <table class="data-table revision-table">
                <thead>
                  <tr>
                    <th style="min-width:220px;">Nama Barang / Jasa & Spek <span style="color:var(--color-error);">*</span></th>
                    <th style="width:100px;">Jumlah <span style="color:var(--color-error);">*</span></th>
                    <th style="width:110px;">Satuan</th>
                    <th style="min-width:140px;text-align:right;">Harga Satuan (Rp)</th>
                    <th style="min-width:150px;text-align:right;">Subtotal (Rp)</th>
                    <th style="min-width:140px;">Catatan</th>
                    <th style="width:48px;text-align:center;"></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, idx) in revisionForm.items" :key="idx">
                    <td>
                      <input v-model="item.item_description" type="text" class="table-input" placeholder="Nama barang & spek" required />
                    </td>
                    <td>
                      <input v-model.number="item.quantity" type="number" min="1" class="table-input" @input="calcRevisionSubtotal(idx)" required />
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
                      <input v-model.number="item.estimated_unit_price" type="number" min="0" step="1000" class="table-input text-right" @input="calcRevisionSubtotal(idx)" placeholder="0" />
                    </td>
                    <td class="subtotal-cell text-right" style="font-weight:700;font-variant-numeric:tabular-nums;color:var(--color-primary);">
                      {{ formatRp(item.estimated_subtotal) }}
                    </td>
                    <td>
                      <input v-model="item.item_notes" type="text" class="table-input" placeholder="Catatan / varian" />
                    </td>
                    <td style="text-align:center;">
                      <button type="button" class="btn btn-icon btn-sm" style="color:var(--color-error);background:var(--color-error-bg);" @click="removeRevisionItem(idx)" :disabled="revisionForm.items.length === 1" title="Hapus baris">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                      </button>
                    </td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="4" style="text-align:right;font-weight:700;color:var(--text-secondary);padding:0.75rem 1rem;">
                      Total Estimasi Biaya Pengadaan:
                    </td>
                    <td style="text-align:right;font-weight:800;font-size:1.05rem;color:var(--color-primary);white-space:nowrap;padding:0.75rem 1rem;font-variant-numeric:tabular-nums;">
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
                <h3 class="revision-section-title">📦 Daftar Barang Inventaris yang Dimutasi</h3>
                <p style="font-size:0.75rem;color:var(--text-muted);margin:0.2rem 0 0 0;">Ubah rincian barang, jumlah, kondisi, atau tambah/hapus barang</p>
              </div>
              <button type="button" class="btn btn-outline btn-sm" @click="addRevisionItem">
                + Tambah Baris Barang
              </button>
            </div>
            <div class="table-wrapper">
              <table class="data-table revision-table">
                <thead>
                  <tr>
                    <th style="width:140px;">Kode Aset</th>
                    <th style="min-width:200px;">Nama Barang / Aset <span style="color:var(--color-error);">*</span></th>
                    <th style="width:100px;">Jumlah <span style="color:var(--color-error);">*</span></th>
                    <th style="width:140px;">Kondisi</th>
                    <th style="min-width:140px;">Catatan</th>
                    <th style="width:48px;text-align:center;"></th>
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
                      <input v-model.number="item.quantity" type="number" min="1" class="table-input" required />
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
                      <button type="button" class="btn btn-icon btn-sm" style="color:var(--color-error);background:var(--color-error-bg);" @click="removeRevisionItem(idx)" :disabled="revisionForm.items.length === 1" title="Hapus baris">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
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

          <!-- REVISI LAMPIRAN FOTO DOKUMENTASI (TAMBAH & HAPUS FOTO) -->
          <div class="revision-photos-section">
            <div class="revision-photos-head">
              <div>
                <h3 class="revision-photos-title">📸 Lampiran Foto Dokumentasi (Tambah &amp; Hapus Foto)</h3>
                <p class="revision-photos-subtitle">
                  Kelola foto lampiran sesuai catatan verifikator (maks. 5 foto, maks. 5MB per file JPG/PNG)
                </p>
              </div>
              <div>
                <label
                  class="btn btn-outline btn-sm revision-photo-upload-btn"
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
                  <span v-else>➕ Tambah Foto Baru</span>
                </label>
              </div>
            </div>

            <!-- Grid Foto Terlampir -->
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
                  <div class="revision-photo-overlay">🔍 Perbesar</div>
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
                    <span v-else>🗑️ Hapus</span>
                  </button>
                </div>
              </div>
            </div>

            <div v-else class="revision-no-photos">
              <p>Belum ada foto lampiran kondisi awal / usulan barang. Klik tombol <strong>"+ Tambah Foto Baru"</strong> di atas untuk mengunggah foto.</p>
            </div>
          </div>

          <!-- Action Buttons -->
          <div style="display:flex;justify-content:flex-end;align-items:center;gap:0.75rem;margin-top:0.5rem;padding-top:0.75rem;border-top:1px solid var(--color-warning-border);">
            <button type="button" class="btn btn-outline" @click="syncRevisionForm(ticket)" :disabled="isSubmittingRevision">
              ↺ Reset Perubahan
            </button>
            <button type="submit" class="btn btn-primary" :disabled="isSubmittingRevision">
              <span v-if="isSubmittingRevision" class="spinner-sm"></span>
              <span>📤 Simpan & Kirim Ulang Revisi</span>
            </button>
          </div>
        </form>
      </div>

      <div v-else-if="ticket.status === 'rejected' && (ticket.kd_notes || ticket.asp_notes)" class="card notice-banner notice-rejected" style="margin-bottom:1.25rem;">
        <h2 class="notice-title">❌ Tiket Ditolak</h2>
        <p class="notice-meta">
          Alasan penolakan: <strong>"{{ ticket.kd_notes || ticket.asp_notes }}"</strong>
        </p>
      </div>

      <!-- Main Content: 1 Kolom Penuh (Informasi Tiket, Daftar Item, Foto, Keputusan, & PO/BAST) -->
      <div class="detail-single-col">

          <!-- Detail Info -->
          <div class="card">
            <div class="card-header">
              <h2 style="font-size:0.95rem;font-weight:700;">📋 Informasi Tiket</h2>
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
                      style="font-size:0.68rem;"
                    >
                      {{ ticket.room.area_category === 'area_luar' ? '🌿 Area Luar / Selasar' : '🏢 Ruangan' }}{{ ticket.room.floor_level ? ` · ${ticket.room.floor_level}` : '' }}
                    </span>
                    <span v-else-if="ticket.is_custom_location" class="badge badge-warning" style="font-size:0.68rem;">
                      📍 Di Luar Terdaftar (Lain-lain)
                    </span>
                  </div>
                  <div v-if="ticket.specific_location && ticket.specific_location !== ticket.location_name" style="font-size:0.78rem;color:var(--text-muted);margin-top:2px;">
                    {{ ticket.procedure_type === 'pengadaan' ? 'Tujuan penerimaan: ' : 'Detail titik: ' }}{{ ticket.specific_location }}
                  </div>
                </dd>
              </div>

              <!-- Khusus Perbaikan: Kategori Objek -->
              <div v-if="ticket.procedure_type === 'perbaikan' && ticket.target_object_category" class="detail-row">
                <dt>Kategori Objek</dt>
                <dd>
                  <span class="badge badge-neutral" style="font-size:0.74rem;">
                    {{ ticket.target_object_category === 'barang_inventaris' ? '📦 Barang Inventaris / Alat' : '🏢 Fasilitas / Bangunan Ruangan' }}
                  </span>
                </dd>
              </div>

              <!-- Nama Barang / Fasilitas & Kode Inventaris -->
              <template v-if="showItemIdentityRows">
                <div class="detail-row">
                  <dt>{{ ticket.procedure_type === 'pemeliharaan' ? 'Fasilitas / Mesin' : 'Nama Barang' }}</dt>
                  <dd style="font-weight:600;">{{ ticket.item_name || '—' }}</dd>
                </div>
                <div class="detail-row">
                  <dt>{{ ticket.procedure_type === 'pemeliharaan' ? 'Kode Inventaris / Plat' : 'Kode Inventaris / Label' }}</dt>
                  <dd>
                    <code v-if="ticket.inventory_code && ticket.inventory_code !== '-'" class="inv-code-pill">
                      {{ ticket.inventory_code }}
                    </code>
                    <span v-else style="color:var(--text-muted);font-style:italic;">Belum diisi / Opsional (-)</span>
                  </dd>
                </div>
              </template>

              <!-- Khusus Pemeliharaan: Info Jadwal Preventif -->
              <div v-if="ticket.procedure_type === 'pemeliharaan' && preventiveMeta" class="detail-row">
                <dt>Jadwal Preventif</dt>
                <dd>
                  <span class="badge badge-info" style="font-size:0.73rem;">
                    🔄 Rutin Setiap {{ preventiveMeta.frequency_months }} Bulan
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
                <dd style="font-weight:700;color:var(--color-primary);">
                  {{ formatRp(ticket.estimated_cost || 0) }}
                  <span v-if="ticket.procedure_type === 'pengadaan'" style="font-size:0.75rem;font-weight:500;color:var(--text-muted);"> (Total Item)</span>
                </dd>
              </div>
              <div class="detail-row" v-if="ticket.actual_cost != null && Number(ticket.actual_cost) > 0">
                <dt>Biaya Aktual (Arsip)</dt>
                <dd style="font-weight:700;color:#047857;">{{ formatRp(ticket.actual_cost) }}</dd>
              </div>

              <!-- Mutasi specific -->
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
                        style="font-size:0.68rem;"
                      >
                        {{ targetRoomObj.area_category === 'area_luar' ? '🌿 Area Luar / Selasar' : '🏢 Ruangan' }}{{ targetRoomObj.floor_level ? ` · ${targetRoomObj.floor_level}` : '' }}
                      </span>
                      <span v-else-if="ticket.is_custom_target_location" class="badge badge-warning" style="font-size:0.68rem;">
                        📍 Di Luar Terdaftar (Lain-lain)
                      </span>
                    </div>
                  </dd>
                </div>
              </template>

              <!-- Pemutihan specific -->
              <template v-if="ticket.procedure_type === 'pemutihan'">
                <div class="detail-row">
                  <dt>Tindakan Disposal</dt>
                  <dd>
                    <span class="badge" :class="ticket.disposal_action === 'dijual' ? 'badge-success' : (ticket.disposal_action === 'dialihkan_disumbangkan' ? 'badge-info' : 'badge-error')" style="font-size:0.74rem;">
                      {{ formatDisposalAction(ticket.disposal_action) }}
                    </span>
                  </dd>
                </div>
                <div class="detail-row" v-if="ticket.disposal_action === 'dijual'">
                  <dt>Estimasi Nilai Sisa / Lelang</dt>
                  <dd style="font-weight: 700; color: #047857;">{{ formatRp(ticket.estimated_salvage_value || 0) }}</dd>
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
                    class="badge badge-neutral info-photo-count"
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
                        <div class="photo-hover-hint">🔍 Perbesar</div>
                      </button>
                      <button
                        v-if="canDeletePhoto(photo)"
                        type="button"
                        class="photo-delete-badge"
                        @click.stop="handleDeletePhoto(photo)"
                        :disabled="isDeletingPhotoId === photo.id"
                        title="Hapus foto ini"
                      >
                        ✕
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

          <!-- Items Table (Pengadaan / Mutasi) -->
          <!-- Items (Barang / Jasa) - Disembunyikan saat pemohon sedang aktif di mode formulir revisi di atas -->
          <div class="card" v-if="ticket.items?.length > 0 && !canSubmitRevision">
            <div class="card-header">
              <h2 style="font-size:0.95rem;font-weight:700;">{{ itemsTableTitle }}</h2>
            </div>
            <div class="table-wrapper detail-items-desktop">
              <table class="data-table">
                <thead>
                  <tr>
                    <th v-if="ticket.procedure_type === 'mutasi'">Kode Aset</th>
                    <th>{{ (ticket.procedure_type === 'mutasi' || ticket.procedure_type === 'pemutihan') ? 'Nama Barang / Aset' : 'Nama Barang / Jasa' }}</th>
                    <th>Jumlah</th>
                    <th>Satuan</th>
                    <th v-if="ticket.procedure_type === 'pengadaan'" style="text-align:right;min-width:140px;white-space:nowrap;">Harga Satuan</th>
                    <th v-if="ticket.procedure_type === 'pengadaan'" style="text-align:right;min-width:150px;white-space:nowrap;">Subtotal</th>
                    <th v-if="ticket.procedure_type === 'mutasi'">Kondisi</th>
                    <th>Catatan</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="item in ticket.items" :key="item.id">
                    <td v-if="ticket.procedure_type === 'mutasi'">
                      <code v-if="item.inventory_code && item.inventory_code !== '-'" class="inv-code-pill">{{ item.inventory_code }}</code>
                      <span v-else style="font-size:0.75rem;color:var(--text-muted);font-style:italic;">— (Opsional)</span>
                    </td>
                    <td style="font-weight:500;">{{ item.item_description }}</td>
                    <td>{{ item.quantity }}</td>
                    <td>{{ item.unit_metric }}</td>
                    <td v-if="ticket.procedure_type === 'pengadaan'" style="text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums;">{{ formatRp(item.estimated_unit_price) }}</td>
                    <td v-if="ticket.procedure_type === 'pengadaan'" style="text-align:right;white-space:nowrap;font-weight:700;font-variant-numeric:tabular-nums;">{{ formatRp(item.estimated_subtotal) }}</td>
                    <td v-if="ticket.procedure_type === 'mutasi'"><span class="badge" :class="item.condition_status === 'baik' ? 'badge-success' : 'badge-warning'">{{ formatConditionLabel(item.condition_status) }}</span></td>
                    <td style="color:var(--text-muted);">{{ item.item_notes || '—' }}</td>
                  </tr>
                </tbody>
                <tfoot v-if="ticket.procedure_type === 'pengadaan'">
                  <tr>
                    <td colspan="4" style="padding:0.75rem 1rem;font-weight:700;color:var(--text-secondary);text-align:right;">Total Estimasi</td>
                    <td style="padding:0.75rem 1rem;font-weight:800;color:var(--color-primary);text-align:right;white-space:nowrap;font-size:0.95rem;font-variant-numeric:tabular-nums;">{{ formatRp(ticket.estimated_cost) }}</td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <!-- Mobile Cards untuk Daftar Item Tiket -->
            <div class="detail-items-mobile">
              <div v-for="(item, idx) in ticket.items" :key="`dm-${item.id || idx}`" class="detail-item-card">
                <div class="dic-head">
                  <strong class="dic-title">{{ idx + 1 }}. {{ item.item_description }}</strong>
                  <span v-if="ticket.procedure_type === 'mutasi'" class="badge" :class="item.condition_status === 'baik' ? 'badge-success' : 'badge-warning'">
                    {{ formatConditionLabel(item.condition_status) }}
                  </span>
                </div>
                <div class="dic-meta">
                  <span>Jml: <strong>{{ item.quantity }} {{ item.unit_metric }}</strong></span>
                  <span v-if="ticket.procedure_type === 'mutasi'">
                    Kode Aset: <code>{{ item.inventory_code && item.inventory_code !== '-' ? item.inventory_code : '— (Opsional)' }}</code>
                  </span>
                </div>
                <div v-if="ticket.procedure_type === 'pengadaan'" class="dic-price-row">
                  <span>Harga: {{ formatRp(item.estimated_unit_price) }}</span>
                  <strong>Subtotal: {{ formatRp(item.estimated_subtotal) }}</strong>
                </div>
                <p v-if="item.item_notes" class="dic-notes">Catatan: {{ item.item_notes }}</p>
              </div>
              <div v-if="ticket.procedure_type === 'pengadaan'" class="dic-total-bar">
                <span>Total Estimasi</span>
                <strong>{{ formatRp(ticket.estimated_cost) }}</strong>
              </div>
            </div>
          </div>

          <!-- Sinkronisasi Rincian Penyesuaian di BAST (agar 100% selaras dengan modal BAST) -->
          <div class="card bast-sync-card" v-if="bastHasCustomDetails">
            <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;">
              <div>
                <h2 style="font-size:0.95rem;font-weight:700;">📜 Rincian Penyesuaian pada Berita Acara (BAST)</h2>
                <p style="font-size:0.74rem;color:var(--text-muted);margin:0.15rem 0 0 0;">
                  Data rincian khusus yang diperbarui saat penyusunan Berita Acara (digunakan pada PDF BA &amp; arsip akhir).
                </p>
              </div>
              <button type="button" class="btn btn-outline btn-xs" @click="openBastModal('detail')">
                👁 Detail BA
              </button>
            </div>
            <div v-if="bastDoc.location_override" class="bast-sync-loc">
              <span>📍 Lokasi di BA:</span>
              <strong>{{ bastDoc.location_override }}</strong>
            </div>
            <div v-if="Array.isArray(bastDoc.items_snapshot) && bastDoc.items_snapshot.length > 0">
              <div class="table-wrapper detail-items-desktop">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th style="width:130px;">Kode Inventaris</th>
                      <th>Nama &amp; Spesifikasi Barang (BA)</th>
                      <th style="width:110px;">Jumlah</th>
                      <th style="width:120px;">Kondisi</th>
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
                      <td>{{ row.quantity }} {{ row.unit_metric || 'Unit' }}</td>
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
                    <strong class="dic-title">{{ rIdx + 1 }}. {{ row.item_description }}</strong>
                    <span class="badge" :class="row.condition_status === 'baik' ? 'badge-success' : 'badge-warning'">
                      {{ formatConditionLabel(row.condition_status) }}
                    </span>
                  </div>
                  <div class="dic-meta">
                    <span>Jml: <strong>{{ row.quantity }} {{ row.unit_metric || 'Unit' }}</strong></span>
                    <span>Kode Inv: <code>{{ row.inventory_code || '-' }}</code></span>
                  </div>
                  <p v-if="row.item_notes" class="dic-notes">Catatan: {{ row.item_notes }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Photos Section: Dokumentasi Penyelesaian / Serah Terima (BAST) — View Only -->
          <div class="card" v-if="afterPhotos.length > 0 || isBastEligible">
            <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;">
              <div>
                <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                  <h2 style="font-size:0.95rem;font-weight:700;">📸 {{ photoSectionLabels.afterTitle }}</h2>
                  <span class="badge badge-sm" :class="afterPhotos.length >= 5 ? 'badge-success' : (afterPhotos.length > 0 ? 'badge-info' : 'badge-neutral')" style="font-size:0.72rem;">
                    {{ afterPhotos.length }}/5 Foto
                  </span>
                </div>
                <p style="font-size:0.75rem;color:var(--text-muted);margin:0.2rem 0 0 0;">
                  {{ photoSectionLabels.afterSub }}
                </p>
              </div>
              <span class="badge badge-neutral" style="font-size:0.72rem;" title="Pratinjau saja di halaman tiket">
                👁 View Only
              </span>
            </div>

            <!-- Grid Foto Sesudah / BAST (View-Only: hanya klik perbesar) -->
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
                  <div class="photo-hover-hint">🔍 Perbesar</div>
                </button>
              </div>
            </div>
            <div v-else class="empty-photo-box">
              <p>{{ photoSectionLabels.afterEmpty }}</p>
            </div>

            <!-- Keterangan singkat lokasi pengelolaan foto -->
            <p class="bast-photo-view-note">
              <span v-if="bastDoc?.status === 'signed_archived' || ticket?.status === 'signed_archived'">
                🔒 Hanya tampilan pratinjau. Dokumen BA sudah Arsip TTD sehingga foto hasil terkunci permanen.
              </span>
              <span v-else-if="canGenerateBast">
                ℹ️ Hanya tampilan pratinjau — tambah atau hapus foto hasil hanya dapat dilakukan lewat menu <strong>{{ bastDoc ? 'Detail / Edit' : 'Isi &amp; Terbitkan BA' }}</strong> di panel Dokumen PO &amp; BAST.
              </span>
              <span v-else>
                ℹ️ Hanya tampilan pratinjau — pengelolaan foto hasil dilakukan oleh Sarpras melalui Detail / Edit Berita Acara (BA).
              </span>
            </p>
          </div>

          <!-- Panel Keputusan Review ASP / Approval KD Sarpras -->
          <div v-if="canReviewAsp || canApproveKd" class="card decision-panel">
            <div class="decision-header">
              <div>
                <h2 class="decision-title">
                  {{ canReviewAsp ? '🔍 Keputusan Review ASP Wilayah' : '⚖️ Keputusan Approval KD Sarpras' }}
                </h2>
                <p class="decision-subtitle">
                  {{ canReviewAsp
                    ? 'Periksa kelengkapan informasi & kondisi lapangan. Setujui untuk meneruskan ke KD Sarpras, atau minta revisi / tolak dengan menyertakan alasan.'
                    : 'Tinjau pengajuan beserta estimasi biaya. Berikan persetujuan final, minta revisi ke pemohon, atau tolak pengajuan disertai alasan.' }}
                </p>
              </div>
              <span class="badge badge-warning">{{ canReviewAsp ? 'Tahap 1: Review ASP' : 'Tahap 2: Approval KD' }}</span>
            </div>

            <div class="decision-body">
              <label for="decisionNotes" class="form-label" style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                <span>Catatan / Alasan Keputusan</span>
                <span style="font-size:0.75rem;font-weight:500;color:var(--text-muted);">* Wajib diisi jika meminta revisi atau menolak tiket</span>
              </label>
              <textarea
                id="decisionNotes"
                ref="decisionNotesInput"
                v-model="decisionNotes"
                rows="3"
                class="form-input"
                :class="{ 'input-error': decisionError }"
                placeholder="Tuliskan catatan review, poin yang perlu direvisi, atau alasan penolakan tiket..."
                maxlength="500"
                @input="decisionError = ''"
              ></textarea>
              <p v-if="decisionError" class="decision-error">{{ decisionError }}</p>

              <div class="decision-actions">
                <button
                  type="button"
                  class="btn btn-success"
                  :disabled="isSubmittingDecision"
                  @click="submitDecision('approved')"
                >
                  <span v-if="isSubmittingDecision && activeDecision === 'approved'" class="spinner-sm"></span>
                  <span>{{ canReviewAsp ? '✅ Setujui & Teruskan ke KD' : '✅ Setujui Pengajuan (Approve)' }}</span>
                </button>
                <button
                  type="button"
                  class="btn btn-warning"
                  :disabled="isSubmittingDecision"
                  @click="submitDecision('revision_required')"
                >
                  <span v-if="isSubmittingDecision && activeDecision === 'revision_required'" class="spinner-sm"></span>
                  <span>✏️ Minta Revisi</span>
                </button>
                <button
                  type="button"
                  class="btn btn-danger"
                  :disabled="isSubmittingDecision"
                  @click="submitDecision('rejected')"
                >
                  <span v-if="isSubmittingDecision && activeDecision === 'rejected'" class="spinner-sm"></span>
                  <span>❌ Tolak Tiket</span>
                </button>
              </div>
            </div>
          </div>

          <!-- PO & BAST Info -->
          <div class="card" v-if="purchaseOrders.length > 0 || bastDoc || isBastEligible || canCreatePoForTicket">
            <div class="card-header">
              <div>
                <h2 style="font-size:0.95rem;font-weight:700;">📄 Dokumen PO & BAST</h2>
                <p style="font-size:0.72rem;color:var(--text-muted);margin-top:0.15rem;">Alur: Pengajuan ➔ PO ➔ BAST</p>
              </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:0.75rem;">
              <div v-if="purchaseOrders.length === 0 && canCreatePoForTicket" class="doc-item" style="flex-direction:column;align-items:stretch;gap:0.5rem;border-style:dashed;">
                <div>
                  <p style="font-weight:700;font-size:0.85rem;">Belum ada Purchase Order (PO)</p>
                  <p style="font-size:0.75rem;color:var(--text-muted);">Buat draf PO ke vendor untuk memulai proses pengadaan / pengerjaan.</p>
                </div>
                <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;justify-content:flex-start;">
                  <button
                    type="button"
                    class="btn btn-primary btn-sm"
                    @click="showCreatePoModal = true"
                  >
                    + Buat Draf PO
                  </button>
                </div>
              </div>
              <div v-for="po in purchaseOrders" :key="po.id" class="doc-item" style="flex-direction:column;align-items:stretch;gap:0.35rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                  <p style="font-weight:700;font-size:0.875rem;color:var(--text-primary);margin:0;">{{ po.po_number || `Draf PO #${po.id}` }}</p>
                  <span class="badge" :class="po.po_status === 'completed' || po.po_status === 'signed_archived' ? 'badge-success' : 'badge-warning'">{{ formatPoStatus(po.po_status) }}</span>
                </div>
                <div style="display:flex;align-items:center;gap:0.35rem;flex-wrap:wrap;font-size:0.78rem;color:var(--text-secondary);margin:0;">
                  <span>{{ po.vendor_name_snapshot || po.vendor?.name || '—' }}</span>
                  <span
                    v-if="po.is_new_vendor_proposal"
                    class="po-badge-v-proposal"
                    :title="po.proposed_vendor_specialty ? `Usulan Rekanan Baru — Spesialisasi: ${po.proposed_vendor_specialty}` : 'Usulan Rekanan Baru'"
                  >
                    🆕 Usulan Baru
                  </span>
                  <span
                    v-else-if="po.is_incidental_vendor"
                    class="po-badge-v-incidental"
                    title="Toko Insidental / Nota Kontan"
                  >
                    🛒 Insidental
                  </span>
                  <span
                    v-else-if="po.vendor_id || po.vendor"
                    class="po-badge-v-master"
                    title="Vendor Terdaftar (Master)"
                  >
                    🏢 Master
                  </span>
                </div>
                <div v-if="po.is_new_vendor_proposal && po.proposed_vendor_specialty" style="font-size:0.72rem;color:var(--color-warning);margin:0;">
                  🎯 <em>Spesialisasi: {{ po.proposed_vendor_specialty }}</em>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;margin-top:0.2rem;">
                  <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                    <span style="font-size:0.84rem;font-weight:700;color:var(--color-primary);white-space:nowrap;">{{ formatRp(po.grand_total) }}</span>
                    <span v-if="po.ppn_amount > 0 || po.ppn_percent > 0" class="badge badge-neutral" style="font-size:0.68rem;padding:0.1rem 0.35rem;" title="Sudah termasuk PPN">
                      PPN {{ po.ppn_percent > 0 ? `${Number(po.ppn_percent)}%` : 'Ada' }}
                    </span>
                  </div>
                  <div style="display:flex;align-items:center;gap:0.35rem;flex-wrap:wrap;">
                    <button
                      v-if="canIssuePo && po.po_status === 'draft'"
                      type="button"
                      class="btn btn-primary btn-xs"
                      @click="issuePoNumber(po)"
                      :disabled="issuingPoId === po.id"
                    >
                      {{ issuingPoId === po.id ? 'Proses...' : '✓ Terbitkan' }}
                    </button>
                    <button
                      v-if="canUploadScan && po.po_number && po.po_status !== 'signed_archived'"
                      type="button"
                      class="btn btn-success btn-xs"
                      @click="openScanModal('po', po)"
                      title="Upload Scan TTD PO"
                    >
                      📤 Upload
                    </button>
                    <button
                      v-if="po.scan_document_path"
                      type="button"
                      class="btn btn-info btn-xs"
                      @click="downloadPoScan(po)"
                      :disabled="downloadingDocId === `po-scan-${po.id}`"
                      title="Cek & unduh berkas scan fisik PO bertanda tangan"
                    >
                      {{ downloadingDocId === `po-scan-${po.id}` ? '...' : '📄 Cek Scan' }}
                    </button>
                    <button
                      v-if="po.po_status !== 'rejected' && !(po.po_status === 'signed_archived' && po.scan_document_path)"
                      class="btn btn-pdf btn-xs"
                      @click="downloadPoPdf(po)"
                      :disabled="downloadingDocId === `po-${po.id}`"
                      title="Unduh PDF PO"
                    >
                      {{ downloadingDocId === `po-${po.id}` ? '...' : '⬇ PDF' }}
                    </button>
                    <button
                      v-if="canManagePoDraft && po.po_status === 'draft'"
                      type="button"
                      class="btn btn-outline btn-xs btn-table-delete"
                      @click="deleteDraftPo(po)"
                      :disabled="deletingPoId === po.id"
                      title="Hapus Draf PO"
                    >
                      <span v-if="deletingPoId === po.id" class="spinner-sm" style="width:12px;height:12px;margin-right:0;"></span>
                      <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:13px;height:13px;">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                        <path d="M10 11v6M14 11v6"/>
                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                      </svg>
                    </button>
                  </div>
                </div>
              </div>
              <div v-if="purchaseOrders.length > 0 && canCreatePoForTicket" style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;justify-content:flex-start;">
                <button
                  type="button"
                  class="btn btn-outline btn-sm"
                  @click="showCreatePoModal = true"
                >
                  + Buat Draf PO
                </button>
              </div>
              <div v-if="bastDoc" class="doc-item" style="flex-direction:column;align-items:stretch;gap:0.55rem;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                  <div>
                    <p style="font-weight:700;font-size:0.875rem;">{{ bastCategoryMeta.shortTitle }}</p>
                    <p style="font-size:0.78rem;color:var(--text-muted);">{{ formatDateOnly(bastDoc.handover_date) }}</p>
                  </div>
                  <span class="badge" :class="bastDoc.status === 'signed_archived' ? 'badge-success' : 'badge-warning'">
                    {{ formatBastStatusLabel(bastDoc.status) }}
                  </span>
                </div>
                <div style="font-size:0.76rem;color:var(--text-secondary);background:var(--bg-page);border:1px solid var(--border-color);border-radius:6px;padding:0.45rem 0.6rem;display:flex;flex-direction:column;gap:0.2rem;">
                  <div v-if="bastDoc.bast_type !== 'pemutihan'" style="display:flex;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                    <span>Pelaksana: <strong>{{ bastDoc.executor_or_vendor_name || 'Tim Internal Sarpras' }}</strong></span>
                    <strong style="color:var(--color-primary);">{{ formatRp(bastDoc.actual_cost) }}</strong>
                  </div>
                  <div v-else style="display:flex;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                    <span v-if="bastDoc.disposal_recipient">Pihak/Lokasi: <strong>{{ bastDoc.disposal_recipient }}</strong></span>
                    <strong v-if="Number(bastDoc.actual_salvage_value || 0) > 0" style="color:var(--color-success, #15803d);">{{ formatRp(bastDoc.actual_salvage_value) }}</strong>
                  </div>
                  <div v-if="bastDoc.result_status" style="color:var(--text-muted);">
                    Hasil: <strong>{{ bastDoc.result_status }}</strong>
                  </div>
                  <div v-if="bastDoc.work_details" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" :title="bastDoc.work_details">
                    {{ bastDoc.work_details }}
                  </div>
                </div>
                <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;justify-content:flex-start;">
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    @click="openBastModal('detail')"
                    title="Lihat rincian &amp; foto Berita Acara (Read-Only)"
                  >
                    👁 Detail
                  </button>
                  <button
                    v-if="canGenerateBast && bastDoc.status !== 'signed_archived'"
                    type="button"
                    class="btn btn-outline btn-sm"
                    @click="openBastModal('edit')"
                    title="Isi atau ubah rincian &amp; foto Berita Acara"
                  >
                    ✏️ Edit
                  </button>
                  <button
                    v-if="canUploadScan && bastDoc.status !== 'signed_archived'"
                    type="button"
                    class="btn btn-success btn-sm"
                    @click="openScanModal('bast', bastDoc)"
                    title="Upload Scan TTD BAST"
                  >
                    📤 Upload
                  </button>
                  <button
                    v-if="bastDoc.scan_document_path"
                    type="button"
                    class="btn btn-info btn-sm"
                    @click="downloadBastScan"
                    :disabled="downloadingDocId === 'bast-scan'"
                    title="Unduh berkas scan fisik BAST bertanda tangan"
                  >
                    {{ downloadingDocId === 'bast-scan' ? '...' : '📄 Cek Scan' }}
                  </button>
                  <button
                    v-if="!(bastDoc.status === 'signed_archived' && bastDoc.scan_document_path)"
                    class="btn btn-pdf btn-sm"
                    @click="downloadBastPdf"
                    :disabled="downloadingDocId === 'bast'"
                    title="Unduh PDF Berita Acara"
                  >
                    {{ downloadingDocId === 'bast' ? '...' : '⬇ PDF' }}
                  </button>
                </div>
              </div>
              <div v-else-if="isBastEligible" class="doc-item" style="flex-direction:column;align-items:stretch;gap:0.5rem;">
                <div>
                  <p style="font-weight:700;font-size:0.875rem;">{{ bastCategoryMeta.shortTitle }}</p>
                  <p style="font-size:0.78rem;color:var(--text-muted);">
                    {{ canGenerateBast ? 'Isi rincian pengerjaan, realisasi biaya, &amp; foto hasil untuk menerbitkan BA sebelum mengunduh PDF resmi.' : 'Menunggu pengelola Sarpras mengisi dan menerbitkan Berita Acara sebelum PDF resmi dapat diunduh.' }}
                  </p>
                </div>
                <div v-if="canGenerateBast" style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;justify-content:flex-start;">
                  <button class="btn btn-primary btn-sm" @click="openBastModal('edit')">
                    📝 Isi &amp; Terbitkan BA
                  </button>
                </div>
              </div>
            </div>
          </div>
      </div>
    </div>

    <!-- Photo Lightbox Modal -->
    <div v-if="previewPhoto" class="photo-lightbox-overlay">
      <div class="photo-lightbox-card">
        <div class="photo-lightbox-head">
          <span style="font-weight:700;font-size:0.9rem;">
            📸 {{ isAfterPhoto(previewPhoto) ? `${photoSectionLabels.afterTitle} (BAST)` : photoSectionLabels.beforeTitle }}
          </span>
          <div style="display:flex;gap:0.5rem;align-items:center;">
            <a
              :href="getPhotoSrc(previewPhoto)"
              :download="`foto-tiket-${ticket?.id}-${previewPhoto.id}.jpg`"
              class="btn btn-outline btn-sm"
            >
              ⬇ Unduh
            </a>
            <button type="button" class="btn btn-ghost btn-sm" @click="previewPhoto = null">✕ Tutup</button>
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

    <!-- Pop-Up Modal: SLO, Tracking Persetujuan & Riwayat Perubahan Tiket -->
    <div
      v-if="showMonitoringModal && ticket"
      class="monitoring-modal-overlay"
      role="dialog"
      aria-modal="true"
      aria-labelledby="monitoring-modal-title"
    >
      <div class="monitoring-modal-card">
        <!-- Modal Header -->
        <div class="monitoring-modal-head">
          <div class="monitoring-modal-title-wrap">
            <h2 id="monitoring-modal-title" class="monitoring-modal-title">📊 SLO, Tracking &amp; Riwayat Tiket</h2>
            <p class="monitoring-modal-subtitle">
              #{{ String(ticket.id).padStart(4, '0') }} · {{ ticket.title }}
            </p>
          </div>
          <div class="monitoring-modal-head-right">
            <span v-if="ticket.submitted_at" :class="['slo-status-pill', sloStatusClass]">{{ sloStatusLabel }}</span>
            <button type="button" class="btn btn-ghost btn-sm" @click="closeMonitoringModal" aria-label="Tutup modal monitoring">✕ Tutup</button>
          </div>
        </div>

        <!-- Tab Navigation -->
        <div class="monitoring-modal-tabs">
          <button
            type="button"
            class="monitoring-tab-btn"
            :class="{ active: monitoringTab === 'all' }"
            @click="monitoringTab = 'all'"
          >
            Semua Bagian
          </button>
          <button
            type="button"
            class="monitoring-tab-btn"
            :class="{ active: monitoringTab === 'tracking_slo' }"
            @click="monitoringTab = 'tracking_slo'"
          >
            ⏱️ Tracking &amp; SLO
          </button>
          <button
            type="button"
            class="monitoring-tab-btn"
            :class="{ active: monitoringTab === 'history' }"
            @click="monitoringTab = 'history'"
          >
            <span>🕐 Riwayat Perubahan</span>
            <span class="monitoring-tab-count">{{ timeline.length }}</span>
          </button>
        </div>

        <!-- Modal Body (Scrollable) -->
        <div class="monitoring-modal-body">
          <!-- 1. Tracking Persetujuan -->
          <section v-if="monitoringTab === 'all' || monitoringTab === 'tracking_slo'" class="monitoring-section">
            <div class="monitoring-section-head">
              <h3 class="monitoring-section-title">✅ Tracking Persetujuan</h3>
              <span class="badge badge-info">{{ formatRouting(ticket.routing_path) }}</span>
            </div>
            <div class="approval-steps monitoring-approval-grid">
              <!-- ASP Review -->
              <div class="approval-step" :class="aspStepClass">
                <div class="approval-step-icon">
                  <svg v-if="ticket.asp_approval_status === 'approved'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                  <svg v-else-if="ticket.asp_approval_status === 'rejected'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  <svg v-else-if="ticket.asp_approval_status === 'bypass'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                  <span v-else style="font-size:0.7rem;font-weight:700;">ASP</span>
                </div>
                <div class="approval-step-info">
                  <p class="approval-step-title">Review ASP Wilayah</p>
                  <p class="approval-step-status">{{ formatApprovalStatus(ticket.asp_approval_status) }}</p>
                  <p v-if="ticket.asp_approval_at" class="approval-step-date">{{ formatDate(ticket.asp_approval_at) }}</p>
                  <p v-if="ticket.asp_notes" class="approval-step-notes">{{ ticket.asp_notes }}</p>
                </div>
              </div>

              <!-- KD Approval -->
              <div class="approval-step" :class="kdStepClass">
                <div class="approval-step-icon">
                  <svg v-if="ticket.kd_approval_status === 'approved'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                  <svg v-else-if="ticket.kd_approval_status === 'rejected'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                  <span v-else style="font-size:0.7rem;font-weight:700;">KD</span>
                </div>
                <div class="approval-step-info">
                  <p class="approval-step-title">Approval KD Sarpras</p>
                  <p class="approval-step-status">{{ formatApprovalStatus(ticket.kd_approval_status) }}</p>
                  <p v-if="ticket.kd_approval_at" class="approval-step-date">{{ formatDate(ticket.kd_approval_at) }}</p>
                  <p v-if="ticket.kd_notes" class="approval-step-notes">{{ ticket.kd_notes }}</p>
                </div>
              </div>
            </div>
          </section>

          <!-- 2. SLO Tracking (Hand-Off Based) -->
          <section v-if="monitoringTab === 'all' || monitoringTab === 'tracking_slo'" class="monitoring-section slo-tracking-card">
            <div class="monitoring-section-head">
              <h3 class="monitoring-section-title">⏱️ SLO Tracking</h3>
              <span v-if="ticket.submitted_at" :class="['slo-status-pill', sloStatusClass]">{{ sloStatusLabel }}</span>
            </div>
            <div v-if="ticket.submitted_at" class="slo-body" style="padding:0;">
              <div class="slo-row" v-if="sloMeta.stageLabel">
                <span class="slo-lbl">Tangan / Tahap</span>
                <span class="slo-val" :style="sloMeta.isRevision ? 'color:#6d28d9;' : ''">{{ sloMeta.stageLabel }}</span>
              </div>
              <div class="slo-row">
                <span class="slo-lbl">Target Tahap Ini</span>
                <span class="slo-val">{{ ticket.slo_target_hours ? `${formatHoursCompact(ticket.slo_target_hours)} (${ticket.slo_target_hours} Jam)` : '—' }}</span>
              </div>
              <div class="slo-row">
                <span class="slo-lbl">Mulai Tangan Ini</span>
                <span class="slo-val">{{ formatDatetime(ticket.slo_started_at || ticket.submitted_at) }}</span>
              </div>
              <div class="slo-row" v-if="ticket.slo_deadline_at && !ticket.kd_decision_at && ['submitted_to_asp','submitted_to_kd','revision_required'].includes(ticket.status)">
                <span class="slo-lbl">Batas Waktu</span>
                <span class="slo-val" :style="sloStatusClass === 'slo-breached' ? 'color:#dc2626;font-weight:700;' : (sloMeta.isRevision ? 'color:#6d28d9;font-weight:700;' : '')">
                  {{ formatDatetime(ticket.slo_deadline_at) }}
                  <span v-if="sloRemainingLabel" style="font-size:0.75rem;margin-left:0.35rem;font-weight:700;" :style="sloStatusClass === 'slo-breached' ? 'color:#dc2626;' : (sloMeta.isRevision ? 'color:#6d28d9;' : 'color:#15803d;')">
                    ({{ sloRemainingLabel }})
                  </span>
                </span>
              </div>
              <div class="slo-row" v-if="ticket.kd_decision_at">
                <span class="slo-lbl">Keputusan KD</span>
                <span class="slo-val">{{ formatDatetime(ticket.kd_decision_at) }}</span>
              </div>
              <!-- Progress bar (untuk tiket yang belum final) -->
              <div class="slo-progress-wrap" v-if="ticket.slo_target_hours && !ticket.kd_decision_at && ['submitted_to_asp','submitted_to_kd','revision_required'].includes(ticket.status)">
                <div class="slo-progress-bar">
                  <div
                    class="slo-progress-fill"
                    :style="{ width: sloProgressPct + '%', background: sloProgressColor }"
                  ></div>
                </div>
                <span class="slo-progress-pct">{{ sloProgressPct }}%</span>
              </div>
              <!-- Final state -->
              <div v-if="!['submitted_to_asp','submitted_to_kd','revision_required'].includes(ticket.status) && ticket.slo_status === 'met_sla'" class="slo-final slo-final-met">
                ✅ Diselesaikan Tepat Waktu
              </div>
              <div v-else-if="!['submitted_to_asp','submitted_to_kd','revision_required'].includes(ticket.status) && ticket.slo_status === 'breached_sla'" class="slo-final slo-final-breach">
                ⚠️ Melewati Batas SLO
              </div>

              <!-- Riwayat Clock Per Perpindahan Tangan -->
              <div v-if="ticket.slo_stages && ticket.slo_stages.length > 0" class="slo-stages-box">
                <div class="slo-stages-title">Riwayat Perpindahan Tangan</div>
                <div v-for="st in ticket.slo_stages" :key="st.id" class="slo-stage-item">
                  <div class="slo-stage-left">
                    <span class="slo-stage-name">{{ formatStageName(st.stage_key) }}</span>
                    <span class="slo-stage-meta">{{ st.holder_user?.name || st.holder_role }} • Target {{ formatHoursCompact(st.target_hours) }}</span>
                  </div>
                  <span
                    class="slo-stage-pill"
                    :class="st.outcome === 'active' ? 'pill-active' : (st.outcome === 'breached_sla' ? 'pill-breached' : 'pill-met')"
                  >
                    {{ st.outcome === 'active' ? 'Berjalan' : (st.outcome === 'breached_sla' ? '⚠ Terlewat' : '✓ Tepat') }}
                  </span>
                </div>
              </div>
            </div>
            <p v-else class="monitoring-empty-note">Tiket ini belum memiliki catatan waktu SLO pengajuan.</p>
          </section>

          <!-- 3. Riwayat Perubahan & Aktivitas Tiket -->
          <section v-if="monitoringTab === 'all' || monitoringTab === 'history'" class="monitoring-section">
            <div class="monitoring-section-head">
              <div>
                <h3 class="monitoring-section-title">🕐 Riwayat Perubahan Tiket</h3>
                <p class="monitoring-section-desc">Kronologi perubahan status &amp; aktivitas lintas peran</p>
              </div>
              <span v-if="timeline.length > 0" class="timeline-count-badge">{{ timeline.length }} Aktivitas</span>
            </div>
            <div v-if="timeline.length === 0" style="text-align:center;padding:1.25rem;color:var(--text-muted);">
              <p>Belum ada riwayat perubahan tiket.</p>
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
                    <span class="timeline-date">{{ formatDate(log.created_at) }}</span>
                  </div>

                  <p class="timeline-action">{{ log.description }}</p>

                  <div v-if="log.status_from || log.status_to" class="timeline-transition">
                    <span v-if="log.status_from" class="timeline-status-chip chip-from">
                      {{ formatTimelineStatus(log.status_from) }}
                    </span>
                    <span v-if="log.status_from && log.status_to" class="timeline-arrow">➔</span>
                    <span v-if="log.status_to" class="timeline-status-chip chip-to">
                      {{ formatTimelineStatus(log.status_to) }}
                    </span>
                  </div>

                  <blockquote v-if="log.notes" class="timeline-notes">
                    “{{ log.notes }}”
                  </blockquote>

                  <div v-if="log.slo_outcome" class="timeline-slo-row">
                    <span :class="log.slo_outcome === 'breached_sla' ? 'timeline-slo-breached' : 'timeline-slo-met'">
                      {{ log.slo_outcome === 'breached_sla' ? '⚠ Terlewat SLO' : '✓ Tepat Waktu SLO' }}
                    </span>
                    <span v-if="log.slo_stage_key" class="timeline-slo-stage">
                      ({{ formatStageName(log.slo_stage_key) }})
                    </span>
                  </div>
                </div>
              </li>
            </ol>
          </section>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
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
  { value: 'rendah', label: '🟢 Rendah (Tidak mendesak)', keywords: 'rendah hijau' },
  { value: 'sedang', label: '🟡 Sedang (Standar operasional)', keywords: 'sedang kuning' },
  { value: 'tinggi_darurat', label: '🔴 Tinggi / Darurat (Mendesak)', keywords: 'tinggi darurat merah' },
];
const targetObjectCategoryOptions = [
  { value: 'fasilitas_ruangan', label: '🏢 Fasilitas / Bangunan Ruangan', keywords: 'fasilitas ruangan bangunan' },
  { value: 'barang_inventaris', label: '📦 Barang Inventaris / Alat', keywords: 'barang inventaris alat' },
];
const disposalActionOptions = [
  { value: 'dimusnahkan', label: '🗑️ Dimusnahkan / Dibuang', keywords: 'musnah buang' },
  { value: 'dijual', label: '💰 Dijual / Lelang', keywords: 'jual lelang' },
  { value: 'dialihkan_disumbangkan', label: '🤝 Dialihkan / Disumbangkan', keywords: 'alih sumbang' },
];
const itemMetricOptions = ['Unit', 'Pcs', 'Set', 'Buah', 'Meter', 'Kg', 'Rim', 'Pak'];
const mutationConditionOptions = [
  { value: 'baik', label: '✅ Baik' },
  { value: 'rusak_ringan', label: '⚠️ Rusak Ringan' },
  { value: 'rusak_berat', label: '❌ Rusak Berat' },
  { value: 'afkir', label: '🗑️ Afkir' },
];

const router = useRouter();
const route = useRoute();
const ticketStore = useTicketStore();
const authStore = useAuthStore();
const toast = useToast();
const { confirm } = useConfirm();

const ticket = ref(null);
const timeline = ref([]);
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
const showMonitoringModal = ref(false);
const monitoringTab = ref('all');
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
  dimusnahkan: '🗑️ Dimusnahkan / Dibuang',
  dijual: '💰 Dijual / Dilelang',
  dialihkan_disumbangkan: '🤝 Dialihkan / Disumbangkan',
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
        beforeSub: 'Dokumentasi spesifikasi, brosur, atau foto referensi barang yang diusulkan saat pengajuan.',
        beforeEmpty: 'Belum ada foto usulan / referensi barang.',
        afterTitle: 'Foto Fisik Barang Tiba (Serah Terima BAST)',
        afterSub: 'Dokumentasi fisik barang yang telah tiba dan diserahterimakan di lokasi (otomatis masuk dokumen BAST).',
        afterEmpty: 'Belum ada foto fisik barang tiba.',
        afterBtn: '📦 + Foto Barang Tiba (BAST)',
      };
    case 'perbaikan':
      return {
        beforeTitle: 'Foto Kondisi Kerusakan (Sebelum)',
        beforeSub: 'Dokumentasi awal kerusakan sarana/prasarana yang dilaporkan saat pengajuan.',
        beforeEmpty: 'Belum ada foto kondisi kerusakan awal.',
        afterTitle: 'Foto Hasil Perbaikan (Sesudah / BAST)',
        afterSub: 'Dokumentasi kondisi fisik setelah selesai diperbaiki (otomatis masuk dokumen BAST).',
        afterEmpty: 'Belum ada foto hasil perbaikan.',
        afterBtn: '🔧 + Foto Selesai (BAST)',
      };
    case 'pemeliharaan':
      return {
        beforeTitle: 'Foto Kondisi Awal (Sebelum Servis)',
        beforeSub: 'Dokumentasi kondisi fisik aset sebelum dilakukan servis atau pemeliharaan berkala.',
        beforeEmpty: 'Belum ada foto kondisi awal aset.',
        afterTitle: 'Foto Hasil Pemeliharaan (Sesudah Servis / BAST)',
        afterSub: 'Dokumentasi fisik aset setelah selesai diservis/dipelihara (otomatis masuk dokumen BAST).',
        afterEmpty: 'Belum ada foto hasil pemeliharaan.',
        afterBtn: '⚙️ + Foto Selesai Servis (BAST)',
      };
    case 'mutasi':
      return {
        beforeTitle: 'Foto Aset di Unit Asal (Sebelum Pindah)',
        beforeSub: 'Dokumentasi kondisi fisik aset sebelum dipindahkan dari unit/ruang asal.',
        beforeEmpty: 'Belum ada foto aset di unit asal.',
        afterTitle: 'Foto Aset Tiba di Unit Tujuan (BAST)',
        afterSub: 'Dokumentasi kondisi fisik aset setelah diterima di unit tujuan (otomatis masuk dokumen BAST).',
        afterEmpty: 'Belum ada foto aset di unit tujuan.',
        afterBtn: '🚚 + Foto Aset Tiba (BAST)',
      };
    case 'pemutihan':
      return {
        beforeTitle: 'Foto Kondisi Aset yang Diusulkan (Afkir)',
        beforeSub: 'Dokumentasi fisik aset rusak/usang yang diusulkan untuk dihapusbukukan.',
        beforeEmpty: 'Belum ada foto kondisi aset yang diusulkan.',
        afterTitle: 'Foto Pelaksanaan Pemutihan (BAST)',
        afterSub: 'Dokumentasi fisik pelaksanaan pelepasan/pemusnahan/penjualan aset (otomatis masuk dokumen BAST).',
        afterEmpty: 'Belum ada foto pelaksanaan pemutihan.',
        afterBtn: '📋 + Foto Pelaksanaan (BAST)',
      };
    default:
      return {
        beforeTitle: 'Foto Kondisi Awal (Sebelum)',
        beforeSub: 'Dokumentasi kondisi fisik awal saat pengajuan tiket.',
        beforeEmpty: 'Belum ada foto kondisi awal.',
        afterTitle: 'Foto Selesai Pengerjaan (Sesudah / BAST)',
        afterSub: 'Dokumentasi fisik serah terima hasil pekerjaan/barang (otomatis masuk dokumen BAST).',
        afterEmpty: 'Belum ada foto serah terima fisik.',
        afterBtn: '📷 + Foto Selesai (BAST)',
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
  return 'Verifikator';
});

const latestRevisionNotes = computed(() => {
  if (!ticket.value) return '';
  if (ticket.value.kd_approval_status === 'revision_required') return ticket.value.kd_notes || '';
  return ticket.value.asp_notes || ticket.value.kd_notes || '';
});

// Reset nilai sisa jika tindakan disposal revisi bukan dijual
watch(() => revisionForm.value.disposal_action, (newAction) => {
  if (newAction !== 'dijual') {
    revisionForm.value.estimated_salvage_value = 0;
  }
});

const revisionDisposalNotesLabel = computed(() => {
  if (revisionForm.value.disposal_action === 'dialihkan_disumbangkan') {
    return 'Lembaga / Pihak Penerima Sumbangan (Hibah)';
  }
  if (revisionForm.value.disposal_action === 'dijual') {
    return 'Calon Pembeli / Penampung Lelang & Catatan';
  }
  return 'Lokasi Pemusnahan / Saluran / Catatan Tambahan';
});

const revisionDisposalNotesPlaceholder = computed(() => {
  if (revisionForm.value.disposal_action === 'dialihkan_disumbangkan') {
    return 'Contoh: Panti Asuhan Kasih Mandiri, PIC penanggung jawab...';
  }
  if (revisionForm.value.disposal_action === 'dijual') {
    return 'Contoh: Pengepul besi tua rekanan, sistem lelang...';
  }
  return 'Contoh: Dihancurkan dan dibuang ke TPS / dibakar...';
});

function defaultRevisionItem(procType) {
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
  revisionForm.value.items.push(defaultRevisionItem(ticket.value?.procedure_type));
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
    : (isItemProcedure ? [defaultRevisionItem(t.procedure_type)] : []);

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
    message: `Apakah Anda yakin ingin menghapus tiket "${ticket.value.title}"? Seluruh berkas lampiran dan riwayat audit tiket ini akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.`,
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

function openMonitoringModal(tab = 'all') {
  monitoringTab.value = tab;
  showMonitoringModal.value = true;
}

function closeMonitoringModal() {
  showMonitoringModal.value = false;
}

watch(() => route.params.id, () => {
  showMonitoringModal.value = false;
  monitoringTab.value = 'all';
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
        ? 'Review ASP selesai — tiket diteruskan ke meja KD Sarpras.'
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

  // Validasi daftar item jika pengadaan / mutasi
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
    toast.error('Silakan pilih Ruangan Terdaftar atau aktifkan opsi Di Luar Terdaftar (Lain-lain).');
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
        toast.error('Silakan pilih Ruangan Tujuan Terdaftar atau aktifkan opsi Di Luar Terdaftar.');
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
    message: `Apakah Anda yakin ingin menghapus foto "${photo.caption || (isAfter ? 'Foto Serah Terima' : formatPhotoType(photo.photo_type))}"? Tindakan ini akan menghapus foto dari berkas tiket.`,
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
    toast.error(`Maksimal 5 foto untuk tahap kondisi awal / usulan barang. Saat ini sudah ada ${currentCount} foto.`);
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
    toast.success('Berkas scan bertanda tangan berhasil diunggah & diarsipkan.');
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

// Formatters
const itemsTableTitle = computed(() => {
  const pt = ticket.value?.procedure_type;
  if (pt === 'pengadaan') return '🛒 Daftar Item Belanja';
  if (pt === 'mutasi') return '📦 Daftar Aset / Inventaris Mutasi';
  if (pt === 'pemutihan') return '🗑️ Daftar Aset / Inventaris Dihapus';
  return '📦 Daftar Barang / Jasa';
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
  return '#22c55e';
});
const formatRp = (v) => v != null ? 'Rp ' + Number(v).toLocaleString('id-ID') : 'Rp 0';
const formatType = (t) => ({ perbaikan:'Perbaikan', pengadaan:'Pengadaan', mutasi:'Mutasi', pemutihan:'Pemutihan', pemeliharaan:'Pemeliharaan' }[t] || t);
const formatUrgency = (u) => ({ rendah:'Rendah', sedang:'Sedang', tinggi_darurat:'Darurat' }[u] || u);
const urgencyBadge = (u) => ({ rendah:'badge-info', sedang:'badge-warning', tinggi_darurat:'badge-error' }[u] || 'badge-neutral');
const typeBadge = () => 'badge-neutral';
const formatStatus = (s) => ({ submitted_to_asp:'Menunggu ASP', submitted_to_kd:'Menunggu KD', revision_required:'Perlu Revisi', approved:'Disetujui', in_progress:'Diproses', signed_archived:'Selesai', completed:'Selesai', rejected:'Ditolak' }[s] || s);
const statusBadge = (s) => ({ approved:'badge-success', completed:'badge-success', signed_archived:'badge-success', rejected:'badge-error', revision_required:'badge-warning', submitted_to_asp:'badge-info', submitted_to_kd:'badge-info', in_progress:'badge-info' }[s] || 'badge-neutral');
const formatRouting = (r) => ({ jalur_1_sekolah:'Jalur 1 — Via ASP', jalur_2_kantor_pusat:'Jalur 2 — Kantor Pusat', jalur_3_temuan_asp:'Jalur 3 — Temuan ASP', jalur_4_direct_kd:'Jalur 4 — Direct KD' }[r] || r || '—');
const formatApprovalStatus = (s) => ({ pending:'⏳ Menunggu', approved:'✅ Disetujui', revision_required:'✏️ Perlu Revisi', rejected:'❌ Ditolak', bypass:'⏭️ Bypass' }[s] || s);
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
.detail-header-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 1rem;
}
.detail-header-main {
  min-width: 0;
  flex: 1;
}
.detail-header-status {
  text-align: right;
  flex-shrink: 0;
}
.detail-status-label,
.detail-routing-label {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-muted);
}
.detail-status-label {
  display: block;
  margin-bottom: 0.375rem;
}
.detail-routing-label::after {
  content: ':';
}
.detail-status-badge {
  font-size: 0.875rem;
  padding: 0.375rem 1rem;
}
.header-routing-bar {
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid var(--border-color);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
}
.header-routing-left {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}
.header-monitoring-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}
.btn-monitoring-trigger {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-weight: 700;
}
.monitoring-count-pill {
  font-size: 0.7rem;
  font-weight: 800;
  padding: 1px 7px;
  border-radius: 999px;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
}

.detail-single-col {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
  min-width: 0;
}

/* Detail list */
.detail-list { display: flex; flex-direction: column; gap: 0.875rem; }
.detail-row { display: grid; grid-template-columns: 160px 1fr; gap: 0.5rem; font-size: 0.875rem; }
.detail-row dt { font-weight: 600; color: var(--text-muted); }
.detail-row dd { color: var(--text-primary); }
@media (max-width: 500px) { .detail-row { grid-template-columns: 1fr; } }

.inv-code-pill {
  display: inline-block;
  font-family: monospace;
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--color-primary);
  background: rgba(26, 58, 107, 0.08);
  padding: 0.14rem 0.48rem;
  border-radius: 5px;
}

.detail-items-mobile { display: none; }
.bast-sync-card { border-color: rgba(26, 58, 107, 0.25); }
.bast-sync-loc {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem 0.6rem;
  font-size: 0.82rem;
  padding: 0.55rem 0.75rem;
  margin-bottom: 0.75rem;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
}
@media (max-width: 640px) {
  .detail-items-desktop { display: none; }
  .detail-items-mobile {
    display: flex;
    flex-direction: column;
    gap: 0.55rem;
  }
  .detail-item-card {
    background: var(--bg-page);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-md);
    padding: 0.7rem 0.8rem;
    display: flex;
    flex-direction: column;
    gap: 0.32rem;
    font-size: 0.8rem;
  }
  .dic-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.45rem;
  }
  .dic-title { font-size: 0.84rem; color: var(--text-primary); line-height: 1.3; }
  .dic-meta,
  .dic-price-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 0.3rem 0.65rem;
    font-size: 0.76rem;
    color: var(--text-secondary);
  }
  .dic-notes { font-size: 0.74rem; color: var(--text-muted); margin: 0; }
  .dic-total-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.6rem 0.75rem;
    background: rgba(26, 58, 107, 0.06);
    border-radius: var(--radius-md);
    font-size: 0.84rem;
    color: var(--color-primary);
  }
}

/* Foto Awal di dalam Informasi Tiket */
.detail-row-photos { align-items: start; }
.detail-dt-photos { display: flex; flex-direction: column; align-items: flex-start; gap: 0.25rem; }
.info-photo-count { font-size: 0.68rem; }
.info-photos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(84px, 1fr)); gap: 0.5rem; }
.info-photo-thumb { border-radius: 8px; }
.info-photo-empty { font-size: 0.82rem; color: var(--text-muted); font-style: italic; }
.empty-photo-box {
  border: 1.5px dashed var(--border-color, #cbd5e1);
  border-radius: 8px;
  padding: 1.25rem 1rem;
  text-align: center;
  color: var(--text-muted);
  font-size: 0.75rem;
  background: var(--bg-page, #f8fafc);
}
.empty-photo-box p {
  margin: 0;
  line-height: 1.45;
}
.photo-hover-hint {
  position: absolute;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  color: #ffffff;
  font-size: 0.72rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.15s ease-in-out;
  border-radius: 10px;
}
.photo-thumb:hover .photo-hover-hint {
  opacity: 1;
}
.photo-thumb-after {
  border-color: #86efac;
}

/* Photos */
.photos-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 0.625rem; }
.photo-thumb { position: relative; border-radius: 10px; overflow: hidden; aspect-ratio: 1; display: block; width: 100%; padding: 0; cursor: pointer; background: var(--bg-page); border: 1px solid var(--border-color); }
.photo-thumb img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.2s; }
.photo-thumb:hover img { transform: scale(1.05); }
.photo-loading { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; color: var(--text-muted); }
.photo-caption { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,0.6); color: #fff; font-size: 0.65rem; padding: 0.25rem 0.375rem; text-align: left; }
.photo-caption.caption-after { background: rgba(5, 150, 105, 0.95); font-weight: 700; }
.photo-lightbox-overlay { position: fixed; inset: 0; z-index: 1000; background: rgba(0,0,0,0.72); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; padding: 1rem; }
.photo-lightbox-card { background: var(--bg-card); border-radius: var(--radius-lg); border: 1px solid var(--border-color); max-width: 900px; width: 100%; max-height: 90vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: var(--shadow-lg); }
.photo-lightbox-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.875rem 1.25rem; border-bottom: 1px solid var(--border-color); }
.photo-lightbox-body { padding: 1rem; overflow: auto; display: flex; align-items: center; justify-content: center; background: var(--bg-page); }
.photo-lightbox-body img { max-width: 100%; max-height: 75vh; border-radius: 8px; object-fit: contain; }

/* Approval steps */
.approval-steps { display: flex; flex-direction: column; gap: 1rem; }
.approval-step {
  display: flex;
  align-items: flex-start;
  gap: 0.875rem;
  padding: 0.875rem;
  border-radius: var(--radius-md);
  border: 1.5px solid var(--border-color);
  background: var(--bg-page);
  transition: all 0.2s;
}
.step-done     { border-color: var(--color-success-border); background: var(--color-success-bg); }
.step-rejected { border-color: var(--color-error-border);   background: var(--color-error-bg); }
.step-revision { border-color: var(--color-warning-border); background: var(--color-warning-bg); }
.approval-step-icon {
  width: 36px; height: 36px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  background: var(--bg-card);
  border: 2px solid var(--border-color);
  flex-shrink: 0;
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--text-muted);
}
.step-done .approval-step-icon     { background: var(--color-success-bg); border-color: var(--color-success-border); color: var(--color-success); }
.step-rejected .approval-step-icon { background: var(--color-error-bg);   border-color: var(--color-error-border);   color: var(--color-error); }
.step-revision .approval-step-icon { background: var(--color-warning-bg); border-color: var(--color-warning-border); color: var(--color-warning); }
.approval-step-icon svg { width: 16px; height: 16px; }
.approval-step-title  { font-size: 0.875rem; font-weight: 700; color: var(--text-primary); }
.approval-step-status { font-size: 0.8rem; color: var(--text-secondary); margin-top: 2px; }
.approval-step-date   { font-size: 0.75rem; color: var(--text-muted); margin-top: 2px; }
.approval-step-notes  { font-size: 0.78rem; color: var(--text-secondary); margin-top: 4px; font-style: italic; background: rgba(0,0,0,0.04); padding: 0.25rem 0.5rem; border-radius: 4px; }

/* Timeline (Lintas Peran & Permanen) */
.timeline { list-style: none; padding: 0; display: flex; flex-direction: column; gap: 0; }
.timeline-item { display: flex; gap: 0.75rem; padding-bottom: 1.05rem; position: relative; }
.timeline-item:last-child { padding-bottom: 0; }
.timeline-item::before { content: ''; position: absolute; left: 11px; top: 24px; bottom: 0; width: 2px; background: var(--border-color); }
.timeline-item:last-child::before { display: none; }
.timeline-dot { width: 24px; height: 24px; border-radius: 50%; flex-shrink: 0; border: 3px solid var(--bg-card); box-shadow: 0 0 0 2px var(--border-color); margin-top: 2px; }
.dot-green  { background: var(--color-success); box-shadow: 0 0 0 2px var(--color-success-border); }
.dot-red    { background: var(--color-error);   box-shadow: 0 0 0 2px var(--color-error-border); }
.dot-yellow { background: var(--color-warning); box-shadow: 0 0 0 2px var(--color-warning-border); }
.dot-blue   { background: var(--color-info);    box-shadow: 0 0 0 2px var(--color-info-border); }
.timeline-count-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
}

/* Monitoring Pop-Up Modal */
.monitoring-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 980;
  background: rgba(15, 23, 42, 0.58);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}
.monitoring-modal-card {
  background: var(--bg-card);
  border-radius: var(--radius-lg);
  border: 1px solid var(--border-color);
  width: 100%;
  max-width: 820px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  box-shadow: var(--shadow-lg);
}
.monitoring-modal-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-card);
}
.monitoring-modal-title-wrap {
  min-width: 0;
  flex: 1;
}
.monitoring-modal-title {
  margin: 0;
  font-size: 1rem;
  font-weight: 800;
  color: var(--text-primary);
}
.monitoring-modal-subtitle {
  margin: 0.2rem 0 0 0;
  font-size: 0.78rem;
  color: var(--text-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.monitoring-modal-head-right {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-shrink: 0;
}
.monitoring-modal-tabs {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.65rem 1.25rem;
  background: var(--bg-page);
  border-bottom: 1px solid var(--border-color);
  overflow-x: auto;
}
.monitoring-tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.38rem 0.85rem;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-secondary);
  font-size: 0.78rem;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  white-space: nowrap;
  transition: all 0.15s ease;
}
.monitoring-tab-btn:hover {
  border-color: var(--color-primary);
  color: var(--color-primary);
}
.monitoring-tab-btn.active {
  background: var(--color-primary);
  border-color: var(--color-primary);
  color: #ffffff;
}
.monitoring-tab-count {
  font-size: 0.68rem;
  font-weight: 800;
  padding: 1px 6px;
  border-radius: 999px;
  background: rgba(100, 116, 139, 0.14);
  color: inherit;
}
.monitoring-tab-btn.active .monitoring-tab-count {
  background: rgba(255, 255, 255, 0.22);
}
.monitoring-modal-body {
  padding: 1.1rem 1.25rem;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  background: var(--bg-page);
}
.monitoring-section {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md, 10px);
  padding: 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}
.monitoring-section-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  flex-wrap: wrap;
  padding-bottom: 0.65rem;
  border-bottom: 1px solid var(--border-color);
}
.monitoring-section-title {
  margin: 0;
  font-size: 0.92rem;
  font-weight: 700;
  color: var(--text-primary);
}
.monitoring-section-desc {
  margin: 0.15rem 0 0 0;
  font-size: 0.72rem;
  color: var(--text-muted);
}
.monitoring-approval-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
}
.monitoring-empty-note {
  margin: 0;
  font-size: 0.82rem;
  color: var(--text-muted);
}
.timeline-content { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 0.28rem; }
.timeline-top-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.35rem; }
.timeline-actor-wrap { display: flex; align-items: center; flex-wrap: wrap; gap: 0.35rem; }
.timeline-actor { font-size: 0.8rem; font-weight: 700; color: var(--text-primary); }
.timeline-role-badge {
  font-size: 0.68rem;
  font-weight: 700;
  padding: 1px 7px;
  border-radius: 6px;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
}
.role-badge--kd_sarpras    { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
.role-badge--asp_wilayah   { background: #fef3c7; border-color: #fde68a; color: #b45309; }
.role-badge--admin_sarpras { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
.role-badge--kepsek,
.role-badge--dept_ygpkb    { background: #f3e8ff; border-color: #e9d5ff; color: #7e22ce; }
.timeline-date { font-size: 0.72rem; color: var(--text-muted); }
.timeline-action { font-size: 0.82rem; font-weight: 500; color: var(--text-primary); line-height: 1.4; }
.timeline-transition { display: flex; align-items: center; flex-wrap: wrap; gap: 0.3rem; margin-top: 1px; }
.timeline-status-chip {
  font-size: 0.69rem;
  font-weight: 600;
  padding: 1px 7px;
  border-radius: 5px;
}
.chip-from { background: var(--bg-page); border: 1px solid var(--border-color); color: var(--text-muted); }
.chip-to   { background: var(--color-info-bg); border: 1px solid var(--color-info-border); color: var(--color-info); }
.timeline-arrow { font-size: 0.7rem; color: var(--text-muted); }
.timeline-notes {
  margin: 0.15rem 0 0;
  padding: 0.38rem 0.6rem;
  border-left: 3px solid var(--color-info);
  background: var(--bg-page);
  border-radius: 0 6px 6px 0;
  font-size: 0.76rem;
  color: var(--text-secondary);
  font-style: italic;
}
.timeline-slo-row { display: flex; align-items: center; gap: 0.3rem; font-size: 0.72rem; margin-top: 1px; }
.timeline-slo-met { font-weight: 700; color: var(--color-success); }
.timeline-slo-breached { font-weight: 700; color: var(--color-error); }
.timeline-slo-stage { color: var(--text-muted); }

/* Doc items */
.doc-item { display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0.875rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); background: var(--bg-page); }

/* Decision & Revision Panels */
.decision-panel {
  border: 1.5px solid var(--color-primary);
  background: var(--bg-card);
}
.decision-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 1rem;
}
.decision-title {
  font-size: 1rem;
  font-weight: 800;
  color: var(--color-primary);
  margin: 0;
}
.decision-subtitle {
  font-size: 0.82rem;
  color: var(--text-secondary);
  margin-top: 0.25rem;
}
.decision-body {
  display: flex;
  flex-direction: column;
  gap: 0.625rem;
}
.decision-actions {
  display: flex;
  gap: 0.625rem;
  flex-wrap: wrap;
  margin-top: 0.375rem;
}
.decision-error {
  font-size: 0.8rem;
  color: var(--color-error);
  font-weight: 600;
}
.input-error {
  border-color: var(--color-error) !important;
}
.btn-warning {
  background: linear-gradient(135deg, #d97706, #b45309);
  color: #fff;
}
.btn-warning:hover:not(:disabled) {
  background: linear-gradient(135deg, #b45309, #92400e);
  transform: translateY(-1px);
}

.notice-banner {
  border-left-width: 4px;
}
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
  gap: 1rem;
  flex-wrap: wrap;
}
.notice-title {
  font-size: 0.95rem;
  font-weight: 800;
  color: var(--text-primary);
  margin: 0;
}
.notice-meta {
  font-size: 0.85rem;
  color: var(--text-secondary);
  margin-top: 0.25rem;
}
.revision-form {
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid var(--color-warning-border);
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}
.revision-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem;
}
@media (max-width: 768px) {
  .detail-header-top {
    flex-direction: column;
    align-items: stretch;
    gap: 0.75rem;
  }
  .detail-header-status {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    width: 100%;
    text-align: left;
    padding-top: 0.65rem;
    border-top: 1px dashed var(--border-color);
  }
  .detail-status-label {
    margin-bottom: 0;
    flex-shrink: 0;
  }
  .detail-routing-label::after {
    content: '';
  }
  .detail-status-badge {
    font-size: 0.8rem;
    padding: 0.3rem 0.85rem;
  }
  .header-routing-bar {
    margin-top: 0.65rem;
    padding-top: 0.65rem;
    flex-direction: column;
    align-items: stretch;
    gap: 0.6rem;
  }
  .header-routing-left {
    width: 100%;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.45rem;
  }
  .header-monitoring-actions {
    width: 100%;
    flex-direction: column;
    align-items: stretch;
    gap: 0.45rem;
  }
  .header-monitoring-actions .slo-status-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    padding: 0.38rem 0.75rem;
  }
  .btn-monitoring-trigger {
    width: 100%;
    justify-content: center;
  }
}

@media (max-width: 640px) {
  .revision-grid { grid-template-columns: 1fr; }
  .decision-actions .btn { width: 100%; justify-content: center; }
  .photo-lightbox-head { padding: 0.75rem 1rem; flex-wrap: wrap; }
  .monitoring-modal-overlay { padding: 0.5rem; }
  .monitoring-modal-card { max-height: 94vh; }
  .monitoring-modal-head { padding: 0.85rem 1rem; flex-wrap: wrap; }
  .monitoring-modal-tabs { padding: 0.55rem 1rem; }
  .monitoring-modal-body { padding: 0.85rem 1rem; }
  .monitoring-approval-grid { grid-template-columns: 1fr; }
}

/* ── REVISION ITEMS SECTION ── */
.revision-items-section {
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--color-warning-border, #fde68a);
  border-radius: var(--radius-md, 8px);
  padding: 1rem;
  margin-top: 0.25rem;
}
.revision-section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.75rem;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.revision-section-title {
  font-size: 0.88rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}
.table-input {
  width: 100%;
  padding: 0.4rem 0.5rem;
  font-size: 0.85rem;
  font-family: inherit;
  background: var(--bg-input, #fff);
  border: 1px solid var(--border-input, #cbd5e1);
  border-radius: 6px;
  color: var(--text-primary);
  outline: none;
}
.table-input:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 2px rgba(26,58,107,0.1);
}
.text-right {
  text-align: right;
}
.revision-table th {
  background: var(--bg-page, #f8fafc);
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--text-secondary);
  padding: 0.5rem 0.75rem;
}
.revision-table td {
  padding: 0.4rem 0.5rem;
  vertical-align: middle;
}
.subtotal-cell {
  font-weight: 700;
  color: var(--color-primary);
  white-space: nowrap;
}

/* ── REVISI FOTO DOKUMENTASI ── */
.revision-photos-section {
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--color-warning-border, #fde68a);
  border-radius: var(--radius-md, 8px);
  padding: 1rem;
  margin-top: 0.25rem;
}
.revision-photos-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-bottom: 0.875rem;
  padding-bottom: 0.65rem;
  border-bottom: 1px solid var(--border-color);
}
.revision-photos-title {
  font-size: 0.875rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
}
.revision-photos-subtitle {
  font-size: 0.75rem;
  color: var(--text-muted);
  margin: 0.2rem 0 0 0;
}
.revision-photos-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
  gap: 0.875rem;
}
.revision-photo-card {
  background: var(--bg-page, #f8fafc);
  border: 1px solid var(--border-color, #e2e8f0);
  border-radius: 8px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  transition: transform 0.15s, box-shadow 0.15s;
}
.revision-photo-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}
.revision-photo-preview {
  position: relative;
  height: 100px;
  background: #0f172a;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}
.revision-photo-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.revision-photo-overlay {
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,0.45);
  color: #fff;
  font-size: 0.72rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.15s;
}
.revision-photo-preview:hover .revision-photo-overlay {
  opacity: 1;
}
.revision-photo-meta {
  padding: 0.5rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  background: var(--bg-card);
}
.revision-photo-tag {
  font-size: 0.72rem;
  font-weight: 600;
  color: var(--text-secondary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.btn-delete-revision-photo {
  padding: 0.25rem 0.5rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: #dc2626;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 4px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  transition: all 0.15s;
}
.btn-delete-revision-photo:hover:not(:disabled) {
  background: #fee2e2;
  border-color: #fca5a5;
  color: #b91c1c;
}
.revision-no-photos {
  padding: 1.5rem 1rem;
  text-align: center;
  background: var(--bg-page, #f8fafc);
  border: 1px dashed var(--border-color);
  border-radius: 6px;
  color: var(--text-muted);
  font-size: 0.8rem;
}
.photo-thumb-wrapper {
  position: relative;
  display: inline-block;
}
.photo-delete-badge {
  position: absolute;
  top: -6px;
  right: -6px;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: #dc2626;
  color: #ffffff;
  border: 2px solid #ffffff;
  font-size: 10px;
  font-weight: bold;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 2px 5px rgba(0,0,0,0.25);
  transition: transform 0.15s, background-color 0.15s;
  z-index: 5;
}
.photo-delete-badge:hover {
  background: #b91c1c;
  transform: scale(1.15);
}
.btn-disabled {
  opacity: 0.5;
  pointer-events: none;
  cursor: not-allowed;
}

.po-badge-v-master {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  font-size: 0.65rem;
  font-weight: 600;
  padding: 0.08rem 0.4rem;
  border-radius: 9999px;
  background: rgba(37, 99, 235, 0.1);
  color: #2563eb;
  border: 1px solid rgba(37, 99, 235, 0.25);
  white-space: nowrap;
}
.po-badge-v-proposal {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  font-size: 0.65rem;
  font-weight: 600;
  padding: 0.08rem 0.4rem;
  border-radius: 9999px;
  background: rgba(217, 119, 6, 0.12);
  color: #b45309;
  border: 1px solid rgba(217, 119, 6, 0.3);
  white-space: nowrap;
}
.po-badge-v-incidental {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  font-size: 0.65rem;
  font-weight: 600;
  padding: 0.08rem 0.4rem;
  border-radius: 9999px;
  background: rgba(100, 116, 139, 0.1);
  color: #64748b;
  border: 1px solid rgba(100, 116, 139, 0.25);
  white-space: nowrap;
}
.dark .po-badge-v-master {
  background: rgba(59, 130, 246, 0.2);
  color: #93c5fd;
  border-color: rgba(59, 130, 246, 0.35);
}
.dark .po-badge-v-proposal {
  background: rgba(245, 158, 11, 0.2);
  color: #fcd34d;
  border-color: rgba(245, 158, 11, 0.35);
}
.dark .po-badge-v-incidental {
  background: rgba(148, 163, 184, 0.15);
  color: #cbd5e1;
  border-color: rgba(148, 163, 184, 0.3);
}

/* ── SLO Tracking Card ── */
.slo-tracking-card .card-header { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
.slo-status-pill { padding: 3px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
.slo-ok       { background: #dcfce7; color: #15803d; }
.slo-breached { background: #fee2e2; color: #991b1b; }
.slo-revision { background: #ede9fe; color: #6d28d9; }
.slo-met      { background: #dbeafe; color: #1e40af; }

.slo-body { padding: 0.75rem 0; display: flex; flex-direction: column; gap: 0.5rem; }
.slo-row { display: flex; justify-content: space-between; align-items: center; font-size: 0.84rem; padding: 0 0.1rem; }
.slo-lbl { color: var(--text-muted); font-weight: 500; }
.slo-val { color: var(--text-primary); font-weight: 600; }

.slo-progress-wrap { display: flex; align-items: center; gap: 0.5rem; margin-top: 4px; }
.slo-progress-bar { flex: 1; background: #e2e8f0; border-radius: 6px; height: 8px; overflow: hidden; }
.slo-progress-fill { height: 100%; border-radius: 6px; transition: width 0.3s; }
.slo-progress-pct { font-size: 0.78rem; font-weight: 700; color: var(--text-secondary); min-width: 36px; text-align: right; }

.slo-final { margin-top: 6px; padding: 7px 12px; border-radius: 8px; font-size: 0.84rem; font-weight: 700; text-align: center; }
.slo-final-met    { background: #dcfce7; color: #15803d; }
.slo-final-breach { background: #fee2e2; color: #991b1b; }

.slo-stages-box {
  margin-top: 0.55rem;
  padding-top: 0.55rem;
  border-top: 1px dashed var(--border-color);
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}
.slo-stages-title {
  font-size: 0.73rem;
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
  background: var(--bg-page);
  padding: 0.38rem 0.55rem;
  border-radius: 6px;
}
.slo-stage-left { display: flex; flex-direction: column; min-width: 0; }
.slo-stage-name { font-size: 0.76rem; font-weight: 700; color: var(--text-primary); }
.slo-stage-meta { font-size: 0.69rem; color: var(--text-muted); }
.slo-stage-pill {
  font-size: 0.68rem;
  font-weight: 700;
  padding: 1px 7px;
  border-radius: 999px;
  white-space: nowrap;
  flex-shrink: 0;
}
.slo-stage-pill.pill-active   { background: #dbeafe; color: #1e40af; }
.slo-stage-pill.pill-met      { background: #dcfce7; color: #15803d; }
.slo-stage-pill.pill-breached { background: #fee2e2; color: #991b1b; }

.bast-photo-view-note {
  margin: 0.7rem 0 0 0;
  padding: 0.5rem 0.75rem;
  border-radius: 8px;
  background: var(--bg-page);
  border: 1px dashed var(--border-color);
  font-size: 0.76rem;
  color: var(--text-secondary);
  line-height: 1.45;
}
</style>
