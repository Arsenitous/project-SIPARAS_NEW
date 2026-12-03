<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>{{ $bastTitle }} - Tiket #{{ $ticket->id }}</title>
<style>
@page { size: A4 portrait; margin: 15mm; }
body { font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif; font-size: 9pt; color: #1e293b; line-height: 1.4; }
table { width: 100%; border-collapse: collapse; }

/* 1. KOP SURAT RESMI (SIMETRIS PRESISI) */
.header-table {
  width: 100%;
  border-bottom: 3px double #1a3a6b;
  margin-bottom: 10px;
}
.header-table td { vertical-align: middle; padding-bottom: 8px; }
.header-logo-cell { width: 17%; text-align: center; }
.header-logo-img { width: 88px; height: auto; display: inline-block; }
.header-text-cell { width: 70%; text-align: center; }
.header-spacer-cell { width: 13%; }
.kop-org {
  margin: 0;
  font-size: 12pt;
  font-weight: bold;
  color: #1a3a6b;
  text-transform: uppercase;
  letter-spacing: 0.3px;
  white-space: nowrap;
}
.kop-dept {
  margin: 2px 0 3px 0;
  font-size: 9.5pt;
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

/* 2. BLOK JUDUL DOKUMEN */
.doc-title-box {
  text-align: center;
  margin: 10px 0 14px 0;
}
.doc-title {
  margin: 0;
  font-size: 12pt;
  font-weight: bold;
  color: #1a3a6b;
  text-decoration: underline;
  letter-spacing: 0.5px;
  text-transform: uppercase;
}
.doc-number {
  margin: 3px 0 0 0;
  font-size: 8.5pt;
  font-weight: bold;
  color: #475569;
}

/* 3. TABEL DATA & KOMPONEN */
.data-table th { background-color: #1a3a6b; color: #ffffff; border: 1px solid #1a3a6b; padding: 6px; font-weight: bold; font-size: 8.5pt; }
.data-table td { border: 1px solid #cbd5e1; padding: 5px 6px; font-size: 8.5pt; }
.data-table tbody tr:nth-child(even) { background-color: #f8fafc; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.no-break { page-break-inside: avoid; }
.info-box { border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px 10px; margin-bottom: 12px; background-color: #f8fafc; }
.photo-card { width: 31%; text-align: center; vertical-align: top; padding: 6px; background-color: #fafafa; border: 1px solid #ddd; border-radius: 4px; }
.photo-frame { height: 110px; text-align: center; vertical-align: middle; }
.photo-thumb { max-height: 105px; max-width: 155px; width: auto; height: auto; border: 1px solid #e0e0e0; display: inline-block; }
</style>
</head>
<body>

<!-- 1. KOP SURAT RESMI YGPKB -->
<table class="header-table">
  <tr>
    <td class="header-logo-cell">
      @if(file_exists(public_path('images/logo_ygpkb.png')))
        <img src="{{ public_path('images/logo_ygpkb.png') }}" class="header-logo-img" alt="Logo YGPKB">
      @else
        <div style="font-weight: bold; font-size: 11pt; border: 2px solid #1a3a6b; color: #1a3a6b; padding: 6px; display: inline-block;">YGPKB 1953</div>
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

<!-- 2. JUDUL DOKUMEN & RUJUKAN TIKET -->
<div class="doc-title-box">
  <div class="doc-title">{{ $bastTitle }}</div>
  <div class="doc-number">Rujukan Tiket Kerja: Tiket #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }} &nbsp;|&nbsp; Tanggal: {{ \Carbon\Carbon::parse($bast->handover_date)->locale('id')->translatedFormat('d F Y') }}</div>
</div>

<div style="margin-top: 10px; margin-bottom: 12px;">
<p style="margin: 0;">Pada hari ini, <strong>{{ \Carbon\Carbon::parse($bast->handover_date)->locale('id')->translatedFormat('l, d F Y') }}</strong>, telah dilaksanakan serah terima penyelesaian pekerjaan sarana &amp; prasarana dengan rincian identitas sebagai berikut:</p>
</div>

<!-- BLOK IDENTITAS KEGIATAN -->
<div class="info-box">
<table style="font-size: 8.5pt;">
<tr><td style="width: 25%; font-weight: bold;">Judul Kegiatan:</td><td style="width: 75%;"><strong>{{ $ticket->title }}</strong> ({{ strtoupper($bast->bast_type) }})</td></tr>
<tr><td style="font-weight: bold;">Unit Kerja Pemohon:</td><td>{{ $ticket->unit?->name ?? '-' }}</td></tr>
<tr><td style="font-weight: bold;">Lokasi / Ruangan:</td><td>{{ $ticket->location_name ?? 'Area Non-Permanen / Luar Ruangan' }}@if($ticket->room && $ticket->room->floor_level) ({{ $ticket->room->floor_level }})@endif @if($ticket->specific_location) — {{ $ticket->specific_location }}@endif</td></tr>
@if($bast->bast_type === 'mutasi' && $ticket->targetUnit)
<tr><td style="font-weight: bold;">Unit & Lokasi Tujuan:</td><td>{{ $ticket->targetUnit->name }}@if($ticket->target_location_name) — {{ $ticket->target_location_name }}@endif</td></tr>
@endif
@if($bast->bast_type === 'pemutihan')
<tr>
  <td style="font-weight: bold;">Tindakan Pemutihan:</td>
  <td>
    @if($ticket->disposal_action === 'dimusnahkan')
      <strong style="color: #b91c1c;">Dimusnahkan</strong> (Rusak Total / Afkir)
    @elseif($ticket->disposal_action === 'dijual')
      <strong style="color: #047857;">Dijual / Dilelang</strong> (Nilai Sisa Kas)
    @elseif($ticket->disposal_action === 'dialihkan_disumbangkan')
      <strong style="color: #1d4ed8;">Dialihkan / Disumbangkan</strong> (Hibah Sosial)
    @else
      {{ ucfirst(str_replace('_', ' ', $ticket->disposal_action ?? '-')) }}
    @endif
  </td>
</tr>
@if($ticket->disposal_action === 'dijual' && $ticket->estimated_salvage_value > 0)
<tr>
  <td style="font-weight: bold;">Nilai Sisa / Hasil Lelang:</td>
  <td><strong style="color: #047857;">Rp {{ number_format($ticket->estimated_salvage_value, 0, ',', '.') }}</strong></td>
</tr>
@endif
@if($ticket->disposal_destination_or_notes)
<tr>
  <td style="font-weight: bold;">
    @if($ticket->disposal_action === 'dialihkan_disumbangkan')
      Penerima Hibah / Catatan:
    @elseif($ticket->disposal_action === 'dijual')
      Pembeli / Penampung:
    @else
      Keterangan / Lokasi:
    @endif
  </td>
  <td>{{ $ticket->disposal_destination_or_notes }}</td>
</tr>
@endif
@endif
@if($bast->bast_type !== 'pemutihan')
@php
    $isInternalExec = $isInternalExecutor ?? \App\Models\BastDocument::isInternalExecutorName($bast->executor_or_vendor_name);
@endphp
<tr><td style="font-weight: bold;">{{ $isInternalExec ? 'Pelaksana:' : 'Pelaksana / Vendor:' }}</td><td>{{ $bast->executor_or_vendor_name ?: 'Tim Internal Sarpras' }}</td></tr>
@endif
@if($bast->actual_cost > 0 && $bast->bast_type !== 'pemutihan')
<tr><td style="font-weight: bold;">Realisasi Biaya Riil:</td><td><strong>Rp {{ number_format($bast->actual_cost, 0, ',', '.') }}</strong></td></tr>
@endif
@if($bast->general_notes || $ticket->action_plan)
<tr><td style="font-weight: bold;">Catatan / Ringkasan:</td><td>{{ $bast->general_notes ?: $ticket->action_plan }}</td></tr>
@endif
</table>
</div>

<!-- TABEL RINCIAN ITEM (KHUSUS PENGADAAN, MUTASI, & PEMUTIHAN) -->
@if($ticket->items && $ticket->items->count() > 0)
<table class="data-table" style="margin-bottom: 15px;">
<thead>
<tr>
<th style="width: 5%;">No</th>
<th style="width: 20%;">Kode Inventaris</th>
<th style="width: 45%;">Nama & Spesifikasi Barang</th>
<th style="width: 10%;">Jumlah</th>
<th style="width: 20%;">Kondisi / Catatan</th>
</tr>
</thead>
<tbody>
@foreach($ticket->items as $idx => $item)
<tr>
<td class="text-center">{{ $idx + 1 }}</td>
<td class="text-center">{{ $item->inventory_code ?? '-' }}</td>
<td>{{ $item->item_description }}</td>
<td class="text-center">{{ $item->quantity }} {{ $item->unit_metric }}</td>
<td>{{ ucfirst($item->condition_status ?? '-') }} {{ $item->item_notes ? '('.$item->item_notes.')' : '' }}</td>
</tr>
@endforeach
</tbody>
</table>
@endif

<!-- GRID FOTO DOKUMENTASI FISIK (BEFORE & AFTER / SERAH TERIMA) -->
@php
    $beforePhotos = $ticket->photos ? $ticket->photos->filter(function($p) {
        return !in_array($p->photo_type, ['photo_after', 'photo_handover', 'sesudah', 'serah_terima']);
    }) : collect();

    $afterPhotos = $ticket->photos ? $ticket->photos->filter(function($p) {
        return in_array($p->photo_type, ['photo_after', 'photo_handover', 'sesudah', 'serah_terima']);
    }) : collect();

    // Skenario Prioritas Foto:
    // 1. Jika ada foto sebelum dan sesudah: Tampilkan 1 sebelum + hingga 2 sesudah (Komparasi Before & After)
    if ($afterPhotos->count() > 0 && $beforePhotos->count() > 0) {
        $displayedPhotos = collect([$beforePhotos->first()])->merge($afterPhotos->take(2));
    } elseif ($afterPhotos->count() > 0) {
        // 2. Jika hanya ada foto sesudah: Tampilkan hingga 3 foto sesudah
        $displayedPhotos = $afterPhotos->take(3);
    } else {
        // 3. Fallback foto awal tiket
        $displayedPhotos = $beforePhotos->take(3);
    }
    $photoCount = $displayedPhotos->count();
@endphp

@if($photoCount > 0)
<div class="no-break" style="margin-top: 8px; margin-bottom: 12px;">
<p style="font-weight: bold; margin-bottom: 5px; font-size: 8.5pt;">Lampiran Dokumentasi Fisik Lapangan:</p>
<table style="width: 100%; border-collapse: separate; border-spacing: 10px 0;">
<tr>
@foreach($displayedPhotos as $photo)
@php
    $photoFullPath = storage_path('app/public/' . $photo->file_path);
    $isAfter = in_array($photo->photo_type, ['photo_after', 'photo_handover', 'sesudah', 'serah_terima']);
    if ($photo->caption) {
        $photoLabel = $photo->caption;
    } elseif ($isAfter) {
        $photoLabel = match($ticket->procedure_type) {
            'pengadaan'    => 'Dokumentasi Fisik Barang Tiba (BAST)',
            'perbaikan'    => 'Hasil Pengerjaan (Sesudah / BAST)',
            'pemeliharaan' => 'Hasil Pemeliharaan (Sesudah / BAST)',
            'mutasi'       => 'Aset Tiba di Unit Tujuan (BAST)',
            'pemutihan'    => 'Pelaksanaan Pemutihan (BAST)',
            default        => 'Dokumentasi Serah Terima (Sesudah)'
        };
    } else {
        $photoLabel = match($ticket->procedure_type) {
            'pengadaan'    => 'Usulan / Referensi Pengadaan',
            'perbaikan'    => 'Kondisi Kerusakan (Sebelum)',
            'pemeliharaan' => 'Kondisi Awal (Sebelum Servis)',
            'mutasi'       => 'Kondisi di Unit Asal (Sebelum Pindah)',
            'pemutihan'    => 'Kondisi Aset Diusulkan (Afkir)',
            default        => 'Kondisi Awal (Sebelum)'
        };
    }
@endphp
<td class="photo-card" style="{{ $isAfter ? 'border-color: #059669; background-color: #f0fdf4;' : '' }}">
<div class="photo-frame">
@if(file_exists($photoFullPath))
<img src="{{ $photoFullPath }}" class="photo-thumb" alt="Foto">
@else
<div style="height: 85px; border: 1px dashed #ccc; padding-top: 30px; font-size: 7.5pt; color: #888;">Foto tidak tersedia</div>
@endif
</div>
<p style="margin: 4px 0 0 0; font-size: 7.5pt; font-weight: bold; color: {{ $isAfter ? '#047857' : '#475569' }};">
  {{ $photoLabel }}
</p>
</td>
@endforeach
{{-- Isi sisa sel kosong agar jika foto hanya 1 atau 2, lebarnya tetap proporsional dan tidak meregang memenuhi halaman --}}
@for($i = $photoCount; $i < 3; $i++)
<td style="width: 31%; border: none; background: transparent;"></td>
@endfor
</tr>
</table>
</div>
@endif

<!-- TABEL 3 KOLOM TANDA TANGAN BERITA ACARA -->
<table class="no-break" style="text-align: center; font-size: 8.5pt; margin-top: 20px;">
<tr>
<td style="width: 33%;">
<p style="margin-bottom: 60px;">{{ $signatoryLeftLabel ?? 'Dibuat / Diserahkan Oleh,' }}</p>
<p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $signatoryLeftName ?? '( .................................... )' }}</p>
<p style="margin: 0; color: #555;">{{ $signatoryLeftRole ?? 'Pelaksana / Pengirim' }}</p>
</td>
<td style="width: 34%;">
<p style="margin-bottom: 60px;">{{ $signatoryCenterLabel ?? 'Diketahui / Diterima Oleh,' }}</p>
<p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $signatoryCenterName ?? '( .................................... )' }}</p>
<p style="margin: 0; color: #555;">{{ $signatoryCenterRole ?? 'Kepala Unit Pemohon' }}</p>
</td>
<td style="width: 33%;">
<p style="margin-bottom: 60px;">{{ $signatoryRightLabel ?? 'Mengetahui & Menyetujui,' }}</p>
<p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $signatoryRightName ?? 'Benny' }}</p>
<p style="margin: 0; color: #555;">{{ $signatoryRightRole ?? 'KD.SarPras YGPKB' }}</p>
</td>
</tr>
</table>
</body>
</html>
