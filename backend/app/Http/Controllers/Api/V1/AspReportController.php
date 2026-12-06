<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class AspReportController extends Controller
{
    /**
     * Helper untuk menentukan scope query berdasarkan role user.
     * Kepsek: Dikunci HANYA ke unit miliknya ($user->unit_id).
     * ASP Wilayah: Dikunci ke wilayah teritori ($user->asp_territory).
     * KD Sarpras / Koordinator / Admin: Bebas memilih unit atau seluruh unit.
     */
    protected function applyScope($query, $user, $unitId = null)
    {
        if ($user->role === 'kepsek') {
            // STRICT: Kepsek HANYA dapat melihat dan mencetak unit miliknya sendiri
            $query->where('unit_id', $user->unit_id);
        } elseif ($user->role === 'asp_wilayah' && $user->asp_territory) {
            $query->whereHas('unit', function ($q) use ($user) {
                $q->where('asp_territory', $user->asp_territory);
            });
            if ($unitId) {
                $query->where('unit_id', $unitId);
            }
        } elseif ($user->role === 'koordinator_ski') {
            $query->whereHas('unit', function ($q) {
                $q->where('category', 'persekolahan');
            });
            if ($unitId) {
                $query->where('unit_id', $unitId);
            }
        } else {
            // Superadmin / Admin Sarpras / KD Sarpras / Koordinator Utama
            if ($unitId) {
                $query->where('unit_id', $unitId);
            }
        }
    }

    /**
     * GET /reports/asp
     * Mengembalikan data laporan JSON untuk pratinjau frontend.
     */
    public function index(Request $request)
    {
        $user  = $request->user();
        $month = $request->get('period_month');
        $year  = $request->get('period_year', now()->year);
        $unitId        = $request->get('unit_id');
        $procedureType = $request->get('procedure_type');

        $query = Ticket::with(['unit', 'purchaseOrders.vendor', 'bastDocument'])
            ->whereYear('created_at', $year);

        // Jika ada filter bulan tertentu (1-12), saring per bulan. Jika kosong/all, saring 1 tahun penuh.
        if (!empty($month) && $month !== 'all') {
            $query->whereMonth('created_at', $month);
        }

        $this->applyScope($query, $user, $unitId);

        if ($procedureType) {
            $query->where('procedure_type', $procedureType);
        }

        $tickets = $query->orderBy('created_at', 'desc')->get();
        $tickets->transform(fn ($t) => $this->attachCostMeta($t));
        $summary = $this->buildSummary($tickets);

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'tickets' => $tickets->values(),
        ]);
    }

    /**
     * GET /reports/asp/export-pdf
     * Cetak PDF A4 Landscape berisi laporan wilayah ASP atau unit Kepsek.
     */
    public function exportPdf(Request $request)
    {
        $user  = $request->user();
        $month = $request->get('period_month');
        $year  = $request->get('period_year', now()->year);
        $unitId        = $request->get('unit_id');
        $procedureType = $request->get('procedure_type');

        $query = Ticket::with(['unit', 'purchaseOrders.vendor', 'bastDocument'])
            ->whereYear('created_at', $year);

        if (!empty($month) && $month !== 'all') {
            $query->whereMonth('created_at', $month);
        }

        $this->applyScope($query, $user, $unitId);

        if ($procedureType) $query->where('procedure_type', $procedureType);

        $tickets = $query->orderBy('unit_id')->orderBy('created_at', 'desc')->get();
        $tickets->transform(fn ($t) => $this->attachCostMeta($t));
        $summary = $this->buildSummary($tickets);

        $monthNames = [
            1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April',
            5=>'Mei', 6=>'Juni', 7=>'Juli', 8=>'Agustus',
            9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember',
        ];

        $periodLabel = (!empty($month) && $month !== 'all' && isset($monthNames[$month]))
            ? $monthNames[$month] . " " . $year
            : "Tahun " . $year . " (1 Tahun Penuh)";

        $monthSuffix = (!empty($month) && $month !== 'all' && isset($monthNames[$month]))
            ? $monthNames[$month]
            : "Tahunan";

        // Parameterisasi teks & tanda tangan berdasarkan Role
        if ($user->role === 'kepsek') {
            $unitName = $user->unit?->name ?? 'Unit Sekolah';
            $scopeType  = 'Unit Sekolah';
            $scopeName  = $unitName;
            $authorName = $user->name ?? $user->username ?? 'Kepala Sekolah';

            $sigLeftTitle = "Kepala Sekolah " . $unitName;
            $sigLeftName  = $authorName;
            $sigLeftRole  = "Kepala Sekolah";

            $sigRightTitle = 'Kepala Divisi Sarpras';
            $sigRightName  = '( _________________________ )';
            $sigRightRole  = 'KD Sarpras YGPKB';

            $filename = "Laporan_Sarpras_" . str_replace(' ', '_', $unitName) . "_{$monthSuffix}_{$year}.pdf";
        } elseif ($user->role === 'asp_wilayah') {
            $territoryMap = [
                'kota'      => 'Kota Pontianak',
                'kubu_raya' => 'Kubu Raya',
                'pontianak' => 'Pontianak',
                'regu'      => 'Wilayah Regu',
                'ibc'       => 'Wilayah IBC',
                'itbss'     => 'Wilayah ITBSS',
            ];
            $territoryLabel = isset($territoryMap[$user->asp_territory])
                ? $territoryMap[$user->asp_territory]
                : 'Wilayah ' . ucfirst($user->asp_territory ?? 'ASP');

            if ($unitId) {
                $selUnit = Unit::find($unitId);
                $scopeType = 'Unit Sekolah (' . $territoryLabel . ')';
                $scopeName = $selUnit?->name ?? $territoryLabel;
            } else {
                $scopeType  = 'Wilayah ASP';
                $scopeName  = $territoryLabel;
            }

            $authorName = $user->name ?? $user->username ?? 'ASP Wilayah';

            $sigLeftTitle = "ASP Wilayah " . $territoryLabel;
            $sigLeftName  = $authorName;
            $sigLeftRole  = "ASP Wilayah";

            $sigRightTitle = 'Kepala Divisi Sarpras';
            $sigRightName  = '( _________________________ )';
            $sigRightRole  = 'KD Sarpras YGPKB';

            $filename = "Laporan_ASP_" . str_replace(' ', '_', $scopeName) . "_{$monthSuffix}_{$year}.pdf";
        } elseif (in_array($user->role, ['koordinator_ski', 'koordinator_utama'])) {
            if ($unitId) {
                $selUnit = Unit::find($unitId);
                $scopeType = 'Unit Sekolah';
                $scopeName = $selUnit?->name ?? 'Unit Sekolah';
            } else {
                $scopeType = 'Laporan Eksekutif';
                $scopeName = ($user->role === 'koordinator_ski') ? '12 Unit Sekolah SKI' : 'Seluruh Unit YGPKB';
            }

            $authorName = $user->name ?? $user->username ?? 'Koordinator Sarpras';
            $roleLabel = ($user->role === 'koordinator_ski') ? 'Koordinator Sarpras (SKI)' : 'Koordinator Utama Sarpras';

            $sigLeftTitle = $roleLabel;
            $sigLeftName  = $authorName;
            $sigLeftRole  = 'Koordinator Sarpras YGPKB';

            $sigRightTitle = 'Pengurus Yayasan';
            $sigRightName  = '( _________________________ )';
            $sigRightRole  = 'Pengurus YGPKB';

            $filename = "Laporan_Eksekutif_" . str_replace(' ', '_', $scopeName) . "_{$monthSuffix}_{$year}.pdf";
        } else {
            // KD Sarpras / Admin Sarpras / Superadmin
            if ($unitId) {
                $selUnit = Unit::find($unitId);
                $scopeType = 'Unit Sekolah';
                $scopeName = $selUnit?->name ?? 'Unit Sekolah';
            } else {
                $scopeType = 'Divisi Sarpras';
                $scopeName = 'Seluruh Unit Sarpras YGPKB';
            }

            $authorName = $user->name ?? $user->username ?? 'Kepala Divisi Sarpras';

            $sigLeftTitle = 'Kepala Divisi Sarpras';
            $sigLeftName  = $authorName;
            $sigLeftRole  = 'KD Sarpras YGPKB';

            $sigRightTitle = 'Pengurus Yayasan';
            $sigRightName  = '( _________________________ )';
            $sigRightRole  = 'Pengurus YGPKB';

            $filename = "Laporan_Realisasi_Sarpras_" . str_replace(' ', '_', $scopeName) . "_{$monthSuffix}_{$year}.pdf";
        }

        $data = [
            'tickets'          => $tickets,
            'summary'          => $summary,
            'period_label'     => $periodLabel,
            'scope_type'       => $scopeType,
            'scope_name'       => $scopeName,
            'author_name'      => $authorName,
            'sig_left_title'   => $sigLeftTitle,
            'sig_left_name'    => $sigLeftName,
            'sig_left_role'    => $sigLeftRole,
            'sig_right_title'  => $sigRightTitle,
            'sig_right_name'   => $sigRightName,
            'sig_right_role'   => $sigRightRole,
            'generated_at'     => now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i'),
            'procedure_filter' => $procedureType ? ucfirst($procedureType) : 'Semua Prosedur',
        ];

        $pdf = Pdf::loadView('pdf.asp_territory_report_pdf', $data)
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isPhpEnabled', true);

        return $pdf->download($filename);
    }

    /**
     * GET /reports/asp/export-excel
     * Unduh Excel wilayah ASP atau unit Kepsek.
     */
    public function exportExcel(Request $request)
    {
        $user  = $request->user();
        $month = $request->get('period_month');
        $year  = $request->get('period_year', now()->year);
        $unitId        = $request->get('unit_id');
        $procedureType = $request->get('procedure_type');

        $query = Ticket::with(['unit', 'purchaseOrders.vendor', 'bastDocument'])
            ->whereYear('created_at', $year);

        if (!empty($month) && $month !== 'all') {
            $query->whereMonth('created_at', $month);
        }

        $this->applyScope($query, $user, $unitId);

        if ($procedureType) $query->where('procedure_type', $procedureType);

        $tickets = $query->orderBy('unit_id')->orderBy('created_at', 'desc')->get();
        $tickets->transform(fn ($t) => $this->attachCostMeta($t));

        $monthNames = [
            1=>'Januari', 2=>'Februari', 3=>'Maret', 4=>'April',
            5=>'Mei', 6=>'Juni', 7=>'Juli', 8=>'Agustus',
            9=>'September', 10=>'Oktober', 11=>'November', 12=>'Desember',
        ];

        $monthSuffix = (!empty($month) && $month !== 'all' && isset($monthNames[$month]))
            ? $monthNames[$month]
            : "Tahunan";

        $rows = $tickets->map(function ($t, $i) {
            $bast = $t->bastDocument;
            $activePo = ($t->purchaseOrders ?? collect())->where('po_status', '!=', 'rejected')->first();
            $vendor = !empty($bast?->executor_or_vendor_name)
                ? $bast->executor_or_vendor_name
                : ($activePo?->vendor_name_snapshot
                    ?? $activePo?->vendor?->name
                    ?? $t->actual_vendor_name
                    ?? '—');
            $costMeta = $t->cost_meta ?? [];
            $statusBiaya = match ($costMeta['stage'] ?? 'pending') {
                'bast_final' => 'Final (BAST)',
                'bast_draft' => 'Draf BAST',
                'po_commit'  => 'Komitmen PO',
                'non_cost'   => 'Non-Biaya',
                default      => 'Menunggu Proses',
            };
            return [
                'No'               => $i + 1,
                'ID Tiket'         => '#' . str_pad($t->id, 4, '0', STR_PAD_LEFT),
                'Unit'             => $t->unit?->name ?? '—',
                'Prosedur'         => ucfirst($t->procedure_type ?? '—'),
                'Judul / Pekerjaan'=> $t->title,
                'Ruangan / Lokasi' => $t->location_name ?? $t->specific_location ?? '—',
                'Urgensi'          => match($t->urgency_level) {
                    'rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi_darurat' => 'Darurat', default => $t->urgency_level
                },
                'Vendor / Pelaksana'=> $vendor,
                'Biaya Estimasi'   => (float) ($t->estimated_cost ?? 0),
                'Biaya Riil'       => $costMeta['amount'] ?? 0,
                'Indikator Biaya'  => $statusBiaya,
                'Status'           => match($t->status) {
                    'submitted_to_asp'  => 'Menunggu ASP',
                    'submitted_to_kd'   => 'Menunggu KD',
                    'revision_required' => 'Perlu Revisi',
                    'approved'          => 'Disetujui',
                    'in_progress'       => 'Diproses',
                    'completed'         => 'Selesai',
                    'signed_archived'   => 'Arsip BAST',
                    'rejected'          => 'Ditolak',
                    default             => $t->status,
                },
                'Tgl Dibuat' => $t->created_at ? $t->created_at->timezone('Asia/Jakarta')->format('d/m/Y') : '—',
            ];
        });

        if ($user->role === 'kepsek') {
            $scopeClean = str_replace(' ', '_', $user->unit?->name ?? 'Unit');
            $filename = "Laporan_Sarpras_{$scopeClean}_{$monthSuffix}_{$year}.xlsx";
        } elseif ($user->role === 'asp_wilayah') {
            $territory = $user->asp_territory ?? 'wilayah';
            $filename = "Laporan_ASP_{$territory}_{$monthSuffix}_{$year}.xlsx";
        } elseif ($user->role === 'koordinator_ski') {
            $scopeClean = $unitId ? str_replace(' ', '_', Unit::find($unitId)?->name ?? 'Unit') : '12_Unit_SKI';
            $filename = "Laporan_Eksekutif_SKI_{$scopeClean}_{$monthSuffix}_{$year}.xlsx";
        } elseif ($user->role === 'koordinator_utama') {
            $scopeClean = $unitId ? str_replace(' ', '_', Unit::find($unitId)?->name ?? 'Unit') : 'Seluruh_Unit';
            $filename = "Laporan_Eksekutif_Sarpras_{$scopeClean}_{$monthSuffix}_{$year}.xlsx";
        } else {
            $scopeClean = $unitId ? str_replace(' ', '_', Unit::find($unitId)?->name ?? 'Unit') : 'Seluruh_Unit';
            $filename = "Laporan_Realisasi_Sarpras_{$scopeClean}_{$monthSuffix}_{$year}.xlsx";
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Sarpras');

        // Header
        $headers = array_keys($rows->first() ?? []);
        foreach ($headers as $colIdx => $header) {
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1) . '1';
            $sheet->setCellValue($cell, $header);
            $sheet->getStyle($cell)->getFont()->setBold(true);
        }

        // Data
        foreach ($rows as $rowIdx => $row) {
            foreach (array_values($row) as $colIdx => $val) {
                $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1) . ($rowIdx + 2);
                $sheet->setCellValue($cell, $val);
            }
        }

        foreach (range(1, count($headers)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Resolusi indikator Biaya Riil secara transparan untuk satu tiket:
     * - bast_final : tiket selesai / BAST terarsip (dihitung ke Biaya Terserap Final)
     * - bast_draft : BAST sudah dibuat namun belum arsip tanda tangan (komitmen BAST draf)
     * - po_commit  : belum ada BAST, namun PO aktif sudah diterbitkan/diproses (komitmen PO)
     * - non_cost   : prosedur mutasi/pemutihan yang selesai tanpa biaya (Rp 0)
     * - pending    : belum ada realisasi maupun komitmen PO
     */
    protected function attachCostMeta(Ticket $ticket): Ticket
    {
        $isFinished = in_array($ticket->status, ['completed', 'signed_archived']);
        $isNonCostProc = in_array($ticket->procedure_type, ['mutasi', 'pemutihan']);
        $bast = $ticket->bastDocument;
        $pos = ($ticket->purchaseOrders ?? collect())->where('po_status', '!=', 'rejected');

        $ticketActual = $ticket->actual_cost !== null ? (float) $ticket->actual_cost : null;
        $bastCost = ($bast && $bast->actual_cost !== null) ? (float) $bast->actual_cost : null;

        // 1. Sudah Final (BAST Arsip atau Status Tiket Selesai): prioritaskan angka final dari BAST
        if ($isFinished || ($bast && $bast->status === 'signed_archived')) {
            $amount = $bastCost ?? $ticketActual ?? 0.0;
            if ($isNonCostProc && $amount <= 0) {
                $ticket->setAttribute('cost_meta', [
                    'stage'  => 'non_cost',
                    'label'  => 'Non-Biaya',
                    'amount' => 0.0,
                ]);
            } else {
                $ticket->setAttribute('cost_meta', [
                    'stage'  => 'bast_final',
                    'label'  => 'Final BAST',
                    'amount' => $amount,
                ]);
            }
            return $ticket;
        }

        // 2. BAST sudah dibuat/diedit (Draf BAST): BA menjadi referensi utama mengalahkan komitmen PO
        if ($bast && $bastCost !== null) {
            if ($isNonCostProc && $bastCost <= 0) {
                $ticket->setAttribute('cost_meta', [
                    'stage'  => 'non_cost',
                    'label'  => 'Non-Biaya',
                    'amount' => 0.0,
                ]);
            } else {
                $ticket->setAttribute('cost_meta', [
                    'stage'  => 'bast_draft',
                    'label'  => 'Draf BAST',
                    'amount' => $bastCost,
                ]);
            }
            return $ticket;
        }

        // 3. Biaya aktual eksplisit diisi di tiket tanpa record BAST
        if ($ticketActual !== null && $ticketActual > 0) {
            $ticket->setAttribute('cost_meta', [
                'stage'  => 'bast_final',
                'label'  => 'Realisasi Nota',
                'amount' => $ticketActual,
            ]);
            return $ticket;
        }

        // 4. Komitmen PO aktif berjalan (abaikan PO rejected)
        if ($pos->isNotEmpty()) {
            $signedPos = $pos->where('po_status', 'signed_archived');
            $issuedPos = $pos->filter(fn ($p) => !empty($p->po_number));
            $activePos = $signedPos->isNotEmpty()
                ? $signedPos
                : ($issuedPos->isNotEmpty() ? $issuedPos : $pos);
            $poAmount = (float) $activePos->sum('grand_total');

            if ($poAmount > 0) {
                $ticket->setAttribute('cost_meta', [
                    'stage'  => 'po_commit',
                    'label'  => $signedPos->isNotEmpty() ? 'PO Arsip' : 'PO Proses',
                    'amount' => $poAmount,
                ]);
                return $ticket;
            }
        }

        // 4. Belum ada realisasi / menunggu proses
        $ticket->setAttribute('cost_meta', [
            'stage'  => 'pending',
            'label'  => 'Belum Ada',
            'amount' => null,
        ]);

        return $ticket;
    }

    /**
     * Hitung ringkasan KPI terstandar antara pratinjau web & PDF.
     */
    protected function buildSummary($tickets): array
    {
        $selesai  = $tickets->whereIn('status', ['completed', 'signed_archived'])->count();
        $ditolak  = $tickets->where('status', 'rejected')->count();
        $aktif    = $tickets->whereNotIn('status', ['completed', 'signed_archived', 'rejected'])->count();

        $biayaTerserap = 0.0;
        $biayaKomitmenPo = 0.0;

        foreach ($tickets as $t) {
            $meta = $t->cost_meta ?? [];
            $stage = $meta['stage'] ?? 'pending';
            $amt = (float) ($meta['amount'] ?? 0);
            if ($stage === 'bast_final') {
                $biayaTerserap += $amt;
            } elseif (in_array($stage, ['bast_draft', 'po_commit'])) {
                $biayaKomitmenPo += $amt;
            }
        }

        return [
            'total'             => $tickets->count(),
            'selesai'           => $selesai,
            'aktif'             => $aktif,
            'ditolak'           => $ditolak,
            'biaya_total'       => $biayaTerserap,
            'biaya_komitmen_po' => $biayaKomitmenPo,
            'biaya_estimasi'    => (float) $tickets->sum('estimated_cost'),
        ];
    }
}
