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
@php
    $logoPath = public_path('images/logo_ygpkb.png');
    $logoSrc = null;
    if (file_exists($logoPath)) {
        $logoMime = @mime_content_type($logoPath) ?: 'image/png';
        $logoSrc = 'data:' . $logoMime . ';base64,' . base64_encode((string) file_get_contents($logoPath));
    }
    $bastType = $bast->bast_type ?? $ticket->procedure_type;
    $formattedDate = \Carbon\Carbon::parse($bast->handover_date)->locale('id')->translatedFormat('d F Y');
    $formattedDayDate = \Carbon\Carbon::parse($bast->handover_date)->locale('id')->translatedFormat('l, d F Y');

    $openingSentence = match($bastType) {
        'pengadaan'    => 'telah dilaksanakan serah terima barang hasil pengadaan sarana &amp; prasarana dengan rincian sebagai berikut:',
        'perbaikan'    => 'telah dilaksanakan penyelesaian pekerjaan perbaikan sarana &amp; prasarana dengan rincian hasil pelaksanaan sebagai berikut:',
        'pemeliharaan' => 'telah dilaksanakan kegiatan pemeliharaan / servis sarana &amp; prasarana dengan rincian hasil pelaksanaan sebagai berikut:',
        'pemutihan'    => 'telah dilaksanakan proses pemutihan / penghapusan aset sarana &amp; prasarana dengan rincian sebagai berikut:',
        'mutasi'       => 'telah dilaksanakan serah terima pemindahan (mutasi) aset sarana &amp; prasarana antar unit dengan rincian sebagai berikut:',
        default        => 'telah dilaksanakan serah terima penyelesaian pekerjaan sarana &amp; prasarana dengan rincian identitas sebagai berikut:',
    };

    $workLabel = match($bastType) {
        'perbaikan'    => 'Detail Perbaikan:',
        'pemeliharaan' => 'Detail Pemeliharaan:',
        'pengadaan'    => 'Ket. Serah Terima:',
        'mutasi'       => 'Keterangan Mutasi:',
        'pemutihan'    => 'Detail Pemutihan:',
        default        => 'Detail Pelaksanaan:',
    };

    $workDetails = trim((string) ($bast->work_details ?? '')) !== ''
        ? trim((string) $bast->work_details)
        : (trim((string) ($ticket->action_plan ?? '')) ?: null);

    $generalNotes = trim((string) ($bast->general_notes ?? '')) ?: null;
    if ($generalNotes && $workDetails && $generalNotes === $workDetails) {
        $generalNotes = null;
    }

    $salvageValue = $bast->actual_salvage_value !== null
        ? (float) $bast->actual_salvage_value
        : (float) ($ticket->estimated_salvage_value ?? 0);

    $disposalRecipient = trim((string) ($bast->disposal_recipient ?? '')) !== ''
        ? trim((string) $bast->disposal_recipient)
        : (trim((string) ($ticket->disposal_destination_or_notes ?? '')) ?: null);

    $locationText = trim((string) ($bast->location_override ?? ''));
    if ($locationText === '') {
        $locationText = $ticket->location_name ?? 'Area Non-Permanen / Luar Ruangan';
        if ($ticket->room && $ticket->room->floor_level) {
            $locationText .= ' (' . $ticket->room->floor_level . ')';
        }
        if ($ticket->specific_location) {
            $locationText .= ' — ' . $ticket->specific_location;
        }
    }

    $displayItems = is_array($bast->items_snapshot)
        ? collect($bast->items_snapshot)
        : ($ticket->items ?? collect());
@endphp
<table class="header-table">
  <tr>
    <td class="header-logo-cell">
      @if($logoSrc)
        <img src="{{ $logoSrc }}" class="header-logo-img" alt="Logo YGPKB">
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
  <div class="doc-number">Rujukan Tiket Kerja: Tiket #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }} &nbsp;|&nbsp; Tanggal: {{ $formattedDate }}</div>
</div>

<div style="margin-top: 10px; margin-bottom: 12px;">
<p style="margin: 0;">Pada hari ini, <strong>{{ $formattedDayDate }}</strong>, {!! $openingSentence !!}</p>
</div>

