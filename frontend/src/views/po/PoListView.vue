<template>
  <div class="po-page">

    <!-- ── Page Header ── -->
    <div class="page-header">
      <div>
        <h1 class="page-title">Manajemen PO &amp; BAST</h1>
        <p class="page-subtitle">{{ canManagePO ? 'Kelola Purchase Order dan Berita Acara Serah Terima.' : 'Pantau status Purchase Order dan Berita Acara Serah Terima (hanya lihat).' }}</p>
      </div>
    </div>

    <!-- ── Main Section Selector (PO vs BAST) ── -->
    <div class="section-nav-wrapper">
      <div class="section-nav">
        <button
          type="button"
          :class="['section-nav-btn', { active: currentSection === 'po' }]"
          @click="currentSection = 'po'"
        >
          <Package :size="15" :stroke-width="1.75" />
          <span>Purchase Order (PO)</span>
          <span class="section-count-badge tabular-nums">{{ pos.length }}</span>
        </button>
        <button
          type="button"
          :class="['section-nav-btn', { active: currentSection === 'bast' }]"
          @click="currentSection = 'bast'"
        >
          <FileText :size="15" :stroke-width="1.75" />
          <span>Berita Acara Serah Terima (BAST)</span>
          <span class="section-count-badge tabular-nums">{{ basts.length }}</span>
        </button>
      </div>
    </div>

    <!-- ── PO Tab Bar ── -->
    <div v-if="currentSection === 'po'" class="po-tabs po-tabbar-row">
      <div class="po-tabs-scroll">
        <button
          v-for="tab in tabs"
          :key="tab.value"
          :class="['po-tab', { active: activeTab === tab.value }]"
          @click="activeTab = tab.value"
        >
          <component :is="tab.icon" :size="14" :stroke-width="1.75" />
          <span>{{ tab.label }}</span>
          <span v-if="tab.count > 0" class="po-tab-badge tabular-nums">{{ tab.count }}</span>
        </button>
      </div>
      
      <!-- Right Side Actions for PO -->
      <div class="po-tabbar-actions">
        <span v-if="!canManagePO" class="badge badge-neutral">
          <Eye :size="13" :stroke-width="1.75" />
          <span>Hanya Lihat</span>
        </span>
        <button v-if="canManagePO" class="btn btn-primary btn-sm" @click="showDraftModal = true">
          <Plus :size="14" :stroke-width="1.75" />
          <span>Buat Draf PO</span>
        </button>
      </div>
    </div>

    <!-- ── BAST Tab Bar ── -->
    <div v-else-if="currentSection === 'bast'" class="po-tabs po-tabbar-row">
      <div class="po-tabs-scroll">
        <button
          v-for="tab in bastTabs"
          :key="tab.value"
          :class="['po-tab', { active: bastActiveTab === tab.value }]"
          @click="bastActiveTab = tab.value"
        >
          <component :is="tab.icon" :size="14" :stroke-width="1.75" />
          <span>{{ tab.label }}</span>
          <span v-if="tab.count > 0" class="po-tab-badge tabular-nums">{{ tab.count }}</span>
        </button>
      </div>
      
      <!-- Right Side Actions for BAST -->
      <div class="po-tabbar-actions">
        <div class="bast-info-banner">
          <Info :size="14" :stroke-width="1.75" class="bast-info-icon" aria-hidden="true" />
          <span>BAST diterbitkan setelah tiket disetujui &amp; pekerjaan diserahterimakan</span>
        </div>
      </div>
    </div>

    <!-- ── Main Card ── -->
    <div class="card" style="padding: 0; overflow: hidden;">

      <!-- Card Header with search -->
      <div class="po-card-header">
        <div class="po-card-title">
          <template v-if="currentSection === 'po'">
            <component :is="currentTab?.icon" :size="15" :stroke-width="1.75" />
            <span>{{ currentTab?.label }}</span>
          </template>
          <template v-else>
            <component :is="currentBastTab?.icon" :size="15" :stroke-width="1.75" />
            <span>{{ currentBastTab?.label }}</span>
          </template>
        </div>
        <div class="po-search-wrap">
          <Search :size="15" :stroke-width="1.75" class="po-search-icon" />
          <input
            v-if="currentSection === 'po'"
            v-model="search"
            type="text"
            placeholder="Cari nomor PO / vendor..."
            class="po-search-input"
          />
          <input
            v-else
            v-model="searchBast"
            type="text"
            placeholder="Cari nomor BAST, ID tiket, vendor, atau unit..."
            class="po-search-input"
          />
        </div>
      </div>

      <!-- ══════════════════════════════════════════
           SECTION 1: PURCHASE ORDER (PO) CONTENT
           ══════════════════════════════════════════ -->
      <template v-if="currentSection === 'po'">
        <!-- Loading -->
        <div v-if="isLoading" class="po-empty">
          <div class="po-spinner"></div>
          <p class="po-empty-text">Memuat data Purchase Order...</p>
        </div>

        <!-- Empty State -->
        <div v-else-if="filteredPos.length === 0" class="po-empty">
          <div class="po-empty-icon">
            <component :is="emptyStateIcon" :size="30" :stroke-width="1.5" />
          </div>
          <h3 class="po-empty-title">{{ emptyStateTitle }}</h3>
          <p class="po-empty-text">{{ emptyStateDesc }}</p>
          <button v-if="canManagePO" class="btn btn-primary btn-sm" @click="showDraftModal = true">
            <Plus :size="14" :stroke-width="1.75" />
            <span>Buat Draf PO Baru</span>
          </button>
        </div>

        <!-- PO Table -->
        <div v-else class="po-table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th class="sortable" @click="toggleSort('po_number')" title="Urutkan Nomor PO">
                  <span>Nomor PO</span>
                  <span class="sort-icon" :class="{ active: sortBy === 'po_number' }">
                    <ArrowUp v-if="sortBy === 'po_number' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'po_number' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" @click="toggleSort('vendor')" title="Urutkan Vendor A-Z">
                  <span>Vendor</span>
                  <span class="sort-icon" :class="{ active: sortBy === 'vendor' }">
                    <ArrowUp v-if="sortBy === 'vendor' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'vendor' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="text-align:center;" @click="toggleSort('category')" title="Urutkan Kategori PO">
                  <span>Kategori PO</span>
                  <span class="sort-icon" :class="{ active: sortBy === 'category' }">
                    <ArrowUp v-if="sortBy === 'category' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'category' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" @click="toggleSort('unit')" title="Urutkan Unit">
                  <span>Unit</span>
                  <span class="sort-icon" :class="{ active: sortBy === 'unit' }">
                    <ArrowUp v-if="sortBy === 'unit' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'unit' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="text-align:right;" @click="toggleSort('grand_total')" title="Urutkan Total">
                  <span>Grand Total</span>
                  <span class="sort-icon" :class="{ active: sortBy === 'grand_total' }">
                    <ArrowUp v-if="sortBy === 'grand_total' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'grand_total' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="text-align:center;" @click="toggleSort('status')" title="Urutkan Status">
                  <span>Status</span>
                  <span class="sort-icon" :class="{ active: sortBy === 'status' }">
                    <ArrowUp v-if="sortBy === 'status' && sortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="sortBy === 'status' && sortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th style="text-align:center;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="po in paginatedPos" :key="po.id" class="po-row">
                <td style="white-space:nowrap;">
                  <span class="po-number tabular-nums">{{ po.po_number || `DRAF-${po.id}` }}</span>
                </td>
                <td>
                  <span class="po-vendor">{{ po.vendor?.name || po.vendor_name_snapshot || '—' }}</span>
                  <div v-if="(po.vendor?.pic_name || po.vendor_pic_snapshot) || (po.is_new_vendor_proposal && po.proposed_vendor_specialty)" style="display:flex;align-items:center;gap:0.35rem;flex-wrap:wrap;margin-top:2px;">
                    <span v-if="po.vendor?.pic_name || po.vendor_pic_snapshot" class="po-vendor-pic">{{ po.vendor?.pic_name || po.vendor_pic_snapshot }}</span>
                    <span v-if="po.is_new_vendor_proposal && po.proposed_vendor_specialty" class="po-vendor-specialty-hint" :title="`Spesialisasi: ${po.proposed_vendor_specialty}`">
                      ({{ po.proposed_vendor_specialty }})
                    </span>
                  </div>
                </td>
                <td style="text-align:center;white-space:nowrap;">
                  <span
                    v-if="po.is_new_vendor_proposal"
                    class="po-badge-v-proposal po-cat-pill"
                    :title="po.proposed_vendor_specialty ? `Usulan Rekanan Baru — Spesialisasi: ${po.proposed_vendor_specialty}` : 'Usulan Rekanan Baru'"
                  >
                    <PlusCircle :size="12" :stroke-width="1.75" />
                    <span>Usulan</span>
                  </span>
                  <span
                    v-else-if="po.is_incidental_vendor"
                    class="po-badge-v-incidental po-cat-pill"
                    title="Toko Insidental / Nota Kontan"
                  >
                    <ShoppingBag :size="12" :stroke-width="1.75" />
                    <span>Insidental</span>
                  </span>
                  <span
                    v-else-if="po.vendor_id || po.vendor"
                    class="po-badge-v-master po-cat-pill"
                    title="Vendor Master Terdaftar YGPKB"
                  >
                    <Building2 :size="12" :stroke-width="1.75" />
                    <span>Master</span>
                  </span>
                  <span v-else class="badge badge-neutral po-cat-pill">—</span>
                </td>
                <td class="po-unit">{{ po.ticket?.unit?.name || po.unit?.name || '—' }}</td>
                <td style="text-align:right;white-space:nowrap;">
                  <span class="po-total tabular-nums">{{ formatRp(po.grand_total) }}</span>
                </td>
                <td style="text-align:center;white-space:nowrap;">
                  <span :class="['badge', statusBadge(po.po_status)]">{{ statusLabel(po.po_status) }}</span>
                </td>
                <td style="text-align:center;white-space:nowrap;">
                  <div class="po-actions">
                    <button class="btn btn-outline btn-xs" @click="openDetailModal(po)" title="Lihat Detail PO">
                      <Eye :size="13" :stroke-width="1.75" />
                      <span>Detail</span>
                    </button>
                    <button v-if="canIssuePo && po.po_status === 'draft'" class="btn btn-primary btn-xs" @click="issuePoNumber(po)" :disabled="issuingId === po.id" title="Terbitkan Nomor PO Resmi">
                      <Check v-if="issuingId !== po.id" :size="13" :stroke-width="1.75" />
                      <span>{{ issuingId === po.id ? 'Proses...' : 'Terbitkan' }}</span>
                    </button>
                    <button
                      v-if="canUploadScan && po.po_number && po.po_status !== 'signed_archived'"
                      class="btn btn-success btn-xs"
                      @click="openScanModal(po)"
                      title="Unggah Scan TTD PO"
                    >
                      <Upload :size="13" :stroke-width="1.75" />
                      <span>Unggah</span>
                    </button>
                    <button
                      v-if="po.scan_document_path"
                      class="btn btn-info btn-xs"
                      @click="viewPoScan(po)"
                      :disabled="downloadingScanPoId === po.id"
                      title="Cek & unduh dokumen scan fisik PO bertanda tangan"
                    >
                      <span v-if="downloadingScanPoId === po.id" class="spinner-sm"></span>
                      <template v-else>
                        <FileSearch :size="13" :stroke-width="1.75" />
                        <span>Cek Scan</span>
                      </template>
                    </button>
                    <button
                      v-if="po.po_status !== 'rejected' && !(po.po_status === 'signed_archived' && po.scan_document_path)"
                      class="btn btn-pdf btn-xs"
                      @click="downloadPoPdf(po)"
                      :disabled="downloadingPoId === po.id"
                      title="Unduh PDF PO"
                    >
                      <span v-if="downloadingPoId === po.id" class="spinner-sm"></span>
                      <template v-else>
                        <Download :size="13" :stroke-width="1.75" />
                        <span>PDF</span>
                      </template>
                    </button>
                    <button
                      v-if="canManagePO && po.po_status === 'draft'"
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
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PO Pagination -->
        <div v-if="filteredPos.length > 0" class="table-pagination">
          <div class="pagination-info tabular-nums">
            Menampilkan <strong>{{ poPageStart }}</strong> - <strong>{{ poPageEnd }}</strong> dari <strong>{{ filteredPos.length }}</strong> data PO
          </div>
          <div class="pagination-controls">
            <div class="per-page-wrap">
              <span class="per-page-label">Tampilkan:</span>
              <SearchableSelect
                v-model="poPerPageOption"
                :options="perPageSelectOptions"
                size="compact"
                :clearable="false"
                :clear-model-on-invalid="false"
                :show-error-message="false"
                menu-min-width="140px"
                style="width:76px;"
                @change="poCurrentPage = 1"
              />
            </div>
            <div v-if="poTotalPages > 1" class="page-nav">
              <button class="btn btn-outline btn-xs page-nav-btn" :disabled="poCurrentPage === 1" @click="poCurrentPage--">
                <ChevronLeft :size="14" :stroke-width="1.75" />
                <span>Sebelumnya</span>
              </button>
              <span class="page-indicator tabular-nums">{{ poCurrentPage }} / {{ poTotalPages }}</span>
              <button class="btn btn-outline btn-xs page-nav-btn" :disabled="poCurrentPage === poTotalPages" @click="poCurrentPage++">
                <span>Berikutnya</span>
                <ChevronRight :size="14" :stroke-width="1.75" />
              </button>
            </div>
          </div>
        </div>
      </template>

      <!-- ══════════════════════════════════════════
           SECTION 2: BERITA ACARA (BAST) CONTENT
           ══════════════════════════════════════════ -->
      <template v-else-if="currentSection === 'bast'">
        <!-- Loading -->
        <div v-if="isBastLoading" class="po-empty">
          <div class="po-spinner"></div>
          <p class="po-empty-text">Memuat data Berita Acara Serah Terima (BAST)...</p>
        </div>

        <!-- Empty State -->
        <div v-else-if="filteredBasts.length === 0" class="po-empty">
          <div class="po-empty-icon">
            <component :is="bastEmptyIcon" :size="30" :stroke-width="1.5" />
          </div>
          <h3 class="po-empty-title">{{ bastEmptyTitle }}</h3>
          <p class="po-empty-text">{{ bastEmptyDesc }}</p>
          <router-link to="/tickets" class="btn btn-outline btn-sm" style="margin-top:0.35rem;">
            Lihat Tiket yang Disetujui
          </router-link>
        </div>

        <!-- BAST Table -->
        <div v-else class="po-table-wrap">
          <table class="data-table bast-table">
            <thead>
              <tr>
                <th class="sortable" @click="toggleBastSort('ticket_id')" title="Urutkan ID Tiket">
                  <span>ID &amp; No. BAST</span>
                  <span class="sort-icon" :class="{ active: bastSortBy === 'ticket_id' }">
                    <ArrowUp v-if="bastSortBy === 'ticket_id' && bastSortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="bastSortBy === 'ticket_id' && bastSortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" style="text-align:center;" @click="toggleBastSort('bast_type')" title="Urutkan Tipe Prosedur">
                  <span>Prosedur</span>
                  <span class="sort-icon" :class="{ active: bastSortBy === 'bast_type' }">
                    <ArrowUp v-if="bastSortBy === 'bast_type' && bastSortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="bastSortBy === 'bast_type' && bastSortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" @click="toggleBastSort('unit')" title="Urutkan Unit">
                  <span>Unit Kerja</span>
                  <span class="sort-icon" :class="{ active: bastSortBy === 'unit' }">
                    <ArrowUp v-if="bastSortBy === 'unit' && bastSortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="bastSortBy === 'unit' && bastSortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th class="sortable" @click="toggleBastSort('executor')" title="Urutkan Pelaksana">
                  <span>Pelaksana</span>
                  <span class="sort-icon" :class="{ active: bastSortBy === 'executor' }">
                    <ArrowUp v-if="bastSortBy === 'executor' && bastSortDir === 'asc'" :size="12" :stroke-width="2" />
                    <ArrowDown v-else-if="bastSortBy === 'executor' && bastSortDir === 'desc'" :size="12" :stroke-width="2" />
                    <ArrowUpDown v-else :size="12" :stroke-width="1.75" />
                  </span>
                </th>
                <th style="text-align:center;white-space:nowrap;">Tgl Serah</th>
                <th style="text-align:center;white-space:nowrap;">Status</th>
                <th style="text-align:center;white-space:nowrap;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="bast in paginatedBasts" :key="bast.id" class="po-row">
                <td style="white-space:nowrap;">
                  <div class="bast-id-group">
                    <code class="ticket-id-badge tabular-nums" @click="$router.push(`/tickets/${bast.ticket_id}`)" :title="`Buka Tiket #${bast.ticket_id}`">
                      #{{ String(bast.ticket_id).padStart(4, '0') }}
                    </code>
                    <span class="bast-code-sub tabular-nums" :title="`BAST-${String(bast.bast_type || '').toUpperCase()}-${String(bast.ticket_id).padStart(4, '0')}`">
                      BAST-{{ String(bast.bast_type || '').toUpperCase() }}-{{ String(bast.ticket_id).padStart(4, '0') }}
                    </span>
                  </div>
                </td>
                <td style="text-align:center;white-space:nowrap;">
                  <span class="badge" :class="procedureBadge(bast.bast_type)">
                    {{ formatType(bast.bast_type) }}
                  </span>
                </td>
                <td>
                  <div class="bast-unit-cell">
                    <span class="bast-unit-name">{{ bast.ticket?.unit?.name || '—' }}</span>
                    <span v-if="bast.ticket?.title" class="bast-ticket-title" :title="bast.ticket?.title">
                      {{ bast.ticket?.title }}
                    </span>
                  </div>
                </td>
                <td>
                  <span
                    class="bast-executor"
                    :title="bast.bast_type === 'pemutihan'
                      ? (bast.disposal_recipient || bast.ticket?.disposal_destination_or_notes || 'Panitia / Internal Sarpras')
                      : (bast.executor_or_vendor_name || 'Tim Internal Sarpras')"
                  >
                    {{ bast.bast_type === 'pemutihan'
                      ? (bast.disposal_recipient || bast.ticket?.disposal_destination_or_notes || 'Panitia / Internal Sarpras')
                      : (bast.executor_or_vendor_name || 'Tim Internal Sarpras') }}
                  </span>
                </td>
                <td class="tabular-nums" style="white-space:nowrap;font-size:0.78rem;color:var(--text-secondary);text-align:center;">
                  {{ formatDate(bast.handover_date) }}
                </td>
                <td style="text-align:center;white-space:nowrap;">
                  <span v-if="bast.status === 'signed_archived' && bast.scan_document_path" class="badge badge-success">
                    Arsip Scan
                  </span>
                  <span v-else-if="bast.status === 'signed_archived'" class="badge badge-warning">
                    TTD Selesai
                  </span>
                  <span v-else class="badge badge-neutral">
                    Menunggu TTD
                  </span>
                </td>
                <td style="text-align:center;white-space:nowrap;">
                  <div class="bast-actions">
                    <button
                      class="btn btn-outline btn-xs"
                      @click="openBastModal(bast, 'detail')"
                      title="Lihat rincian dan foto Berita Acara"
                    >
                      <Eye :size="13" :stroke-width="1.75" />
                      <span>Detail</span>
                    </button>
                    <button
                      v-if="canManagePO && bast.status !== 'signed_archived'"
                      class="btn btn-outline btn-xs"
                      @click="openBastModal(bast, 'edit')"
                      title="Isi atau ubah rincian & foto Berita Acara"
                    >
                      <Pencil :size="13" :stroke-width="1.75" />
                      <span>Edit</span>
                    </button>
                    <button
                      v-if="bast.scan_document_path"
                      class="btn btn-info btn-xs"
                      @click="viewBastScan(bast)"
                      :disabled="downloadingScanBastId === bast.id"
                      title="Cek & unduh dokumen scan fisik BAST bertanda tangan"
                    >
                      <span v-if="downloadingScanBastId === bast.id" class="spinner-sm"></span>
                      <template v-else>
                        <FileSearch :size="13" :stroke-width="1.75" />
                        <span>Cek Scan</span>
                      </template>
                    </button>
                    <button
                      v-else-if="canUploadScan"
                      class="btn btn-success btn-xs"
                      @click="openBastScanModal(bast)"
                      title="Unggah scan dokumen fisik BAST bertanda tangan"
                    >
                      <Upload :size="13" :stroke-width="1.75" />
                      <span>Unggah</span>
                    </button>
                    <button
                      v-if="!(bast.status === 'signed_archived' && bast.scan_document_path)"
                      class="btn btn-pdf btn-xs"
                      @click="downloadBastPdf(bast)"
                      :disabled="downloadingBastId === bast.id"
                      title="Unduh Berita Acara PDF Resmi"
                    >
                      <span v-if="downloadingBastId === bast.id" class="spinner-sm"></span>
                      <template v-else>
                        <Download :size="13" :stroke-width="1.75" />
                        <span>PDF</span>
                      </template>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- BAST Pagination -->
        <div v-if="filteredBasts.length > 0" class="table-pagination">
          <div class="pagination-info tabular-nums">
            Menampilkan <strong>{{ bastPageStart }}</strong> - <strong>{{ bastPageEnd }}</strong> dari <strong>{{ filteredBasts.length }}</strong> data BAST
          </div>
          <div class="pagination-controls">
            <div class="per-page-wrap">
              <span class="per-page-label">Tampilkan:</span>
              <SearchableSelect
                v-model="bastPerPageOption"
                :options="perPageSelectOptions"
                size="compact"
                :clearable="false"
                :clear-model-on-invalid="false"
                :show-error-message="false"
                menu-min-width="140px"
                style="width:76px;"
                @change="bastCurrentPage = 1"
              />
            </div>
            <div v-if="bastTotalPages > 1" class="page-nav">
              <button class="btn btn-outline btn-xs page-nav-btn" :disabled="bastCurrentPage === 1" @click="bastCurrentPage--">
                <ChevronLeft :size="14" :stroke-width="1.75" />
                <span>Sebelumnya</span>
              </button>
              <span class="page-indicator tabular-nums">{{ bastCurrentPage }} / {{ bastTotalPages }}</span>
              <button class="btn btn-outline btn-xs page-nav-btn" :disabled="bastCurrentPage === bastTotalPages" @click="bastCurrentPage++">
                <span>Berikutnya</span>
                <ChevronRight :size="14" :stroke-width="1.75" />
              </button>
            </div>
          </div>
        </div>
      </template>
    </div>

    <!-- ── Modal Buat Draf PO Asli ── -->
    <CreatePoModal
      :show="showDraftModal"
      @close="showDraftModal = false"
      @created="loadPos"
    />

    <!-- ── Modal Detail PO ── -->
    <div v-if="detailPo" class="po-modal-overlay">
      <div class="po-modal po-modal--detail">
        <div class="po-modal-header">
          <h2 class="po-modal-title tabular-nums">{{ detailPo.po_number || `Draf PO #${detailPo.id}` }}</h2>
          <button class="po-modal-close" @click="detailPo = null" aria-label="Tutup">
            <X :size="15" :stroke-width="1.75" />
          </button>
        </div>
        <div class="po-modal-body po-detail-body">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;font-size:0.84rem;margin-bottom:0.85rem;">
            <div>
              <div style="display:flex;align-items:center;gap:0.4rem;margin-bottom:0.2rem;">
                <span style="color:var(--text-muted);font-size:0.74rem;">Vendor</span>
                <span
                  v-if="detailPo.is_new_vendor_proposal"
                  class="po-badge-v-proposal"
                >
                  Usulan Baru
                </span>
                <span
                  v-else-if="detailPo.is_incidental_vendor"
                  class="po-badge-v-incidental"
                >
                  Toko Insidental
                </span>
                <span
                  v-else-if="detailPo.vendor_id || detailPo.vendor"
                  class="po-badge-v-master"
                >
                  Vendor Master
                </span>
              </div>
              <strong style="font-size:0.9rem;color:var(--text-primary);">{{ detailPo.vendor_name_snapshot || detailPo.vendor?.name || '—' }}</strong>
              <div v-if="detailPo.is_new_vendor_proposal && detailPo.proposed_vendor_specialty" class="po-detail-meta-line" style="color:var(--color-warning);margin-top:3px;">
                <Target :size="12" :stroke-width="1.75" />
                <span><strong>Spesialisasi:</strong> {{ detailPo.proposed_vendor_specialty }}</span>
              </div>
              <div v-if="detailPo.vendor_pic_snapshot" style="font-size:0.76rem;color:var(--text-secondary);margin-top:2px;">
                PIC: {{ detailPo.vendor_pic_snapshot }} {{ detailPo.vendor_phone_snapshot ? `(${detailPo.vendor_phone_snapshot})` : '' }}
              </div>
              <div v-if="detailPo.vendor_address_snapshot" class="po-detail-meta-line" style="color:var(--text-muted);margin-top:2px;">
                <MapPin :size="12" :stroke-width="1.75" />
                <span>{{ detailPo.vendor_address_snapshot }}</span>
              </div>
            </div>
            <div>
              <div style="color:var(--text-muted);font-size:0.74rem;">Unit / Tiket</div>
              <strong>{{ detailPo.unit?.name || detailPo.ticket?.unit?.name || '—' }}</strong>
              <div style="margin-top:4px;">
                <button
                  v-if="detailPo.ticket_id"
                  type="button"
                  class="po-detail-ticket-link tabular-nums"
                  @click="goToRelatedTicket(detailPo.ticket_id)"
                  title="Klik untuk membuka Detail Tiket terkait"
                >
                  <Ticket :size="13" :stroke-width="1.75" />
                  <span>Tiket #{{ String(detailPo.ticket_id).padStart(4, '0') }}</span>
                  <ArrowUpRight :size="12" :stroke-width="1.75" />
                </button>
                <span v-else class="badge badge-info">
                  PO Langsung (Di Luar Tiket)
                </span>
              </div>
            </div>
          </div>

          <div v-if="detailPo.items && detailPo.items.length > 0" class="po-detail-table-wrap">
            <table class="data-table" style="font-size:0.8rem;">
              <thead>
                <tr>
                  <th>Barang / Jasa</th>
                  <th style="text-align:center;white-space:nowrap;">Qty</th>
                  <th style="text-align:right;white-space:nowrap;">Harga</th>
                  <th style="text-align:right;white-space:nowrap;">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="it in detailPo.items" :key="it.id">
                  <td>
                    <div>{{ it.item_description }}</div>
                    <div v-if="it.notes" style="font-size:0.72rem;color:var(--text-muted);margin-top:2px;">{{ it.notes }}</div>
                  </td>
                  <td class="tabular-nums" style="text-align:center;white-space:nowrap;">{{ it.order_quantity }} {{ it.unit_metric }}</td>
                  <td class="tabular-nums" style="text-align:right;white-space:nowrap;">{{ formatRp(it.unit_price) }}</td>
                  <td class="tabular-nums" style="text-align:right;font-weight:700;white-space:nowrap;">{{ formatRp(it.item_subtotal) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="po-modal-info" style="flex-direction:column;gap:0.3rem;margin-bottom:0.8rem;">
            <div style="display:flex;justify-content:space-between;font-size:0.8rem;color:var(--text-secondary);">
              <span>Subtotal</span>
              <span class="tabular-nums">{{ formatRp(detailPo.subtotal) }}</span>
            </div>
            <div v-if="detailPo.discount_amount > 0" style="display:flex;justify-content:space-between;font-size:0.8rem;color:var(--color-error);">
              <span>Diskon</span>
              <span class="tabular-nums">- {{ formatRp(detailPo.discount_amount) }}</span>
            </div>
            <div v-if="detailPo.ppn_amount > 0 || detailPo.ppn_percent > 0" style="display:flex;justify-content:space-between;font-size:0.8rem;color:var(--color-primary);">
              <span class="tabular-nums">PPN {{ detailPo.ppn_percent > 0 ? `(${Number(detailPo.ppn_percent)}%)` : '' }}</span>
              <span class="tabular-nums">+ {{ formatRp(detailPo.ppn_amount) }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:0.85rem;border-top:1px dashed var(--border-color);padding-top:0.35rem;">
              <span style="font-weight:700;">Grand Total</span>
              <strong class="tabular-nums" style="color:var(--color-primary);white-space:nowrap;">{{ formatRp(detailPo.grand_total) }}</strong>
            </div>
            <div style="font-size:0.76rem;font-style:italic;color:var(--text-secondary);">
              Terbilang: {{ detailPo.terbilang_text }}
            </div>
          </div>

          <!-- Catatan / Note PO -->
          <div class="po-detail-notes-box">
            <button
              type="button"
              class="po-notes-toggle"
              @click="showPoNotes = !showPoNotes"
              :aria-expanded="showPoNotes"
            >
              <span class="po-notes-toggle-left">
                <FileText :size="14" :stroke-width="1.75" />
                <span>Catatan PO</span>
                <span class="po-notes-count tabular-nums">{{ detailPoNotes.length }}</span>
              </span>
              <span class="po-notes-toggle-right">
                <span class="po-notes-toggle-hint">{{ showPoNotes ? 'Tutup' : 'Lihat Catatan' }}</span>
                <ChevronDown :size="14" :stroke-width="1.75" class="po-notes-chevron" :class="{ 'is-open': showPoNotes }" />
              </span>
            </button>
            <div v-if="showPoNotes" class="po-detail-notes-content">
              <ol v-if="detailPoNotes.length > 0" class="po-detail-notes-list">
                <li v-for="(note, idx) in detailPoNotes" :key="idx">{{ note }}</li>
              </ol>
              <p v-else class="po-detail-notes-empty">Tidak ada catatan khusus pada PO ini.</p>
            </div>
          </div>
        </div>
        <div class="po-modal-footer">
          <button
            v-if="canManagePO && detailPo.po_status === 'draft'"
            type="button"
            class="btn btn-outline btn-sm btn-delete-ticket"
            :disabled="deletingPoId === detailPo.id"
            @click="deleteDraftPo(detailPo, true)"
          >
            <Trash2 :size="14" :stroke-width="1.75" />
            <span>{{ deletingPoId === detailPo.id ? 'Menghapus...' : 'Hapus Draf' }}</span>
          </button>
          <button v-if="canIssuePo && detailPo.po_status === 'draft'" class="btn btn-primary btn-sm" @click="issuePoNumber(detailPo); detailPo = null">
            <Check :size="14" :stroke-width="1.75" />
            <span>Terbitkan No. PO</span>
          </button>
          <button v-if="canUploadScan && detailPo.po_number && detailPo.po_status !== 'signed_archived'" class="btn btn-success btn-sm" @click="openScanModal(detailPo); detailPo = null">
            <Upload :size="14" :stroke-width="1.75" />
            <span>Unggah</span>
          </button>
          <button
            v-if="detailPo.scan_document_path"
            class="btn btn-info btn-sm"
            @click="viewPoScan(detailPo)"
            :disabled="downloadingScanPoId === detailPo.id"
          >
            <FileSearch :size="14" :stroke-width="1.75" />
            <span>{{ downloadingScanPoId === detailPo.id ? 'Mengunduh...' : 'Cek Scan' }}</span>
          </button>
          <button
            v-if="detailPo.po_status !== 'rejected' && !(detailPo.po_status === 'signed_archived' && detailPo.scan_document_path)"
            class="btn btn-pdf btn-sm"
            @click="downloadPoPdf(detailPo)"
          >
            <Download :size="14" :stroke-width="1.75" />
            <span>Unduh PDF</span>
          </button>
          <button class="btn btn-outline btn-sm" @click="detailPo = null">Tutup</button>
        </div>
      </div>
    </div>

    <!-- ── Modal Upload Scan TTD (PO / BAST Seragam) ── -->
    <UploadScanModal
      v-bind="activeScanModalProps"
      :loading="activeScanUploading"
      @close="closeScanModal"
      @submit="handleUploadScanSubmit"
      @edit-ba="switchScanToEditBast"
    />

    <!-- ── Modal Detail / Edit Form Berita Acara ── -->
    <BastFormModal
      :show="showBastFormModal"
      :ticket-id="bastFormTicketId"
      :initial-mode="bastModalMode"
      @close="showBastFormModal = false"
      @saved="loadBasts"
      @photos-updated="loadBasts"
    />

  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import {
  Package,
  FileText,
  Eye,
  Plus,
  Info,
  Search,
  ArrowUp,
  ArrowDown,
  ArrowUpDown,
  PlusCircle,
  ShoppingBag,
  Building2,
  Check,
  Upload,
  FileSearch,
  Download,
  Trash2,
  ChevronLeft,
  ChevronRight,
  Pencil,
  Clock,
  CheckCircle2,
  Inbox,
  X,
  Target,
  MapPin,
  Ticket,
  ArrowUpRight,
  ChevronDown,
} from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';
import { downloadApiFile } from '@/utils/downloadFile';
import CreatePoModal from '@/components/CreatePoModal.vue';
import BastFormModal from '@/components/BastFormModal.vue';
import UploadScanModal from '@/components/UploadScanModal.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { buildPoScanModalProps, buildBastScanModalProps } from '@/utils/bastMeta';
import api from '@/services/api';

const perPageSelectOptions = [10, 25, 50, 100].map((v) => ({ value: v, label: String(v) }));

const router    = useRouter();
const authStore = useAuthStore();
const toast     = useToast();
const { confirm } = useConfirm();

// Koordinator: hanya bisa VIEW (tidak bisa Create/Edit/Delete)
const canManagePO = computed(() =>
  ['superadmin', 'admin_sarpras', 'kd_sarpras', 'asp_wilayah'].includes(authStore.user?.role)
);
const canIssuePo = computed(() =>
  ['superadmin', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role)
);
const canUploadScan = computed(() =>
  ['superadmin', 'admin_sarpras', 'kd_sarpras', 'asp_wilayah'].includes(authStore.user?.role)
);

// Section switcher state: 'po' or 'bast'
const currentSection = ref('po');

// PO States
const isLoading = ref(false);
const downloadingPoId = ref(null);
const downloadingScanPoId = ref(null);
const issuingId = ref(null);
const deletingPoId = ref(null);
const pos = ref([]);
const search = ref('');
const activeTab = ref('all');
const showDraftModal = ref(false);
const detailPo = ref(null);
const scanTargetPo = ref(null);
const isUploadingScan = ref(false);

// PO Pagination (Standar: 10, 25 default, 50, 100)
const poCurrentPage = ref(1);
const poPerPageOption = ref(25);

// BAST States
const basts = ref([]);
const isBastLoading = ref(false);
const downloadingBastId = ref(null);
const downloadingScanBastId = ref(null);
const bastActiveTab = ref('all');
const searchBast = ref('');
const bastSortBy = ref('ticket_id');
const bastSortDir = ref('desc');
const bastScanTarget = ref(null);
const isUploadingBastScan = ref(false);
const showBastFormModal = ref(false);
const bastFormTicketId = ref(null);
const bastModalMode = ref('edit');

// BAST Pagination (Standar: 10, 25 default, 50, 100)
const bastCurrentPage = ref(1);
const bastPerPageOption = ref(25);

// Reset halaman saat filter berubah
watch([search, activeTab], () => {
  poCurrentPage.value = 1;
});
watch([searchBast, bastActiveTab], () => {
  bastCurrentPage.value = 1;
});

const tabs = computed(() => [
  { value: 'all',     icon: FileText,     label: 'Semua PO',       count: pos.value.length },
  { value: 'draft',   icon: Pencil,       label: 'Draf',           count: pos.value.filter(p => p.po_status === 'draft').length },
  { value: 'pending', icon: Clock,        label: 'Menunggu TTD',   count: pos.value.filter(p => ['pending_approval', 'pending_signature'].includes(p.po_status)).length },
  { value: 'signed',  icon: CheckCircle2, label: 'Arsip / Selesai', count: pos.value.filter(p => ['signed_archived', 'completed'].includes(p.po_status)).length },
]);

const currentTab = computed(() => tabs.value.find(t => t.value === activeTab.value));

const bastTabs = computed(() => [
  { value: 'all',     icon: FileText,     label: 'Semua BAST',           count: basts.value.length },
  { value: 'pending', icon: Clock,        label: 'Menunggu Scan TTD',    count: basts.value.filter(b => b.status === 'pending_signature' || b.status === 'draft').length },
  { value: 'signed',  icon: CheckCircle2, label: 'Arsip BAST (Selesai)', count: basts.value.filter(b => b.status === 'signed_archived').length },
]);

const currentBastTab = computed(() => bastTabs.value.find(t => t.value === bastActiveTab.value));

const bastEmptyIcon = computed(() => ({ pending: Clock, signed: CheckCircle2, all: Inbox }[bastActiveTab.value] || Inbox));
const bastEmptyTitle = computed(() => bastActiveTab.value === 'all' ? 'Belum Ada Berita Acara' : `Tidak Ada BAST ${currentBastTab.value?.label}`);
const bastEmptyDesc = computed(() => 'BAST diterbitkan dari Tiket yang telah disetujui / pekerjaan yang telah selesai.');

const poCategoryLabel = (po) => {
  if (po?.is_new_vendor_proposal) return 'Usulan';
  if (po?.is_incidental_vendor) return 'Insidental';
  if (po?.vendor_id || po?.vendor) return 'Master';
  return '';
};

const sortBy = ref('po_number');
const sortDir = ref('asc');

function toggleSort(col) {
  if (sortBy.value === col) {
    sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = col;
    sortDir.value = col === 'grand_total' ? 'desc' : 'asc';
  }
}

const filteredPos = computed(() => {
  let list = pos.value;
  if (activeTab.value === 'draft') {
    list = list.filter(p => p.po_status === 'draft');
  } else if (activeTab.value === 'pending') {
    list = list.filter(p => ['pending_approval', 'pending_signature'].includes(p.po_status));
  } else if (activeTab.value === 'signed') {
    list = list.filter(p => ['signed_archived', 'completed'].includes(p.po_status));
  }

  if (search.value.trim()) {
    const q = search.value.toLowerCase();
    list = list.filter(p =>
      p.po_number?.toLowerCase().includes(q) ||
      p.vendor?.name?.toLowerCase().includes(q) ||
      p.vendor_name_snapshot?.toLowerCase().includes(q) ||
      poCategoryLabel(p).toLowerCase().includes(q) ||
      p.ticket?.unit?.name?.toLowerCase().includes(q) ||
      p.unit?.name?.toLowerCase().includes(q) ||
      String(p.ticket_id || '').includes(q)
    );
  }

  list = [...list].sort((a, b) => {
    let cmp = 0;
    if (sortBy.value === 'grand_total') {
      cmp = Number(a.grand_total || 0) - Number(b.grand_total || 0);
    } else if (sortBy.value === 'category') {
      cmp = poCategoryLabel(a).localeCompare(poCategoryLabel(b), 'id-ID');
    } else if (sortBy.value === 'vendor') {
      cmp = (a.vendor?.name || a.vendor_name_snapshot || '').localeCompare(b.vendor?.name || b.vendor_name_snapshot || '', 'id-ID');
    } else if (sortBy.value === 'unit') {
      cmp = (a.ticket?.unit?.name || a.unit?.name || '').localeCompare(b.ticket?.unit?.name || b.unit?.name || '', 'id-ID');
    } else if (sortBy.value === 'status') {
      cmp = (a.po_status || '').localeCompare(b.po_status || '', 'id-ID');
    } else {
      const valA = (a[sortBy.value] || '').toString();
      const valB = (b[sortBy.value] || '').toString();
      cmp = valA.localeCompare(valB, 'id-ID');
    }
    return sortDir.value === 'asc' ? cmp : -cmp;
  });

  return list;
});

// PO Pagination Computeds
const poTotalPages = computed(() => Math.ceil(filteredPos.value.length / poPerPageOption.value) || 1);
const poPageStart  = computed(() => filteredPos.value.length === 0 ? 0 : (poCurrentPage.value - 1) * poPerPageOption.value + 1);
const poPageEnd    = computed(() => Math.min(poCurrentPage.value * poPerPageOption.value, filteredPos.value.length));
const paginatedPos = computed(() => {
  const start = (poCurrentPage.value - 1) * poPerPageOption.value;
  return filteredPos.value.slice(start, start + poPerPageOption.value);
});

const emptyStateIcon = computed(() => ({ draft: Pencil, pending: Clock, signed: CheckCircle2, all: Inbox }[activeTab.value] || Inbox));
const emptyStateTitle = computed(() => activeTab.value === 'all' ? 'Belum Ada Purchase Order' : `Tidak Ada PO ${currentTab.value?.label}`);
const emptyStateDesc = computed(() => 'Buat draf PO setelah tiket pengadaan disetujui oleh KD Sarpras.');

const loadPos = async () => {
  isLoading.value = true;
  try {
    const res = await api.get('/purchase-orders');
    pos.value = res.data?.data || res.data || [];
  } catch { pos.value = []; }
  finally { isLoading.value = false; }
};

async function downloadPoPdf(po) {
  downloadingPoId.value = po.id;
  try {
    const baseName = (po.po_number || `DRAF-PO-${String(po.id).padStart(4, '0')}`).replace(/[/\\]+/g, '-');
    await downloadApiFile(`/purchase-orders/${po.id}/pdf`, {}, `${baseName}.pdf`);
    toast.success('PDF Purchase Order berhasil diunduh.');
  } catch (err) {
    toast.error(err.message || 'Gagal mengunduh PDF PO.');
  } finally {
    downloadingPoId.value = null;
  }
}

async function viewPoScan(po) {
  if (!po?.scan_document_path) {
    toast.warning('Dokumen scan fisik belum diunggah untuk PO ini.');
    return;
  }
  downloadingScanPoId.value = po.id;
  try {
    const ext = po.scan_document_path.split('.').pop() || 'pdf';
    const baseName = (po.po_number || `PO-${String(po.id).padStart(4, '0')}`).replace(/[/\\]+/g, '-');
    await downloadApiFile(`/purchase-orders/${po.id}/scan`, {}, `SCAN-${baseName}.${ext}`);
    toast.success('Berkas scan PO berhasil diunduh untuk diperiksa.');
  } catch (err) {
    toast.error(err?.message || 'Gagal mengunduh berkas scan PO.');
  } finally {
    downloadingScanPoId.value = null;
  }
}

async function issuePoNumber(po) {
  issuingId.value = po.id;
  try {
    const res = await api.post(`/purchase-orders/${po.id}/issue-number`);
    toast.success(res?.message || 'Nomor PO resmi berhasil diterbitkan.');
    await loadPos();
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal menerbitkan nomor PO.');
  } finally {
    issuingId.value = null;
  }
}

async function deleteDraftPo(po, closeDetailModal = false) {
  if (!po || po.po_status !== 'draft') return;
  const vendorLabel = po.vendor?.name || po.vendor_name_snapshot || 'Vendor';
  const confirmed = await confirm({
    title: `Hapus DRAF-${po.id}`,
    message: `Apakah Anda yakin ingin menghapus Draf PO untuk "${vendorLabel}" (${formatRp(po.grand_total)})? Tindakan ini tidak dapat dibatalkan.`,
    confirmLabel: 'Ya, Hapus Draf',
    cancelLabel: 'Batal',
    type: 'danger',
  });
  if (!confirmed) return;

  deletingPoId.value = po.id;
  try {
    const res = await api.delete(`/purchase-orders/${po.id}`);
    toast.success(res?.message || `DRAF-${po.id} berhasil dihapus.`);
    if (closeDetailModal || Number(detailPo.value?.id) === Number(po.id)) {
      detailPo.value = null;
    }
    await loadPos();
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Gagal menghapus Draf PO.');
  } finally {
    deletingPoId.value = null;
  }
}

const showPoNotes = ref(false);

async function openDetailModal(po) {
  showPoNotes.value = false;
  detailPo.value = po;
  try {
    const res = await api.get(`/purchase-orders/${po.id}`);
    if (res?.data) detailPo.value = res.data;
  } catch {
    // keep list item fallback
  }
}

function goToRelatedTicket(ticketId) {
  detailPo.value = null;
  router.push(`/tickets/${ticketId}`);
}

const detailPoNotes = computed(() => {
  const raw = detailPo.value?.notes;
  if (!raw) return [];
  if (Array.isArray(raw)) {
    return raw.map(n => String(n || '').trim()).filter(Boolean);
  }
  if (typeof raw === 'string') {
    try {
      const parsed = JSON.parse(raw);
      if (Array.isArray(parsed)) return parsed.map(n => String(n || '').trim()).filter(Boolean);
    } catch { /* fallback newline split */ }
    return raw.split('\n').map(n => n.trim()).filter(Boolean);
  }
  return [];
});

function openScanModal(po) {
  bastScanTarget.value = null;
  scanTargetPo.value = po;
}

function toggleBastSort(col) {
  if (bastSortBy.value === col) {
    bastSortDir.value = bastSortDir.value === 'asc' ? 'desc' : 'asc';
  } else {
    bastSortBy.value = col;
    bastSortDir.value = col === 'ticket_id' ? 'desc' : 'asc';
  }
}

const filteredBasts = computed(() => {
  let list = basts.value;
  if (bastActiveTab.value === 'pending') {
    list = list.filter(b => b.status === 'pending_signature' || b.status === 'draft');
  } else if (bastActiveTab.value === 'signed') {
    list = list.filter(b => b.status === 'signed_archived');
  }

  if (searchBast.value.trim()) {
    const q = searchBast.value.toLowerCase();
    list = list.filter(b => {
      const tid = String(b.ticket_id || '');
      const unit = (b.ticket?.unit?.name || '').toLowerCase();
      const type = (b.bast_type || '').toLowerCase();
      const exec = (b.executor_or_vendor_name || '').toLowerCase();
      const recipient = (b.disposal_recipient || '').toLowerCase();
      const work = (b.work_details || '').toLowerCase();
      const title = (b.ticket?.title || '').toLowerCase();
      return tid.includes(q) || unit.includes(q) || type.includes(q) || exec.includes(q) || recipient.includes(q) || work.includes(q) || title.includes(q);
    });
  }

  return [...list].sort((a, b) => {
    let cmp = 0;
    if (bastSortBy.value === 'ticket_id' || bastSortBy.value === 'id') {
      cmp = Number(a.ticket_id || a.id || 0) - Number(b.ticket_id || b.id || 0);
    } else if (bastSortBy.value === 'unit') {
      cmp = (a.ticket?.unit?.name || '').localeCompare(b.ticket?.unit?.name || '', 'id-ID');
    } else if (bastSortBy.value === 'bast_type') {
      cmp = (a.bast_type || '').localeCompare(b.bast_type || '', 'id-ID');
    } else if (bastSortBy.value === 'executor') {
      cmp = (a.executor_or_vendor_name || '').localeCompare(b.executor_or_vendor_name || '', 'id-ID');
    } else {
      const valA = (a[bastSortBy.value] || '').toString();
      const valB = (b[bastSortBy.value] || '').toString();
      cmp = valA.localeCompare(valB, 'id-ID');
    }
    return bastSortDir.value === 'asc' ? cmp : -cmp;
  });
});

// BAST Pagination Computeds
const bastTotalPages = computed(() => Math.ceil(filteredBasts.value.length / bastPerPageOption.value) || 1);
const bastPageStart  = computed(() => filteredBasts.value.length === 0 ? 0 : (bastCurrentPage.value - 1) * bastPerPageOption.value + 1);
const bastPageEnd    = computed(() => Math.min(bastCurrentPage.value * bastPerPageOption.value, filteredBasts.value.length));
const paginatedBasts = computed(() => {
  const start = (bastCurrentPage.value - 1) * bastPerPageOption.value;
  return filteredBasts.value.slice(start, start + bastPerPageOption.value);
});

const loadBasts = async () => {
  isBastLoading.value = true;
  try {
    const res = await api.get('/bast-documents');
    basts.value = res.data?.data || res.data || [];
  } catch {
    basts.value = [];
  } finally {
    isBastLoading.value = false;
  }
};

async function downloadBastPdf(bast) {
  downloadingBastId.value = bast.id;
  try {
    const type = (bast.bast_type || 'BAST').toUpperCase();
    const fname = `BAST-${type}-Tiket-${String(bast.ticket_id).padStart(4, '0')}.pdf`;
    await downloadApiFile(`/bast-documents/${bast.ticket_id}/pdf`, {}, fname);
    toast.success('PDF BAST berhasil diunduh.');
  } catch (err) {
    toast.error(err?.message || 'Gagal mengunduh PDF BAST.');
  } finally {
    downloadingBastId.value = null;
  }
}

async function viewBastScan(bast) {
  if (!bast.scan_document_path) {
    toast.warning('Dokumen scan fisik belum diunggah untuk BAST ini.');
    return;
  }
  downloadingScanBastId.value = bast.id;
  try {
    const ext = bast.scan_document_path.split('.').pop() || 'pdf';
    const type = (bast.bast_type || 'BAST').toUpperCase();
    const fname = `SCAN-BAST-${type}-Tiket-${String(bast.ticket_id).padStart(4, '0')}.${ext}`;
    await downloadApiFile(`/bast-documents/${bast.ticket_id}/scan`, {}, fname);
    toast.success('Berkas scan BAST berhasil diunduh untuk diperiksa.');
  } catch (err) {
    toast.error(err?.message || 'Gagal mengunduh berkas scan BAST.');
  } finally {
    downloadingScanBastId.value = null;
  }
}

function openBastModal(bast, mode = 'edit') {
  if (!bast?.ticket_id) return;
  bastFormTicketId.value = bast.ticket_id;
  bastModalMode.value = mode;
  showBastFormModal.value = true;
}

const activeScanModalProps = computed(() => {
  if (scanTargetPo.value) {
    return buildPoScanModalProps(scanTargetPo.value);
  }
  if (bastScanTarget.value) {
    return {
      ...buildBastScanModalProps(bastScanTarget.value),
      showEditBaButton: canManagePO.value,
    };
  }
  return { show: false };
});

const activeScanUploading = computed(() =>
  isUploadingScan.value || isUploadingBastScan.value
);

function closeScanModal() {
  scanTargetPo.value = null;
  bastScanTarget.value = null;
}

function switchScanToEditBast() {
  const target = bastScanTarget.value;
  if (!target?.ticket_id) return;
  bastScanTarget.value = null;
  openBastModal(target, 'edit');
}

function openBastScanModal(bast) {
  scanTargetPo.value = null;
  bastScanTarget.value = bast;
}

async function handleUploadScanSubmit(file) {
  if (!file) return;

  if (scanTargetPo.value) {
    isUploadingScan.value = true;
    try {
      const formData = new FormData();
      formData.append('scan', file);
      await api.post(`/purchase-orders/${scanTargetPo.value.id}/upload-scan`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      toast.success('Scan PO bertanda tangan berhasil diunggah & diarsipkan.');
      scanTargetPo.value = null;
      await loadPos();
    } catch (err) {
      toast.error(err?.response?.data?.message || err?.message || 'Gagal mengunggah scan PO.');
    } finally {
      isUploadingScan.value = false;
    }
    return;
  }

  if (bastScanTarget.value) {
    isUploadingBastScan.value = true;
    try {
      const formData = new FormData();
      formData.append('scan', file);
      await api.post(`/bast-documents/${bastScanTarget.value.ticket_id}/upload-scan`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      toast.success('Scan BAST bertanda tangan berhasil diunggah & tiket selesai diarsipkan.');
      bastScanTarget.value = null;
      await Promise.all([loadBasts(), loadPos()]);
    } catch (err) {
      toast.error(err?.response?.data?.message || err?.message || 'Gagal mengunggah scan BAST.');
    } finally {
      isUploadingBastScan.value = false;
    }
  }
}

const formatType = (t) => ({ perbaikan:'Perbaikan', pengadaan:'Pengadaan', mutasi:'Mutasi', pemutihan:'Pemutihan', pemeliharaan:'Pemeliharaan' }[t] || t);
const procedureBadge = (t) => ({
  perbaikan: 'badge-neutral',
  pengadaan: 'badge-info',
  mutasi: 'badge-warning',
  pemutihan: 'badge-neutral',
  pemeliharaan: 'badge-success'
}[t] || 'badge-neutral');
const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' }) : '-';

const formatRp = (val) => {
  if (!val) return 'Rp 0';
  return 'Rp ' + Number(val).toLocaleString('id-ID');
};

const statusLabel = (s) => ({
  draft: 'Draf',
  pending_approval: 'Menunggu TTD',
  pending_signature: 'Menunggu TTD',
  signed_archived: 'Arsip TTD',
  completed: 'Selesai',
  rejected: 'Ditolak',
}[s] || s || '—');

const statusBadge = (s) => ({
  draft: 'badge-secondary',
  pending_approval: 'badge-warning',
  pending_signature: 'badge-warning',
  signed_archived: 'badge-info',
  completed: 'badge-success',
  rejected: 'badge-error',
}[s] || 'badge-secondary');

onMounted(async () => {
  await Promise.all([loadPos(), loadBasts()]);
});
</script>

<style scoped>
.po-page { display: flex; flex-direction: column; gap: 0.9rem; }

/* Override page-header margin to prevent double-gap */
.page-header { margin-bottom: 0; }

/* ── Module Switcher (PO vs BAST) ── */
.section-nav-wrapper {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 6px;
  padding: 0.25rem;
  display: inline-flex;
  width: fit-content;
  box-shadow: var(--shadow-sm);
}

.section-nav {
  display: flex;
  gap: 0.25rem;
  flex-wrap: wrap;
}

.section-nav-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.42rem 0.85rem;
  font-size: 0.82rem;
  font-weight: 600;
  font-family: inherit;
  border-radius: 4px;
  border: none;
  background: transparent;
  color: var(--text-secondary);
  cursor: pointer;
  transition: background-color 0.12s, color 0.12s;
}

.section-nav-btn:hover {
  color: var(--text-primary);
  background: var(--bg-surface-subtle);
}

.section-nav-btn.active {
  background: var(--color-primary);
  color: #fff;
}

.section-count-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.1rem 0.4rem;
  border-radius: 4px;
  background: rgba(15, 23, 42, 0.08);
  color: inherit;
}
.dark .section-count-badge {
  background: rgba(255, 255, 255, 0.1);
}

.section-nav-btn.active .section-count-badge {
  background: rgba(255, 255, 255, 0.22);
  color: #fff;
}

/* ── Tabs ── */
.po-tabs {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 0.75rem;
  border-bottom: 2px solid var(--border-color);
  padding-bottom: 0;
}
.po-tabs-scroll {
  display: flex;
  gap: 0.25rem;
  min-width: 0;
}
.po-tabbar-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 0.65rem;
  flex-shrink: 0;
}
.bast-info-banner {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.35rem 0.7rem;
  border-radius: var(--radius-md, 8px);
  background: var(--color-info-bg);
  color: var(--color-info);
  border: 1px solid var(--color-info-border);
  font-size: 0.73rem;
  font-weight: 600;
  line-height: 1.35;
}
.bast-info-icon {
  width: 15px;
  height: 15px;
  flex-shrink: 0;
}

.po-tab {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  padding: 0.5rem 0.8rem;
  font-size: 0.82rem;
  font-weight: 600;
  font-family: inherit;
  color: var(--text-muted);
  background: none;
  border: none;
  border-bottom: 2px solid transparent;
  margin-bottom: -2px;
  cursor: pointer;
  border-radius: 4px 4px 0 0;
  transition: color 0.12s, border-color 0.12s, background 0.12s;
}

.po-tab:hover { color: var(--text-primary); background: var(--bg-surface-subtle); }

.po-tab.active {
  color: var(--color-primary);
  border-bottom-color: var(--color-primary);
  font-weight: 700;
}
.dark .po-tab.active {
  color: var(--color-info);
  border-bottom-color: var(--color-info);
}

.po-tab-badge {
  background: var(--color-primary);
  color: #fff;
  font-size: 0.68rem;
  font-weight: 700;
  padding: 1px 5px;
  border-radius: 4px;
  min-width: 18px;
  text-align: center;
}

/* ── Card Header ── */
.po-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  flex-wrap: wrap;
}

.po-card-title {
  display: flex;
  align-items: center;
  gap: 0.375rem;
  font-size: 0.88rem;
  font-weight: 700;
  color: var(--text-primary);
}

/* ── Search ── */
.po-search-wrap { position: relative; display: flex; align-items: center; }
.po-search-icon { position: absolute; left: 0.65rem; color: var(--text-muted); pointer-events: none; }
.po-search-input {
  padding: 0.4rem 0.75rem 0.4rem 2.05rem;
  border: 1px solid var(--border-input);
  border-radius: 4px;
  background: var(--bg-input);
  font-size: 0.82rem;
  font-family: inherit;
  color: var(--text-primary);
  outline: none;
  width: 240px;
  transition: border-color 0.15s, box-shadow 0.15s;
}
.po-search-input:focus {
  border-color: var(--color-primary);
  box-shadow: 0 0 0 2px rgba(26,58,107,0.12);
}

/* ── Empty ── */
.po-empty {
  padding: 2.75rem 1.5rem;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
}
.po-empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  margin-bottom: 0.2rem;
}
.po-spinner {
  width: 40px; height: 40px;
  border: 3px solid var(--border-color);
  border-top-color: var(--color-primary);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}
