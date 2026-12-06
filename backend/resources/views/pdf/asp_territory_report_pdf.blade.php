<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Realisasi Sarana &amp; Prasarana — {{ $scope_name }}</title>
  <style>
    @page {
      size: A4 landscape;
      margin: 14mm 16mm 16mm 16mm;
    }
    /* Jangan gunakan selector `* { margin: 0 }` karena DomPDF akan menimpa margin `@page` menjadi 0 */
    body, div, p, table, thead, tbody, tr, th, td {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body {
      font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
      font-size: 7.5pt;
      color: #1e293b;
      line-height: 1.38;
      background: #ffffff;
    }
    table {
      width: 100%;
      border-collapse: collapse;
    }

    /* ── RUNNING FOOTER (SETIAP HALAMAN) ── */
    .page-footer {
      position: fixed;
      bottom: -11mm;
      left: 0;
      right: 0;
      height: 7mm;
      border-top: 0.75px solid #cbd5e1;
      padding-top: 4px;
      font-size: 6.8pt;
      color: #64748b;
    }

    /* ── 1. KOP SURAT RESMI ── */
    .kop-table {
      width: 100%;
      margin-bottom: 3px;
    }
    .kop-table td {
      vertical-align: middle;
    }
    .kop-logo {
      width: 62px;
      text-align: left;
    }
    .kop-logo img {
      width: 54px;
      height: auto;
    }
    .kop-text {
      padding-left: 8px;
    }
    .kop-org {
      font-size: 12.5pt;
      font-weight: bold;
      color: #1a3a6b;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      margin: 0;
    }
    .kop-dept {
      font-size: 8.8pt;
      font-weight: bold;
      color: #334155;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin: 2px 0 1px;
    }
    .kop-addr {
      font-size: 7.2pt;
      color: #64748b;
      margin: 0;
    }
    .kop-tag {
      display: inline-block;
      font-size: 6.8pt;
      font-weight: bold;
      color: #1a3a6b;
      background: #eff6ff;
      border: 1px solid #bfdbfe;
      padding: 3px 8px;
      border-radius: 3px;
      letter-spacing: 0.4px;
      white-space: nowrap;
    }
    .kop-rule-top {
      border-top: 2px solid #1a3a6b;
      height: 2px;
    }
    .kop-rule-bottom {
      border-top: 0.75px solid #94a3b8;
      margin-bottom: 10px;
    }

    /* ── 2. JUDUL DOKUMEN ── */
    .doc-title-block {
      text-align: center;
      margin: 4px 0 9px;
    }
    .doc-title {
      font-size: 11.5pt;
      font-weight: bold;
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .doc-accent-line {
      width: 56px;
      margin: 3px auto 4px;
      border-top: 2px solid #c8a84b;
    }
    .doc-subtitle {
      font-size: 8pt;
      color: #475569;
    }

    /* ── 3. KOTAK METADATA (ANTI-WRAP) ── */
    .meta-table {
      width: 100%;
      background-color: #f8fafc;
      border: 1px solid #cbd5e1;
      margin-bottom: 10px;
    }
    .meta-table td {
      padding: 6px 10px;
      font-size: 7.7pt;
      vertical-align: middle;
      border-right: 1px solid #e2e8f0;
    }
    .meta-table td:last-child {
      border-right: none;
    }
    .meta-lbl {
      color: #64748b;
      font-weight: bold;
      text-transform: uppercase;
      font-size: 6.7pt;
      letter-spacing: 0.3px;
      margin-right: 4px;
    }
    .meta-val {
      color: #0f172a;
      font-weight: bold;
    }

    /* ── 4. SUMMARY KPI STRIP (SEJAJAR PENUH 100% KIRI-KANAN) ── */
    .summary-table {
      width: 100%;
      margin-bottom: 11px;
      border-collapse: collapse;
    }
    .summary-spacer {
      width: 1.2%;
    }
    .summary-card-td {
      width: 24.1%;
      background: #ffffff;
      border: 1px solid #dbe3ee;
      padding: 7px 10px;
      vertical-align: middle;
      text-align: left;
    }
    .card-blue  { border-left: 4px solid #2563eb; background: #f8fbff; }
    .card-green { border-left: 4px solid #16a34a; background: #f7fdf9; }
    .card-amber { border-left: 4px solid #d97706; background: #fffdf5; }
    .card-teal  { border-left: 4px solid #0f766e; background: #f4fbfa; }

    .sc-lbl {
      font-size: 6.7pt;
      font-weight: bold;
      text-transform: uppercase;
      color: #64748b;
      letter-spacing: 0.35px;
    }
    .sc-val {
      font-size: 13pt;
      font-weight: bold;
      color: #0f172a;
      margin: 2px 0 1px;
      line-height: 1.15;
    }
    .sc-unit {
      font-size: 7.6pt;
      font-weight: normal;
      color: #64748b;
    }
    .sc-sub {
      font-size: 6.7pt;
      color: #64748b;
    }

    /* ── 5. TABEL DATA EKSEKUTIF ── */
    .data-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 8px;
      font-size: 7.2pt;
      border: 1px solid #cbd5e1;
    }
    .data-table thead {
      display: table-header-group;
    }
    .data-table th {
      background-color: #1a3a6b;
      color: #ffffff;
      border-right: 1px solid #2a4d84;
      border-bottom: 1.5px solid #0f2347;
      padding: 5px 4px;
      font-size: 6.5pt;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 0.2px;
    }
    .data-table th:last-child {
      border-right: none;
    }
    .data-table tbody tr {
      page-break-inside: avoid;
      border-bottom: 1px solid #e2e8f0;
    }
    .data-table tbody tr:nth-child(even) {
      background-color: #f8fafc;
    }
    .data-table td {
      padding: 4px 4px;
      vertical-align: top;
      border-right: 1px solid #eef2f6;
    }
    .data-table td:last-child {
      border-right: none;
    }
    .data-table tr.total-row {
      background-color: #eef3f9 !important;
      border-top: 1.5px solid #1a3a6b;
      border-bottom: 1.5px solid #1a3a6b;
    }
    .data-table tr.total-row td {
      padding: 6px 5px;
      font-weight: bold;
      color: #1a3a6b;
      font-size: 7.7pt;
      vertical-align: middle;
    }

    .text-center { text-align: center; }
    .text-right  { text-align: right; }
    .text-left   { text-align: left; }
    .text-bold   { font-weight: bold; }
    .nowrap      { white-space: nowrap; }
    .no-break    { page-break-inside: avoid; }

    .ticket-id {
      font-family: monospace;
      font-weight: bold;
      color: #1a3a6b;
      font-size: 7.4pt;
    }
    .title-main {
      font-weight: bold;
      color: #0f172a;
      line-height: 1.25;
    }
    .title-loc {
      font-size: 6.6pt;
      color: #64748b;
      margin-top: 1.5px;
    }

    /* ── BADGES & INDIKATOR BIAYA ── */
    .badge {
      display: inline-block;
      padding: 1.5px 5px;
      border-radius: 3px;
      font-size: 6.5pt;
      font-weight: bold;
      white-space: nowrap;
      text-align: center;
    }
    .badge-primary { background: #e0e7ff; color: #3730a3; }
    .badge-info    { background: #dbeafe; color: #1d4ed8; }
    .badge-success { background: #dcfce7; color: #15803d; }
    .badge-warning { background: #fef3c7; color: #b45309; }
    .badge-error   { background: #fee2e2; color: #b91c1c; }
    .badge-neutral { background: #f1f5f9; color: #475569; }

    .cost-amt-final { font-weight: bold; color: #0f766e; }
    .cost-amt-draft { font-weight: bold; color: #b45309; }
    .cost-amt-po    { font-weight: bold; color: #1d4ed8; }
    .cost-amt-muted { color: #94a3b8; }

    .cost-tag {
      display: inline-block;
      margin-top: 1.5px;
      padding: 0.5px 4px;
      border-radius: 2px;
      font-size: 6pt;
      font-weight: bold;
      white-space: nowrap;
    }
    .cost-tag--final { background: #dcfce7; color: #15803d; }
    .cost-tag--draft { background: #fef3c7; color: #92400e; }
    .cost-tag--po    { background: #dbeafe; color: #1e40af; }
    .cost-tag--non   { background: #f1f5f9; color: #64748b; }

    /* ── LEGENDA INDIKATOR BIAYA ── */
    .legend-box {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      padding: 4px 7px;
      font-size: 6.4pt;
      color: #475569;
      margin-bottom: 10px;
    }

    /* ── BLOK TANDA TANGAN ── */
    .sig-table {
      width: 100%;
      margin-top: 6px;
      font-size: 7.7pt;
    }
    .sig-table td {
      vertical-align: top;
      text-align: center;
      padding: 0 10px;
    }
    .sig-label {
      margin-bottom: 38px;
      line-height: 1.4;
      color: #334155;
    }
    .sig-name {
      font-weight: bold;
      color: #0f172a;
      text-decoration: underline;
      font-size: 8.2pt;
    }
    .sig-role {
      font-size: 7.2pt;
      color: #64748b;
      margin-top: 2px;
    }
  </style>
</head>
<body>

  <!-- Running Page Footer -->
  <div class="page-footer">
    <table>
      <tr>
        <td style="text-align: left;">
          SIPARAS — Yayasan Gereja Protestan Kampung Bali (YGPKB) &nbsp;&bull;&nbsp; Dicetak: {{ $generated_at }} WIB
        </td>
        <td style="text-align: right; width: 120px;"></td>
      </tr>
    </table>
  </div>

  <!-- 1. KOP SURAT RESMI YGPKB -->
  @php
    $logoPath = public_path('images/logo_ygpkb.png');
    $logoSrc = @file_get_contents($logoPath);
    $logoDataUri = $logoSrc ? 'data:image/png;base64,' . base64_encode($logoSrc) : null;
  @endphp
  <table class="kop-table">
    <tr>
      <td class="kop-logo">
        @if($logoDataUri)
          <img src="{{ $logoDataUri }}" alt="Logo YGPKB">
        @else
          <div style="font-weight: bold; font-size: 10pt; border: 2px solid #1a3a6b; color: #1a3a6b; padding: 5px; text-align:center;">YGPKB</div>
        @endif
      </td>
      <td class="kop-text">
        <div class="kop-org">Yayasan Gereja Protestan Kampung Bali (YGPKB)</div>
        <div class="kop-dept">Departemen Sarana &amp; Prasarana — Sistem Informasi Sarpras (SIPARAS)</div>
        <div class="kop-addr">Jl. Sisingamangaraja No. 114 - 118, Pontianak 78117 - Kalimantan Barat &nbsp;|&nbsp; Telp: (0561) 737045 &nbsp;|&nbsp; Email: ygpkb.ptk@gmail.com</div>
      </td>
      <td style="width: 18%; text-align: right; vertical-align: top;">
        <span class="kop-tag">LAP-SARPRAS • RESMI</span>
      </td>
    </tr>
  </table>
  <div class="kop-rule-top"></div>
  <div class="kop-rule-bottom"></div>

  <!-- 2. JUDUL DOKUMEN -->
  <div class="doc-title-block">
    <div class="doc-title">Laporan Eksekutif Realisasi Sarana &amp; Prasarana</div>
    <div class="doc-accent-line"></div>
    <div class="doc-subtitle">
      Periode: <strong>{{ $period_label ?? 'Tahun 2026' }}</strong>
      &nbsp;&bull;&nbsp;
      Kategori Prosedur: <strong>{{ $procedure_filter }}</strong>
    </div>
  </div>

  <!-- 3. KOTAK METADATA LAPORAN -->
  <table class="meta-table">
    <tr>
      <td style="width: 39%;">
        <span class="meta-lbl">{{ $scope_type }}:</span>
        <span class="meta-val">{{ $scope_name }}</span>
      </td>
      <td style="width: 29%;">
        <span class="meta-lbl">Penyusun:</span>
        <span class="meta-val">{{ $author_name }}</span>
      </td>
      <td style="width: 32%; text-align: right; white-space: nowrap;">
        <span class="meta-lbl">Tgl Cetak:</span>
        <span class="meta-val">{{ $generated_at }} WIB</span>
      </td>
    </tr>
  </table>

  <!-- 4. SUMMARY KPI STRIP (SEJAJAR PENUH DENGAN TABEL) -->
  @php
    $pctSelesai = $summary['total'] > 0 ? round(($summary['selesai'] / $summary['total']) * 100) : 0;
  @endphp
  <table class="summary-table">
    <tr>
      <td class="summary-card-td card-blue">
        <div class="sc-lbl">Total Pengajuan</div>
        <div class="sc-val" style="color: #1e40af;">{{ $summary['total'] }} <span class="sc-unit">Tiket</span></div>
        <div class="sc-sub">Est. Total: Rp {{ number_format($summary['biaya_estimasi'] ?? $tickets->sum('estimated_cost'), 0, ',', '.') }}</div>
      </td>
      <td class="summary-spacer"></td>
      <td class="summary-card-td card-green">
        <div class="sc-lbl">Selesai / BAST Terbit</div>
        <div class="sc-val" style="color: #15803d;">{{ $summary['selesai'] }} <span class="sc-unit">Tiket</span></div>
        <div class="sc-sub">{{ $pctSelesai }}% tuntas &bull; {{ $summary['ditolak'] ?? 0 }} ditolak</div>
      </td>
      <td class="summary-spacer"></td>
      <td class="summary-card-td card-amber">
        <div class="sc-lbl">Sedang Berjalan</div>
        <div class="sc-val" style="color: #b45309;">{{ $summary['aktif'] }} <span class="sc-unit">Aktif</span></div>
        <div class="sc-sub">Komitmen PO/Draf: Rp {{ number_format($summary['biaya_komitmen_po'] ?? 0, 0, ',', '.') }}</div>
      </td>
      <td class="summary-spacer"></td>
      <td class="summary-card-td card-teal">
        <div class="sc-lbl">Biaya Terserap (Riil)</div>
        <div class="sc-val" style="font-size: 11pt; color: #0f766e;">Rp {{ number_format($summary['biaya_total'], 0, ',', '.') }}</div>
        <div class="sc-sub">Realisasi final BAST / Nota</div>
      </td>
    </tr>
  </table>

  <!-- 5. TABEL RINCIAN TIKET UTAMA -->
  @if($tickets->isEmpty())
    <div style="text-align: center; padding: 24px; border: 1px dashed #cbd5e1; color: #64748b; font-style: italic; margin-bottom: 12px;">
      — Tidak ada data tiket yang tercatat pada cakupan dan periode ini —
    </div>
  @else
  <table class="data-table">
    <thead>
      <tr>
        <th class="text-center" style="width: 3%;">No</th>
        <th class="text-center nowrap" style="width: 5.5%;">ID</th>
        <th style="width: 8.5%;">Unit</th>
        <th class="text-center" style="width: 8.5%;">Prosedur</th>
        <th style="width: 22.5%;">Judul &amp; Lokasi Pekerjaan</th>
        <th style="width: 13.5%;">Vendor / Pelaksana</th>
        <th class="text-right nowrap" style="width: 9.5%;">Est. Biaya</th>
        <th class="text-right nowrap" style="width: 13%;">Biaya Riil &amp; Indikator</th>
        <th class="text-center" style="width: 9%;">Status</th>
        <th class="text-center nowrap" style="width: 7%;">Tgl Ajukan</th>
      </tr>
    </thead>
    <tbody>
      @foreach($tickets as $idx => $ticket)
      @php
        $bastDoc = $ticket->bastDocument;
        $activePo = ($ticket->purchaseOrders ?? collect())->where('po_status', '!=', 'rejected')->first();
        $vendorName = !empty($bastDoc?->executor_or_vendor_name)
            ? $bastDoc->executor_or_vendor_name
            : ($activePo?->vendor_name_snapshot
                ?: ($activePo?->vendor?->name
                ?: ($ticket->actual_vendor_name ?: '—')));

        $statusMap = [
          'submitted_to_asp'  => ['Menunggu ASP', 'badge-info'],
          'submitted_to_kd'   => ['Menunggu KD', 'badge-info'],
          'revision_required' => ['Perlu Revisi', 'badge-warning'],
          'approved'          => ['Disetujui', 'badge-success'],
          'in_progress'       => ['Diproses', 'badge-info'],
          'completed'         => ['Selesai', 'badge-success'],
          'signed_archived'   => ['Arsip BAST', 'badge-success'],
          'rejected'          => ['Ditolak', 'badge-error'],
        ];
        [$statusLabel, $statusClass] = $statusMap[$ticket->status] ?? [$ticket->status, 'badge-neutral'];

        $procBadge = match($ticket->procedure_type) {
          'pengadaan'    => 'badge-primary',
          'perbaikan'    => 'badge-info',
          'pemeliharaan' => 'badge-warning',
          'mutasi'       => 'badge-neutral',
          'pemutihan'    => 'badge-error',
          default        => 'badge-neutral',
        };

        $procLabel = match($ticket->procedure_type) {
          'pengadaan'    => 'Pengadaan',
          'perbaikan'    => 'Perbaikan',
          'pemeliharaan' => 'Pemeliharaan',
          'mutasi'       => 'Mutasi',
          'pemutihan'    => 'Pemutihan',
          default        => ucfirst($ticket->procedure_type),
        };

        $estVal = (float) ($ticket->estimated_cost ?? 0);
        $costMeta = $ticket->cost_meta ?? ['stage' => 'pending', 'label' => 'Belum Ada', 'amount' => null];
        $costStage = $costMeta['stage'];
        $costAmt = $costMeta['amount'];
        $locText = $ticket->location_name ?: $ticket->specific_location;
      @endphp
      <tr>
        <td class="text-center">{{ $idx + 1 }}</td>
        <td class="text-center nowrap"><span class="ticket-id">#{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }}</span></td>
        <td><strong>{{ $ticket->unit?->name ?? '—' }}</strong></td>
        <td class="text-center"><span class="badge {{ $procBadge }}">{{ $procLabel }}</span></td>
        <td>
          <div class="title-main">{{ $ticket->title }}</div>
          @if($locText)
            <div class="title-loc">{{ $locText }}</div>
          @endif
        </td>
        <td>{{ $vendorName }}</td>
        <td class="text-right nowrap">
          @if($estVal > 0)
            Rp {{ number_format($estVal, 0, ',', '.') }}
          @else
            <span class="cost-amt-muted">—</span>
          @endif
        </td>
        <td class="text-right nowrap">
          @if($costStage === 'bast_final')
            <div class="cost-amt-final">Rp {{ number_format($costAmt, 0, ',', '.') }}</div>
            <span class="cost-tag cost-tag--final">&#10003; {{ $costMeta['label'] }}</span>
          @elseif($costStage === 'bast_draft')
            <div class="cost-amt-draft">Rp {{ number_format($costAmt, 0, ',', '.') }}</div>
            <span class="cost-tag cost-tag--draft">{{ $costMeta['label'] }}</span>
          @elseif($costStage === 'po_commit')
            <div class="cost-amt-po">Rp {{ number_format($costAmt, 0, ',', '.') }}</div>
            <span class="cost-tag cost-tag--po">{{ $costMeta['label'] }}</span>
          @elseif($costStage === 'non_cost')
            <div style="color: #475569; font-weight: bold;">Rp 0</div>
            <span class="cost-tag cost-tag--non">Non-Biaya</span>
          @else
            <span class="cost-amt-muted">—</span>
          @endif
        </td>
        <td class="text-center nowrap"><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
        <td class="text-center nowrap">{{ $ticket->created_at ? $ticket->created_at->timezone('Asia/Jakarta')->format('d/m/Y') : '—' }}</td>
      </tr>
      @endforeach

      <!-- Baris Total Akhir (di akhir tabel, tidak mengulang di setiap halaman) -->
      <tr class="total-row">
        <td colspan="6" class="text-right">
          TOTAL KESELURUHAN ({{ $tickets->count() }} TIKET)
        </td>
        <td class="text-right nowrap">
          Rp {{ number_format($summary['biaya_estimasi'] ?? $tickets->sum('estimated_cost'), 0, ',', '.') }}
        </td>
        <td class="text-right nowrap" style="color: #0f766e;">
          <div>Rp {{ number_format($summary['biaya_total'], 0, ',', '.') }}</div>
          @if(($summary['biaya_komitmen_po'] ?? 0) > 0)
            <div style="font-size: 6.2pt; font-weight: normal; color: #1e40af;">
              (+ PO/Draf: Rp {{ number_format($summary['biaya_komitmen_po'], 0, ',', '.') }})
            </div>
          @endif
        </td>
        <td colspan="2"></td>
      </tr>
    </tbody>
  </table>
  @endif

  <!-- Legenda Indikator Biaya Riil -->
  <div class="legend-box no-break">
    <strong>Indikator Biaya Riil:</strong>
    &nbsp;<span class="cost-tag cost-tag--final">&#10003; Final BAST</span> = Terserap penuh (BAST final)
    &nbsp;&bull;&nbsp; <span class="cost-tag cost-tag--draft">Draf BAST</span> = Menunggu ttd/arsip
    &nbsp;&bull;&nbsp; <span class="cost-tag cost-tag--po">PO Proses/Arsip</span> = Komitmen PO (belum BAST)
    &nbsp;&bull;&nbsp; <span class="cost-tag cost-tag--non">Non-Biaya</span> = Selesai tanpa biaya
    &nbsp;&bull;&nbsp; <strong>—</strong> = Belum ada PO/BAST
  </div>

  <!-- 6. BLOK TANDA TANGAN RESMI -->
  <table class="sig-table no-break">
    <tr>
      <td style="width: 38%;">
        <div class="sig-label">
          Dibuat / Dilaporkan Oleh,<br>
          <strong>{{ $sig_left_title }}</strong>
        </div>
        <div class="sig-name">{{ $sig_left_name }}</div>
        <div class="sig-role">{{ $sig_left_role }}</div>
      </td>
      <td style="width: 24%;"></td>
      <td style="width: 38%;">
        <div class="sig-label">
          Pontianak, {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}<br>
          Mengetahui &amp; Menyetujui,<br>
          <strong>{{ $sig_right_title }}</strong>
        </div>
        <div class="sig-name">{{ $sig_right_name }}</div>
        <div class="sig-role">{{ $sig_right_role }}</div>
      </td>
    </tr>
  </table>

  <script type="text/php">
    if (isset($pdf)) {
      $font = $fontMetrics->getFont("DejaVu Sans", "normal");
      $size = 6.8;
      $pdf->page_script('
        $text = "Halaman " . $PAGE_NUM . " dari " . $PAGE_COUNT;
        $font = $fontMetrics->getFont("DejaVu Sans", "normal");
        $w = $fontMetrics->getTextWidth($text, $font, 6.8);
        $x = $pdf->get_width() - 45.35 - $w;
        $y = $pdf->get_height() - 28;
        $pdf->text($x, $y, $text, $font, 6.8, array(0.39, 0.45, 0.55));
      ');
    }
  </script>

</body>
</html>