<!-- BLOK IDENTITAS KEGIATAN & HASIL PELAKSANAAN -->
<div class="info-box">
<table style="font-size: 8.5pt;">
<tr><td style="width: 26%; font-weight: bold; vertical-align: top;">Judul Kegiatan:</td><td style="width: 74%;"><strong>{{ $ticket->title }}</strong> ({{ strtoupper($bastType) }})</td></tr>
<tr><td style="font-weight: bold; vertical-align: top;">{{ $bastType === 'mutasi' ? 'Unit Kerja Asal:' : 'Unit Kerja Pemohon:' }}</td><td>{{ $ticket->unit?->name ?? '-' }}</td></tr>
<tr><td style="font-weight: bold; vertical-align: top;">{{ $bastType === 'mutasi' ? 'Lokasi / Ruangan Asal:' : 'Lokasi / Ruangan:' }}</td><td>{{ $locationText }}</td></tr>
@if($bastType === 'mutasi' && $ticket->targetUnit)
<tr>
  <td style="font-weight: bold; vertical-align: top;">Unit &amp; Lokasi Tujuan:</td>
  <td>
    {{ $ticket->targetUnit->name }}{{ $ticket->target_location_name ? ' — ' . $ticket->target_location_name : '' }}{{ ($ticket->targetRoom && $ticket->targetRoom->floor_level) ? ' (' . $ticket->targetRoom->floor_level . ')' : '' }}
  </td>
</tr>
@endif
@if($bastType === 'pemutihan')
<tr>
  <td style="font-weight: bold; vertical-align: top;">Tindakan Pemutihan:</td>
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
@if($ticket->disposal_action === 'dijual' && $salvageValue > 0)
<tr>
  <td style="font-weight: bold; vertical-align: top;">Nilai Penjualan / Lelang:</td>
  <td><strong style="color: #047857;">Rp {{ number_format($salvageValue, 0, ',', '.') }}</strong></td>
</tr>
@endif
@if($disposalRecipient)
<tr>
  <td style="font-weight: bold; vertical-align: top;">
    @if($ticket->disposal_action === 'dialihkan_disumbangkan')
      Penerima Hibah:
    @elseif($ticket->disposal_action === 'dijual')
      Pembeli / Pemenang:
    @else
      Lokasi / Cara:
    @endif
  </td>
  <td>{{ $disposalRecipient }}</td>
</tr>
@endif
@endif
@if($bastType !== 'pemutihan')
@php
    $isInternalExec = $isInternalExecutor ?? \App\Models\BastDocument::isInternalExecutorName($bast->executor_or_vendor_name);
@endphp
<tr><td style="font-weight: bold; vertical-align: top;">{{ $isInternalExec ? 'Pelaksana:' : 'Pelaksana / Vendor:' }}</td><td>{{ $bast->executor_or_vendor_name ?: 'Tim Internal Sarpras' }}</td></tr>
@endif
@if((float) ($bast->actual_cost ?? 0) > 0 && $bastType !== 'pemutihan')
<tr><td style="font-weight: bold; vertical-align: top;">Realisasi Biaya Riil:</td><td><strong>Rp {{ number_format($bast->actual_cost, 0, ',', '.') }}</strong></td></tr>
@endif
@if($workDetails)
<tr><td style="font-weight: bold; vertical-align: top;">{{ $workLabel }}</td><td style="white-space: pre-line;">{{ $workDetails }}</td></tr>
@endif
@if($bast->result_status)
<tr><td style="font-weight: bold; vertical-align: top;">Status Hasil Akhir:</td><td><strong>{{ $bast->result_status }}</strong></td></tr>
@endif
@if($generalNotes)
<tr><td style="font-weight: bold; vertical-align: top;">Catatan Tambahan:</td><td style="white-space: pre-line;">{{ $generalNotes }}</td></tr>
@endif
</table>
</div>

<!-- TABEL RINCIAN ITEM -->
@if($displayItems->count() > 0)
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
@foreach($displayItems as $idx => $item)
@php
    $invCode = data_get($item, 'inventory_code') ?: '-';
    $desc    = data_get($item, 'item_description') ?: '-';
    $qty     = data_get($item, 'quantity') ?? 1;
    $metric  = data_get($item, 'unit_metric') ?: 'Unit';
    $cond    = data_get($item, 'condition_status');
    $condStr = $cond ? ucfirst(str_replace('_', ' ', (string) $cond)) : '-';
    $notes   = data_get($item, 'item_notes');
@endphp
<tr>
<td class="text-center">{{ $idx + 1 }}</td>
<td class="text-center">{{ $invCode }}</td>
<td>{{ $desc }}</td>
<td class="text-center">{{ $qty }} {{ $metric }}</td>
<td>{{ $condStr }} {{ $notes ? '('.$notes.')' : '' }}</td>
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
    $photoSrc = null;
    if (file_exists($photoFullPath)) {
        $pExt = strtolower(pathinfo($photoFullPath, PATHINFO_EXTENSION));
        $pMime = match($pExt) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => (@mime_content_type($photoFullPath) ?: 'image/jpeg'),
        };
        $photoSrc = 'data:' . $pMime . ';base64,' . base64_encode((string) file_get_contents($photoFullPath));
    }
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
@if($photoSrc)
<img src="{{ $photoSrc }}" class="photo-thumb" alt="Foto">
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
