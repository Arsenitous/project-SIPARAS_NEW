<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<title>Manual Book SIPARAS — YGPKB</title>
<style>
  @page { size: A4 portrait; margin: 14mm 14mm 15mm 14mm; }
  body {
    font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
    font-size: 8.8px;
    color: #0f172a;
    background: #ffffff;
    line-height: 1.48;
    margin: 0;
    padding: 0;
  }
  p, h1, h2, h3, h4, ul, li, div { margin: 0; padding: 0; }
  table { width: 100%; border-collapse: collapse; }
  .no-break { page-break-inside: avoid; }
  .page-break { page-break-before: always; }

  /* ── HEADER / KOP SURAT RESMI YGPKB ── */
  .header-table {
    width: 100%;
    border-bottom: 2.5px solid #1a3a6b;
    margin-bottom: 10px;
  }
  .header-table td { vertical-align: middle; padding-bottom: 8px; }
  .logo-cell { width: 56px; text-align: left; }
  .logo-img { width: 46px; height: auto; display: block; }
  .logo-fallback {
    width: 44px; height: 44px; background: #1a3a6b; border-radius: 4px;
    color: #ffffff; font-weight: bold; font-size: 9px; text-align: center;
    line-height: 44px;
  }
  .org-cell { padding-left: 10px; padding-right: 10px; text-align: left; }
  .doc-org { font-size: 11px; font-weight: bold; color: #1a3a6b; }
  .doc-subtitle { font-size: 8.4px; color: #475569; margin-top: 2px; }
  .doc-address { font-size: 7.4px; color: #64748b; margin-top: 1px; }
  .doctype-cell { width: 155px; text-align: right; }
  .doc-doctype-title { font-size: 12px; font-weight: bold; color: #1a3a6b; text-transform: uppercase; letter-spacing: 0.4px; }
  .doc-doctype-sub { font-size: 7.8px; font-weight: bold; color: #64748b; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.3px; }

  /* ── META BAR (Sesuai Hero Tag Web) ── */
  .meta-bar-wrap {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 6px 9px;
    margin-bottom: 11px;
    font-size: 8px;
    color: #334155;
  }
  .meta-bar-table { width: 100%; border-collapse: collapse; }
  .meta-bar-table td { vertical-align: middle; line-height: 1.25; padding: 0; }

  /* ── CRISP RECTANGULAR ERP TAGS (Tanpa Pill Bulat / Pastel Berlebih) ── */
  .tag {
    display: inline-block;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 7.4px;
    font-weight: bold;
    line-height: 1.15;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    vertical-align: middle;
  }
  .tag-navy   { background: #eff6ff; color: #1a3a6b; border-color: #bfdbfe; }
  .tag-solid-navy { background: #1a3a6b; color: #ffffff; border-color: #1a3a6b; }
  .tag-green  { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
  .tag-amber  { background: #fffbeb; color: #92400e; border-color: #fde68a; }
  .tag-danger { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
  .tag-slate  { background: #f8fafc; color: #475569; border-color: #cbd5e1; }

  .dot-green { color: #16a34a; font-size: 8px; margin-right: 2px; }
  .dot-slate { color: #64748b; font-size: 8px; margin-right: 2px; }

  /* ── SECTION HEADING (Sesuai .block-heading Web) ── */
  .sec-head {
    margin: 11px 0 7px 0;
    padding-bottom: 4px;
    border-bottom: 1px solid #cbd5e1;
  }
  .sec-num {
    display: inline-block;
    vertical-align: middle;
    background: #1a3a6b;
    color: #ffffff;
    font-size: 7.8px;
    font-weight: bold;
    padding: 2px 6px;
    border-radius: 4px;
    margin-right: 6px;
    line-height: 1.1;
  }
  .sec-num--green { background: #15803d; }
  .sec-title {
    display: inline-block;
    vertical-align: middle;
    font-size: 10px;
    font-weight: bold;
    color: #0f172a;
    letter-spacing: 0.2px;
    line-height: 1.2;
  }
  .sec-sub {
    font-size: 7.9px;
    color: #64748b;
    margin-top: 3px;
  }

  /* ── GOALS GRID TABLE (Sesuai .goal-card Web) ── */
  .goals-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 8px -8px; }
  .goal-box {
    width: 50%;
    vertical-align: top;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    padding: 8px 10px;
    background: #ffffff;
  }
  .goal-box--blue  { border-left: 3px solid #1a3a6b; }
  .goal-box--green { border-left: 3px solid #15803d; }
  .goal-head { font-size: 8.8px; font-weight: bold; color: #0f172a; margin-bottom: 4px; }
  .goal-body { font-size: 8px; color: #475569; margin-bottom: 5px; }
  .clean-list { padding-left: 13px; }
  .clean-list li { font-size: 7.8px; color: #475569; margin-bottom: 2px; }

  /* ── DIAGRAM CONTAINER (Sesuai .diagram-card Web) ── */
  .diagram-wrap {
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    padding: 6px;
    background: #ffffff;
    margin-bottom: 8px;
    text-align: center;
  }
  .diagram-img { width: 100%; height: auto; display: block; }

  /* ── DATA TABLES (Sesuai .clean-table Web — Slate Header Ringan) ── */
  .data-table { width: 100%; margin-bottom: 8px; border: 1px solid #cbd5e1; }
  .data-table th {
    background: #f1f5f9;
    color: #334155;
    font-size: 7.3px;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    padding: 5px 7px;
    text-align: left;
    border: 1px solid #cbd5e1;
  }
  .data-table td {
    border: 1px solid #e2e8f0;
    padding: 4.5px 7px;
    font-size: 8px;
    vertical-align: top;
    color: #1e293b;
  }
  .proc-merge {
    background: #f8fafc !important;
    font-weight: bold;
    color: #1e293b;
    vertical-align: middle !important;
    text-align: center;
    border-right: 1px solid #cbd5e1 !important;
  }
  .row-inactive td { color: #94a3b8; }

  /* ── POV CARDS (Sesuai .pov-accordion Web) ── */
  .pov-card {
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    padding: 7px 9px;
    margin-bottom: 7px;
    background: #ffffff;
  }
  .pov-card--active {
    border: 1px solid #1a3a6b;
    border-left: 3.5px solid #1a3a6b;
    background: #ffffff;
  }
  .pov-title { font-size: 8.8px; font-weight: bold; color: #0f172a; margin-bottom: 2px; }
  .pov-purpose { font-size: 7.8px; color: #475569; margin-bottom: 5px; }
  .pov-steps-table { border-collapse: separate; border-spacing: 4px 0; margin: 0 -4px; }
  .pov-steps-table td {
    width: 25%;
    border: 1px solid #cbd5e1;
    border-top: 2px solid #1a3a6b;
    border-radius: 3px;
    background: #ffffff;
    padding: 4px 6px;
    vertical-align: top;
    font-size: 7.5px;
    color: #475569;
  }
  .pov-steps-table td.step-dashed {
    border-style: dashed;
    border-color: #94a3b8;
    border-top: 2px solid #64748b;
  }
  .pov-step-head { font-weight: bold; color: #0f172a; margin-bottom: 2px; font-size: 7.7px; }

  /* ── SYNC INFO BAR (Sesuai .slo-sync-bar Web) ── */
  .sync-note {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 5px 8px;
    margin-bottom: 6px;
    font-size: 7.8px;
    color: #334155;
  }

  .highlight-amber { background: #fffbeb !important; }

  .doc-footer {
    margin-top: 10px;
    padding-top: 6px;
    border-top: 1px solid #cbd5e1;
    font-size: 7.4px;
    color: #64748b;
    text-align: center;
  }
</style>
</head>
<body>

  <!-- KOP SURAT RESMI YGPKB -->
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
        <div class="doc-doctype-title">Manual Book</div>
        <div class="doc-doctype-sub">Edisi Panduan Resmi</div>
      </td>
    </tr>
  </table>

  <!-- META INFORMASI CETAK -->
  <div class="meta-bar-wrap">
    <table class="meta-bar-table">
      <tr>
        <td style="width: 1%; white-space: nowrap; padding-right: 8px;">
          <span class="tag tag-navy">Akun: {{ $activeRoleLabel }}</span>
        </td>
        <td style="text-align: left;">
          Diunduh oleh: <strong>{{ $printedBy }}</strong>
        </td>
        <td style="text-align: right; white-space: nowrap;">
          Tanggal Cetak: <strong>{{ $printedAt }}</strong>
        </td>
      </tr>
    </table>
  </div>

  <!-- 01. TUJUAN PEMBAGIAN 2 BAGIAN UTAMA -->
  <div class="no-break">
    <div class="sec-head">
      <span class="sec-num">01</span>
      <span class="sec-title">Tujuan Pembagian 2 Bagian Utama</span>
      <div class="sec-sub">Pemisahan alur agar pemohon, penyetuju, dan tim pelaksana memahami fokus tugas masing-masing.</div>
    </div>

    <table class="goals-table">
      <tr>
        <td class="goal-box goal-box--blue">
          <div class="goal-head">Bagian 1 — Tiketing &amp; Persetujuan (s.d. KD Approve)</div>
          <div class="goal-body">Memastikan setiap kebutuhan perbaikan, pengadaan, pemindahan, pemutihan, maupun servis berkala tercatat rapi, dicek sesuai jalur yang benar, dan diputuskan tepat waktu oleh pimpinan.</div>
          <ul class="clean-list">
            <li>Pengajuan terdokumentasi dengan foto awal &amp; rincian barang.</li>
            <li>Waktu pemeriksaan terukur per tahap lewat target SLO (tangan ke tangan).</li>
            <li>Berakhir saat tiket disetujui KD Sarpras (siap dikerjakan).</li>
          </ul>
        </td>
        <td class="goal-box goal-box--green">
          <div class="goal-head">Bagian 2 — PO, Berita Acara (BAST) &amp; Laporan</div>
          <div class="goal-body">Menindaklanjuti tiket yang telah disetujui secara akuntabel — melalui order resmi ke vendor (PO) atau tim internal — hingga serah terima fisik terekam otomatis di laporan yayasan.</div>
          <ul class="clean-list">
            <li>Nomor PO terbit sesuai format resmi <strong>[Nomor]/PO/YGPKB/[Romawi]/[Tahun]</strong>.</li>
            <li>Bukti hasil pekerjaan &amp; biaya riil sah lewat Berita Acara (BAST) + Foto Hasil.</li>
            <li>Semua arsip scan terkunci permanen &amp; siap cetak PDF / Excel di Menu Laporan.</li>
          </ul>
        </td>
      </tr>
    </table>
  </div>

  <!-- 02. GAMBAR FLOWCHART UTAMA -->
  <div class="no-break">
    <div class="sec-head">
      <span class="sec-num">02</span>
      <span class="sec-title">Gambar Flowchart Alur Utama (Singkat &amp; Menyeluruh)</span>
      <div class="sec-sub">Peta utuh dari titik pengajuan kebutuhan hingga pengarsipan dokumen dan rekap laporan.</div>
    </div>
    <div class="diagram-wrap">
      <img src="{!! $mainFlowSvgUri !!}" class="diagram-img" alt="Flowchart Alur Utama SIPARAS"/>
    </div>
  </div>

  <!-- 03. EMPAT JALUR PERSETUJUAN TIKET -->
  <div class="no-break">
    <div class="sec-head">
      <span class="sec-num">03</span>
      <span class="sec-title">Empat Jalur Persetujuan Tiket (Bagian 1)</span>
    </div>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 17%;">Jalur</th>
          <th style="width: 20%;">Pengaju</th>
          <th style="width: 33%;">Alur Persetujuan</th>
          <th style="width: 30%;">Keterangan Utama</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><span class="tag tag-navy">Jalur 1</span> <strong>Sekolah &amp; ITBSS</strong></td>
          <td>Kepala Sekolah / PIC ITBSS</td>
          <td>Ajukan Tiket -&gt; Review ASP Wilayah -&gt; Approval KD Sarpras</td>
          <td>Dicek kondisi fisiknya dulu oleh ASP Wilayah sebelum ke KD Sarpras.</td>
        </tr>
        <tr>
          <td><span class="tag tag-navy">Jalur 2</span> <strong>Kantor Pusat</strong></td>
          <td>Departemen YGPKB</td>
          <td>Ajukan Tiket -&gt; Langsung Approval KD Sarpras</td>
          <td>Tanpa ASP Wilayah; tiap akun hanya melihat tiket pengajuannya sendiri.</td>
        </tr>
        <tr>
          <td><span class="tag tag-navy">Jalur 3</span> <strong>Temuan ASP</strong></td>
          <td>ASP Wilayah</td>
          <td>ASP Ajukan Temuan -&gt; Langsung Approval KD Sarpras</td>
          <td>Temuan patroli lapangan tidak perlu direviu ulang oleh ASP sendiri.</td>
        </tr>
        <tr>
          <td><span class="tag tag-navy">Jalur 4</span> <strong>Direct KD</strong></td>
          <td>KD Sarpras</td>
          <td>KD Buat Tiket -&gt; Langsung Disetujui &amp; Siap Dikerjakan</td>
          <td>Inisiatif pimpinan yang langsung masuk eksekusi Bagian 2.</td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- HALAMAN 2: DETAIL 6 POV TIKETING -->
  <div class="page-break"></div>

  <div class="sec-head" style="margin-top: 0;">
    <span class="sec-num">04</span>
    <span class="sec-title">Flowchart Detail Per Peran — Khusus Tiketing Bagian 1</span>
    <div class="sec-sub">Hanya proses Tiketing yang berbeda antar-peran. Setelah disetujui KD, seluruh peran mengikuti Alur Bersama Bagian 2.</div>
  </div>

  @php
    $povCards = [
      [
        'key' => 'kepsek',
        'badge' => 'Jalur Sekolah -> ASP -> KD',
        'title' => 'POV 1 — Kepala Sekolah / PIC ITBSS (Jalur Sekolah via ASP)',
        'purpose' => 'Mengajukan kebutuhan sarpras unitnya agar diperiksa ASP Wilayah terlebih dahulu sebelum disetujui KD Sarpras.',
        'steps' => [
          ['1. Ajukan Kebutuhan', 'Menu Buat Tiket atau Jadwal Preventif', false],
          ['2. Cek ASP Wilayah', 'Pemeriksaan fisik & kelayakan lapangan', false],
          ['3. Revisi (Bila Perlu)', 'Perbaiki catatan/foto lalu kirim ulang', true],
          ['4. Disetujui KD', 'Masuk proses Bagian 2 (PO/BA)', false],
        ],
        'note' => 'Dapat memantau semua tiket unit sekolahnya, jadwal preventif, & Laporan Unit. Tiket hanya bisa dihapus sebelum direviu ASP.',
      ],
      [
        'key' => 'dept_ygpkb',
        'badge' => 'Jalur Kantor Pusat -> Langsung KD',
        'title' => 'POV 2 — Departemen YGPKB / Kantor Pusat (Langsung KD)',
        'purpose' => 'Mengajukan kebutuhan ruang kerja departemennya langsung ke KD Sarpras tanpa melewati ASP Wilayah.',
        'steps' => [
          ['1. Buat Tiket Unit', 'Perbaikan, Pengadaan, Mutasi, / Pemutihan', false],
          ['2. Langsung Meja KD', 'Melewati ASP Wilayah (Bypass ASP)', false],
          ['3. Revisi (Bila Perlu)', 'Lengkapi catatan lalu kirim ulang ke KD', true],
          ['4. Disetujui KD', 'Diteruskan ke Sarpras (PO / BA)', false],
        ],
        'note' => 'Privasi antar-departemen: setiap akun hanya melihat & menerima notifikasi tiket milik akunnya sendiri. Tidak ada akses Jadwal Preventif & Laporan.',
      ],
      [
        'key' => 'asp_wilayah',
        'badge' => 'Peninjau Wilayah + Pengajuan Temuan',
        'title' => 'POV 3 — ASP Wilayah / Pengawas Lapangan',
        'purpose' => 'Memverifikasi usulan sekolah di wilayah kerjanya serta menerbitkan tiket temuan lapangan / servis langsung ke KD.',
        'steps' => [
          ['1. Buka Antrean ASP', 'Atau buat tiket Temuan / Preventif baru', false],
          ['2. Putus Kelayakan', 'Setujui ke KD, Minta Revisi, atau Tolak', false],
          ['3. Masuk Meja KD', 'Menunggu persetujuan akhir KD Sarpras', false],
          ['4. Disetujui KD', 'Siap dibantu draf PO & BAST wilayahnya', false],
        ],
        'note' => 'Seluruh daftar tiket, preventif, PO, BAST, dan Laporan Wilayah dibatasi otomatis hanya untuk sekolah di wilayah kerjanya.',
      ],
      [
        'key' => 'kd_sarpras',
        'badge' => 'Penyetuju Akhir & Jalur Direct KD',
        'title' => 'POV 4 — Kepala Divisi Sarpras (Penyetuju Utama & Direct KD)',
        'purpose' => 'Memutuskan persetujuan akhir semua usulan lintas unit atau membuat tiket inisiatif langsung (Direct KD).',
        'steps' => [
          ['1. Buka Approval KD', 'Terima antrean Sekolah, Dept, & ASP', false],
          ['2. Keputusan Final', 'Setujui, Minta Revisi, atau Tolak tiket', false],
          ['3. Jalur Direct KD', 'Opsional: buat tiket langsung disetujui', false],
          ['4. Eksekusi Bagian 2', 'Terbitkan Nomor PO, BAST & pantau Laporan', false],
        ],
        'note' => 'Keputusan Penolakan maupun Permintaan Revisi wajib menyertakan catatan alasan.',
      ],
      [
        'key' => 'admin_sarpras',
        'badge' => 'Pelaksana Operasional, Preventif & Master',
        'title' => 'POV 5 — Admin Sarpras (Operasional & Preventif)',
        'purpose' => 'Mengawal tiket yang sudah disetujui ke PO/BAST serta mengatur jadwal servis rutin & Master Data.',
        'steps' => [
          ['1. Pantau Tiket Jadi', 'Cek Daftar Tiket siap tindak lanjut', false],
          ['2. Jadwal Preventif', 'Terbitkan tiket servis saat jatuh tempo', false],
          ['3. Proses Persetujuan', 'Tiket preventif dicek ASP / KD dulu', true],
          ['4. Eksekusi Bagian 2', 'Buat Draf PO, Nomor PO, BA, & Upload Scan', false],
        ],
        'note' => 'Fokus kerja utama Admin Sarpras ada di Bagian 2 (PO, BAST, arsip scan, Master Data, & Laporan).',
      ],
      [
        'key' => 'exec',
        'badge' => 'Pemantauan Eksekutif & Audit Laporan',
        'title' => 'POV 6 — Pimpinan Eksekutif (Koordinator SKI & Koordinator Utama)',
        'purpose' => 'Memantau kepatuhan waktu SLO, daftar pengajuan, progres pengadaan, hingga mengunduh laporan rekapitulasi resmi.',
        'steps' => [
          ['1. Dashboard SLO', 'Lihat tiket tepat waktu vs lewat batas', false],
          ['2. Pantau Riwayat', 'SKI: 12 Sekolah; Utama: Semua Unit', false],
          ['3. Cek PO & BAST', 'Akses baca audit pengadaan & foto', false],
          ['4. Laporan Eksekutif', 'Unduh PDF Landscape & Excel resmi', false],
        ],
        'note' => 'Akses pantau penuh (baca saja) tanpa perlu menjalankan tombol verifikasi operasional.',
      ],
    ];
  @endphp

  @foreach($povCards as $pov)
    @php
      $isSelf = $pov['key'] === $activeRole
        || ($pov['key'] === 'admin_sarpras' && $activeRole === 'superadmin')
        || ($pov['key'] === 'exec' && in_array($activeRole, ['koordinator_ski', 'koordinator_utama'], true));
    @endphp
    <div class="pov-card no-break {{ $isSelf ? 'pov-card--active' : '' }}">
      <div class="pov-title">
        <span style="vertical-align: middle;">{{ $pov['title'] }}</span>
        @if($isSelf) <span class="tag tag-solid-navy" style="margin-left: 4px;">Peran Anda</span> @endif
        <span class="tag tag-slate" style="margin-left: 4px;">{{ $pov['badge'] }}</span>
      </div>
      <div class="pov-purpose">{{ $pov['purpose'] }}</div>
      <table class="pov-steps-table">
        <tr>
          @foreach($pov['steps'] as $st)
            <td class="{{ !empty($st[2]) ? 'step-dashed' : '' }}">
              <div class="pov-step-head">{{ $st[0] }}</div>
              <div>{{ $st[1] }}</div>
            </td>
          @endforeach
        </tr>
      </table>
      <div style="font-size: 7.5px; color: #64748b; margin-top: 4px;">Catatan: {{ $pov['note'] }}</div>
    </div>
  @endforeach

  <!-- HALAMAN 3: FLOWCHART BERSAMA BAGIAN 2 + TARGET SLO TERSINKRON -->
  <div class="page-break"></div>

  <div class="no-break">
    <div class="sec-head" style="margin-top: 0;">
      <span class="sec-num sec-num--green">05</span>
      <span class="sec-title">Alur Bersama Bagian 2 — PO, BAST &amp; Laporan (Semua Tiket)</span>
      <div class="sec-sub">Setelah tiket disetujui KD (atau melalui PO Langsung), cabang Vendor maupun Tim Internal sama-sama bermuara di Berita Acara &amp; Laporan.</div>
    </div>
    <div class="diagram-wrap">
      <img src="{!! $part2FlowSvgUri !!}" class="diagram-img" alt="Flowchart Bersama Bagian 2 PO BAST dan Laporan"/>
    </div>
  </div>

  <div class="no-break">
    <div class="sec-head">
      <span class="sec-num">06</span>
      <span class="sec-title">Target Waktu SLO (Per Perpindahan Tahapan — Sinkron Master Data)</span>
      <div class="sec-sub">Clock dihitung per perpindahan tangan: di meja ASP Wilayah, berpindah baru di meja KD Sarpras, dan berpindah ke Pemohon bila status Revisi.</div>
    </div>

    <div class="sync-note">
      @if($isLiveSynced)
        <span class="tag tag-green" style="margin-right: 5px;"><span class="dot-green">&#9679;</span> Tersinkron Master Data SLO</span>
        Data target waktu diambil langsung saat PDF diunduh ({{ $printedAt }}@if($sloUpdatedAt) · Update terakhir Master Data: {{ $sloUpdatedAt }}@endif).
      @else
        <span class="tag tag-amber" style="margin-right: 5px;">Standar Bawaan</span>
        Menampilkan target standar sistem (Master Data SLO belum tersedia).
      @endif
    </div>

    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 17%;">Prosedur</th>
          <th style="width: 17%;">Tingkat Urgensi</th>
          <th style="width: 19%;">Batas ASP Wilayah</th>
          <th style="width: 19%;">Batas KD Sarpras</th>
          <th style="width: 18%;">Jatah Revisi Pemohon</th>
          <th style="width: 10%; text-align: center;">Status</th>
        </tr>
      </thead>
      <tbody>
        @if(!empty($sloGrouped))
          @foreach($sloGrouped as $procData)
            @foreach($procData['rows'] as $idx => $sRow)
              @php
                $urgClass = match($sRow['urgency_level'] ?? '') {
                  'tinggi_darurat' => 'tag-danger',
                  'sedang'         => 'tag-amber',
                  default          => 'tag-green',
                };
              @endphp
              <tr class="{{ !$sRow['is_active'] ? 'row-inactive' : '' }}">
                @if($idx === 0)
                  <td rowspan="{{ count($procData['rows']) }}" class="proc-merge">
                    <span class="tag tag-slate">{{ $procData['label'] }}</span>
                  </td>
                @endif
                <td><span class="tag {{ $urgClass }}">{{ $sRow['urgency_label'] }}</span></td>
                <td>{{ $sRow['asp'] }}</td>
                <td>{{ $sRow['kd'] }}</td>
                <td>{{ $sRow['revision'] }}</td>
                <td style="text-align: center;">
                  <span class="tag {{ $sRow['is_active'] ? 'tag-green' : 'tag-slate' }}">
                    <span class="{{ $sRow['is_active'] ? 'dot-green' : 'dot-slate' }}">&#9679;</span>{{ $sRow['is_active'] ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
              </tr>
            @endforeach
          @endforeach
        @else
          <tr><td><span class="tag tag-slate">Standar Bawaan</span></td><td><span class="tag tag-danger">Darurat</span></td><td>1 Hari (24 Jam)</td><td>2 Hari (48 Jam)</td><td>1 Hari (24 Jam)</td><td style="text-align:center;"><span class="tag tag-green">Aktif</span></td></tr>
          <tr><td><span class="tag tag-slate">Standar Bawaan</span></td><td><span class="tag tag-amber">Sedang</span></td><td>3 Hari (72 Jam)</td><td>4 Hari (96 Jam)</td><td>2 Hari (48 Jam)</td><td style="text-align:center;"><span class="tag tag-green">Aktif</span></td></tr>
          <tr><td><span class="tag tag-slate">Standar Bawaan</span></td><td><span class="tag tag-green">Rendah</span></td><td>7 Hari (168 Jam)</td><td>7 Hari (168 Jam)</td><td>3 Hari (72 Jam)</td><td style="text-align:center;"><span class="tag tag-green">Aktif</span></td></tr>
        @endif
      </tbody>
    </table>
  </div>

  <!-- HALAMAN 4: 5 KATEGORI TIKET + PANDUAN BAGIAN 2 & LAPORAN -->
  <div class="page-break"></div>

  <div class="no-break">
    <div class="sec-head" style="margin-top: 0;">
      <span class="sec-num">07</span>
      <span class="sec-title">Perbandingan 5 Kategori Tiket (Beserta Kasus Pemeliharaan)</span>
    </div>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 18%;">Kategori</th>
          <th style="width: 17%;">Asal Pengajuan</th>
          <th style="width: 33%;">Yang Diisi Saat Mengajukan</th>
          <th style="width: 32%;">Hasil di Detail &amp; Berita Acara</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><strong>Perbaikan</strong></td>
          <td><span class="tag tag-slate">Menu Buat Tiket</span></td>
          <td>Pilih objek (Fasilitas Ruangan atau Barang Inventaris), uraikan kerusakan, &amp; unggah foto awal.</td>
          <td>Berita Acara Hasil Perbaikan + realisasi biaya &amp; foto sesudah pengerjaan.</td>
        </tr>
        <tr>
          <td><strong>Pengadaan</strong></td>
          <td><span class="tag tag-slate">Menu Buat Tiket</span></td>
          <td>Isi daftar rincian barang/jasa, jumlah, satuan, perkiraan harga, catatan, &amp; foto referensi.</td>
          <td>Rincian item masuk ke Draf PO &amp; Berita Acara Serah Terima Barang Tiba.</td>
        </tr>
        <tr>
          <td><strong>Mutasi Aset</strong></td>
          <td><span class="tag tag-slate">Menu Buat Tiket</span></td>
          <td>Tentukan Unit &amp; Ruangan Asal -&gt; Unit &amp; Ruangan Tujuan beserta daftar aset &amp; kode inventaris opsional.</td>
          <td>Estimasi Rp 0; Berita Acara ditandatangani ASP penyerah, Unit penerima, &amp; KD Sarpras.</td>
        </tr>
        <tr>
          <td><strong>Pemutihan</strong></td>
          <td><span class="tag tag-slate">Menu Buat Tiket</span></td>
          <td>Pilih tindakan aset (Dimusnahkan / Dijual + nilai sisa / Dihibahkan + penerima) &amp; daftar barang afkir.</td>
          <td>Estimasi biaya Rp 0; Berita Acara Pemutihan mencatat tindakan disposal &amp; foto pelaksanaan.</td>
        </tr>
        <tr class="highlight-amber">
          <td><strong>Pemeliharaan (Khusus)</strong></td>
          <td><span class="tag tag-amber">Menu Jadwal Preventif</span></td>
          <td>Tidak diisi dari Buat Tiket. Didaftarkan sebagai jadwal berkala (1–12 bulan), lalu diterbitkan saat mendekati/lewat jatuh tempo.</td>
          <td>Saat scan Berita Acara diarsipkan, tanggal servis terakhir jadwal otomatis bergeser untuk siklus berikutnya.</td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="no-break">
    <div class="sec-head">
      <span class="sec-num sec-num--green">08</span>
      <span class="sec-title">Ringkasan Tindak Lanjut PO, BAST &amp; Hak Cetak Menu Laporan</span>
    </div>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 24%;">Tahapan Bagian 2</th>
          <th style="width: 76%;">Penjelasan Operasional Singkat</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><strong>1A. Draf &amp; Nomor PO (Vendor)</strong></td>
          <td>Admin/KD memilih rekanan (Master Vendor, Usulan Baru, atau Toko Insidental), mengatur item, Diskon, PPN, &amp; catatan. KD/Admin menerbitkan nomor resmi <strong>[Nomor]/PO/YGPKB/[Romawi]/[Tahun]</strong>, mencetak PDF PO, dan mengunggah scan TTD basah.</td>
        </tr>
        <tr>
          <td><strong>1B. Tim Internal (Tanpa PO)</strong></td>
          <td>Untuk perbaikan ringan internal, Mutasi antar-unit, Pemutihan, atau servis swakelola tanpa pihak ketiga, tidak perlu membuat Draf PO dan dapat langsung menuju Berita Acara (BA).</td>
        </tr>
        <tr>
          <td><strong>2. Berita Acara &amp; Foto Hasil</strong></td>
          <td>Mengisi tanggal serah terima, pelaksana (otomatis terisi Vendor PO bila ada PO), biaya riil, &amp; maksimal 5 Foto Hasil. Setelah BA terbit, tombol unduh PDF resmi BA aktif untuk dicetak dan ditandatangani 3 pihak.</td>
        </tr>
        <tr>
          <td><strong>3. Upload Scan BAST &amp; Laporan</strong></td>
          <td>Mengunggah scan BAST bertanda tangan basah membuat status tiket terkunci permanen sebagai <em>Arsip Scan</em>, biaya riil tercatat final, dan data siap diekspor di Menu Laporan (PDF Landscape &amp; Excel <code>.xlsx</code>).</td>
        </tr>
      </tbody>
    </table>

    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 28%;">Peran Pengguna</th>
          <th style="width: 72%;">Cakupan Menu Laporan Resmi</th>
        </tr>
      </thead>
      <tbody>
        <tr><td><strong>Kepala Sekolah / PIC</strong></td><td>Menu <em>Laporan Unit</em> (terkunci khusus unit sekolahnya).</td></tr>
        <tr><td><strong>ASP Wilayah</strong></td><td>Menu <em>Laporan Wilayah</em> (terbatas unit di wilayah kerjanya).</td></tr>
        <tr><td><strong>Admin &amp; KD Sarpras</strong></td><td>Menu <em>Laporan Sarpras</em> (mencakup seluruh unit YGPKB).</td></tr>
        <tr><td><strong>Koordinator SKI &amp; Utama</strong></td><td>Menu <em>Laporan Eksekutif</em> (SKI: 12 Sekolah; Utama: Seluruh Unit YGPKB).</td></tr>
        <tr><td><strong>Departemen YGPKB</strong></td><td>Tidak menggunakan Menu Laporan &amp; Jadwal Preventif; memantau progres tiket pengajuannya sendiri melalui Daftar Tiket.</td></tr>
      </tbody>
    </table>
  </div>

  <div class="doc-footer">
    © {{ date('Y') }} Yayasan Gereja Protestan Kampung Bali (YGPKB) — Dokumen Panduan Resmi Sistem Informasi Prasarana &amp; Sarana (SIPARAS)
  </div>

</body>
</html>
