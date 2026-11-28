<?php

namespace App\Http\Controllers\Api\V1;

use App\Exports\TicketsReportExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AuditLog;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function timeline($record_id)
    {
        $logs = AuditLog::where('record_id', $record_id)->orderBy('created_at', 'asc')->get();
        return response()->json(['success' => true, 'data' => $logs]);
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
        $totalCost = (clone $base)->sum('actual_cost');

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

        return Excel::download(new TicketsReportExport($filters, null, $request->user()), $filename);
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
            'total_actual'    => (float) $tickets->sum('actual_cost'),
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
