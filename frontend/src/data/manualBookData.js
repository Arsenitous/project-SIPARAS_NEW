/**
 * Data ringkas & mudah dibaca untuk halaman standalone Manual Book SIPARAS YGPKB.
 * Ditulis dengan bahasa operasional yang jelas, minim istilah teknis/kode,
 * dan memisahkan 6 POV Bagian 1 (Tiketing) dari 1 Alur Bersama Bagian 2 (PO, BAST, Laporan).
 */

export const MANUAL_ROLE_LABELS = {
  kepsek: 'Kepala Sekolah / PIC Unit',
  dept_ygpkb: 'Departemen YGPKB',
  asp_wilayah: 'ASP Wilayah',
  kd_sarpras: 'Kepala Divisi Sarpras',
  admin_sarpras: 'Admin Sarpras',
  koordinator_ski: 'Koordinator SKI',
  koordinator_utama: 'Koordinator Utama',
  superadmin: 'Super Administrator',
};

export const ROLE_TO_POV_ID = {
  kepsek: 'pov-kepsek',
  dept_ygpkb: 'pov-dept',
  asp_wilayah: 'pov-asp',
  kd_sarpras: 'pov-kd',
  admin_sarpras: 'pov-admin',
  superadmin: 'pov-admin',
  koordinator_ski: 'pov-exec',
  koordinator_utama: 'pov-exec',
};

export const MANUAL_GOALS = [
  {
    part: 'Bagian 1 — Tiketing & Persetujuan (s.d. KD Approve)',
    color: 'blue',
    goal: 'Memastikan setiap kebutuhan perbaikan, pengadaan, pemindahan, pemutihan, maupun servis berkala tercatat rapi, dicek sesuai jalur yang benar, dan diputuskan tepat waktu oleh pimpinan.',
    highlights: [
      'Pengajuan terdokumentasi lengkap dengan foto kondisi awal & rincian barang.',
      'Waktu pemeriksaan terukur per perpindahan tahapan lewat target SLO.',
      'Berakhir saat tiket disetujui KD Sarpras (siap dikerjakan).',
    ],
  },
  {
    part: 'Bagian 2 — PO, Berita Acara (BAST) & Laporan',
    color: 'green',
    goal: 'Menindaklanjuti tiket yang telah disetujui secara akuntabel — melalui order resmi ke vendor (PO) atau tim internal — hingga serah terima fisik terekam otomatis di laporan yayasan.',
    highlights: [
      'Nomor PO terbit otomatis sesuai format resmi [Nomor]/PO/YGPKB/[Romawi]/[Tahun].',
      'Bukti hasil pekerjaan & realisasi biaya sah lewat Berita Acara (BAST) + Foto Hasil.',
      'Semua arsip scan terkunci permanen & siap dicetak ke PDF / Excel dari menu Laporan.',
    ],
  },
];

/**
 * 6 POV Khusus Bagian 1 (Tiketing s.d. Approve) — tanpa mengulang PO & BAST.
 * Tiap POV punya diagram langkah SVG singkat agar cepat dipahami.
 */
