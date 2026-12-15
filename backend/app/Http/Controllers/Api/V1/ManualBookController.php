<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SloConfiguration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ManualBookController extends Controller
{
    /**
     * Format durasi SLO dalam bahasa operasional ringkas.
     */
    private function formatSloDuration(int $hours): string
    {
        if ($hours <= 0) {
            return '—';
        }
        if ($hours < 24) {
            return "{$hours} Jam";
        }
        $days = intdiv($hours, 24);
        $rem  = $hours % 24;

        return $rem === 0
            ? "{$days} Hari ({$hours} Jam)"
            : "{$days} Hari {$rem} Jam ({$hours} Jam)";
    }

    /**
     * Diagram Flowchart Utama 2-Zona dalam SVG inline-atribut agar kompatibel dg renderer DomPDF.
     * Gaya visual: Corporate SOP Monochrome Slate + Navy YGPKB (identik dg ManualBookView.vue).
     */
    private function buildMainFlowchartSvgUri(): string
    {
        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="980" height="328" viewBox="0 0 980 328">
  <rect x="0" y="0" width="980" height="328" fill="#ffffff"/>

  <!-- Zone Containers (SOP Lanes) -->
  <rect x="12" y="12" width="498" height="302" rx="4" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2"/>
  <line x1="12" y1="42" x2="510" y2="42" stroke="#cbd5e1" stroke-width="1"/>
  <text x="24" y="31" font-family="DejaVu Sans" font-size="10.5" font-weight="bold" fill="#1a3a6b">BAGIAN 1 - TIKETING HINGGA DISETUJUI KD</text>

  <rect x="546" y="12" width="422" height="302" rx="4" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.2"/>
  <line x1="546" y1="42" x2="968" y2="42" stroke="#cbd5e1" stroke-width="1"/>
  <text x="558" y="31" font-family="DejaVu Sans" font-size="10.5" font-weight="bold" fill="#1a3a6b">BAGIAN 2 - PO, BAST &amp; LAPORAN</text>

  <!-- Box 1A: Buat Tiket -->
  <rect x="28" y="60" width="174" height="68" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="28" y="60" width="3" height="68" fill="#1a3a6b"/>
  <text x="115" y="88" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Ajukan Tiket Baru</text>
  <text x="115" y="106" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Perbaikan / Pengadaan /</text>
  <text x="115" y="120" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Mutasi / Pemutihan</text>

  <!-- Box 1B: Jadwal Preventif -->
  <rect x="28" y="152" width="174" height="68" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="28" y="152" width="3" height="68" fill="#d97706"/>
  <text x="115" y="180" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Jadwal Preventif</text>
  <text x="115" y="198" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Terbitkan Tiket Servis</text>
  <text x="115" y="212" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">(Non-Dept. YGPKB)</text>

  <!-- Lines 1A & 1B -> Box 2 -->
  <path d="M 202 94 L 222 94 L 222 140 L 234 140" fill="none" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="241,140 233,136 233,144" fill="#64748b"/>
  <path d="M 202 186 L 222 186 L 222 140" fill="none" stroke="#64748b" stroke-width="1.5"/>

  <!-- Box 2: Tinjauan & SLO -->
  <rect x="242" y="102" width="146" height="76" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="242" y="102" width="3" height="76" fill="#1a3a6b"/>
  <text x="315" y="128" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Tinjauan &amp; SLO</text>
  <text x="315" y="147" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">ASP Wilayah (Sekolah)</text>
  <text x="315" y="162" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">atau Langsung KD</text>

  <!-- Arrow Box 2 -> Diamond -->
  <line x1="388" y1="140" x2="410" y2="140" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="417,140 409,136 409,144" fill="#64748b"/>

  <!-- Diamond Decision: Setuju? -->
  <polygon points="460,104 502,140 460,176 418,140" fill="#ffffff" stroke="#1a3a6b" stroke-width="1.5"/>
  <text x="460" y="138" text-anchor="middle" font-family="DejaVu Sans" font-size="11" font-weight="bold" fill="#1a3a6b">Disetujui</text>
  <text x="460" y="152" text-anchor="middle" font-family="DejaVu Sans" font-size="11" font-weight="bold" fill="#1a3a6b">KD?</text>

  <!-- Branch Revisi / Tolak -->
  <path d="M 460 176 L 460 264 L 396 264" fill="none" stroke="#64748b" stroke-width="1.5" stroke-dasharray="4,3"/>
  <polygon points="389,264 397,260 397,268" fill="#64748b"/>
  <text x="452" y="220" text-anchor="end" font-family="DejaVu Sans" font-size="10.5" font-weight="bold" fill="#475569">Revisi / Tolak</text>

  <rect x="242" y="236" width="146" height="56" rx="4" fill="#ffffff" stroke="#94a3b8" stroke-width="1.25" stroke-dasharray="4,3"/>
  <text x="315" y="261" text-anchor="middle" font-family="DejaVu Sans" font-size="12" font-weight="bold" fill="#0f172a">Minta Revisi / Tolak</text>
  <text x="315" y="279" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Pemohon perbaiki ulang</text>

  <!-- Return arrow Revisi -> Box 2 -->
  <line x1="315" y1="236" x2="315" y2="186" stroke="#64748b" stroke-width="1.5" stroke-dasharray="4,3"/>
  <polygon points="315,179 311,187 319,187" fill="#64748b"/>
  <text x="307" y="212" text-anchor="end" font-family="DejaVu Sans" font-size="10.5" font-weight="bold" fill="#475569">Kirim Ulang</text>

  <!-- Bridge Arrow Bagian 1 -> Bagian 2 -->
  <line x1="502" y1="140" x2="552" y2="140" stroke="#15803d" stroke-width="1.75"/>
  <polygon points="559,140 551,135 551,145" fill="#15803d"/>
  <text x="528" y="129" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" font-weight="bold" fill="#15803d">Ya</text>

  <!-- Box 3: Eksekusi Kerja -->
  <rect x="560" y="102" width="166" height="76" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="560" y="102" width="3" height="76" fill="#1a3a6b"/>
  <text x="643" y="127" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Eksekusi Kerja</text>
  <text x="643" y="146" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Buat PO (jika Vendor)</text>
  <text x="643" y="161" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">atau Tim Internal</text>

  <!-- Connector Box 3 -> Box 4 -->
  <path d="M 726 140 L 743 140 L 743 91 L 752 91" fill="none" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="759,91 751,87 751,95" fill="#64748b"/>

  <!-- Box 4: Isi BA & Foto -->
  <rect x="760" y="56" width="192" height="70" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="760" y="56" width="3" height="70" fill="#15803d"/>
  <text x="856" y="83" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Isi Berita Acara (BA)</text>
  <text x="856" y="101" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Biaya Riil + Foto Hasil</text>
  <text x="856" y="115" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">-&gt; Tombol PDF BA Aktif</text>

  <!-- Down arrow Box 4 -> Box 5 -->
  <line x1="856" y1="126" x2="856" y2="152" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="856,159 852,151 860,151" fill="#64748b"/>

  <!-- Box 5: Upload Scan -->
  <rect x="760" y="160" width="192" height="64" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="760" y="160" width="3" height="64" fill="#15803d"/>
  <text x="856" y="186" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Upload Scan TTD Basah</text>
  <text x="856" y="205" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Status Arsip Scan Permanen</text>

  <!-- Down arrow Box 5 -> Box 6 -->
  <line x1="856" y1="224" x2="856" y2="240" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="856,247 852,239 860,239" fill="#64748b"/>

  <!-- Box 6: Laporan Output -->
  <rect x="560" y="248" width="392" height="48" rx="4" fill="#1a3a6b" stroke="#1a3a6b" stroke-width="1.25"/>
  <text x="756" y="270" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#ffffff">Terekam di Menu Laporan Resmi</text>
  <text x="756" y="286" text-anchor="middle" font-family="DejaVu Sans" font-size="10" fill="#cbd5e1">Cetak PDF Landscape &amp; Excel (.xlsx) · Siklus Preventif Otomatis Terbarui</text>
</svg>
SVG;

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Diagram Flowchart Bersama Bagian 2 (PO, BAST & Laporan) dalam SVG DomPDF-friendly.
     * Gaya visual: Corporate SOP Monochrome Slate + Navy YGPKB (identik dg ManualBookView.vue).
     */
    private function buildPart2FlowchartSvgUri(): string
    {
        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="980" height="296" viewBox="0 0 980 296">
  <rect x="0" y="0" width="980" height="296" fill="#ffffff"/>

  <!-- Entry -->
  <rect x="16" y="106" width="166" height="82" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="16" y="106" width="3" height="82" fill="#1a3a6b"/>
  <text x="99" y="135" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Tiket Disetujui KD</text>
  <text x="99" y="155" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">atau PO Langsung</text>
  <text x="99" y="170" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">di luar tiket</text>

  <!-- Line to Decision -->
  <line x1="182" y1="147" x2="205" y2="147" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="212,147 204,143 204,151" fill="#64748b"/>

  <!-- Diamond: Pakai Vendor? -->
  <polygon points="258,108 304,147 258,186 212,147" fill="#ffffff" stroke="#1a3a6b" stroke-width="1.5"/>
  <text x="258" y="144" text-anchor="middle" font-family="DejaVu Sans" font-size="11" font-weight="bold" fill="#1a3a6b">Pakai</text>
  <text x="258" y="159" text-anchor="middle" font-family="DejaVu Sans" font-size="11" font-weight="bold" fill="#1a3a6b">Vendor?</text>

  <!-- Upper Branch: Ya (PO) -->
  <path d="M 258 108 L 258 54 L 308 54" fill="none" stroke="#1a3a6b" stroke-width="1.5"/>
  <polygon points="315,54 307,50 307,58" fill="#1a3a6b"/>
  <text x="284" y="45" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" font-weight="bold" fill="#1a3a6b">Ya</text>

  <rect x="316" y="18" width="204" height="72" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="316" y="18" width="3" height="72" fill="#1a3a6b"/>
  <text x="418" y="44" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Draf PO &amp; Nomor Resmi</text>
  <text x="418" y="62" text-anchor="middle" font-family="DejaVu Sans" font-size="10" fill="#475569">[No]/PO/YGPKB/[Romawi]/[Thn]</text>
  <text x="418" y="76" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Oleh Admin / KD Sarpras</text>

  <line x1="520" y1="54" x2="546" y2="54" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="553,54 545,50 545,58" fill="#64748b"/>

  <rect x="554" y="18" width="174" height="72" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="554" y="18" width="3" height="72" fill="#1a3a6b"/>
  <text x="641" y="45" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Cetak &amp; Scan PO</text>
  <text x="641" y="64" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">TTD Basah -&gt; Arsip PO</text>
  <text x="641" y="78" text-anchor="middle" font-family="DejaVu Sans" font-size="10" fill="#475569">Vendor otomatis sinkron ke BA</text>

  <path d="M 728 54 L 748 54 L 748 135 L 760 135" fill="none" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="767,135 759,131 759,139" fill="#64748b"/>

  <!-- Lower Branch: Internal -->
  <path d="M 258 186 L 258 240 L 308 240" fill="none" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="315,240 307,236 307,244" fill="#64748b"/>
  <text x="292" y="226" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" font-weight="bold" fill="#475569">Internal</text>

  <rect x="316" y="204" width="412" height="72" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="316" y="204" width="3" height="72" fill="#64748b"/>
  <text x="522" y="232" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Pekerjaan Tim Internal / Mutasi / Pemutihan</text>
  <text x="522" y="252" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Tanpa Draf PO - Pelaksana default Tim Internal Sarpras -&gt; langsung ke BA</text>

  <path d="M 728 240 L 748 240 L 748 162 L 760 162" fill="none" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="767,162 759,158 759,166" fill="#64748b"/>

  <!-- Converge: Isi BA & Foto -->
  <rect x="768" y="106" width="196" height="82" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.25"/>
  <rect x="768" y="106" width="3" height="82" fill="#15803d"/>
  <text x="866" y="133" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#0f172a">Isi BA &amp; Foto Hasil</text>
  <text x="866" y="152" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">Cetak PDF BA -&gt; TTD 3 Pihak</text>
  <text x="866" y="168" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#475569">-&gt; Upload Scan BAST</text>

  <line x1="866" y1="188" x2="866" y2="206" stroke="#64748b" stroke-width="1.5"/>
  <polygon points="866,213 862,205 870,205" fill="#64748b"/>

  <!-- Final Archive & Laporan -->
  <rect x="768" y="214" width="196" height="64" rx="4" fill="#1a3a6b" stroke="#1a3a6b" stroke-width="1.25"/>
  <text x="866" y="241" text-anchor="middle" font-family="DejaVu Sans" font-size="12.5" font-weight="bold" fill="#ffffff">Arsip &amp; Menu Laporan</text>
  <text x="866" y="260" text-anchor="middle" font-family="DejaVu Sans" font-size="10.5" fill="#cbd5e1">Cetak PDF &amp; Excel (.xlsx)</text>
</svg>
SVG;

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * GET /api/v1/manual-book/pdf
     * Unduh langsung file PDF resmi Manual Book SIPARAS (sinkron dg Master Data SLO terbaru).
     */
    public function exportPdf(Request $request)
    {
        $user = $request->user();

        $roleLabels = [
            'kepsek'            => 'Kepala Sekolah / PIC Unit',
            'dept_ygpkb'        => 'Departemen YGPKB',
            'asp_wilayah'       => 'ASP Wilayah',
            'kd_sarpras'        => 'Kepala Divisi Sarpras',
            'admin_sarpras'     => 'Admin Sarpras',
            'koordinator_ski'   => 'Koordinator SKI',
            'koordinator_utama' => 'Koordinator Utama',
            'superadmin'        => 'Super Administrator',
        ];

        $procLabels = [
            'perbaikan'    => 'Perbaikan',
            'pengadaan'    => 'Pengadaan',
            'mutasi'       => 'Mutasi Aset',
            'pemutihan'    => 'Pemutihan',
            'pemeliharaan' => 'Pemeliharaan',
        ];

        $urgencyTextLabels = [
            'tinggi_darurat' => 'Darurat',
            'sedang'         => 'Sedang',
            'rendah'         => 'Rendah',
        ];

        $activeRole      = $user?->role ?? 'kepsek';
        $activeRoleLabel = $roleLabels[$activeRole] ?? ucfirst(str_replace('_', ' ', $activeRole));
        $printedBy       = $user?->name ?? 'Pengguna SIPARAS';
        $printedAt       = now()->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB';

        $sloGrouped  = [];
        $sloUpdatedAt = null;
        $isLiveSynced = false;

        if (Schema::hasTable('slo_configurations')) {
            $configs = SloConfiguration::orderByRaw("CASE procedure_type WHEN 'perbaikan' THEN 1 WHEN 'pengadaan' THEN 2 WHEN 'mutasi' THEN 3 WHEN 'pemutihan' THEN 4 WHEN 'pemeliharaan' THEN 5 ELSE 6 END")
                ->orderByRaw("CASE urgency_level WHEN 'tinggi_darurat' THEN 1 WHEN 'sedang' THEN 2 WHEN 'rendah' THEN 3 ELSE 4 END")
                ->get();

            if ($configs->isNotEmpty()) {
                $isLiveSynced = true;
                $maxUpdated   = $configs->max('updated_at');
                if ($maxUpdated) {
                    $sloUpdatedAt = $maxUpdated->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB';
                }

                foreach ($configs as $cfg) {
                    $procKey = $cfg->procedure_type;
                    if (!isset($sloGrouped[$procKey])) {
                        $sloGrouped[$procKey] = [
                            'label' => $procLabels[$procKey] ?? ucfirst($procKey),
                            'rows'  => [],
                        ];
                    }
                    $sloGrouped[$procKey]['rows'][] = [
                        'urgency_level' => $cfg->urgency_level,
                        'urgency_label' => $urgencyTextLabels[$cfg->urgency_level] ?? ucfirst($cfg->urgency_level),
                        'asp'           => $this->formatSloDuration((int) $cfg->asp_target_hours),
                        'kd'            => $this->formatSloDuration((int) $cfg->kd_target_hours),
                        'revision'      => $this->formatSloDuration((int) $cfg->revision_target_hours),
                        'is_active'     => (bool) $cfg->is_active,
                    ];
                }
            }
        }

        $mainFlowSvgUri  = $this->buildMainFlowchartSvgUri();
        $part2FlowSvgUri = $this->buildPart2FlowchartSvgUri();

        $pdf = Pdf::loadView('pdf.manual_book_pdf', compact(
            'activeRole',
            'activeRoleLabel',
            'printedBy',
            'printedAt',
            'sloGrouped',
            'sloUpdatedAt',
            'isLiveSynced',
            'mainFlowSvgUri',
            'part2FlowSvgUri'
        ))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isPhpEnabled', true);

        return $pdf->download('Manual-Book-SIPARAS-YGPKB.pdf');
    }
}