.po-empty-title { font-size: 1.125rem; font-weight: 700; color: var(--text-primary); margin: 0; }
.po-empty-text { font-size: 0.9rem; color: var(--text-muted); margin: 0; max-width: 360px; }

/* ── Table ── */
.po-table-wrap { overflow-x: auto; }
.po-row { transition: background 0.12s; }
.po-row:hover td { background: var(--bg-surface-subtle) !important; }

.po-number {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  font-size: 0.875rem;
  color: var(--color-primary);
}
:global(.dark) .po-number {
  color: var(--color-info);
}

.po-vendor { display: block; font-weight: 600; font-size: 0.875rem; color: var(--text-primary); }
.po-vendor-pic { display: block; font-size: 0.75rem; color: var(--text-muted); }

.po-badge-v-master {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.69rem;
  font-weight: 600;
  padding: 0.14rem 0.45rem;
  border-radius: 4px;
  background: var(--color-info-bg);
  color: var(--color-info);
  border: 1px solid var(--color-info-border);
  white-space: nowrap;
}
.po-badge-v-proposal {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.69rem;
  font-weight: 600;
  padding: 0.14rem 0.45rem;
  border-radius: 4px;
  background: var(--color-warning-bg);
  color: var(--color-warning);
  border: 1px solid var(--color-warning-border);
  white-space: nowrap;
}
.po-badge-v-incidental {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.69rem;
  font-weight: 600;
  padding: 0.14rem 0.45rem;
  border-radius: 4px;
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  border: 1px solid var(--border-color);
  white-space: nowrap;
}
.po-cat-pill {
  font-size: 0.7rem;
  padding: 0.15rem 0.48rem;
}
.po-detail-meta-line {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.76rem;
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
.po-vendor-specialty-hint {
  font-size: 0.72rem;
  color: #d97706;
  font-style: italic;
  max-width: 160px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.dark .po-vendor-specialty-hint {
  color: #fbbf24;
}

.po-ticket-id {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  font-weight: 700;
  color: var(--color-primary);
  cursor: pointer;
  text-decoration: none;
}
.po-ticket-id:hover {
  text-decoration: underline;
}

.ticket-id-badge {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--color-primary);
  background: rgba(26,58,107,0.08);
  padding: 0.15rem 0.45rem;
  border-radius: 5px;
  cursor: pointer;
  display: inline-block;
  transition: all 0.15s;
  text-decoration: none;
}
.ticket-id-badge:hover {
  background: rgba(26,58,107,0.16);
  color: #0f2442;
}

.bast-table th,
.bast-table td {
  padding: 0.52rem 0.55rem;
}
.bast-table th {
  font-size: 0.7rem;
  letter-spacing: 0.03em;
}

.bast-id-group {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 3px;
  max-width: 155px;
}

.bast-code-sub {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  font-size: 0.68rem;
  color: var(--text-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 100%;
  letter-spacing: -0.02em;
}

.bast-unit-cell {
  display: flex;
  flex-direction: column;
  gap: 2px;
  max-width: 145px;
}

.bast-unit-name {
  font-weight: 700;
  font-size: 0.84rem;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.bast-ticket-title {
  font-size: 0.73rem;
  color: var(--text-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  display: block;
}

.bast-executor {
  display: block;
  font-weight: 600;
  font-size: 0.8rem;
  color: var(--text-secondary);
  max-width: 138px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.bast-actions {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  flex-wrap: nowrap;
  white-space: nowrap;
}

.po-unit { font-size: 0.875rem; color: var(--text-secondary); }
.po-total { font-weight: 700; color: var(--text-primary); font-size: 0.9rem; }

.po-actions {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  flex-wrap: nowrap;
  white-space: nowrap;
}

/* ── Modal ── */
.po-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.45);
  backdrop-filter: blur(4px);
  z-index: 900;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.po-modal {
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: 6px;
  width: 100%;
  max-width: 520px;
  box-shadow: var(--shadow-lg);
  overflow: hidden;
  animation: modal-in 0.15s ease;
}

.po-modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.9rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
}

.po-modal-title { font-size: 1rem; font-weight: 700; color: var(--text-primary); margin: 0; }

.po-modal-close {
  width: 28px; height: 28px;
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  border-radius: 4px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  transition: background 0.12s, color 0.12s;
}
.po-modal-close:hover { background: var(--bg-page); color: var(--text-primary); }

.po-modal-body { padding: 1.15rem 1.25rem; }

.po-modal-info {
  display: flex;
  gap: 0.75rem;
  background: rgba(26,58,107,0.06);
  border-radius: var(--radius-md);
  padding: 0.875rem 1rem;
  border-left: 3px solid var(--color-primary);
}
.po-modal-info-icon { font-size: 1.125rem; flex-shrink: 0; }
.po-modal-info p { font-size: 0.875rem; color: var(--text-secondary); margin: 0; line-height: 1.5; }

.po-modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--border-color);
  background: var(--bg-page);
}

/* ── Pagination ── */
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
.pagination-controls {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}
.per-page-wrap {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.per-page-label {
  font-size: 0.78rem;
  color: var(--text-muted);
}
.per-page-select {
  height: 30px;
  font-size: 0.78rem;
  padding: 0 1.5rem 0 0.5rem;
  width: auto;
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
}

.po-modal--detail {
  max-width: 660px;
  max-height: 88vh;
  overflow-y: auto;
  overflow-x: hidden;
}
.po-detail-body {
  display: block;
}
.po-detail-table-wrap {
  overflow-x: auto;
  overflow-y: visible;
  margin-bottom: 1rem;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md, 10px);
}
.po-detail-ticket-link {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.2rem 0.55rem;
  border-radius: 4px;
  border: 1px solid rgba(26, 58, 107, 0.25);
  background: rgba(26, 58, 107, 0.07);
  color: var(--color-primary);
  font-size: 0.75rem;
  font-weight: 700;
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  cursor: pointer;
  transition: background-color 0.12s, color 0.12s, border-color 0.12s;
}
.dark .po-detail-ticket-link {
  color: var(--color-info);
  background: var(--color-info-bg);
  border-color: var(--color-info-border);
}
.po-detail-ticket-link:hover {
  background: var(--color-primary);
  color: #ffffff;
  border-color: var(--color-primary);
}

.po-detail-notes-box {
  background: var(--bg-surface-subtle, var(--bg-page));
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md, 6px);
  overflow: hidden;
}
.po-notes-toggle {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.7rem 1rem;
  background: transparent;
  border: none;
  cursor: pointer;
  color: var(--text-primary);
  transition: background 0.15s ease;
}
.po-notes-toggle:hover {
  background: var(--bg-hover, rgba(0,0,0,0.03));
}
.po-notes-toggle-left {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.8rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.po-notes-count {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.1rem 0.42rem;
  border-radius: 4px;
  background: rgba(26, 58, 107, 0.1);
  color: var(--color-primary);
}
.dark .po-notes-count {
  background: var(--color-info-bg);
  color: var(--color-info);
}
.po-notes-toggle-right {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.76rem;
  font-weight: 600;
  color: var(--text-muted);
}
.po-notes-chevron {
  display: inline-block;
  font-size: 0.9rem;
  transition: transform 0.2s ease;
}
.po-notes-chevron.is-open {
  transform: rotate(180deg);
}
.po-detail-notes-content {
  padding: 0.7rem 1rem 0.85rem;
  border-top: 1px solid var(--border-color);
}
.po-detail-notes-list {
  margin: 0;
  padding-left: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  font-size: 0.82rem;
  color: var(--text-secondary);
  line-height: 1.45;
}
.po-detail-notes-empty {
  margin: 0;
  font-size: 0.8rem;
  font-style: italic;
  color: var(--text-muted);
}

@keyframes spin { to { transform: rotate(360deg); } }
@keyframes modal-in { from { opacity: 0; transform: scale(0.95) translateY(-10px); } to { opacity: 1; transform: none; } }

@media (max-width: 768px) {
  .po-page {
    max-width: 100%;
    min-width: 0;
  }
  .section-nav-wrapper {
    width: 100%;
  }
  .section-nav {
    width: 100%;
    flex-wrap: wrap;
  }
  .section-nav-btn {
    flex: 1 1 auto;
    justify-content: center;
    padding: 0.55rem 0.85rem;
    font-size: 0.84rem;
  }
  .po-tabbar-row {
    flex-direction: column;
    align-items: stretch;
    gap: 0.5rem;
    border-bottom: none;
  }
  .po-tabs-scroll {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-bottom: 2px solid var(--border-color);
    padding-bottom: 0;
    max-width: 100%;
  }
  .po-tab {
    white-space: nowrap;
    flex-shrink: 0;
    padding: 0.55rem 0.75rem;
    font-size: 0.82rem;
  }
  .po-tabbar-actions {
    margin-bottom: 0;
    justify-content: flex-start;
    flex-wrap: wrap;
  }
  .po-tabbar-actions > .btn {
    width: 100%;
    justify-content: center;
  }
  .bast-info-banner {
    display: flex;
    align-items: flex-start;
    width: 100%;
    padding: 0.5rem 0.75rem;
    font-size: 0.75rem;
    line-height: 1.4;
  }
  .bast-info-icon {
    margin-top: 1px;
  }
  .po-card-header {
    padding: 0.875rem 1rem;
    flex-direction: column;
    align-items: stretch;
    gap: 0.65rem;
  }
  .po-search-wrap,
  .po-search-input {
    width: 100%;
  }
  .po-modal {
    max-height: 92dvh;
    overflow-y: auto;
  }
  .po-modal-footer {
    flex-wrap: wrap;
    padding: 0.875rem 1rem;
  }
}
</style>
