<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Rekapitulasi SIPARAS - {{ $periodLabel }}</title>
<style>
  @page { size: A4 landscape; margin: 12mm; }
  body { font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif; font-size: 8.5pt; color: #1e293b; line-height: 1.35; }
  table { width: 100%; border-collapse: collapse; }
  .header-table td { vertical-align: middle; }
  .border-bottom-double { border-bottom: 3px double #1a3a6b; padding-bottom: 8px; margin-bottom: 12px; }
  .report-title { text-align: center; margin-bottom: 10px; }
  .report-title h2 { margin: 0; font-size: 12.5pt; color: #1a3a6b; text-transform: uppercase; letter-spacing: 0.5px; }
  .report-title p { margin: 2px 0 0 0; font-size: 8.5pt; color: #475569; }
  .summary-table { margin-bottom: 12px; }
  .summary-table td { border: 1px solid #cbd5e1; background: #f8fafc; padding: 6px 8px; text-align: center; width: 16.66%; }
  .summary-label { font-size: 7pt; text-transform: uppercase; color: #64748b; font-weight: bold; }
  .summary-val { font-size: 10.5pt; font-weight: bold; color: #1a3a6b; margin-top: 2px; }
  .data-table th { background-color: #1e3a8a; color: #ffffff; border: 1px solid #1e3a8a; padding: 5px 6px; font-size: 7.5pt; text-transform: uppercase; text-align: left; }
  .data-table td { border: 1px solid #cbd5e1; padding: 5px 6px; font-size: 8pt; vertical-align: top; }
  .data-table tbody tr:nth-child(even) { background-color: #f8fafc; }
  .data-table tfoot td { background-color: #e2e8f0; border: 1px solid #94a3b8; padding: 6px; font-weight: bold; font-size: 8.5pt; }
  .text-center { text-align: center; }
  .text-right { text-align: right; }
  .no-break { page-break-inside: avoid; }
  .badge { display: inline-block; padding: 1px 5px; font-size: 7pt; font-weight: bold; border-radius: 3px; background: #e2e8f0; color: #334155; }
  .footer-note { margin-top: 8px; font-size: 7.5pt; color: #64748b; text-align: right; }
</style>
</head>
<body>

  <!-- KOP SURAT 1:3 -->
  <table class="header-table border-bottom-double">
    <tr>
      <td style="width: 18%; text-align: center;">
        @if(file_exists(public_path('images/logo_ygpkb.png')))
          <img src="{{ public_path('images/logo_ygpkb.png') }}" style="width: 75px; height: auto;" alt="Logo YGPKB">
        @else
          <div style="font-weight: bold; font-size: 12pt; border: 2px solid #1a3a6b; padding: 6px; display: inline-block;">YGPKB 1953</div>
        @endif
      </td>
      <td style="width: 82%; text-align: left; padding-left: 10px;">
        <h2 style="margin: 0; font-size: 14pt; text-transform: uppercase; color: #1a3a6b;">Yayasan Gereja Protestan Kampung Bali (YGPKB)</h2>
        <h3 style="margin: 2px 0; font-size: 10.5pt; color: #334155;">SISTEM INFORMASI SARANA & PRASARANA (SIPARAS) — DEPARTEMEN SARPRAS</h3>
        <p style="margin: 0; font-size: 8pt; color: #64748b;">Jl. Sisingamangaraja No. 114 - 118, Pontianak 78117 - Kalimantan Barat | Telp: (0561) 737045 | Email: ygpkb.ptk@gmail.com</p>
      </td>
    </tr>
  </table>

  <div class="report-title">
    <h2>Laporan Rekapitulasi Pengelolaan Sarana & Prasarana</h2>
    <p>Periode: <strong>{{ $periodLabel }}</strong> | Dicetak Oleh: {{ $printedBy }} | Tanggal Cetak: {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WIB</p>
  </div>

  <!-- SUMMARY KPI STRIP -->
  <table class="summary-table">
    <tr>
      <td>
        <div class="summary-label">Total Tiket</div>
        <div class="summary-val">{{ $summary['total'] }}</div>
      </td>
      <td>
        <div class="summary-label">Disetujui / Selesai</div>
        <div class="summary-val" style="color: #15803d;">{{ $summary['approved'] }}</div>
      </td>
      <td>
        <div class="summary-label">Menunggu Proses</div>
        <div class="summary-val" style="color: #b45309;">{{ $summary['pending'] }}</div>
      </td>
      <td>
        <div class="summary-label">Ditolak</div>
        <div class="summary-val" style="color: #b91c1c;">{{ $summary['rejected'] }}</div>
      </td>
      <td>
        <div class="summary-label">Total Estimasi Biaya</div>
        <div class="summary-val">Rp {{ number_format($summary['total_estimated'], 0, ',', '.') }}</div>
      </td>
      <td>
        <div class="summary-label">Total Realisasi Nota</div>
        <div class="summary-val" style="color: #0f766e;">Rp {{ number_format($summary['total_actual'], 0, ',', '.') }}</div>
      </td>
    </tr>
  </table>

  <!-- DATA TABLE -->
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 6%; text-align: center;">ID</th>
        <th style="width: 9%;">Tanggal</th>
        <th style="width: 11%;">Unit Kerja</th>
        <th style="width: 12%;">Ruangan / Lokasi</th>
        <th style="width: 9%;">Prosedur</th>
        <th style="width: 18%;">Judul Kendala / Kebutuhan</th>
        <th style="width: 7%; text-align: center;">Urgensi</th>
        <th style="width: 10%;">Nomor PO</th>
        <th style="width: 9%; text-align: right;">Estimasi (Rp)</th>
        <th style="width: 9%; text-align: right;">Realisasi (Rp)</th>
        <th style="width: 8%; text-align: center;">Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse($tickets as $ticket)
        @php
          $poNumbers = $ticket->purchaseOrders->pluck('po_number')->filter()->implode(', ');
          $location = $ticket->location_name ?: ($ticket->specific_location ?: 'Non-Permanen');
          if ($ticket->location_name && $ticket->specific_location) {
              $location .= ' (' . $ticket->specific_location . ')';
          }
        @endphp
        <tr>
          <td class="text-center">#{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }}</td>
          <td>{{ $ticket->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
          <td>{{ $ticket->unit?->name ?? '-' }}</td>
          <td>{{ $location }}</td>
          <td>{{ strtoupper($ticket->procedure_type) }}</td>
          <td>{{ $ticket->title }}</td>
          <td class="text-center">{{ ucfirst(str_replace('_', ' ', $ticket->urgency_level)) }}</td>
          <td>{{ $poNumbers ?: '-' }}</td>
          <td class="text-right">{{ number_format($ticket->estimated_cost ?? 0, 0, ',', '.') }}</td>
          <td class="text-right">{{ number_format($ticket->bastDocument?->actual_cost ?? $ticket->actual_cost ?? 0, 0, ',', '.') }}</td>
          <td class="text-center"><span class="badge">{{ strtoupper(str_replace('_', ' ', $ticket->status)) }}</span></td>
        </tr>
      @empty
        <tr>
          <td colspan="11" class="text-center" style="padding: 18px; color: #64748b;">Tidak ada data tiket yang sesuai dengan filter periode ini.</td>
        </tr>
      @endforelse
    </tbody>
    <tfoot>
      <tr>
        <td colspan="8" class="text-right">TOTAL KESELURUHAN ({{ $tickets->count() }} Tiket)</td>
        <td class="text-right">Rp {{ number_format($summary['total_estimated'], 0, ',', '.') }}</td>
        <td class="text-right">Rp {{ number_format($summary['total_actual'], 0, ',', '.') }}</td>
        <td></td>
      </tr>
    </tfoot>
  </table>

  <!-- SIGNATURE BLOCK -->
  <table class="no-break" style="margin-top: 22px; text-align: center; font-size: 8.5pt;">
    <tr>
      <td style="width: 33%;">
        <p style="margin-bottom: 48px;">Disusun / Dilaporkan Oleh,</p>
        <p style="margin: 0; font-weight: bold; text-decoration: underline;">Benny</p>
        <p style="margin: 0; color: #475569;">Kepala Departemen Sarpras YGPKB</p>
      </td>
      <td style="width: 34%;"></td>
      <td style="width: 33%;">
        <p style="margin-bottom: 48px;">Pontianak, {{ now()->locale('id')->translatedFormat('d F Y') }}<br>Diketahui & Disetujui Oleh,</p>
        <p style="margin: 0; font-weight: bold; text-decoration: underline;">Christiana Kwee</p>
        <p style="margin: 0; color: #475569;">Koordinator Utama Yayasan YGPKB</p>
      </td>
    </tr>
  </table>

  <div class="footer-note">
    Dokumen Rekapitulasi Resmi SIPARAS YGPKB · Dihasilkan otomatis dari basis data terpusat
  </div>
</body>
</html>

