<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Purchase Order - {{ $po->po_number ?? ('DRAF-#' . $po->id) }}</title>
  <style>
    @page {
      size: A4 portrait;
      margin: 15mm 15mm 15mm 15mm;
    }

    body {
      font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
      font-size: 8.8pt;
      color: #1e293b;
      line-height: 1.42;
      margin: 0;
      padding: 0;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    .text-center {
      text-align: center;
    }

    .text-right {
      text-align: right;
    }

    .text-bold {
      font-weight: bold;
    }

    .nowrap {
      white-space: nowrap;
    }

    .no-break {
      page-break-inside: avoid;
    }

    /* 1. KOP SURAT RESMI */
    .header-table {
      width: 100%;
      border-bottom: 3px double #1a3a6b;
      margin-bottom: 12px;
    }

    .header-table td {
      vertical-align: middle;
      padding-bottom: 8px;
    }

    .header-logo-cell {
      width: 17%;
      text-align: center;
    }

    .header-logo-img {
      width: 96px;
      height: auto;
      display: inline-block;
    }

    .header-text-cell {
      width: 70%;
      text-align: center;
    }

    .header-spacer-cell {
      width: 13%;
    }

    .kop-org {
      margin: 0;
      font-size: 12.2pt;
      font-weight: bold;
      color: #1a3a6b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      white-space: nowrap;
    }

    .kop-dept {
      margin: 2px 0 3px 0;
      font-size: 10pt;
      font-weight: bold;
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }

    .kop-addr {
      margin: 0;
      font-size: 7.8pt;
      color: #475569;
      line-height: 1.35;
    }

    /* 2. JUDUL DOKUMEN */
    .doc-title-box {
      text-align: center;
      margin: 10px 0 14px 0;
    }

    .doc-title {
      margin: 0;
      font-size: 12.5pt;
      font-weight: bold;
      color: #1a3a6b;
      text-decoration: underline;
      letter-spacing: 0.6px;
    }

    .doc-number {
      margin: 3px 0 0 0;
      font-size: 9.5pt;
      font-weight: bold;
      color: #334155;
    }

    /* 3. META VENDOR & TRANSAKSI */
    .meta-box {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      padding: 8px 10px;
      margin-bottom: 14px;
    }

    .meta-inner td {
      padding: 2px 4px;
      vertical-align: top;
      font-size: 8.4pt;
    }

    .meta-lbl {
      font-weight: bold;
      color: #475569;
      white-space: nowrap;
    }

    /* 4. TABEL RINCIAN ITEM */
    .data-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 10px;
      font-size: 8.4pt;
    }

    .data-table th {
      background-color: #1a3a6b;
      color: #ffffff;
      border: 1px solid #1a3a6b;
      padding: 6.5px 7px;
      font-weight: bold;
      font-size: 8.2pt;
    }

    .data-table td {
      border: 1px solid #cbd5e1;
      padding: 6px 7px;
      vertical-align: top;
    }

    .data-table tbody tr.item-row:nth-child(even) {
      background-color: #f8fafc;
    }

    .summary-row td {
      background-color: #f8fafc;
      padding: 6px 7px;
    }

    .grand-total-row td {
      background-color: #e8eef7;
      border-top: 1.5px solid #1a3a6b;
      border-bottom: 1.5px solid #1a3a6b;
      color: #1a3a6b;
      font-size: 9.2pt;
      font-weight: bold;
      padding: 7px 7px;
    }

    /* 5. TERBILANG & CATATAN */
    .terbilang-box {
      background-color: #f8fafc;
      border: 1px dashed #94a3b8;
      border-radius: 4px;
      padding: 6px 10px;
      font-size: 8.4pt;
      color: #1e293b;
      margin-bottom: 12px;
    }

    .notes-box {
      margin-bottom: 18px;
      font-size: 8.3pt;
    }

    .notes-title {
      font-weight: bold;
      color: #1a3a6b;
      text-decoration: underline;
      margin-bottom: 4px;
    }

    /* 6. TANDA TANGAN */
    .sig-table {
      width: 100%;
      text-align: center;
      font-size: 8.4pt;
      margin-top: 14px;
    }

    .sig-table td {
      vertical-align: top;
      padding: 0 6px;
    }
  </style>
</head>