export const TICKETING_POV_FLOWS = [
  {
    id: 'pov-kepsek',
    iconKey: 'school',
    title: 'POV 1 — Kepala Sekolah / PIC ITBSS',
    roles: ['kepsek'],
    badge: 'Jalur Sekolah (Via ASP)',
    purpose: 'Mengajukan kebutuhan sarpras unitnya agar diperiksa ASP Wilayah terlebih dahulu sebelum disetujui KD Sarpras.',
    nodes: [
      { title: '1. Ajukan Kebutuhan', sub: ['Menu Buat Tiket atau', 'Jadwal Preventif'], tone: 'blue' },
      { title: '2. Cek ASP Wilayah', sub: ['Pemeriksaan fisik &', 'kelayakan di lapangan'], tone: 'indigo' },
      { title: '3. Revisi (Bila Perlu)', sub: ['Perbaiki catatan/foto', 'lalu kirim ulang'], tone: 'purple', dashed: true },
      { title: '4. Disetujui KD', sub: ['Masuk proses Bagian 2', '(PO, BAST & Laporan)'], tone: 'green' },
    ],
    points: [
      'Dapat memantau semua tiket milik unit sekolahnya beserta jadwal servis preventif & Laporan Unit.',
      'Tiket hanya dapat dihapus oleh Kepsek sebelum direviu oleh ASP Wilayah.',
    ],
  },
  {
    id: 'pov-dept',
    iconKey: 'building',
    title: 'POV 2 — Departemen YGPKB (Kantor Pusat)',
    roles: ['dept_ygpkb'],
    badge: 'Jalur Kantor Pusat (Langsung KD)',
    purpose: 'Mengajukan kebutuhan ruang kerja departemennya langsung ke KD Sarpras tanpa melewati ASP Wilayah.',
    nodes: [
      { title: '1. Buat Tiket Unit', sub: ['Perbaikan, Pengadaan,', 'Mutasi, / Pemutihan'], tone: 'blue' },
      { title: '2. Langsung Meja KD', sub: ['Melewati ASP Wilayah', '(Bypass ASP)'], tone: 'indigo' },
      { title: '3. Revisi (Bila Perlu)', sub: ['Lengkapi catatan lalu', 'kirim ulang ke KD'], tone: 'purple', dashed: true },
      { title: '4. Disetujui KD', sub: ['Diteruskan ke Sarpras', '(PO / Berita Acara)'], tone: 'green' },
    ],
    points: [
      'Privasi antar-departemen: Setiap akun hanya melihat, memantau, & menerima notifikasi tiket yang diajukan oleh akunnya sendiri.',
      'Tidak memiliki akses menu Jadwal Preventif & Laporan karena pemeliharaan gedung kantor pusat ditangani langsung oleh Divisi Sarpras.',
    ],
  },
  {
    id: 'pov-asp',
    iconKey: 'shield',
    title: 'POV 3 — ASP Wilayah (Pengawas Lapangan)',
    roles: ['asp_wilayah'],
    badge: 'Review Tiket Sekolah & Temuan',
    purpose: 'Memverifikasi kondisi lapangan untuk usulan sekolah di wilayahnya serta membuat tiket temuan/servis langsung ke KD.',
    nodes: [
      { title: '1. Buka Antrean ASP', sub: ['Atau buat tiket Temuan', '/ Preventif baru'], tone: 'blue' },
      { title: '2. Putus Kelayakan', sub: ['Setujui ke KD, Revisi,', 'atau Tolak pengajuan'], tone: 'indigo' },
      { title: '3. Masuk Meja KD', sub: ['Menunggu persetujuan', 'akhir KD Sarpras'], tone: 'purple' },
      { title: '4. Disetujui KD', sub: ['Siap dibantu draf PO', '& BAST wilayahnya'], tone: 'green' },
    ],
    points: [
      'Semua tiket, jadwal preventif, PO, BAST, dan Laporan Wilayah otomatis terbatas hanya pada sekolah di wilayah kerjanya.',
    ],
  },
  {
    id: 'pov-kd',
    iconKey: 'briefcase',
    title: 'POV 4 — Kepala Divisi Sarpras (KD Sarpras)',
    roles: ['kd_sarpras'],
    badge: 'Penyetuju Utama & Direct KD',
    purpose: 'Memutuskan persetujuan akhir semua usulan lintas unit atau menerbitkan tiket inisiatif langsung (Direct KD).',
    nodes: [
      { title: '1. Buka Approval KD', sub: ['Terima antrean Sekolah,', 'Dept. YGPKB, & ASP'], tone: 'blue' },
      { title: '2. Keputusan Final', sub: ['Setujui, Minta Revisi,', 'atau Tolak tiket'], tone: 'indigo' },
      { title: '3. Jalur Direct KD', sub: ['Opsional: buat tiket', 'yang langsung disetujui'], tone: 'purple', dashed: true },
      { title: '4. Eksekusi Bagian 2', sub: ['Terbitkan Nomor PO,', 'BAST & pantau Laporan'], tone: 'green' },
    ],
    points: [
      'Keputusan penolakan maupun permintaan revisi wajib disertai catatan alasan agar pemohon mengetahui tindak lanjutnya.',
    ],
  },
  {
    id: 'pov-admin',
    iconKey: 'settings',
    title: 'POV 5 — Admin Sarpras',
    roles: ['admin_sarpras', 'superadmin'],
    badge: 'Pengelola Operasional & Preventif',
    purpose: 'Mengawal tiket yang sudah disetujui untuk diproses ke PO/BAST serta mengatur jadwal servis rutin & master data.',
    nodes: [
      { title: '1. Pantau Tiket Jadi', sub: ['Cek Daftar Tiket siap', 'ditindaklanjuti'], tone: 'blue' },
      { title: '2. Jadwal Preventif', sub: ['Terbitkan tiket servis', 'saat jatuh tempo'], tone: 'indigo' },
      { title: '3. Proses Persetujuan', sub: ['Tiket preventif dicek', 'ASP / KD lebih dulu'], tone: 'purple' },
      { title: '4. Eksekusi Bagian 2', sub: ['Buat Draf PO, Nomor PO,', 'BA, & Upload Scan'], tone: 'green' },
    ],
    points: [
      'Fokus kerja utama Admin Sarpras ada di Bagian 2 (pembuatan dokumen PO, BAST, arsip scan, Master Data, & Laporan).',
    ],
  },
  {
    id: 'pov-exec',
    iconKey: 'chart',
    title: 'POV 6 — Pimpinan Eksekutif (Koordinator SKI & Utama)',
    roles: ['koordinator_ski', 'koordinator_utama'],
    badge: 'Pemantauan & Evaluasi Eksekutif',
    purpose: 'Memantau kepatuhan waktu SLO, daftar pengajuan, progres pengadaan, hingga mengunduh laporan rekapitulasi resmi.',
    nodes: [
      { title: '1. Dashboard SLO', sub: ['Lihat tiket tepat waktu', 'vs lewat batas'], tone: 'blue' },
      { title: '2. Pantau Riwayat', sub: ['SKI: 12 Sekolah;', 'Utama: Semua Unit'], tone: 'indigo' },
      { title: '3. Cek PO & BAST', sub: ['Akses baca untuk audit', 'pengadaan & foto'], tone: 'purple' },
      { title: '4. Laporan Eksekutif', sub: ['Unduh PDF Landscape', '& Excel resmi'], tone: 'green' },
    ],
    points: [
      'Memiliki akses pantau menyeluruh (baca saja) tanpa perlu mengoperasikan tombol review atau input dokumen operasional.',
    ],
  },
];

