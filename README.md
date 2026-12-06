# SIPARAS — Sistem Informasi Prasarana & Sarana (YGPKB)

**SIPARAS** adalah aplikasi manajemen pengajuan, persetujuan berjenjang, pengadaan, serah terima aset, pemeliharaan preventif, dan pelaporan sarana prasarana untuk lingkungan **Yayasan Gereja Protestan Kampung Bali (YGPKB)**.

Repositori ini menggunakan struktur **Monorepo** yang memisahkan **Backend REST API (Laravel 13 + Sanctum)** dan **Frontend SPA (Vue 3 + Vite + Pinia)** agar mudah dipelajari, dikembangkan, dan di-deploy.

---

## Daftar Isi

1. [Gambaran Alur Bisnis (Bagian 1 & Bagian 2)](#-gambaran-alur-bisnis-bagian-1--bagian-2)
2. [Tech Stack](#-tech-stack)
3. [Struktur Repositori & Peta Kode](#-struktur-repositori--peta-kode)
4. [Sistem Peran (8 Role RBAC) & Isolasi Data](#-sistem-peran-8-role-rbac--isolasi-data)
5. [Fitur Utama & Aturan Teknis Penting](#-fitur-utama--aturan-teknis-penting)
6. [Peta Rute Halaman Frontend](#-peta-rute-halaman-frontend)
7. [Ringkasan Endpoint REST API](#-ringkasan-endpoint-rest-api)
8. [Panduan Instalasi Lokal (Step-by-Step)](#-panduan-instalasi-lokal-step-by-step)
9. [Menjalankan Aplikasi, Build & Testing](#-menjalankan-aplikasi-build--testing)
10. [Akun Uji Coba & Panduan Deployment](#-akun-uji-coba--panduan-deployment)
11. [Alur Membaca Kode untuk Pemula (Learning Path)](#-alur-membaca-kode-untuk-pemula-learning-path)

---

## Gambaran Alur Bisnis (Bagian 1 & Bagian 2)

Secara garis besar, proses kerja SIPARAS dibagi menjadi **2 Bagian Utama**:

- **Bagian 1 — Tiketing & Persetujuan (s.d. KD Approve)**  
  Pengguna mengajukan kebutuhan (**Perbaikan**, **Pengadaan**, **Mutasi Aset**, **Pemutihan**, atau **Pemeliharaan Preventif**), melewati pemeriksaan berjenjang sesuai jalur routing dan target waktu **SLO per perpindahan tangan**, hingga disetujui oleh **Kepala Divisi (KD) Sarpras**.
- **Bagian 2 — Purchase Order (PO), Berita Acara (BAST) & Laporan**  
  Setelah tiket disetujui (atau dibuat PO langsung di luar tiket), pekerjaan ditindaklanjuti melalui penerbitan PO ke vendor resmi (atau ditangani Tim Internal tanpa PO), penyelesaian Berita Acara (**BAST**) lengkap dengan realisasi biaya dan foto hasil, unggah dokumen scan TTD basah, hingga terekam otomatis di **Menu Laporan (PDF & Excel)**.

```mermaid
flowchart LR
  subgraph B1[Bagian 1: Tiketing s.d. Disetujui KD]
    A[Buat Tiket / Jadwal Preventif] --> B{Jalur Routing}
    B -->|Sekolah & ITBSS| C[Review ASP Wilayah]
    B -->|Dept YGPKB / Temuan ASP| D[Approval KD Sarpras]
    C -->|Disetujui ASP| D
    C -.->|Minta Revisi| A
    D -.->|Minta Revisi| A
    D -->|Direct KD| E[Disetujui / Siap Kerja]
    D -->|Disetujui KD| E
  end

  subgraph B2[Bagian 2: PO, BAST & Laporan]
    E --> F{Pakai Vendor?}
    F -->|Ya| G[Draf & Nomor PO YGPKB]
    G --> H[Cetak & Upload Scan PO]
    F -->|Tim Internal / Mutasi / Pemutihan| I[Isi BA & Foto Hasil]
    H --> I
    I --> J[Cetak PDF BA & Upload Scan BAST]
    J --> K[Arsip Terkunci & Menu Laporan PDF/XLSX]
  end
```

---

## Tech Stack

### Backend (`backend/`)
- **PHP**: `>= 8.4.1` (teruji di `8.4.4`, mendukung hingga `8.5` sesuai kunci Symfony `8.1.x` di `composer.lock`; membutuhkan ekstensi `pdo_mysql`, `gd`, `zip`, `mbstring`, `dom`, `xml`)
- **Framework**: Laravel `^13.17`
- **Autentikasi API**: Laravel Sanctum `^4.0` (Bearer Token)
- **RBAC**: Spatie Laravel Permission `^8.3` + middleware custom `role:` (`RoleMiddleware`)
- **Ekspor PDF**: `barryvdh/laravel-dompdf ^3.1` (PDF Tiket, PO, 5 jenis BAST, Laporan Eksekutif/Wilayah, Manual Book)
- **Ekspor Excel**: `maatwebsite/excel ^4.0` (`TicketsReportExport`)
- **Testing**: PHPUnit `^12.5.12` (menggunakan SQLite `:memory:` pada `phpunit.xml`)

### Frontend (`frontend/`)
- **Framework**: Vue.js `^3.5.41` (`<script setup>` Composition API)
- **Build Tool**: Vite `^8.2.2` (`@vitejs/plugin-vue ^6.0.8`)
- **Styling**: Tailwind CSS `^4.3.3` (`@tailwindcss/vite`) + CSS custom variables (termasuk Dark Mode via `siparas-dark`)
- **State & Routing**: Pinia `^4.0.3`, Vue Router `^5.2.0`
- **HTTP & Utilitas**: Axios `^1.20.0`, `@heroicons/vue ^2.2.0`, `browser-image-compression ^2.0.2`

### Database & Monorepo Tooling
- **Database Utama**: MySQL 8.x (`database/migrations/` berisi 19 file migrasi)
- **Monorepo Runner**: `concurrently ^10.0.5` di root `package.json`

---

## Struktur Repositori & Peta Kode

```text
siparas_new/
├── assets/                          # Referensi contoh/template dokumen & aset desain
├── backend/
│   ├── app/
│   │   ├── Exports/
│   │   │   └── TicketsReportExport.php        # Ekspor Excel daftar tiket & laporan
│   │   ├── Http/Controllers/Api/V1/
│   │   │   ├── AuthController.php             # Login, profil /me, logout Sanctum
│   │   │   ├── NotificationController.php     # Inbox gaya Gmail & badge antrean kerja
│   │   │   ├── MasterDataController.php       # CRUD Unit, Ruangan (single & batch), Vendor
│   │   │   ├── SloConfigurationController.php # Konfigurasi target jam SLO per tahap
│   │   │   ├── TicketController.php           # CRUD tiket 5 prosedur, upload foto, review ASP/KD, revisi
│   │   │   ├── PurchaseOrderController.php    # Draf PO, terbit nomor PO YGPKB, cetak PDF, upload scan
│   │   │   ├── BastDocumentController.php     # Generate BAST 5 prosedur, cetak PDF, upload scan
│   │   │   ├── PreventiveScheduleController.php # Jadwal servis preventif berkala & trigger tiket
│   │   │   ├── ReportController.php           # Rekapitulasi, ekspor Excel/PDF, audit timeline
│   │   │   ├── AspReportController.php        # Laporan terpadu multi-role (Unit/Wilayah/Eksekutif)
│   │   │   ├── UserController.php             # Manajemen pengguna & kontrol peran
│   │   │   └── ManualBookController.php       # Render PDF template resmi Manual Book (DomPDF)
│   │   ├── Models/                            # Eloquent Model (14 model relasional)
│   │   └── Services/
│   │       ├── ApprovalRoutingService.php     # Penentu jalur routing 4 skenario & status awal
│   │       ├── SloCalculationService.php      # Engine clock SLO per perpindahan tangan (ASP/KD/Revisi)
│   │       ├── MovementNotificationService.php# Generator notifikasi pergerakan tiket lintas peran
│   │       ├── AuditLogService.php            # Pencatatan jejak audit & riwayat perubahan tiket
│   │       └── TerbilangService.php           # Konversi nominal Rupiah menjadi teks terbilang Indonesia
│   ├── database/
│   │   ├── migrations/                        # Skema tabel & migrasi evolusi fitur
│   │   └── seeders/
│   │       ├── DatabaseSeeder.php             # 14 Unit YGPKB, user tiap role, dan vendor awal
│   │       ├── SloConfigurationSeeder.php     # 14 matriks SLO default per prosedur & urgensi
│   │       └── RoomAndDemoResetSeeder.php     # Reset data demo + 42 ruangan & skenario uji
│   ├── resources/views/pdf/
│   │   ├── ticket-detail.blade.php            # Template PDF Detail Tiket + tracking persetujuan digital
│   │   ├── purchase_order_pdf.blade.php       # Template PDF PO resmi (PPN, diskon, terbilang, catatan)
│   │   ├── bast_document_pdf.blade.php        # Template PDF BAST dinamis 5 jenis prosedur + foto
│   │   ├── tickets_report_pdf.blade.php       # Template PDF Laporan Eksekutif A4 Landscape
│   │   ├── asp_territory_report_pdf.blade.php # Template PDF Laporan Terpadu per Unit/Wilayah
│   │   └── manual_book_pdf.blade.php          # Template PDF Manual Book 4 halaman + SVG flowchart
│   ├── routes/api.php                         # Definisi seluruh endpoint REST API `/api/v1/*`
│   └── tests/Feature/DocumentExportTest.php   # Suite uji fitur API, PO/BAST, isolasi role, SLO & Manual PDF
├── frontend/
│   ├── src/
│   │   ├── components/
│   │   │   ├── AppSidebar.vue                 # Navigasi role-based + konfirmasi buka Manual Book
│   │   │   ├── BastFormModal.vue              # Form isi & terbitkan BAST (termasuk upload foto hasil)
│   │   │   ├── ConfirmModal.vue               # Modal konfirmasi global (anti close klik luar)
│   │   │   ├── CreatePoModal.vue              # Form Draf PO (cari tiket, PPN, diskon, terbilang, vendor)
│   │   │   ├── GmailNotificationList.vue      # Daftar notifikasi gaya Gmail
│   │   │   ├── ImageCompressorUploader.vue    # Kompresi foto otomatis + pemilih kamera/galeri
│   │   │   ├── LiveCameraModal.vue            # Kamera langsung di browser untuk foto lapangan
│   │   │   ├── RoomBatchModal.vue             # Input banyak ruangan sekaligus ala tabel PO
│   │   │   ├── RoomSelectorField.vue          # Pemilih 2-mode: Ruangan Terdaftar vs Area Lain-lain
│   │   │   ├── SearchableSelect.vue           # Dropdown dengan fitur live search
│   │   │   ├── SmartCascadingLocation.vue     # Pemilih Unit -> Lokasi mutasi/objek
│   │   │   ├── TablePagination.vue            # Komponen paginasi standar (10/25/50/100) & info total
│   │   │   ├── ToastNotification.vue          # Toast sukses/error global
│   │   │   └── UploadScanModal.vue            # Modal unggah scan PDF/foto TTD basah PO & BAST
│   │   ├── data/manualBookData.js             # Konten tujuan, 6 POV Bagian 1, 5 kategori, alur Bagian 2
│   │   ├── layouts/DashboardLayout.vue        # Kerangka sidebar, topbar notifikasi, & dark mode
│   │   ├── router/index.js                    # Guard autentikasi & otorisasi role tiap rute
│   │   ├── services/api.js                    # Konfigurasi Axios + Bearer token + handler 401/422
│   │   ├── utils/
│   │   │   ├── bastMeta.js                    # Konfigurasi label & tipe BAST per kategori
│   │   │   ├── compressImage.js               # Utilitas kompresi gambar klien sebelum upload
│   │   │   ├── downloadFile.js                # Download file biner PDF/XLSX via Blob URL
│   │   │   ├── sloFormat.js                   # Formatter `D/H/M` & status SLO per perpindahan tangan
│   │   │   ├── terbilang.js                   # Formatter angka ke terbilang di frontend
│   │   │   └── ticketWorkflow.js              # Helper hak aksi hapus/revisi/review sesuai role
│   │   └── views/                             # Halaman UI per modul (lihat Peta Rute Frontend)
│   └── vite.config.js                         # Proxy `/api` & `/storage` ke Laravel `127.0.0.1:8000`
├── account.txt                                # Daftar akun uji coba lokal/testing per role
├── package.json                               # Script monorepo `npm run dev`
├── Project_KP - SIPARAS.docx                  # Dokumen KP / spesifikasi proyek
└── Project_KP - SIPARAS.pdf                   # Versi PDF dokumen KP
```

---

## Sistem Peran (8 Role RBAC) & Isolasi Data

Setiap pengguna terikat pada aturan scoping ketat di sisi Backend (Controller & Query) maupun Frontend (Router Guard & Sidebar):

| Kode Role | Nama Peran | Cakupan Data & Hak Akses Utama |
|---|---|---|
| `superadmin` | Super Administrator | Akses penuh sistem, manajemen user, master data, tiket, PO, BAST, preventif, & laporan |
| `kd_sarpras` | Kepala Divisi Sarpras | Menyetujui/merevisi/menolak seluruh pengajuan lintas unit, membuat tiket **Direct KD**, menerbitkan Nomor PO, kelola Master Data & Laporan Sarpras |
| `admin_sarpras` | Admin Sarpras | Mengelola operasional bagian 2 (Draf PO, Nomor PO, BAST, Arsip Scan), Jadwal Preventif, Master Data, Manajemen User, & Laporan Sarpras |
| `asp_wilayah` | ASP Wilayah | Terbatas pada unit di `asp_territory` masing-masing (`kota`, `regu`, `kubu_raya`, `ibc`, `itbss`). Memverifikasi tiket sekolah sebelum ke KD, membuat temuan/preventif, membantu Draf PO & BAST wilayah |
| `kepsek` | Kepala Sekolah / PIC Unit | Terbatas pada 1 `unit_id` miliknya (12 unit sekolah atau PIC ITBSS). Mengajukan 4 prosedur + trigger Jadwal Preventif, revisi tiket, memantau progres, & Laporan Unit |
| `dept_ygpkb` | Departemen YGPKB (Kantor Pusat) | **Terkunci ketat berdasarkan `user_id` akun pengaju sendiri** (privasi antar-departemen Kantor Pusat). Jalur persetujuan langsung ke KD Sarpras (*Bypass ASP*), **tidak memiliki akses** modul Jadwal Preventif maupun Menu Laporan |
| `koordinator_ski` | Koordinator SKI | Akses baca & evaluasi terbatas hanya pada **12 unit persekolahan** (tidak termasuk kampus ITBSS dan Kantor Pusat YGPKB) |
| `koordinator_utama` | Koordinator Utama | Akses baca & evaluasi menyeluruh terhadap seluruh **14 unit operasional YGPKB**, SLO, PO/BAST, audit sistem, & Laporan Eksekutif |

---

## Fitur Utama & Aturan Teknis Penting

### 1. Jalur Routing & 5 Kategori Prosedur Tiket
- **4 Jalur Persetujuan** ([ApprovalRoutingService.php](backend/app/Services/ApprovalRoutingService.php)):
  1. `jalur_1_sekolah`: Pengajuan Kepsek / PIC ITBSS ➔ **Review ASP Wilayah** ➔ **Approval KD Sarpras**.
  2. `jalur_2_kantor_pusat`: Pengajuan **Departemen YGPKB** ➔ langsung **Approval KD Sarpras** (*Bypass ASP*).
  3. `jalur_3_temuan_asp`: Pengajuan temuan oleh **ASP Wilayah** ➔ langsung **Approval KD Sarpras**.
  4. `jalur_4_direct_kd`: Tiket inisiatif **KD Sarpras** ➔ langsung `approved` siap ditindaklanjuti ke PO/BAST.
- **5 Kategori Tiket**:
  - **Perbaikan**, **Pengadaan**, **Mutasi Aset** (unit/ruang asal ➔ tujuan, estimasi Rp 0), **Pemutihan** (tindakan disposal *Dimusnahkan / Dijual / Dihibahkan*), dan **Pemeliharaan Preventif** (jadwal rutin berkala 1–12 bulan dari menu **Jadwal Preventif**).

### 2. Dynamic Hand-Off SLO Engine
- Batas waktu dihitung **per perpindahan tangan** di tabel `ticket_slo_stages` ([SloCalculationService.php](backend/app/Services/SloCalculationService.php)):
  - Clock dimulai ulang ketika tiket masuk meja **ASP Wilayah** (`asp_review`), berpindah ke meja **KD Sarpras** (`kd_approval`), dan berpindah ke **Pemohon** (`applicant_revision`) jika diminta revisi.
  - Format durasi ringkas `D / H / M` (`formatDurationCompact` di [sloFormat.js](frontend/src/utils/sloFormat.js)).
  - Pengelola (`admin_sarpras`, `kd_sarpras`, `superadmin`) dapat mengubah jam SLO per kombinasi `(procedure_type, urgency_level)` di menu **Master Data ➔ Target SLO Tiket**, dan perubahan tersebut otomatis tersinkron ke halaman **Manual Book** dan ekspor PDF-nya.

### 3. Purchase Order (PO) & Berita Acara (BAST)
- **Format Nomor PO Resmi**: `[Nomor]/PO/YGPKB/[Romawi Bulan]/[Tahun]` (contoh: `001/PO/YGPKB/XII/2026`), dibuat atomik oleh `PurchaseOrder::formatPoNumber()` di [PurchaseOrder.php](backend/app/Models/PurchaseOrder.php).
- Mendukung **3 mode rekanan** (Master Vendor terdaftar, Usulan Vendor Baru yang otomatis terdaftar ke Master Vendor saat nomor PO diterbitkan, serta Toko Insidental), perhitungan **Diskon**, **PPN** (`0%`, `11%`, `12%`, atau kustom), teks **Terbilang**, dan **Catatan PO** dinamis.
- **BAST 5 Prosedur**: penandatangan dinamis menyesuaikan kategori (`Perbaikan`, `Pengadaan`, `Mutasi`, `Pemutihan`, `Pemeliharaan`), pelaksana otomatis terhubung dari Vendor PO (atau Tim Internal jika tanpa PO), biaya riil, maks. **5 Foto Hasil** terkompresi otomatis, cetak PDF resmi, dan unggah scan TTD basah (`signed_archived`). Khusus tiket `pemeliharaan`, pengarsipan scan BAST otomatis menggeser tanggal servis terakhir pada jadwal preventif terkait.

### 4. Inbox Notifikasi Gaya Gmail
- Tabel `user_notifications` dipisahkan dari badge jumlah antrean kerja di sidebar (`actionQueueSummary`).
- Menghapus notifikasi pada pop-up lonceng atau halaman **Inbox Notifikasi** berarti menandai notifikasi tersebut selesai dibaca dari inbox pengguna, tanpa menghapus log permanen pada modal **Riwayat Perubahan Tiket** (`audit_logs`).

### 5. Halaman Web Mandiri & PDF Template Manual Book
- Menu **Manual Book** berada tepat di bawah **Inbox Notifikasi** di sidebar dan dilindungi pop-up konfirmasi (`useConfirm()`) untuk mencegah salah klik.
- Rute `/manual-book` ([ManualBookView.vue](frontend/src/views/manual/ManualBookView.vue)) terbuka penuh tanpa sidebar dengan tombol **`← Kembali ke Home`**, menampilkan **Tujuan Bagian 1 & 2**, **Diagram Flowchart SVG**, **6 Kotak Lipat POV Bagian 1**, **Alur Bersama Bagian 2**, perbandingan kategori, serta tabel **Target Waktu SLO yang tersinkron langsung ke Master Data**.
- Tombol **`📥 Unduh PDF`** memanggil `GET /api/v1/manual-book/pdf` ([ManualBookController.php](backend/app/Http/Controllers/Api/V1/ManualBookController.php)) yang langsung mengunduh PDF resmi 4 halaman hasil render DomPDF (bukan dialog cetak browser).

### 6. Standar UI Modal & Upload Gambar
- Seluruh modal pop-up di aplikasi hanya dapat ditutup lewat tombol **Tutup / Batal / `✕`** (tidak tertutup otomatis saat klik di luar kotak modal atau menekan `Escape`).
- Lampiran foto tiket/BAST dikompresi otomatis di browser ([compressImage.js](frontend/src/utils/compressImage.js)) sebelum dikirim dan disajikan kembali melalui proxy stream API yang memeriksa otorisasi role/unit.

---

## Peta Rute Halaman Frontend

Didefinisikan di [frontend/src/router/index.js](frontend/src/router/index.js):

| Path | Nama Rute | Role yang Diizinkan | Keterangan |
|---|---|---|---|
| `/login` | `login` | Publik (Guest) | Halaman autentikasi SIPARAS |
| `/dashboard` | `dashboard` | Semua Role | Dashboard metrik, grafik 50:50, & pipeline per peran |
| `/notifications` | `notifications-inbox` | Semua Role | Inbox notifikasi pergerakan tiket gaya Gmail |
| `/tickets` | `all-tickets` | Semua Role (Scoped) | Daftar tiket, filter multi-dimensi, & ekspor Excel |
| `/tickets/create` | `ticket-create` | `superadmin`, `kepsek`, `dept_ygpkb`, `asp_wilayah`, `kd_sarpras` | Form pengajuan tiket baru (4 prosedur non-preventif) |
| `/tickets/:id` | `ticket-detail` | Semua Role (Scoped) | Detail tiket penuh 1 kolom, modal SLO/Tracking, PO, BAST, Foto |
| `/tickets/asp-review` | `asp-review-queue` | `asp_wilayah` | Antrean review lapangan milik ASP Wilayah |
| `/approval-desk` | `kd-approval-desk` | `kd_sarpras` | Meja approval final KD Sarpras |
| `/purchase-orders` | `po-management` | `admin_sarpras`, `kd_sarpras`, `asp_wilayah`, `koordinator_utama`, `koordinator_ski` | Manajemen daftar PO, nomor PO resmi, & daftar BAST |
| `/preventive` | `preventive-schedules` | Semua kecuali `dept_ygpkb` | Jadwal servis berkala multi-objek & trigger tiket |
| `/reports` | `reports` | Semua kecuali `dept_ygpkb` | Laporan terpadu, rekap biaya riil, PDF Landscape & Excel |
| `/master-data/units` | `master-units` | `superadmin`, `admin_sarpras`, `kd_sarpras` | Master Data Unit Sekolah & Kantor |
| `/master-data/rooms` | `master-rooms` | `superadmin`, `admin_sarpras`, `kd_sarpras` | Master Data Ruangan & Area Luar (single & batch ala PO) |
| `/master-data/vendors` | `master-vendors` | `superadmin`, `admin_sarpras`, `kd_sarpras` | Master Data Rekanan Vendor & riwayat pekerjaan |
| `/master-data/slo` | `master-slo` | `superadmin`, `admin_sarpras`, `kd_sarpras` | Master Data Target Waktu SLO per prosedur & urgensi |
| `/admin/users` | `user-management` | `superadmin`, `kd_sarpras`, `admin_sarpras` | Manajemen akun & penetapan role/unit |
| `/manual-book` | `manual-book` | Semua Role | Halaman standalone Manual Book tanpa sidebar + unduh PDF |

---

## Ringkasan Endpoint REST API

Seluruh endpoint berada di bawah prefix `/api/v1` ([backend/routes/api.php](backend/routes/api.php)). Kecuali `POST /auth/login`, semua rute dilindungi `middleware('auth:sanctum')`.

| Modul | Endpoint Utama | Fungsi |
|---|---|---|
| **Auth** | `POST /auth/login`, `GET /auth/me`, `POST /auth/logout` | Autentikasi Sanctum & profil user |
| **Notifikasi** | `GET /notifications`, `POST /notifications/{id}/seen`, `DELETE /notifications/{id}`, `DELETE /notifications` | Inbox notifikasi & badge antrean kerja |
| **Master Unit/Room/Vendor** | `GET/POST/PUT/DELETE /master/units`, `rooms`, `rooms/batch`, `vendors`, `vendors/{id}/history` | Pengelolaan master data operasional |
| **Master SLO** | `GET /master/slos`, `PUT /master/slos/{id}`, `PATCH /master/slos/{id}/toggle-active` | Pembacaan & pembaruan target SLO per tahap |
| **Tiket & Approval** | `GET/POST/DELETE /tickets`, `GET /tickets/{id}`, `GET /tickets/export-excel`, `GET /tickets/{id}/pdf`, `POST /tickets/{id}/photos`, `PUT /tickets/{id}/revision`, `POST /tickets/{id}/review-asp`, `POST /tickets/{id}/approval-kd` | Siklus hidup tiket 5 prosedur |
| **Purchase Order** | `GET /purchase-orders`, `POST /purchase-orders/draft`, `POST /purchase-orders/{id}/issue-number`, `GET /purchase-orders/{id}/pdf`, `POST /purchase-orders/{id}/upload-scan`, `GET /purchase-orders/{id}/scan`, `DELETE /purchase-orders/{id}` | Manajemen PO & format YGPKB |
| **BAST** | `GET /bast-documents`, `GET /bast-documents/{ticket_id}`, `POST /bast-documents/generate`, `GET /bast-documents/{ticket_id}/pdf`, `POST /bast-documents/{ticket_id}/upload-scan`, `GET /bast-documents/{ticket_id}/scan` | Dokumen Berita Acara 5 kategori |
| **Preventif** | `GET/POST/PUT/DELETE /preventive-schedules`, `POST /preventive-schedules/{id}/trigger-service` | Jadwal servis berkala & penerbitan tiket |
| **Laporan & Audit** | `GET /audit-logs/timeline/{record_id}`, `GET /audit-logs/system`, `GET /reports/asp`, `GET /reports/asp/export-pdf`, `GET /reports/asp/export-excel`, `GET /reports/recap`, `GET /reports/export-pdf`, `GET /reports/export-excel` | Timeline riwayat tiket & ekspor laporan |
| **Manajemen User** | `GET/POST/PUT /users`, `GET /users/available-roles`, `POST /users/{id}/change-password`, `POST /users/{id}/toggle-active` | Administrasi akun pengguna |
| **Manual Book PDF** | `GET /manual-book/pdf` | Unduh PDF resmi Manual Book tersinkron SLO |

---

## Panduan Instalasi Lokal (Step-by-Step)

### 1. Prasyarat
- **Node.js** `>= 18` & **npm**
- **PHP** `>= 8.4.1` — disarankan **PHP `8.4.4`** atau **PHP `8.5`** *(jangan pakai `8.3.x` karena ditolak `composer.lock` Symfony `8.1.x`, dan belum disarankan `8.6` sebelum pembaruan dependensi)* — dengan ekstensi aktif: `pdo_mysql`, `gd`, `zip`, `mbstring`, `dom`, `xml`, `sqlite3` (untuk PHPUnit)
- **Composer** `>= 2.x`
- **MySQL 8.x** (Laragon, XAMPP, Docker, atau MySQL native)

### 2. Setup Backend (Laravel 13)
```bash
cd siparas_new/backend
composer install
cp .env.example .env
php artisan key:generate
```

Buka `backend/.env` dan sesuaikan koneksi MySQL lokal Anda:
```env
APP_NAME="SIPARAS YGPKB"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siparas_db
DB_USERNAME=root
DB_PASSWORD=
```

Buat database kosong bernama `siparas_db` di MySQL, lalu jalankan migrasi, storage link, dan seeder:
```bash
php artisan storage:link
php artisan migrate
php artisan db:seed
php artisan db:seed --class=SloConfigurationSeeder
```

> **Opsional (Data Demo Lengkap + 42 Master Ruangan)**:  
> Jika ingin mengisi data contoh ruangan, tiket lintas status, jadwal preventif, dan notifikasi awal untuk belajar/testing UI, jalankan:
> ```bash
> php artisan db:seed --class=RoomAndDemoResetSeeder
> ```
> *(Perhatian: seeder ini melakukan `truncate` pada tabel transaksi demo & `rooms`, jadi hanya gunakan di database lokal/development).*

### 3. Setup Frontend & Root Monorepo
```bash
cd ../frontend
npm install

cd ..
npm install
```

Secara bawaan, `frontend/vite.config.js` mem-proxy request `/api/*` dan `/storage/*` langsung ke `http://127.0.0.1:8000`, sehingga pada development lokal tidak perlu mengisi env tambahan.

---

## Menjalankan Aplikasi, Build & Testing

### Menjalankan Secara Bersamaan (Disarankan)
Dari direktori root **`siparas_new/`**:
```bash
npm run dev
```
Perintah ini menjalankan:
- **Frontend Vite**: `http://localhost:5173`
- **Backend Laravel API**: `http://localhost:8000`

### Build Produksi Frontend
```bash
cd siparas_new/frontend
npm run build
```

### Pengujian Backend (PHPUnit)
Konfigurasi `backend/phpunit.xml` menggunakan SQLite `:memory:` sehingga tidak merusak database MySQL lokal Anda:
```bash
cd siparas_new/backend
php artisan test
```
Atau jalankan tes fitur ekspor PO/BAST, isolasi `dept_ygpkb`, sinkronisasi Master SLO, & Manual Book PDF:
```bash
php vendor/bin/phpunit tests/Feature/DocumentExportTest.php --filter "test_purchase_order|test_po_store_draft|test_bast_|test_dept_ygpkb|test_all_authenticated_roles_can_read_live_master_slo|test_manual_book_pdf"
```

---

## Akun Uji Coba & Panduan Deployment

### Akun Uji Coba
Daftar username uji coba per role (14 unit, 5 ASP Wilayah, Departemen YGPKB, Admin/KD Sarpras, dan Koordinator) tersedia di [account.txt](account.txt) serta definisi seed awal di [DatabaseSeeder.php](backend/database/seeders/DatabaseSeeder.php).

### Deployment / Live Testing ke Perangkat Mobile
1. **Backend**: Deploy ke VPS / Nginx + PHP-FPM, atau untuk uji sementara dari localhost gunakan tunnel (mis. `ngrok http 8000`).
2. **Frontend**: Build SPA (`npm run build`) dan deploy ke **Vercel / Netlify**, atau akses melalui proxy Vite dev server (`vite.config.js` sudah mengizinkan `host: true` dan `allowedHosts: true`).
3. Jika frontend dan backend berada di domain terpisah, atur Environment Variable `VITE_API_BASE_URL` (contoh: `https://api-domain-anda.com/api/v1`) sebelum melakukan build frontend. Konfigurasi Axios di [frontend/src/services/api.js](frontend/src/services/api.js) sudah menyertakan header `ngrok-skip-browser-warning`.

---

## Alur Membaca Kode untuk Pemula (Learning Path)

Jika teman Anda ingin mempelajari kode SIPARAS dari nol, urutan paling efektif adalah:

1. **Mulai dari Kontrak Rute**: baca [backend/routes/api.php](backend/routes/api.php) dan [frontend/src/router/index.js](frontend/src/router/index.js) untuk memetakan semua modul.
2. **Pahami Aturan Bisnis Inti (Service Layer)**:
   - [ApprovalRoutingService.php](backend/app/Services/ApprovalRoutingService.php) — logika 4 jalur routing.
   - [SloCalculationService.php](backend/app/Services/SloCalculationService.php) — cara clock SLO mulai, berhenti, dan di-reset saat berpindah tangan.
   - [MovementNotificationService.php](backend/app/Services/MovementNotificationService.php) — cara notifikasi Gmail dikirim ke penerima yang tepat.
3. **Pelajari Siklus Transaksi**:
   - **Bagian 1**: [TicketController.php](backend/app/Http/Controllers/Api/V1/TicketController.php) ↔ [TicketCreateView.vue](frontend/src/views/tickets/TicketCreateView.vue) & [TicketDetailView.vue](frontend/src/views/tickets/TicketDetailView.vue).
   - **Bagian 2**: [PurchaseOrderController.php](backend/app/Http/Controllers/Api/V1/PurchaseOrderController.php) & [BastDocumentController.php](backend/app/Http/Controllers/Api/V1/BastDocumentController.php) ↔ [PoListView.vue](frontend/src/views/po/PoListView.vue).
4. **Pelajari Dokumen PDF & Ekspor**: lihat folder `backend/resources/views/pdf/` dan [ManualBookController.php](backend/app/Http/Controllers/Api/V1/ManualBookController.php) untuk contoh pembuatan PDF DomPDF (tabel HTML native & SVG inline).
5. **Uji Coba Sambil Membaca UI**: jalankan aplikasi, login sebagai role berbeda, lalu buka halaman **Manual Book** di aplikasi sebagai referensi cepat alur operasional tiap peran.

---

*Dokumentasi ini disusun lengkap sebagai referensi pengembangan, instalasi, arsitektur sistem, dan bahan belajar bersama tim pengembang SIPARAS YGPKB.*
