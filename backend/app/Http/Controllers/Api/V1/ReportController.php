<?php

namespace App\Http\Controllers\Api\V1;

use App\Exports\TicketsReportExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AuditLog;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    private const ROLE_LABELS = [
        'superadmin'        => 'Super Admin',
        'kepsek'            => 'Kepala Sekolah',
        'dept_ygpkb'        => 'Dept. YGPKB',
        'asp_wilayah'       => 'ASP Wilayah',
        'kd_sarpras'        => 'KD Sarpras',
        'admin_sarpras'     => 'Admin Sarpras',
        'koordinator_ski'   => 'Koordinator SKI',
        'koordinator_utama' => 'Koordinator Utama',
    ];

    private const ACTION_LABELS = [
        'SUBMIT'             => 'Pengajuan Baru',
        'TRIGGER_PREVENTIVE' => 'Tiket Preventif',
        'ASP_APPROVE'        => 'Disetujui ASP',
        'ASP_REVISION'       => 'Minta Revisi (ASP)',
        'ASP_REJECT'         => 'Ditolak ASP',
        'KD_APPROVE'         => 'Disetujui KD',
        'KD_REVISION'        => 'Minta Revisi (KD)',
        'KD_REJECT'          => 'Ditolak KD',
        'REVISE'             => 'Kirim Ulang Revisi',
        'CREATE_DRAFT_PO'    => 'Buat Draf PO',
        'DELETE_DRAFT_PO'    => 'Hapus Draf PO',
        'ISSUE_PO_NUMBER'    => 'Terbitkan Nomor PO',
        'BAST_ISSUED'        => 'Terbitkan BAST',
        'UPLOAD_SCAN'        => 'Unggah Scan Dokumen',
    ];

    /**
     * GET /api/v1/audit-logs/timeline/{record_id}
     * Riwayat aktivitas tiket lintas peran (permanen, tidak terhapus saat notifikasi dihapus).
     */
    public function timeline(Request $request, $record_id)
    {
        $user = $request->user();
        $ticket = Ticket::with(['unit:id,name,asp_territory,category', 'purchaseOrders:id,ticket_id,po_number'])
            ->findOrFail($record_id);

        if (!$this->canAccessTicket($ticket, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas melihat riwayat tiket ini.',
            ], 403);
        }

        $ticketModules = ['perbaikan', 'pemeliharaan', 'pengadaan', 'mutasi', 'pemutihan'];
        $poIds = $ticket->purchaseOrders->pluck('id')->all();

        $logs = AuditLog::with('user:id,name,role')
            ->where(function ($q) use ($ticketModules, $ticket, $poIds) {
                $q->where(function ($sub) use ($ticketModules, $ticket) {
                    $sub->whereIn('module', $ticketModules)
                        ->where('record_id', $ticket->id);
                });

                if (!empty($poIds)) {
                    $q->orWhere(function ($sub) use ($poIds) {
                        $sub->where('module', 'purchase_order')
                            ->whereIn('record_id', $poIds);
                    });
                }
            })
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (AuditLog $log) => $this->formatTimelineEntry($log))
            ->values();

        return response()->json(['success' => true, 'data' => $logs]);
    }

    private function canAccessTicket(Ticket $ticket, $user): bool
    {
        if (!$user) {
            return false;
        }

        return match ($user->role) {
            'kepsek'          => (int) $ticket->unit_id === (int) $user->unit_id || (int) $ticket->user_id === (int) $user->id,
            'dept_ygpkb'      => (int) $ticket->user_id === (int) $user->id,
            'asp_wilayah'     => $ticket->unit?->asp_territory === $user->asp_territory || (int) $ticket->user_id === (int) $user->id,
            'koordinator_ski' => $ticket->unit?->category === 'persekolahan',
            default           => true,
        };
    }

    private function decodeAuditValues(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && $raw !== '') {
            $first = json_decode($raw, true);
            if (is_array($first)) {
                return $first;
            }
            if (is_string($first)) {
                $second = json_decode($first, true);
                if (is_array($second)) {
                    return $second;
                }
            }
        }
        return [];
    }

    private function formatTimelineEntry(AuditLog $log): array
    {
        $old = $this->decodeAuditValues($log->old_values);
        $new = $this->decodeAuditValues($log->new_values);

        $role = $log->role ?: ($log->user?->role ?? '');
        $roleLabel = self::ROLE_LABELS[$role] ?? ($role ?: 'Sistem');
        $actorName = $log->user?->name ?? $roleLabel;

        $statusFrom = $new['status_from'] ?? $old['status'] ?? null;
        $statusTo = $new['status_to']
            ?? $new['status']
            ?? $new['po_status']
            ?? ($log->action === 'ISSUE_PO_NUMBER' ? 'pending_approval' : null);

        return [
            'id'               => $log->id,
            'module'           => $log->module,
            'record_id'        => $log->record_id,
            'user_id'          => $log->user_id,
            'role'             => $role,
            'actor_name'       => $actorName,
            'actor_role'       => $role,
            'actor_role_label' => $roleLabel,
            'action'           => $log->action,
            'decision_label'   => self::ACTION_LABELS[$log->action] ?? $log->action,
            'description'      => $log->description,
            'status_from'      => $statusFrom,
            'status_to'        => $statusTo,
            'notes'            => $new['notes'] ?? null,
            'slo_outcome'      => $new['slo_outcome'] ?? null,
            'slo_stage_key'    => $new['slo_stage_key'] ?? null,
            'old_values'       => empty($old) ? null : $old,
            'new_values'       => empty($new) ? null : $new,
            'created_at'       => $log->created_at?->toIso8601String(),
        ];
    }

    public function auditSystem(Request $request)
    {
        $logs = AuditLog::with('user')->orderBy('created_at', 'desc')->paginate(15);
        return response()->json([
            'success' => true,
            'data' => $logs->items(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'per_page'     => $logs->perPage(),
                'total'        => $logs->total(),
            ]
        ]);
    }

    public function recap(Request $request)
    {
        // ── Filter ────────────────────────────────────────────────
        $user  = $request->user();
        $year  = $request->get('year',  now()->year);
        $month = $request->get('month', null); // optional

        $base = Ticket::query()
            ->whereYear('created_at', $year)
            ->when($month, fn($q) => $q->whereMonth('created_at', $month));

        if ($user && $user->role === 'koordinator_ski') {
            $base->whereHas('unit', fn($q) => $q->where('category', 'persekolahan'));
        }

        // ── Global summary ─────────────────────────────────────────
        $total     = (clone $base)->count();
        $approved  = (clone $base)->whereIn('status', ['approved','completed','signed_archived'])->count();
        $rejected  = (clone $base)->where('status', 'rejected')->count();
        $pending   = (clone $base)->whereIn('status', ['submitted_to_asp','submitted_to_kd','draft'])->count();
        $totalCost = (float) (clone $base)
            ->with('bastDocument:id,ticket_id,actual_cost')
            ->get(['id', 'actual_cost'])
            ->sum(fn ($t) => (float) ($t->bastDocument?->actual_cost ?? $t->actual_cost ?? 0));

        // ── By procedure type ──────────────────────────────────────
        $byType = (clone $base)
            ->select('procedure_type', DB::raw('count(*) as total'))
            ->groupBy('procedure_type')
            ->get();

        // ── By unit (top 10) ──────────────────────────────────────
        $byUnit = (clone $base)
            ->select('unit_id', DB::raw('count(*) as total'))
            ->with('unit:id,name,unit_code')
            ->groupBy('unit_id')
            ->orderByDesc('total')
            ->limit(14)
            ->get();

        // ── By month (trend for selected year) ────────────────────
        $byMonthQuery = Ticket::query()->whereYear('created_at', $year);
        if ($user && $user->role === 'koordinator_ski') {
            $byMonthQuery->whereHas('unit', fn($q) => $q->where('category', 'persekolahan'));
        }
        $byMonth = $byMonthQuery->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('count(*) as total'),
                DB::raw('SUM(CASE WHEN status IN ("approved","completed","signed_archived") THEN 1 ELSE 0 END) as approved'),
                DB::raw('SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected')
            )
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->orderBy('month')
            ->get();

        // ── By urgency ─────────────────────────────────────────────
        $byUrgency = (clone $base)
            ->select('urgency_level', DB::raw('count(*) as total'))
            ->groupBy('urgency_level')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'filters' => ['year' => (int)$year, 'month' => $month ? (int)$month : null],
                'summary' => compact('total', 'approved', 'rejected', 'pending', 'totalCost'),
                'by_type'    => $byType,
                'by_unit'    => $byUnit,
                'by_month'   => $byMonth,
                'by_urgency' => $byUrgency,
            ]
        ]);
    }

    public function exportExcel(Request $request)
    {
        $filters = $this->extractExportFilters($request);
        $filename = $this->buildExportFilename($filters, 'xlsx');

        return TicketsReportExport::streamResponse(new TicketsReportExport($filters, null, $request->user()), $filename);
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->extractExportFilters($request);
        $tickets = TicketsReportExport::buildFilteredQuery($filters, $request->user())->get();

        $summary = [
            'total'           => $tickets->count(),
            'approved'        => $tickets->whereIn('status', ['approved', 'completed', 'signed_archived'])->count(),
            'pending'         => $tickets->whereIn('status', ['submitted_to_asp', 'submitted_to_kd', 'revision_required', 'in_progress'])->count(),
            'rejected'        => $tickets->where('status', 'rejected')->count(),
            'total_estimated' => (float) $tickets->sum('estimated_cost'),
            'total_actual'    => (float) $tickets->sum(fn ($t) => (float) ($t->bastDocument?->actual_cost ?? $t->actual_cost ?? 0)),
        ];

        $periodLabel = $this->buildPeriodLabel($filters);
        $printedBy   = $request->user()?->name ?? 'Administrator';

        $pdf = Pdf::loadView('pdf.tickets_report_pdf', compact('tickets', 'summary', 'periodLabel', 'printedBy'))
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isPhpEnabled', true);

        return $pdf->download($this->buildExportFilename($filters, 'pdf'));
    }

    private function extractExportFilters(Request $request): array
    {
        return $request->only([
            'year', 'month', 'unit_id', 'procedure_type', 'status', 'start_date', 'end_date',
        ]);
    }

    private function buildExportFilename(array $filters, string $ext): string
    {
        $parts = ['Laporan-Rekap-SIPARAS'];
        if (!empty($filters['year'])) {
            $parts[] = $filters['year'];
        }
        if (!empty($filters['month'])) {
            $parts[] = 'Bln' . str_pad((string) $filters['month'], 2, '0', STR_PAD_LEFT);
        }
        $parts[] = now()->format('Ymd');

        return implode('-', $parts) . '.' . $ext;
    }

    private function buildPeriodLabel(array $filters): string
    {
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        if (!empty($filters['start_date']) || !empty($filters['end_date'])) {
            return ($filters['start_date'] ?? 'Awal') . ' s/d ' . ($filters['end_date'] ?? 'Sekarang');
        }

        if (!empty($filters['month']) && !empty($filters['year'])) {
            $mName = $monthNames[(int) $filters['month']] ?? $filters['month'];
            return "{$mName} {$filters['year']}";
        }

        if (!empty($filters['year'])) {
            return "Tahun {$filters['year']}";
        }

        return 'Semua Periode';
    }
}