export const ROUTING_SUMMARY = [
  {
    code: 'Jalur 1',
    title: 'Unit Sekolah & ITBSS',
    who: 'Kepala Sekolah / PIC ITBSS',
    path: 'Ajukan Tiket → Tinjauan ASP Wilayah → Persetujuan KD Sarpras',
    note: 'Dicek kondisi fisiknya dulu oleh ASP Wilayah sebelum ke KD Sarpras.',
  },
  {
    code: 'Jalur 2',
    title: 'Departemen Kantor Pusat',
    who: 'Akun Departemen YGPKB',
    path: 'Ajukan Tiket → Langsung Persetujuan KD Sarpras',
    note: 'Tanpa ASP Wilayah; tiap akun hanya melihat tiket pengajuannya sendiri.',
  },
  {
    code: 'Jalur 3',
    title: 'Temuan Lapangan ASP',
    who: 'ASP Wilayah',
    path: 'ASP Ajukan Temuan → Langsung Persetujuan KD Sarpras',
    note: 'Temuan dari patroli lapangan tidak perlu ditinjau ulang oleh ASP sendiri.',
  },
  {
    code: 'Jalur 4',
    title: 'Direct KD (Inisiatif Pimpinan)',
    who: 'KD Sarpras',
    path: 'KD Buat Tiket → Langsung Disetujui & Siap Dikerjakan',
    note: 'Langsung masuk ke tahap tindak lanjut pengerjaan Bagian 2.',
  },
];

export const SLO_SIMPLE_RULES = [
  {
    stage: 'Di Meja ASP Wilayah',
    desc: 'Jam hitung berjalan sejak tiket sekolah diajukan sampai ASP memberi keputusan (Setuju / Revisi / Tolak).',
  },
  {
    stage: 'Di Meja KD Sarpras',
    desc: 'Jam hitung berjalan sejak tiket tiba di KD Sarpras sampai KD mengambil keputusan persetujuan final.',
  },
  {
    stage: 'Saat Dikembalikan ke Pemohon (Revisi)',
    desc: 'Jam peninjau berhenti dan berpindah ke pemohon. Setelah pemohon kirim revisi, tiket langsung kembali ke pihak yang meminta revisi.',
  },
];

export const SLO_DEFAULT_TARGETS = [
  { urgency: 'Darurat / Segera', asp: '1 Hari (24 Jam)', kd: '2 Hari (48 Jam)', rev: '1 Hari (24 Jam)' },
  { urgency: 'Sedang', asp: '3 Hari (72 Jam)', kd: '4 Hari (96 Jam)', rev: '2 Hari (48 Jam)' },
  { urgency: 'Rendah', asp: '7 Hari (168 Jam)', kd: '7 Hari (168 Jam)', rev: '3 Hari (72 Jam)' },
];

