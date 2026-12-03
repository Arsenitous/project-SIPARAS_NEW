<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\PreventiveSchedule;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\TicketItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Services\MovementNotificationService;
use App\Services\SloCalculationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoomAndDemoResetSeeder extends Seeder
{
    /**
     * Reset data transaksi uji coba lama lalu isi:
     * - 14 unit x 3 master ruangan/area = 42 data Master Data Ruangan
     * - 4 jadwal pemeliharaan preventif terhubung ke Master Ruangan
     * - 10 tiket dummy baru terhubung ke Master Ruangan (beserta SLO stages, Gmail notifs, & audit logs)
     */
    public function run(): void
    {
        $admin   = User::where('role', 'admin_sarpras')->first() ?? User::first();
        $kd      = User::where('role', 'kd_sarpras')->first() ?? $admin;
        $creatorId = $admin?->id;

        // 1. Bersihkan data uji coba lama secara tuntas
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        foreach ([
            'user_notifications',
            'ticket_slo_stages',
            'ticket_photos',
            'ticket_items',
            'bast_documents',
            'po_items',
            'purchase_orders',
            'preventive_schedules',
            'tickets',
            'audit_logs',
            'rooms',
        ] as $tbl) {
            DB::table($tbl)->truncate();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 2. Seed 3 Master Ruangan/Area berbeda per setiap dari 14 Unit (Total 42 Ruangan)
        $presetsByCode = [
            'TK-1' => [
                ['ruangan', 'Gedung Utama', false, 'Ruang Kelas TK A1', 'Lt. 1', 'Ruang belajar kelompok bermain & TK A'],
                ['ruangan', 'Gedung Utama', false, 'Montessori & Sensory Room', 'Lt. 1', 'Ruang alat peraga motorik'],
                ['area_luar', 'Area Depan / Gerbang', false, 'Selasar Bermain & Pagar Depan TK 1', 'Area Terbuka', 'Selasar tunggu jemput dan halaman depan'],
            ],
            'SD-1' => [
                ['ruangan', 'Gedung Utama', false, 'Ruang Guru SD 1', 'Lt. 1', 'Ruang kerja wali kelas & administrasi'],
                ['ruangan', 'Gedung A', false, 'Ruang Kelas 3A', 'Lt. 2', 'Ruang kelas sisi utara'],
                ['area_luar', 'Area Tengah / Selasar Utama', false, 'Selasar Penghubung Kelas 1–6', 'Lt. 1', 'Koridor selasar depan ruang kelas'],
            ],
            'SMP-1' => [
                ['ruangan', 'Gedung Utama', false, 'Lab Komputer & Multimedia SMP 1', 'Lt. 2', '32 unit PC praktikum TIK'],
                ['ruangan', 'Gedung Utama', false, 'Perpustakaan SMP 1', 'Lt. 1', 'Ruang baca & koleksi buku'],
                ['area_luar', 'Area Belakang / Lapangan', false, 'Lapangan Upacara & Panggung', 'Area Terbuka', 'Area upacara & kegiatan luar ruangan'],
            ],
            'SMK-1' => [
                ['ruangan', 'Gedung Barat', false, 'Bengkel Praktik Teknik Otomotif', 'Lt. 1', 'Area praktik kejuruan otomotif'],
                ['ruangan', 'Gedung A', false, 'Lab Komputer RPL SMK 1', 'Lt. 2', 'Lab pemrograman perangkat lunak'],
                ['area_luar', 'Area Tengah / Selasar Utama', false, 'Selasar Koridor Workshop Lt. 1', 'Lt. 1', 'Selasar akses ruang praktik bengkel'],
            ],
            'SMA-REGU' => [
                ['ruangan', 'Gedung Utama', false, 'Laboratorium Bahasa & Audio Visual', 'Lt. 2', 'Ruang audio bahasa SMA Regu'],
                ['ruangan', 'Gedung Utama', false, 'Ruang Guru & Tata Usaha SMA Regu', 'Lt. 1', 'Pusat administrasi & pengajar'],
                ['area_luar', 'Area Depan / Gerbang', false, 'Area Perimeter Gerbang & Pagar Regu', 'Area Terbuka', 'Area gerbang utama sekolah'],
            ],
            'TK-2' => [
                ['ruangan', 'Gedung Utama', false, 'Ruang Kelas TK Bintang & Bulan', 'Lt. 1', 'Ruang belajar siswa TK 2'],
                ['ruangan', 'Gedung Utama', false, 'Ruang UKS & Bermain Indoor TK 2', 'Lt. 1', 'Ruang istirahat dan kesehatan siswa'],
                ['area_luar', 'Area Depan / Gerbang', false, 'Selasar & Wastafel Cuci Tangan Luar', 'Area Terbuka', 'Area wastafel luar ruang kelas'],
            ],
            'SD-2' => [
                ['ruangan', 'Gedung Utama', false, 'Ruang Kelas 5B SD 2', 'Lt. 2', 'Ruang belajar kelas 5'],
                ['ruangan', 'Gedung Timur', false, 'Ruang Musik & Kesenian SD 2', 'Lt. 1', 'Ruang praktik ekstrakurikuler musik'],
                ['area_luar', 'Area Belakang / Lapangan', false, 'Selasar & Tembok Belakang Lapangan', 'Area Terbuka', 'Koridor belakang dekat lapangan olahraga'],
            ],
            'SMP-2' => [
                ['ruangan', 'Gedung Utama', false, 'Perpustakaan Utama SMP 2', 'Lt. 1', 'Ruang literasi & referensi siswa'],
                ['ruangan', 'Gedung A', false, 'Lab Komputer 2 SMP 2', 'Lt. 2', 'Laboratorium komputer praktikum'],
                ['area_luar', 'Sayap Toilet Gedung Barat', true, 'Selasar Menuju Toilet Gedung Barat', 'Lt. 1', 'Selasar beratap area sanitasi siswa'],
            ],
            'SMK-2' => [
                ['ruangan', 'Gedung Workshop Utama', true, 'Workshop Teknik Pemesinan', 'Lt. 1', 'Mesin bubut dan praktikum industri'],
                ['ruangan', 'Gedung Workshop Utama', true, 'Bengkel Teknik Kendaraan Ringan (TKR)', 'Lt. 1', 'Area servis otomotif roda empat'],
                ['area_luar', 'Area Parkir', false, 'Selasar Parkir Praktik SMK 2', 'Area Terbuka', 'Kanopi parkir kendaraan praktik'],
            ],
            'SD-IBC' => [
                ['ruangan', 'Gedung Utama IBC', true, 'Ruang Kelas Bilingual Smart Class', 'Lt. 1', 'Kelas interaktif proyektor & AC'],
                ['ruangan', 'Gedung Utama IBC', true, 'Ruang Guru SD IBC', 'Lt. 2', 'Ruang kerja guru SD IBC'],
                ['area_luar', 'Area Kantin & Wastafel IBC', true, 'Selasar Kantin & Cuci Tangan SD IBC', 'Area Terbuka', 'Selasar makan siswa'],
            ],
            'SMP-IBC' => [
                ['ruangan', 'Gedung Utama IBC', true, 'Ruang Server & Jaringan SMP IBC', 'Lt. 2', 'Rak server utama kompleks IBC'],
                ['ruangan', 'Gedung Utama IBC', true, 'Ruang Sekretariat OSIS SMP IBC', 'Lt. 1', 'Ruang kegiatan siswa'],
                ['area_luar', 'Area Tengah / Selasar Utama', false, 'Selasar Penghubung Gedung IBC Lt. 1', 'Lt. 1', 'Koridor utama antar ruang kelas'],
            ],
            'SMA-IBC' => [
                ['ruangan', 'Gedung Utama IBC', true, 'Laboratorium Kimia & Biologi SMA IBC', 'Lt. 3', 'Lab riset sains siswa'],
                ['ruangan', 'Gedung Utama IBC', true, 'Laboratorium Komputer SMA IBC', 'Lt. 2', 'Lab komputer UTBK & pemrograman'],
                ['area_luar', 'Area Belakang / Lapangan', false, 'Lapangan Basket Kompleks IBC', 'Area Terbuka', 'Lapangan olahraga terbuka'],
            ],
            'YGPKB' => [
                ['ruangan', 'Gedung Utama', false, 'Ruang KD Sarpras & Operasional', 'Lt. 1', 'Kantor pelayanan Sarpras Pusat'],
                ['ruangan', 'Gedung Utama', false, 'Ruang Rapat & Keuangan Yayasan', 'Lt. 2', 'Ruang koordinasi pimpinan & keuangan'],
                ['area_luar', 'Area Parkir', false, 'Selasar Teras & Parkir Kantor Pusat', 'Lt. 1', 'Selasar depan kantor yayasan'],
            ],
            'ITBSS' => [
                ['ruangan', 'Gedung Rektorat ITBSS', true, 'Data Center & Ruang Server ITBSS', 'Lt. 2', 'Ruang server kampus ITBSS'],
                ['ruangan', 'Gedung Rektorat ITBSS', true, 'Auditorium Utama & Sidang Senat', 'Lt. 3', 'Aula utama acara akademik'],
                ['area_luar', 'Area Tengah / Selasar Utama', false, 'Selasar Koridor Lobi Kampus ITBSS', 'Lt. 1', 'Selasar penghubung lobi utama'],
            ],
        ];

        $units = Unit::orderBy('id')->get();
        $roomsByUnitCode = [];

        foreach ($units as $unit) {
            $items = $presetsByCode[$unit->unit_code] ?? [
                ['ruangan', 'Gedung Utama', false, "Ruang Utama {$unit->name}", 'Lt. 1', 'Ruangan operasional utama'],
                ['ruangan', 'Gedung Utama', false, "Ruang Kerja Staf {$unit->name}", 'Lt. 1', 'Ruang administrasi unit'],
                ['area_luar', 'Area Depan / Gerbang', false, "Selasar Depan {$unit->name}", 'Area Terbuka', 'Selasar & halaman luar unit'],
            ];

            $roomsByUnitCode[$unit->unit_code] = [];
            foreach ($items as [$category, $origin, $isCustomOrigin, $name, $floor, $notes]) {
                $room = Room::create([
                    'unit_id'          => $unit->id,
                    'area_category'    => $category,
                    'origin_location'  => $origin,
                    'is_custom_origin' => $isCustomOrigin,
                    'name'             => $name,
                    'floor_level'      => $floor,
                    'notes'            => $notes,
                    'is_active'        => true,
                    'created_by'       => $creatorId,
                ]);
                $roomsByUnitCode[$unit->unit_code][] = $room;
            }
        }

        // 3. Seed 4 Jadwal Pemeliharaan Preventif terhubung ke Master Data Ruangan (tanpa default vendor agar vendor mengikuti PO bila diperlukan)
        $scheduleDefs = [
            ['TK-1', 0, 'AC Split Daikin 1.5 PK', 2, 'Unit', 450000, 'INV-AC-TK1-01', 3, 25],
            ['SD-1', 0, 'AC Split Panasonic 2 PK', 3, 'Unit', 650000, 'INV-AC-SD1-02', 3, 95],
            ['SMK-1', 0, 'Kompresor Angin Bengkel', 1, 'Unit', 850000, 'INV-KMP-SMK1-01', 6, 170],
            ['ITBSS', 0, 'UPS & Precision AC Server', 2, 'Unit', 1750000, 'INV-SRV-ITBSS-01', 3, 100],
        ];

        $sampleSchedule = null;
        foreach ($scheduleDefs as [$code, $roomIdx, $facility, $qty, $metric, $cost, $inv, $freq, $daysAgo]) {
            $room = $roomsByUnitCode[$code][$roomIdx] ?? null;
            if (!$room) {
                continue;
            }
            $sched = PreventiveSchedule::create([
                'unit_id'           => $room->unit_id,
                'room_id'           => $room->id,
                'is_custom_location'=> false,
                'location_name'     => $room->name,
                'facility_name'     => $facility,
                'quantity'          => $qty,
                'unit_metric'       => $metric,
                'estimated_cost'    => $cost,
                'service_scope'     => 'Pembersihan filter, pengecekan tekanan/fungsi kerja, dan kalibrasi rutin.',
                'inventory_code'    => $inv,
                'frequency_months'  => $freq,
                'last_service_date' => Carbon::today()->subDays($daysAgo)->toDateString(),
                'default_vendor_id' => null,
                'is_active'         => true,
            ]);
            if ($code === 'ITBSS') {
                $sampleSchedule = $sched;
            }
        }

        // 4. Seed 10 Tiket Dummy Baru (terhubung ke Master Ruangan + 2 contoh Lain-lain)
        $slo   = app(SloCalculationService::class);
        $notif = app(MovementNotificationService::class);

        $aspByTerr = User::where('role', 'asp_wilayah')->get()->keyBy('asp_territory');
        $userByUnit = User::whereIn('role', ['kepsek', 'dept_ygpkb'])->get()->keyBy('unit_id');
        $unitByCode = $units->keyBy('unit_code');

        $demoTickets = [
            // 1. Perbaikan (Ruangan Terdaftar) -> Menunggu Review ASP
            [
                'unit_code' => 'TK-1', 'room_idx' => 0, 'custom' => false,
                'proc' => 'perbaikan', 'urg' => 'tinggi_darurat', 'cat' => 'barang_inventaris',
                'title' => 'AC Ruang Kelas TK A1 Mati Total & Bocor',
                'item_name' => 'AC Split 1.5 PK', 'cost' => 950000, 'hours_ago' => 4,
                'cause' => 'Air menetes dari unit indoor dan kompresor tidak menyala sejak pagi.',
                'plan' => 'Pengecekan modul PCB dan pembersihan saluran drainase.',
                'flow' => 'to_asp',
            ],
            // 2. Perbaikan Area Luar / Selasar (Ruangan Terdaftar) -> Lolos ASP -> Menunggu Approval KD
            [
                'unit_code' => 'SD-1', 'room_idx' => 2, 'custom' => false,
                'proc' => 'perbaikan', 'urg' => 'sedang', 'cat' => 'fasilitas_ruangan',
                'title' => 'Atap Kanopi Selasar Kelas 1–6 Rembes Saat Hujan',
                'specific' => 'Sisi depan Kelas 3A dan 4A', 'cost' => 2400000, 'hours_ago' => 14,
                'cause' => 'Sambungan seng spandek selasar terbuka dan baut karet sudah getas.',
                'plan' => 'Penggantian baut roofing dan pelapisan waterproof sambungan selasar.',
                'flow' => 'to_kd', 'asp_notes' => 'Sudah disurvei di lokasi, panjang kebocoran ±6 meter.',
            ],
            // 3. Pengadaan (Ruangan Terdaftar) -> Dikembalikan Revisi ke Pemohon (countdown aktif!)
            [
                'unit_code' => 'SMP-1', 'room_idx' => 0, 'custom' => false,
                'proc' => 'pengadaan', 'urg' => 'sedang',
                'title' => 'Pengadaan 5 Unit Monitor LED Lab Komputer SMP 1',
                'hours_ago' => 6,
                'cause' => '5 monitor tabung lama sudah buram dan mengganggu praktik ujian.',
                'plan' => 'Pembelian monitor LED 22 inch bergaransi resmi.',
                'flow' => 'revision_by_asp', 'asp_notes' => 'Mohon lampirkan spesifikasi resolusi dan port HDMI pada rincian barang.',
                'items' => [
                    ['desc' => 'Monitor LED 22 Inch Full HD', 'qty' => 5, 'metric' => 'Unit', 'price' => 1450000],
                ],
            ],
            // 4. Perbaikan (Ruangan Terdaftar) -> Disetujui Final KD
            [
                'unit_code' => 'SMK-1', 'room_idx' => 0, 'custom' => false,
                'proc' => 'perbaikan', 'urg' => 'tinggi_darurat', 'cat' => 'fasilitas_ruangan',
                'title' => 'Panel MCB Listrik 3 Phase Bengkel Otomotif Sering Trip',
                'specific' => 'Box panel utama dinding barat', 'cost' => 3200000, 'hours_ago' => 30,
                'cause' => 'Beban mesin praktik melebihi kapasitas kontaktor lama.',
                'plan' => 'Upgrade kontaktor & penggantian 3 MCB 32A.',
                'flow' => 'approved_kd', 'asp_notes' => 'Kondisi mendesak untuk keselamatan praktik.', 'kd_notes' => 'Disetujui, silakan proses PO teknisi listrik.',
            ],
            // 5. Di Luar Ruangan Terdaftar (Lain-lain) -> Menunggu Review ASP
            [
                'unit_code' => 'SMA-REGU', 'room_idx' => null, 'custom' => true,
                'custom_name' => 'Pos Satpam Gerbang Samping Timur (Area Luar)',
                'proc' => 'perbaikan', 'urg' => 'rendah', 'cat' => 'fasilitas_ruangan',
                'title' => 'Engsel Pintu Gerbang Besi Samping Timur Patah',
                'cost' => 650000, 'hours_ago' => 8,
                'cause' => 'Engsel bawah berkarat dan lepas lasannya.',
                'plan' => 'Pengelasan ulang engsel besi dan pengecatan anti karat.',
                'flow' => 'to_asp',
            ],
            // 6. Pengadaan untuk Area Luar (Ruangan Terdaftar) -> Menunggu Approval KD
            [
                'unit_code' => 'TK-2', 'room_idx' => 2, 'custom' => false,
                'proc' => 'pengadaan', 'urg' => 'rendah',
                'title' => 'Pengadaan 3 Set Kran Tekan Wastafel Luar TK 2',
                'hours_ago' => 18,
                'cause' => 'Kran putar lama sering dibiarkan terbuka oleh anak TK.',
                'plan' => 'Ganti dengan kran tekan otomatis hemat air.',
                'flow' => 'to_kd', 'asp_notes' => 'Sesuai kebutuhan higienitas siswa TK.',
                'items' => [
                    ['desc' => 'Kran Tekan Otomatis Stainless', 'qty' => 3, 'metric' => 'Unit', 'price' => 225000],
                    ['desc' => 'Jasa Pasang & Pipa Sambung', 'qty' => 1, 'metric' => 'Paket', 'price' => 250000],
                ],
            ],
            // 7. Mutasi antar unit & antar Ruangan Terdaftar -> Menunggu Approval KD
            [
                'unit_code' => 'SD-IBC', 'room_idx' => 1, 'custom' => false,
                'target_unit_code' => 'SMP-IBC', 'target_room_idx' => 1, 'target_custom' => false,
                'proc' => 'mutasi', 'urg' => 'rendah',
                'title' => 'Mutasi 2 Lemari Arsip Besi ke Ruang OSIS SMP IBC',
                'hours_ago' => 10,
                'cause' => 'Kelebihan lemari arsip di Ruang Guru SD IBC pasca digitalisasi.',
                'plan' => 'Pemindahan fisik oleh petugas kebersihan kompleks IBC.',
                'flow' => 'to_kd', 'asp_notes' => 'Fisik lemari masih baik 90%.',
                'items' => [
                    ['desc' => 'Lemari Arsip Besi 2 Pintu', 'qty' => 2, 'metric' => 'Unit', 'price' => 0, 'cond' => 'baik', 'inv' => 'INV-LMR-IBC-04'],
                ],
            ],
            // 8. Pemutihan (Ruangan Terdaftar) -> Menunggu Review ASP
            [
                'unit_code' => 'SMK-2', 'room_idx' => 2, 'custom' => false,
                'proc' => 'pemutihan', 'urg' => 'rendah',
                'title' => 'Pemutihan 4 Rangka Meja Praktik Besi Rusak Berat',
                'hours_ago' => 12,
                'cause' => 'Rangka besi lapuk akibat korosi dan tidak ekonomis diperbaiki.',
                'disposal_action' => 'dijual', 'salvage' => 450000,
                'disposal_notes' => 'Dijual sebagai besi tua melalui penampung rekanan.',
                'flow' => 'to_asp',
            ],
            // 9. Jalur 2 Kantor Pusat (Ruangan Terdaftar) -> Langsung Masuk Meja KD
            [
                'unit_code' => 'YGPKB', 'room_idx' => 1, 'custom' => false,
                'proc' => 'pengadaan', 'urg' => 'sedang',
                'title' => 'Pengadaan Proyektor Ruang Rapat & Keuangan Yayasan',
                'hours_ago' => 9,
                'cause' => 'Proyektor rapat lama redup dan lampu sudah melewati jam pakai.',
                'plan' => 'Pembelian 1 unit proyektor DLP 4000 lumens.',
                'flow' => 'direct_to_kd_desk',
                'items' => [
                    ['desc' => 'Proyektor Epson 4000 Lumens Full HD', 'qty' => 1, 'metric' => 'Unit', 'price' => 8900000],
                ],
            ],
            // 10. Pemeliharaan Terhubung Jadwal Preventif + Room Terdaftar -> Menunggu Review ASP
            [
                'unit_code' => 'ITBSS', 'room_idx' => 0, 'custom' => false,
                'proc' => 'pemeliharaan', 'urg' => 'tinggi_darurat',
                'title' => 'Servis Rutin Berkala — UPS & Precision AC Server (2 Unit)',
                'item_name' => 'UPS & Precision AC Server', 'inv' => 'INV-SRV-ITBSS-01',
                'cost' => 1750000, 'hours_ago' => 3,
                'cause' => 'Jadwal servis preventif rutin (3 bulanan) telah jatuh tempo pada Data Center ITBSS.',
                'plan' => 'Pembersihan filter, pengecekan tekanan/fungsi kerja, dan kalibrasi rutin.',
                'schedule_id' => $sampleSchedule?->id,
                'flow' => 'to_asp',
            ],
        ];

        foreach ($demoTickets as $def) {
            $unit = $unitByCode[$def['unit_code']] ?? null;
            if (!$unit) {
                continue;
            }
            $requester = $userByUnit[$unit->id] ?? $admin;
            $aspUser   = $aspByTerr[$unit->asp_territory] ?? $admin;

            $room = ($def['custom'] ?? false)
                ? null
                : ($roomsByUnitCode[$def['unit_code']][$def['room_idx']] ?? null);
            $locationName = ($def['custom'] ?? false)
                ? ($def['custom_name'] ?? 'Lokasi Lain-lain')
                : ($room?->name ?? 'Ruangan');

            $targetUnit = !empty($def['target_unit_code']) ? ($unitByCode[$def['target_unit_code']] ?? null) : null;
            $targetRoom = ($targetUnit && !($def['target_custom'] ?? false))
                ? ($roomsByUnitCode[$def['target_unit_code']][$def['target_room_idx']] ?? null)
                : null;

            $routingPath = $unit->category === 'kantor_pusat' ? 'jalur_2_kantor_pusat' : 'jalur_1_sekolah';
            $submittedAt = Carbon::now()->subHours($def['hours_ago']);
            $estimatedCost = (float) ($def['cost'] ?? 0);
            if (!empty($def['items']) && $def['proc'] === 'pengadaan') {
                $estimatedCost = collect($def['items'])->sum(fn ($it) => $it['qty'] * $it['price']);
            }

            $ticket = Ticket::create([
                'unit_id'                       => $unit->id,
                'room_id'                       => $room?->id,
                'is_custom_location'            => (bool) ($def['custom'] ?? false),
                'location_name'                 => $locationName,
                'specific_location'             => $def['specific'] ?? null,
                'user_id'                       => $requester->id,
                'preventive_schedule_id'        => $def['schedule_id'] ?? null,
                'procedure_type'                => $def['proc'],
                'routing_path'                  => $routingPath,
                'target_object_category'        => $def['cat'] ?? ($def['proc'] === 'perbaikan' ? 'fasilitas_ruangan' : null),
                'item_name'                     => $def['item_name'] ?? null,
                'inventory_code'                => $def['inv'] ?? '-',
                'target_unit_id'                => $targetUnit?->id,
                'target_room_id'                => $targetRoom?->id,
                'is_custom_target_location'     => (bool) ($def['target_custom'] ?? false),
                'target_location_name'          => $targetRoom?->name,
                'disposal_action'               => $def['disposal_action'] ?? null,
                'disposal_destination_or_notes' => $def['disposal_notes'] ?? null,
                'estimated_salvage_value'       => (float) ($def['salvage'] ?? 0),
                'title'                         => $def['title'],
                'urgency_level'                 => $def['urg'],
                'problem_cause'                 => $def['cause'],
                'action_plan'                   => $def['plan'] ?? null,
                'estimated_cost'                => $estimatedCost,
                'asp_approval_status'           => $routingPath === 'jalur_2_kantor_pusat' ? 'bypass' : 'pending',
                'kd_approval_status'            => 'pending',
                'status'                        => $routingPath === 'jalur_2_kantor_pusat' ? 'submitted_to_kd' : 'submitted_to_asp',
                'submitted_at'                  => $submittedAt,
            ]);

            if (!empty($def['items'])) {
                foreach ($def['items'] as $it) {
                    TicketItem::create([
                        'ticket_id'            => $ticket->id,
                        'inventory_code'       => $it['inv'] ?? '-',
                        'item_description'     => $it['desc'],
                        'quantity'             => $it['qty'],
                        'unit_metric'          => $it['metric'],
                        'condition_status'     => $it['cond'] ?? null,
                        'estimated_unit_price' => $it['price'],
                        'estimated_subtotal'   => $it['qty'] * $it['price'],
                    ]);
                }
            }

            // Mulai SLO Stage awal + Audit Log Submit
            $firstStage = $routingPath === 'jalur_2_kantor_pusat' ? 'kd_approval' : 'asp_review';
            $firstRole  = $routingPath === 'jalur_2_kantor_pusat' ? 'kd_sarpras' : 'asp_wilayah';
            $slo->startStage($ticket, $firstStage, $firstRole, null, $submittedAt);

            AuditLog::create([
                'module'      => $ticket->procedure_type,
                'record_id'   => $ticket->id,
                'user_id'     => $requester->id,
                'role'        => $requester->role,
                'action'      => 'SUBMIT',
                'description' => "{$requester->name} ({$requester->role}) mengajukan tiket #{$ticket->id} — {$ticket->procedure_type}.",
                'new_values'  => [
                    'procedure_type' => $ticket->procedure_type,
                    'status_from'    => null,
                    'status_to'      => $ticket->status,
                    'location_name'  => $locationName,
                    'slo_stage_key'  => $firstStage,
                ],
                'created_at'  => $submittedAt,
            ]);

            $flow = $def['flow'];
            if ($flow === 'to_asp' || $flow === 'direct_to_kd_desk') {
                $notif->notifySubmitted($ticket, $requester);
                continue;
            }

            if ($flow === 'revision_by_asp') {
                $ticket->update([
                    'asp_approval_status' => 'revision_required',
                    'asp_approval_by'     => $aspUser->id,
                    'asp_approval_at'     => $submittedAt->copy()->addHours(2),
                    'asp_notes'           => $def['asp_notes'],
                    'status'              => 'revision_required',
                ]);
                $outcome = $slo->closeCurrentStage($ticket, 'revision_required', false, false);
                $slo->startStage($ticket, 'applicant_revision', $requester->role, $requester->id, now()->subMinutes(45));
                AuditLog::create([
                    'module'      => $ticket->procedure_type,
                    'record_id'   => $ticket->id,
                    'user_id'     => $aspUser->id,
                    'role'        => $aspUser->role,
                    'action'      => 'ASP_REVISION',
                    'description' => "{$aspUser->name} (ASP Wilayah) meminta revisi pada tiket #{$ticket->id}.",
                    'old_values'  => ['status' => 'submitted_to_asp'],
                    'new_values'  => [
                        'status_from'   => 'submitted_to_asp',
                        'status_to'     => 'revision_required',
                        'notes'         => $def['asp_notes'],
                        'slo_outcome'   => $outcome,
                        'slo_stage_key' => 'asp_review',
                    ],
                    'created_at'  => now()->subMinutes(45),
                ]);
                $notif->notifyReturnedForRevision($ticket, $aspUser, $def['asp_notes'], 'submitted_to_asp');
                continue;
            }

            if ($flow === 'to_kd' || $flow === 'approved_kd') {
                $ticket->update([
                    'asp_approval_status' => 'approved',
                    'asp_approval_by'     => $aspUser->id,
                    'asp_approval_at'     => $submittedAt->copy()->addHours(2),
                    'asp_notes'           => $def['asp_notes'],
                    'status'              => 'submitted_to_kd',
                ]);
                $aspOutcome = $slo->closeCurrentStage($ticket, 'approved', false, false);
                $slo->startStage($ticket, 'kd_approval', 'kd_sarpras', null, $submittedAt->copy()->addHours(2));
                AuditLog::create([
                    'module'      => $ticket->procedure_type,
                    'record_id'   => $ticket->id,
                    'user_id'     => $aspUser->id,
                    'role'        => $aspUser->role,
                    'action'      => 'ASP_APPROVE',
                    'description' => "{$aspUser->name} (ASP Wilayah) menyetujui tiket #{$ticket->id}.",
                    'old_values'  => ['status' => 'submitted_to_asp'],
                    'new_values'  => [
                        'status_from'   => 'submitted_to_asp',
                        'status_to'     => 'submitted_to_kd',
                        'notes'         => $def['asp_notes'],
                        'slo_outcome'   => $aspOutcome,
                        'slo_stage_key' => 'asp_review',
                    ],
                    'created_at'  => $submittedAt->copy()->addHours(2),
                ]);

                if ($flow === 'to_kd') {
                    $notif->notifyHandoffToKd($ticket, $aspUser);
                } else {
                    $ticket->update([
                        'kd_approval_status' => 'approved',
                        'kd_approval_by'     => $kd->id,
                        'kd_approval_at'     => now()->subHour(),
                        'kd_notes'           => $def['kd_notes'],
                        'status'             => 'approved',
                    ]);
                    $kdOutcome = $slo->closeCurrentStage($ticket, 'approved', true, true);
                    AuditLog::create([
                        'module'      => $ticket->procedure_type,
                        'record_id'   => $ticket->id,
                        'user_id'     => $kd->id,
                        'role'        => $kd->role,
                        'action'      => 'KD_APPROVE',
                        'description' => "{$kd->name} (KD Sarpras) menyetujui tiket #{$ticket->id}.",
                        'old_values'  => ['status' => 'submitted_to_kd'],
                        'new_values'  => [
                            'status_from'   => 'submitted_to_kd',
                            'status_to'     => 'approved',
                            'notes'         => $def['kd_notes'],
                            'slo_outcome'   => $kdOutcome,
                            'slo_stage_key' => 'kd_approval',
                        ],
                        'created_at'  => now()->subHour(),
                    ]);
                    $notif->notifyFinalDecision($ticket, $kd, 'approved', $def['kd_notes']);
                }
            }
        }
    }
}
