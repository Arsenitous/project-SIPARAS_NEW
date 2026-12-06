<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<title>Tiket #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }} — SIPARAS YGPKB</title>
<style>
  @page { size: A4 portrait; margin: 18mm 16mm 18mm 16mm; }
  body {
    font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
    font-size: 9.5px;
    color: #1e293b;
    background: #ffffff;
    line-height: 1.45;
    margin: 0;
    padding: 0;
  }
  p, h1, h2, h3, div { margin: 0; padding: 0; }
  table { width: 100%; border-collapse: collapse; }

  /* ── HEADER / KOP SURAT (DomPDF Native Table) ── */
  .header-table {
    width: 100%;
    border-bottom: 2.5px solid #1a3a6b;
    margin-bottom: 14px;
  }
  .header-table td { vertical-align: middle; padding-bottom: 10px; }
  .logo-cell { width: 58px; text-align: left; }
  .logo-img { width: 50px; height: auto; display: block; }
  .logo-fallback {
    width: 48px; height: 48px; background: #1a3a6b; border-radius: 6px;
    color: #fff; font-weight: bold; font-size: 9px; text-align: center;
    line-height: 48px; letter-spacing: 0.5px;
  }
  .org-cell { padding-left: 10px; padding-right: 10px; text-align: left; }
  .doc-org { font-size: 11.5px; font-weight: bold; color: #1a3a6b; letter-spacing: 0.2px; }
  .doc-subtitle { font-size: 8.5px; color: #475569; margin-top: 2px; }
  .doc-address { font-size: 7.5px; color: #64748b; margin-top: 1px; }
  .doctype-cell { width: 150px; text-align: right; }
  .doc-doctype-title { font-size: 12.5px; font-weight: bold; color: #1a3a6b; letter-spacing: 0.5px; text-transform: uppercase; }
  .doc-doctype-num { font-size: 11.5px; font-weight: bold; color: #b48a2c; margin-top: 2px; }

  /* ── STATUS BAR (Vertically Centered Table) ── */
  .status-bar-wrap {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 8px 12px;
    margin-bottom: 16px;
  }
  .status-bar-table td { vertical-align: middle; }
  .status-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 12px;
    font-size: 8.5px;
    font-weight: bold;
    letter-spacing: 0.4px;
    text-transform: uppercase;
    margin-right: 6px;
  }
  .badge-approved   { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
  .badge-rejected   { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
  .badge-pending    { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
  .badge-inprogress { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
  .badge-neutral    { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

  .urgency-high   { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
  .urgency-medium { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
  .urgency-low    { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }

  .print-date-cell {
    text-align: right;
    font-size: 9px;
    color: #475569;
    white-space: nowrap;
  }

  /* ── TITLE ── */
  .ticket-title { font-size: 14px; font-weight: bold; color: #0f172a; margin-bottom: 3px; }
  .ticket-routing { font-size: 9px; color: #64748b; margin-bottom: 14px; }

  /* ── INFO TABLE ── */
  .info-table { width: 100%; margin-bottom: 16px; }
  .info-table td {
    padding: 5.5px 8px;
    border-bottom: 1px solid #e2e8f0;
    vertical-align: top;
  }
  .info-label {
    width: 155px;
    font-weight: bold;
    color: #475569;
    font-size: 8.5px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    background: #f8fafc;
  }
  .info-value { color: #0f172a; font-size: 10px; }

  /* ── ITEMS TABLE ── */
  .section-title {
    font-size: 10px;
    font-weight: bold;
    color: #1a3a6b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin: 14px 0 7px;
    padding-bottom: 4px;
    border-bottom: 1.5px solid #cbd5e1;
  }
  .items-table { width: 100%; font-size: 9.5px; margin-bottom: 14px; }
  .items-table thead tr { background: #1a3a6b; color: #ffffff; }
  .items-table thead th {
    padding: 6px 8px;
    text-align: left;
    font-weight: bold;
    font-size: 8.5px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
  }
  .items-table tbody tr:nth-child(even) { background: #f8fafc; }
  .items-table td { padding: 5.5px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
  .items-table tfoot tr { background: #f1f5f9; font-weight: bold; }
  .items-table tfoot td { padding: 7px 8px; border-top: 2px solid #1a3a6b; }
  .text-right { text-align: right; }
  .text-center { text-align: center; }

  /* ── DOKUMENTASI FOTO (PROPOSIONAL & TERBINGKAI RAPI) ── */
  .photos-section {
    margin-top: 12px;
    margin-bottom: 12px;
    page-break-inside: avoid;
  }
  .photos-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 8px 6px;
    margin-top: 5px;
  }
  .photo-cell {
    width: 33.33%;
    vertical-align: top;
    padding: 0;
  }
  .photo-cell--empty {
    border: none;
    background: transparent;
  }
  .photo-card {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 6px;
    text-align: center;
  }
  .photo-frame {
    height: 105px;
    text-align: center;
    vertical-align: middle;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 4px;
    overflow: hidden;
  }
  .photo-thumb {
    max-height: 100px;
    max-width: 100%;
    height: auto;
    width: auto;
    display: inline-block;
    vertical-align: middle;
    margin-top: 2px;
  }
  .photo-missing {
    height: 75px;
    padding-top: 25px;
    font-size: 8px;
    color: #94a3b8;
    font-style: italic;
  }
  .photo-caption {
    font-size: 8px;
    font-weight: bold;
    color: #1a3a6b;
    margin-top: 4px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
  }

  /* ── SYSTEM TRACKING / DIGITAL APPROVAL BLOCK (Pengganti TTD Basah) ── */
  .tracking-box {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 12px 10px;
    margin-top: 16px;
    page-break-inside: avoid;
  }
  .tracking-header {
    font-size: 9px;
    font-weight: bold;
    color: #1a3a6b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin: 0 4px 10px 4px;
    padding-bottom: 5px;
    border-bottom: 1px solid #e2e8f0;
  }
  .tracking-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; }
  .track-card {
    width: 33.33%;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    padding: 9px 10px;
    vertical-align: top;
  }
  .track-card--done    { border-top: 3px solid #16a34a; }
  .track-card--pending { border-top: 3px solid #d97706; }
  .track-card--reject  { border-top: 3px solid #dc2626; }
  .track-card--bypass  { border-top: 3px solid #2563eb; }

  .track-step-label {
    font-size: 8px;
    font-weight: bold;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 4px;
  }
  .track-badge {
    display: inline-block;
    padding: 2px 7px;
    border-radius: 4px;
    font-size: 8px;
    font-weight: bold;
    text-transform: uppercase;
    margin-bottom: 6px;
  }
  .track-actor {
    font-size: 9.5px;
    font-weight: bold;
    color: #0f172a;
    margin-bottom: 1px;
  }
  .track-role {
    font-size: 8px;
    color: #64748b;
    margin-bottom: 4px;
  }
  .track-time {
    font-size: 8px;
    color: #475569;
  }
  .track-notes {
    font-size: 8px;
    color: #334155;
    font-style: italic;
    margin-top: 5px;
    padding: 4px 6px;
    background: #f1f5f9;
    border-left: 2px solid #94a3b8;
  }
  .digital-stamp-note {
    margin-top: 10px;
    padding-top: 7px;
    border-top: 1px dashed #cbd5e1;
    font-size: 8px;
    color: #475569;
    text-align: center;
  }

  /* ── FOOTER ── */
  .doc-footer {
    margin-top: 18px;
    padding-top: 8px;
    border-top: 1px solid #e2e8f0;
    text-align: center;
    font-size: 8px;
    color: #94a3b8;
  }
</style>
</head>
<body>

@php
  $statusLabels = [
    'submitted_to_asp'  => 'Menunggu Review ASP',
    'submitted_to_kd'   => 'Menunggu Approval KD',
    'revision_required' => 'Perlu Revisi',
    'approved'          => 'Disetujui',
    'in_progress'       => 'Sedang Diproses',
    'completed'         => 'Selesai',
    'signed_archived'   => 'Selesai (Arsip BAST)',
    'rejected'          => 'Ditolak',
  ];
  $urgencyLabels = [
    'rendah'         => 'Rendah',
    'sedang'         => 'Sedang',
    'tinggi_darurat' => 'Tinggi / Darurat',
  ];
  $roleLabels = [
    'superadmin'        => 'Super Administrator',
    'kepsek'            => 'Kepala Sekolah',
    'dept_ygpkb'        => 'Departemen YGPKB',
    'asp_wilayah'       => 'ASP Wilayah',
    'kd_sarpras'        => 'Kepala Divisi Sarpras',
    'admin_sarpras'     => 'Admin Sarpras',
    'koordinator_ski'   => 'Koordinator SKI',
    'koordinator_utama' => 'Koordinator Utama',
  ];
  $routingLabels = [
    'jalur_1_sekolah'   => 'Jalur 1 — Sekolah (Review ASP Wilayah ➔ Approval KD Sarpras)',
    'jalur_2_langsung'  => 'Jalur 2 — Langsung ke KD Sarpras (Bypass ASP)',
  ];

  $printedAt = now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB';
  $createdAt = $ticket->created_at ? $ticket->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '—';
  $aspAt     = $ticket->asp_approval_at ? $ticket->asp_approval_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : null;
  $kdAt      = $ticket->kd_approval_at ? $ticket->kd_approval_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : null;

  $aspStatus = $ticket->asp_approval_status ?? 'pending';
  $kdStatus  = $ticket->kd_approval_status ?? 'pending';

  $aspStatusText = [
    'approved'          => 'Disetujui ASP',
    'bypass'            => 'Bypass (Langsung KD)',
    'revision_required' => 'Minta Revisi',
    'rejected'          => 'Ditolak ASP',
    'pending'           => 'Menunggu Review',
  ][$aspStatus] ?? ucfirst($aspStatus);

  $kdStatusText = [
    'approved'          => 'Disetujui KD Sarpras',
    'revision_required' => 'Minta Revisi',
    'rejected'          => 'Ditolak KD',
    'pending'           => 'Menunggu Approval',
  ][$kdStatus] ?? ucfirst($kdStatus);

  $aspCardClass = match($aspStatus) {
    'approved' => 'track-card--done',
    'bypass'   => 'track-card--bypass',
    'rejected' => 'track-card--reject',
    default    => 'track-card--pending',
  };
  $aspBadgeClass = match($aspStatus) {
    'approved' => 'badge-approved',
    'bypass'   => 'badge-inprogress',
    'rejected' => 'badge-rejected',
    default    => 'badge-pending',
  };

  $kdCardClass = match($kdStatus) {
    'approved' => 'track-card--done',
    'rejected' => 'track-card--reject',
    default    => 'track-card--pending',
  };
  $kdBadgeClass = match($kdStatus) {
    'approved' => 'badge-approved',
    'rejected' => 'badge-rejected',
    default    => 'badge-pending',
  };
@endphp

<!-- 1. HEADER / KOP SURAT RESMI -->
<table class="header-table">
  <tr>
    <td class="logo-cell">
      @if(file_exists(public_path('images/logo_ygpkb.png')))
        <img src="{{ public_path('images/logo_ygpkb.png') }}" class="logo-img" alt="Logo YGPKB">
      @else
        <div class="logo-fallback">YGPKB</div>
      @endif
    </td>
    <td class="org-cell">
      <div class="doc-org">Yayasan Gereja Protestan Kampung Bali (YGPKB)</div>
      <div class="doc-subtitle">Sistem Informasi Prasarana &amp; Sarana (SIPARAS) · Divisi Sarpras</div>
      <div class="doc-address">Jl. Sisingamangaraja No. 114 - 118, Pontianak 78117 · Kalimantan Barat</div>
    </td>
    <td class="doctype-cell">
      <div class="doc-doctype-title">Tiket {{ strtoupper($ticket->procedure_type) }}</div>
      <div class="doc-doctype-num">#{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }}</div>
    </td>
  </tr>
</table>

<!-- 2. STATUS BAR & TANGGAL CETAK (Rata Tengah Vertikal) -->
<div class="status-bar-wrap">
  <table class="status-bar-table">
    <tr>
      <td style="text-align: left;">
        <span class="status-badge
          @if(in_array($ticket->status, ['approved','completed','signed_archived'])) badge-approved
          @elseif($ticket->status === 'rejected') badge-rejected
          @elseif($ticket->status === 'in_progress') badge-inprogress
          @else badge-pending @endif
        ">{{ $statusLabels[$ticket->status] ?? strtoupper(str_replace('_',' ',$ticket->status)) }}</span>
        <span class="status-badge
          @if($ticket->urgency_level === 'tinggi_darurat') urgency-high
          @elseif($ticket->urgency_level === 'sedang') urgency-medium
          @else urgency-low @endif
        ">Urgensi: {{ $urgencyLabels[$ticket->urgency_level] ?? ucfirst($ticket->urgency_level) }}</span>
      </td>
      <td class="print-date-cell">
        Dicetak: <strong>{{ $printedAt }}</strong>
      </td>
    </tr>
  </table>
</div>

<!-- 3. JUDUL TIKET -->
<div class="ticket-title">{{ $ticket->title }}</div>
<div class="ticket-routing">Jalur Routing: {{ $routingLabels[$ticket->routing_path] ?? str_replace('_', ' ', $ticket->routing_path ?? '—') }}</div>

<!-- 4. INFORMASI UTAMA TIKET -->
<table class="info-table">
  <tr>
    <td class="info-label">Pemohon</td>
    <td class="info-value">{{ $ticket->user?->name ?? '—' }} ({{ $roleLabels[$ticket->user?->role] ?? str_replace('_',' ',$ticket->user?->role) }})</td>
  </tr>
  <tr>
    <td class="info-label">{{ $ticket->procedure_type === 'mutasi' ? 'Unit Kerja Asal' : 'Unit / Sekolah' }}</td>
    <td class="info-value">{{ $ticket->unit?->name ?? '—' }}</td>
  </tr>
  <tr>
    <td class="info-label">{{ $ticket->procedure_type === 'mutasi' ? 'Ruangan / Lokasi Asal' : 'Ruangan / Lokasi' }}</td>
    <td class="info-value">
      {{ $ticket->location_name ?? '—' }}
      @if($ticket->room)
        ({{ $ticket->room->area_category === 'area_luar' ? 'Area Luar' : 'Ruangan' }}{{ $ticket->room->floor_level ? ' · ' . $ticket->room->floor_level : '' }})
      @elseif($ticket->is_custom_location)
        (Lokasi Lain-lain)
      @endif
      @if($ticket->specific_location && $ticket->specific_location !== $ticket->location_name)
        · {{ $ticket->specific_location }}
      @endif
    </td>
  </tr>
  <tr>
    <td class="info-label">Tanggal Ajukan</td>
    <td class="info-value">{{ $createdAt }}</td>
  </tr>
  @if($ticket->procedure_type === 'perbaikan' && $ticket->target_object_category)
  <tr>
    <td class="info-label">Kategori Objek</td>
    <td class="info-value">{{ $ticket->target_object_category === 'barang_inventaris' ? 'Barang Inventaris / Alat' : 'Fasilitas / Bangunan Ruangan' }}</td>
  </tr>
  @endif
  @if($ticket->item_name || $ticket->target_object_category === 'barang_inventaris' || ($ticket->inventory_code && $ticket->inventory_code !== '-') || $ticket->procedure_type === 'pemeliharaan')
  <tr>
    <td class="info-label">{{ $ticket->procedure_type === 'pemeliharaan' ? 'Fasilitas / Mesin' : 'Nama Barang' }}</td>
    <td class="info-value">{{ $ticket->item_name ?: '—' }}</td>
  </tr>
  <tr>
    <td class="info-label">Kode Inventaris / Label</td>
    <td class="info-value">{{ ($ticket->inventory_code && $ticket->inventory_code !== '-') ? $ticket->inventory_code : '—' }}</td>
  </tr>
  @endif
  @if($ticket->procedure_type === 'pemeliharaan' && $ticket->preventiveSchedule)
  <tr>
    <td class="info-label">Jadwal Preventif</td>
    <td class="info-value">
      Rutin Setiap {{ $ticket->preventiveSchedule->frequency_months }} Bulan
      @if($ticket->preventiveSchedule->quantity)
        · {{ $ticket->preventiveSchedule->quantity }} {{ $ticket->preventiveSchedule->unit_metric ?? 'Unit' }}
      @endif
    </td>
  </tr>
  @endif
  @if($ticket->problem_cause)
  @php
    $causeLabel = match($ticket->procedure_type) {
      'perbaikan'    => 'Akar Masalah / Kerusakan',
      'pengadaan'    => 'Justifikasi / Urgensi',
      'mutasi'       => 'Alasan Pemindahan',
      'pemutihan'    => 'Alasan Pemutihan / Kondisi',
      'pemeliharaan' => 'Alasan Perawatan / Gejala',
      default        => 'Uraian / Justifikasi',
    };
  @endphp
  <tr>
    <td class="info-label">{{ $causeLabel }}</td>
    <td class="info-value">{{ $ticket->problem_cause }}</td>
  </tr>
  @endif
  @if($ticket->procedure_type === 'perbaikan' || $ticket->procedure_type === 'pemeliharaan' || $ticket->action_plan)
  <tr>
    <td class="info-label">{{ $ticket->procedure_type === 'pemeliharaan' ? 'Rencana Tindakan Servis' : 'Rencana Pengerjaan' }}</td>
    <td class="info-value">{{ $ticket->action_plan ?: '—' }}</td>
  </tr>
  @endif
  @if($ticket->procedure_type === 'mutasi')
  <tr>
    <td class="info-label">Unit Kerja Tujuan</td>
    <td class="info-value">{{ $ticket->targetUnit->name ?? '—' }}</td>
  </tr>
  <tr>
    <td class="info-label">Ruangan / Lokasi Tujuan</td>
    <td class="info-value">
      {{ $ticket->targetRoom->name ?? ($ticket->target_location_name ?? '—') }}
      @if($ticket->targetRoom)
        ({{ $ticket->targetRoom->area_category === 'area_luar' ? 'Area Luar' : 'Ruangan' }}{{ $ticket->targetRoom->floor_level ? ' · ' . $ticket->targetRoom->floor_level : '' }})
      @elseif($ticket->is_custom_target_location)
        (Lokasi Lain-lain)
      @endif
    </td>
  </tr>
  @endif
  @if($ticket->procedure_type === 'pemutihan')
  @php
    $disposalActionLabel = match($ticket->disposal_action) {
      'dimusnahkan'            => 'Dimusnahkan / Dibuang',
      'dijual'                 => 'Dijual / Dilelang',
      'dialihkan_disumbangkan' => 'Dialihkan / Disumbangkan',
      default                  => ucfirst(str_replace('_', ' ', $ticket->disposal_action ?? '—')),
    };
    $disposalNoteLabel = match($ticket->disposal_action) {
      'dialihkan_disumbangkan' => 'Penerima Sumbangan / Hibah',
      'dijual'                 => 'Calon Pembeli / Lelang',
      default                  => 'Lokasi / Keterangan Pemusnahan',
    };
  @endphp
  <tr>
    <td class="info-label">Tindakan Disposal</td>
    <td class="info-value">{{ $disposalActionLabel }}</td>
  </tr>
  @if($ticket->disposal_action === 'dijual')
  <tr>
    <td class="info-label">Estimasi Nilai Sisa</td>
    <td class="info-value" style="font-weight:bold;color:#1a3a6b;">Rp {{ number_format($ticket->estimated_salvage_value ?? 0, 0, ',', '.') }}</td>
  </tr>
  @endif
  @if($ticket->disposal_destination_or_notes)
  <tr>
    <td class="info-label">{{ $disposalNoteLabel }}</td>
    <td class="info-value">{{ $ticket->disposal_destination_or_notes }}</td>
  </tr>
  @endif
  @endif
  @if(in_array($ticket->procedure_type, ['perbaikan', 'pengadaan', 'pemeliharaan']))
  <tr>
    <td class="info-label">Estimasi Biaya</td>
    <td class="info-value" style="font-weight:bold;color:#1a3a6b;">Rp {{ number_format($ticket->estimated_cost ?? 0, 0, ',', '.') }}</td>
  </tr>
  @endif
</table>

<!-- 5. DAFTAR ITEM -->
@if($ticket->items && count($ticket->items) > 0)
<div class="section-title">Daftar Barang / Jasa</div>
<table class="items-table">
  <thead>
    <tr>
      <th style="width: 28px;" class="text-center">#</th>
      @if($ticket->procedure_type === 'mutasi') <th style="width: 90px;">Kode Aset</th> @endif
      <th>Nama Barang / Jasa</th>
      <th style="width: 48px;" class="text-center">Jml</th>
      <th style="width: 68px;">Satuan</th>
      @if($ticket->procedure_type === 'pengadaan')
        <th style="width: 95px;" class="text-right">Harga Satuan</th>
        <th style="width: 105px;" class="text-right">Subtotal</th>
      @endif
      @if($ticket->procedure_type === 'mutasi') <th style="width: 85px;">Kondisi</th> @endif
      <th>Catatan</th>
    </tr>
  </thead>
  <tbody>
    @foreach($ticket->items as $i => $item)
    <tr>
      <td class="text-center">{{ $i + 1 }}</td>
      @if($ticket->procedure_type === 'mutasi') <td>{{ $item->inventory_code ?? '—' }}</td> @endif
      <td>{{ $item->item_description }}</td>
      <td class="text-center">{{ $item->quantity }}</td>
      <td>{{ $item->unit_metric }}</td>
      @if($ticket->procedure_type === 'pengadaan')
        <td class="text-right" style="white-space:nowrap;">Rp {{ number_format($item->estimated_unit_price, 0, ',', '.') }}</td>
        <td class="text-right" style="white-space:nowrap;">Rp {{ number_format($item->estimated_subtotal, 0, ',', '.') }}</td>
      @endif
      @if($ticket->procedure_type === 'mutasi') <td>{{ ucfirst(str_replace('_',' ',$item->condition_status)) }}</td> @endif
      <td>{{ $item->item_notes ?: '—' }}</td>
    </tr>
    @endforeach
  </tbody>
  @if($ticket->procedure_type === 'pengadaan')
  <tfoot>
    <tr>
      <td colspan="5" class="text-right">Total Estimasi Biaya</td>
      <td class="text-right" style="font-weight:bold;color:#1a3a6b;white-space:nowrap;">Rp {{ number_format($ticket->estimated_cost, 0, ',', '.') }}</td>
      <td></td>
    </tr>
  </tfoot>
  @endif
</table>
@endif

<!-- 6. LAMPIRAN DOKUMENTASI FOTO FISIK LAPANGAN -->
@if($ticket->photos && $ticket->photos->count() > 0)
<div class="photos-section">
  <div class="section-title">Lampiran Dokumentasi Fisik Lapangan ({{ $ticket->photos->count() }} Foto)</div>
  <table class="photos-table">
    @php
      $chunks = $ticket->photos->chunk(3);
    @endphp
    @foreach($chunks as $rowPhotos)
    <tr>
      @php $countInRow = $rowPhotos->count(); @endphp
      @foreach($rowPhotos as $photo)
      @php
        $photoFullPath = storage_path('app/public/' . $photo->file_path);
        $photoSrc = null;
        if (file_exists($photoFullPath)) {
          $mime = @mime_content_type($photoFullPath) ?: 'image/jpeg';
          $photoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($photoFullPath));
        }
        $photoLabel = match($photo->photo_type) {
          'photo_before' => 'Foto Sebelum (Kondisi Awal)',
          'photo_after'  => 'Foto Sesudah (Hasil)',
          default        => ucfirst(str_replace('_', ' ', $photo->photo_type ?? 'Dokumentasi')),
        };
      @endphp
      <td class="photo-cell">
        <div class="photo-card">
          <div class="photo-frame">
            @if($photoSrc)
              <img src="{{ $photoSrc }}" class="photo-thumb" alt="Foto Tiket #{{ $ticket->id }}">
            @else
              <div class="photo-missing">Foto tidak dapat dimuat</div>
            @endif
          </div>
          <div class="photo-caption">{{ $photoLabel }}</div>
        </div>
      </td>
      @endforeach
      @for($i = $countInRow; $i < 3; $i++)
      <td class="photo-cell photo-cell--empty"></td>
      @endfor
    </tr>
    @endforeach
  </table>
</div>
@endif

<!-- 7. TRACKING VERIFIKASI & PERSETUJUAN DIGITAL (BY SYSTEM — TANPA TTD BASAH) -->
<div class="tracking-box">
  <div class="tracking-header">Tracking Verifikasi &amp; Persetujuan Sistem (By System)</div>
  <table class="tracking-table">
    <tr>
      <!-- Tahap 1: Pemohon -->
      <td class="track-card track-card--done">
        <div class="track-step-label">1. Pengajuan Tiket</div>
        <div><span class="track-badge badge-approved">Diajukan</span></div>
        <div class="track-actor">{{ $ticket->user?->name ?? '—' }}</div>
        <div class="track-role">{{ $roleLabels[$ticket->user?->role] ?? str_replace('_',' ',$ticket->user?->role) }}</div>
        <div class="track-time">{{ $createdAt }}</div>
      </td>

      <!-- Tahap 2: Review ASP Wilayah -->
      <td class="track-card {{ $aspCardClass }}">
        <div class="track-step-label">2. Review ASP Wilayah</div>
        <div><span class="track-badge {{ $aspBadgeClass }}">{{ $aspStatusText }}</span></div>
        <div class="track-actor">
          @if($ticket->aspApprovalBy)
            {{ $ticket->aspApprovalBy->name }}
          @elseif($aspStatus === 'bypass')
            Otomatis (Jalur Langsung)
          @else
            Belum Diverifikasi
          @endif
        </div>
        <div class="track-role">ASP Wilayah</div>
        <div class="track-time">{{ $aspAt ?? '—' }}</div>
        @if($ticket->asp_notes)
          <div class="track-notes">"{{ $ticket->asp_notes }}"</div>
        @endif
      </td>

      <!-- Tahap 3: Approval KD Sarpras -->
      <td class="track-card {{ $kdCardClass }}">
        <div class="track-step-label">3. Approval KD Sarpras</div>
        <div><span class="track-badge {{ $kdBadgeClass }}">{{ $kdStatusText }}</span></div>
        <div class="track-actor">
          {{ $ticket->kdApprovalBy?->name ?? 'Belum Diputuskan' }}
        </div>
        <div class="track-role">Kepala Divisi Sarpras</div>
        <div class="track-time">{{ $kdAt ?? '—' }}</div>
        @if($ticket->kd_notes)
          <div class="track-notes">"{{ $ticket->kd_notes }}"</div>
        @endif
      </td>
    </tr>
  </table>
  <div class="digital-stamp-note">
    Dokumen ini terverifikasi secara elektronik berdasarkan rekam jejak persetujuan sistem (<strong>By System</strong>)
  </div>
</div>

<!-- 7. FOOTER -->
<div class="doc-footer">
  Dokumen Elektronik Resmi SIPARAS · Yayasan Gereja Protestan Kampung Bali (YGPKB) · Dicetak pada {{ $printedAt }}
</div>

</body>
</html>