export const CATEGORY_COMPARISON_TABLE = [
  {
    key: 'perbaikan',
    iconKey: 'wrench',
    name: 'Perbaikan',
    origin: 'Menu Buat Tiket',
    inputFocus: 'Pilih objek (Fasilitas Ruangan atau Barang Inventaris), uraikan kerusakan, & unggah foto awal.',
    outputBast: 'Berita Acara Hasil Perbaikan + realisasi biaya & foto sesudah pengerjaan.',
    special: false,
  },
  {
    key: 'pengadaan',
    iconKey: 'cart',
    name: 'Pengadaan',
    origin: 'Menu Buat Tiket',
    inputFocus: 'Isi daftar rincian barang/jasa, jumlah, satuan, perkiraan harga, catatan, & foto referensi.',
    outputBast: 'Rincian item masuk ke Draf PO & Berita Acara Serah Terima Barang Tiba.',
    special: false,
  },
  {
    key: 'mutasi',
    iconKey: 'truck',
    name: 'Mutasi Aset',
    origin: 'Menu Buat Tiket',
    inputFocus: 'Tentukan Unit & Ruangan Asal → Unit & Ruangan Tujuan beserta daftar aset & kode inventaris opsional.',
    outputBast: 'Estimasi Rp 0; Berita Acara ditandatangani ASP penyerah, Unit penerima, & KD Sarpras.',
    special: false,
  },
  {
    key: 'pemutihan',
    iconKey: 'trash',
    name: 'Pemutihan',
    origin: 'Menu Buat Tiket',
    inputFocus: 'Pilih tindakan aset (Dimusnahkan / Dijual + nilai sisa / Dihibahkan + penerima) & daftar barang afkir.',
    outputBast: 'Estimasi biaya Rp 0; Berita Acara Pemutihan mencatat tindakan disposal & foto pelaksanaan.',
    special: false,
  },
  {
    key: 'pemeliharaan',
    iconKey: 'calendar',
    name: 'Pemeliharaan (Khusus)',
    origin: 'Menu Jadwal Preventif',
    inputFocus: 'Tidak diisi dari Buat Tiket. Didaftarkan sebagai jadwal berkala (1–12 bulan), lalu diterbitkan saat mendekati/lewat jatuh tempo.',
    outputBast: 'Saat scan Berita Acara diarsipkan, tanggal servis terakhir jadwal otomatis bergeser untuk siklus berikutnya.',
    special: true,
  },
];

export const PART2_STEPS_SIMPLE = [
  {
    badge: 'Langkah 1 (Bila Pakai Vendor)',
    title: 'Buat Draf PO & Terbitkan Nomor Resmi',
    tone: 'blue',
    summary: 'Pilih rekanan (Master Vendor, Usulan Baru, atau Toko Insidental), isi item, Diskon, PPN, & Catatan PO. Admin/KD menerbitkan nomor resmi [Nomor]/PO/YGPKB/[Romawi]/[Tahun] lalu cetak PDF & unggah scan TTD.',
  },
  {
    badge: 'Langkah 1B (Bila Tim Internal / Tanpa PO)',
    title: 'Kerjakan Langsung oleh Tim Internal Sarpras',
    tone: 'teal',
    summary: 'Untuk perbaikan ringan internal, Mutasi antar-unit, Pemutihan, atau servis swakelola tanpa pihak ketiga, tidak perlu membuat Draf PO dan bisa langsung ke tahap Berita Acara.',
  },
  {
    badge: 'Langkah 2',
    title: 'Isi & Terbitkan Berita Acara (BA) + Foto Hasil',
    tone: 'green',
    summary: 'Lengkapi tanggal serah terima, pelaksana (otomatis terisi Vendor PO jika ada PO), realisasi biaya riil, & unggah maksimal 5 Foto Hasil. Setelah BA terbit, barulah tombol PDF resmi BA muncul.',
  },
  {
    badge: 'Langkah 3',
    title: 'Upload Scan BAST → Arsip Terkunci & Masuk Laporan',
    tone: 'navy',
    summary: 'Setelah PDF BAST ditandatangani 3 pihak, unggah file scannya. Status tiket resmi terkunci permanen sebagai Arsip Scan, biaya riil tercatat final, dan data langsung siap cetak di Menu Laporan (PDF Landscape & Excel).',
  },
];