<body>

  <!-- 1. KOP SURAT RESMI -->
  <table class="header-table">
    <tr>
      <td class="header-logo-cell">
        @if(file_exists(public_path('images/logo_ygpkb.png')))
          <img src="{{ public_path('images/logo_ygpkb.png') }}" class="header-logo-img" alt="Logo YGPKB">
        @else
          <div
            style="font-weight: bold; font-size: 11pt; border: 2px solid #1a3a6b; color: #1a3a6b; padding: 6px; display: inline-block;">
            YGPKB</div>
        @endif
      </td>
      <td class="header-text-cell">
        <div class="kop-org">Yayasan Gereja Protestan Kampung Bali</div>
        <div class="kop-dept">Departemen Sarana &amp; Prasarana</div>
        <div class="kop-addr">Jl. Sisingamangaraja No. 114 - 118, Pontianak 78117 - Kalimantan Barat</div>
        <div class="kop-addr">Telp: (0561) 737045 &nbsp;|&nbsp; Email: ygpkb.ptk@gmail.com</div>
      </td>
      <td class="header-spacer-cell"></td>
    </tr>
  </table>

  <!-- 2. JUDUL & NOMOR PO -->
  <div class="doc-title-box">
    <div class="doc-title">PURCHASE ORDER (PO)</div>
    <div class="doc-number">Nomor: {{ $po->po_number ?? ('DRAF-' . str_pad($po->id, 4, '0', STR_PAD_LEFT)) }}</div>
  </div>

  <!-- 3. IDENTITAS TRANSAKSI & SNAPSHOT REKANAN -->
  <div class="meta-box">
    <table>
      <tr>
        <td style="width: 55%; vertical-align: top; padding-right: 10px;">
          <table class="meta-inner">
            <tr>
              <td class="meta-lbl" style="width: 82px;">Kepada Vendor</td>
              <td style="width: 8px;">:</td>
              <td>
                <strong>{{ $po->vendor_name_snapshot ?: ($po->vendor?->name ?? '-') }}</strong>
              </td>
            </tr>
            <tr>
              <td class="meta-lbl">Up / Kontak</td>
              <td>:</td>
              <td>{{ $po->vendor_pic_snapshot ?: '-' }}@if($po->vendor_phone_snapshot)
              ({{ $po->vendor_phone_snapshot }})@endif</td>
            </tr>
            <tr>
              <td class="meta-lbl">Alamat</td>
              <td>:</td>
              <td>{{ $po->vendor_address_snapshot ?: '-' }}</td>
            </tr>
          </table>
        </td>
        <td style="width: 45%; vertical-align: top; padding-left: 10px; border-left: 1px solid #e2e8f0;">
          <table class="meta-inner">
            <tr>
              <td class="meta-lbl" style="width: 92px;">Tanggal PO</td>
              <td style="width: 8px;">:</td>
              <td>
                {{ \Carbon\Carbon::parse($po->approved_at ?? $po->created_at ?? now())->locale('id')->translatedFormat('d F Y') }}
              </td>
            </tr>
            <tr>
              <td class="meta-lbl">Unit Pemesan</td>
              <td>:</td>
              <td><strong>{{ $po->unit?->name ?? ($po->ticket?->unit?->name ?? '-') }}</strong></td>
            </tr>
            @if($po->ticket_id)
              <tr>
                <td class="meta-lbl">ID Tiket Sarpras</td>
                <td>:</td>
                <td>Tiket #{{ str_pad($po->ticket_id, 4, '0', STR_PAD_LEFT) }}</td>
              </tr>
            @else
              <tr>
                <td class="meta-lbl">Referensi PO</td>
                <td>:</td>
                <td>Pengadaan Langsung (Di Luar Tiket)</td>
              </tr>
            @endif
          </table>
        </td>
      </tr>
    </table>
  </div>

  <!-- 4. TABEL RINCIAN ITEM PEMESANAN -->
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 5%;" class="text-center">No</th>
        <th style="width: 41%; text-align: left;">Nama Barang / Jasa &amp; Spesifikasi</th>
        <th style="width: 7%;" class="text-center nowrap">Qty</th>
        <th style="width: 9%;" class="text-center nowrap">Satuan</th>
        <th style="width: 19%;" class="text-right nowrap">Harga Satuan</th>
        <th style="width: 19%;" class="text-right nowrap">Subtotal</th>
      </tr>
    </thead>
    <tbody>
      @forelse($po->items as $index => $item)
        <tr class="item-row">
          <td class="text-center">{{ $index + 1 }}</td>
          <td>
            <strong>{{ $item->item_description }}</strong>
            @if($item->notes)
              <br><span style="color:#64748b; font-size: 7.8pt;">{{ $item->notes }}</span>
            @endif
          </td>
          <td class="text-center nowrap">{{ $item->order_quantity }}</td>
          <td class="text-center nowrap">{{ $item->unit_metric }}</td>
          <td class="text-right nowrap">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
          <td class="text-right nowrap">Rp {{ number_format($item->item_subtotal, 0, ',', '.') }}</td>
        </tr>
      @empty
        <tr class="item-row">
          <td class="text-center">1</td>
          <td><strong>{{ $po->ticket?->title ?? 'Pengadaan / Pekerjaan Sarpras sesuai pengajuan' }}</strong></td>
          <td class="text-center nowrap">1</td>
          <td class="text-center nowrap">Paket</td>
          <td class="text-right nowrap">Rp {{ number_format($po->subtotal, 0, ',', '.') }}</td>
          <td class="text-right nowrap">Rp {{ number_format($po->subtotal, 0, ',', '.') }}</td>
        </tr>
      @endforelse

      <tr class="summary-row">
        <td colspan="5" class="text-right text-bold" style="color: #475569;">SUBTOTAL</td>
        <td class="text-right text-bold nowrap">Rp {{ number_format($po->subtotal, 0, ',', '.') }}</td>
      </tr>
      @if($po->discount_amount > 0)
        <tr class="summary-row">
          <td colspan="5" class="text-right text-bold" style="color: #dc2626;">POTONGAN DISKON</td>
          <td class="text-right text-bold nowrap" style="color: #dc2626;">- Rp
            {{ number_format($po->discount_amount, 0, ',', '.') }}
          </td>
        </tr>
      @endif
      @if(($po->ppn_amount ?? 0) > 0 || ($po->ppn_percent ?? 0) > 0)
        <tr class="summary-row">
          <td colspan="5" class="text-right text-bold" style="color: #1a3a6b;">
            PPN
            {{ ($po->ppn_percent ?? 0) > 0 ? ('(' . rtrim(rtrim(number_format($po->ppn_percent, 2, ',', '.'), '0'), ',') . '%)') : '' }}
          </td>
          <td class="text-right text-bold nowrap">+ Rp {{ number_format($po->ppn_amount, 0, ',', '.') }}</td>
        </tr>
      @endif
      <tr class="grand-total-row">
        <td colspan="5" class="text-right">GRAND TOTAL</td>
        <td class="text-right nowrap">Rp {{ number_format($po->grand_total, 0, ',', '.') }}</td>
      </tr>
    </tbody>
  </table>

  <!-- 5. TERBILANG BOX -->
  @php
    $terbilangClean = trim((string) $po->terbilang_text, "() #\t\n\r\0\x0B");
    if ($terbilangClean !== '' && stripos($terbilangClean, 'rupiah') === false) {
      $terbilangClean .= ' Rupiah';
    }

    $poNotesList = [];
    if (!empty($po->notes)) {
      if (is_array($po->notes)) {
        $poNotesList = $po->notes;
      } elseif (is_string($po->notes)) {
        $decoded = json_decode($po->notes, true);
        if (is_array($decoded)) {
          $poNotesList = $decoded;
        } else {
          $poNotesList = array_filter(array_map('trim', explode("\n", $po->notes)));
        }
      }
    }
    $poNotesList = array_values(array_filter(array_map('trim', $poNotesList)));
  @endphp
  <div class="terbilang-box">
    <strong>Terbilang:</strong> <em># {{ $terbilangClean ?: 'Nol Rupiah' }} #</em>
  </div>

  <!-- 6. CATATAN / KETERANGAN KHUSUS PO (Numbered per row) -->
  @if(!empty($poNotesList))
    <div class="notes-box">
      <div class="notes-title">Catatan:</div>
      <table style="width: 100%; border-collapse: collapse;">
        @foreach($poNotesList as $nIndex => $noteItem)
          <tr>
            <td style="width: 20px; vertical-align: top; border: none; padding: 1.5px 0;">{{ $nIndex + 1 }}.</td>
            <td style="vertical-align: top; border: none; padding: 1.5px 0;">{{ $noteItem }}</td>
          </tr>
        @endforeach
      </table>
    </div>
  @endif

  <!-- 7. KOTAK TANDA TANGAN BASAH FISIK 3 KOLOM -->
  <table class="sig-table no-break">
    <tr>
      <td style="width: 33%;">
        <p style="margin: 0 0 58px 0;">&nbsp;<br>Disetujui,</p>
        <p style="margin: 0; font-weight: bold; text-decoration: underline;">Christiana Kwee</p>
        <p style="margin: 2px 0 0 0; color: #555;">Koordinator UTAMA</p>
      </td>
      <td style="width: 34%;">
        <p style="margin: 0 0 58px 0;">&nbsp;<br>Tanda Terima PO,</p>
        <p style="margin: 0; font-weight: bold;">( .................................... )</p>
        <p style="margin: 2px 0 0 0; color: #555;">Penerima / Rekanan</p>
      </td>
      <td style="width: 33%;">
        <p style="margin: 0 0 58px 0;">Pontianak,
          {{ \Carbon\Carbon::parse($po->approved_at ?? $po->created_at ?? now())->locale('id')->translatedFormat('d F Y') }}<br>Diorder,
        </p>
        <p style="margin: 0; font-weight: bold; text-decoration: underline;">Benny</p>
        <p style="margin: 2px 0 0 0; color: #555;">KD.SarPras</p>
      </td>
    </tr>
  </table>
</body>

</html>