<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BastDocument;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\Vendor;
use App\Services\AuditLogService;
use App\Services\TerbilangService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PurchaseOrderController extends Controller
{
    public function __construct(
        protected AuditLogService $audit,
        protected TerbilangService $terbilang,
    ) {}

    /**
     * GET /purchase-orders
     */
    public function index(Request $request)
    {
        $user  = $request->user();
        $query = PurchaseOrder::with(['unit', 'ticket.unit', 'vendor', 'items']);

        match ($user->role) {
            'kepsek'          => $query->where('unit_id', $user->unit_id),
            'dept_ygpkb'      => $query->whereHas('ticket', fn ($q) => $q->where('user_id', $user->id)),
            'asp_wilayah'     => $query->whereHas('unit', fn ($q) => $q->where('asp_territory', $user->asp_territory)),
            'koordinator_ski' => $query->whereHas('unit', fn ($q) => $q->where('category', 'persekolahan')),
            default           => null,
        };

        // Filter
        if ($request->filled('status')) $query->where('po_status', $request->status);
        if ($request->filled('year'))   $query->where('year', $request->year);
        if ($request->filled('search')) $query->where(function($q) use ($request) {
            $q->where('po_number', 'like', '%'.$request->search.'%')
              ->orWhere('vendor_name_snapshot', 'like', '%'.$request->search.'%');
        });

        $perPage = min(500, max(1, (int) $request->input('per_page', 200)));
        $pos = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $pos->items(),
            'meta'    => [
                'current_page' => $pos->currentPage(),
                'per_page'     => $pos->perPage(),
                'total'        => $pos->total(),
                'last_page'    => $pos->lastPage(),
            ],
        ]);
    }

    /**
     * GET /purchase-orders/{id}
     */
    public function show(Request $request, $id)
    {
        $po = PurchaseOrder::with([
            'unit', 'ticket.unit', 'vendor', 'items', 'createdBy', 'approvedBy',
        ])->findOrFail($id);

        if (!$this->canAccessPo($po, $request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas melihat PO unit ini.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data'    => $po,
        ]);
    }

    /**
     * POST /purchase-orders/draft
     */
    public function storeDraft(Request $request)
    {
        $validated = $request->validate([
            'ticket_id'                   => 'nullable|exists:tickets,id',
            'unit_id'                     => 'required|exists:units,id',
            'vendor_id'                   => 'nullable|exists:vendors,id',
            'vendor_name_snapshot'        => 'required|string|max:150',
            'vendor_pic_snapshot'         => 'nullable|string|max:100',
            'vendor_phone_snapshot'       => 'nullable|string|max:40',
            'vendor_address_snapshot'     => 'nullable|string',
            'subtotal'                    => 'required_without:items|numeric|min:0',
            'discount_amount'             => 'nullable|numeric|min:0',
            'ppn_percent'                 => 'nullable|numeric|min:0|max:100',
            'ppn_amount'                  => 'nullable|numeric|min:0',
            'grand_total'                 => 'required_without:items|numeric|min:0',
            'terbilang_text'              => 'nullable|string',
            'is_incidental_vendor'        => 'boolean',
            'is_new_vendor_proposal'      => 'boolean',
            'proposed_vendor_specialty'   => 'nullable|string|max:100',
            'notes'                       => 'nullable|array',
            'notes.*'                     => 'nullable|string|max:500',
            'items'                       => 'nullable|array|min:1',
            'items.*.item_description'    => 'required_with:items|string|max:255',
            'items.*.order_quantity'      => 'required_with:items|integer|min:1',
            'items.*.unit_metric'         => 'nullable|string|max:30',
            'items.*.unit_price'          => 'required_with:items|numeric|min:0',
            'items.*.notes'               => 'nullable|string|max:255',
        ]);

        $user = $request->user();

        if (!empty($validated['ticket_id'])) {
            $ticket = Ticket::with('unit')->findOrFail($validated['ticket_id']);
            if ($user->role === 'asp_wilayah' && $ticket->unit?->asp_territory !== $user->asp_territory) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: Tiket ini di luar wilayah kerja ASP Anda.',
                ], 403);
            }
            if (!in_array($ticket->status, ['approved', 'in_progress'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Draf PO hanya dapat dibuat untuk tiket yang sudah disetujui (Approved / In Progress).',
                ], 422);
            }
        } elseif ($user->role === 'asp_wilayah') {
            $unit = Unit::findOrFail($validated['unit_id']);
            if ($unit->asp_territory !== $user->asp_territory) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: Unit kerja yang dipilih berada di luar wilayah kerja ASP Anda.',
                ], 403);
            }
        }

        $po = DB::transaction(function () use ($validated, $user) {
            $items = $validated['items'] ?? [];
            $discount = (float) ($validated['discount_amount'] ?? 0);

            if (!empty($items)) {
                $subtotal = collect($items)->sum(fn ($item) => ((int) $item['order_quantity']) * ((float) $item['unit_price']));
            } else {
                $subtotal = (float) ($validated['subtotal'] ?? 0);
            }

            $dpp = max(0, $subtotal - $discount);
            $ppnPercent = isset($validated['ppn_percent']) ? (float) $validated['ppn_percent'] : 0;
            if (isset($validated['ppn_amount']) && $validated['ppn_amount'] !== null && $validated['ppn_amount'] !== '') {
                $ppnAmount = (float) $validated['ppn_amount'];
            } else {
                $ppnAmount = round($dpp * ($ppnPercent / 100), 2);
            }

            if (!empty($items)) {
                $grandTotal = max(0, $dpp + $ppnAmount);
            } else {
                $grandTotal = (float) ($validated['grand_total'] ?? max(0, $dpp + $ppnAmount));
            }

            $terbilangText = trim((string) ($validated['terbilang_text'] ?? ''));
            if ($terbilangText === '') {
                $terbilangText = $this->terbilang->convert($grandTotal);
            }

            $rawNotes = $validated['notes'] ?? [];
            $cleanNotes = is_array($rawNotes)
                ? array_values(array_filter(array_map('trim', $rawNotes), fn($n) => $n !== ''))
                : [];

            $po = PurchaseOrder::create([
                'ticket_id'                 => $validated['ticket_id'] ?? null,
                'unit_id'                   => $validated['unit_id'],
                'vendor_id'                 => $validated['vendor_id'] ?? null,
                'vendor_name_snapshot'      => $validated['vendor_name_snapshot'],
                'vendor_pic_snapshot'       => $validated['vendor_pic_snapshot'] ?? null,
                'vendor_phone_snapshot'     => $validated['vendor_phone_snapshot'] ?? null,
                'vendor_address_snapshot'   => $validated['vendor_address_snapshot'] ?? null,
                'is_incidental_vendor'      => (bool) ($validated['is_incidental_vendor'] ?? false),
                'is_new_vendor_proposal'    => (bool) ($validated['is_new_vendor_proposal'] ?? false),
                'proposed_vendor_specialty' => $validated['proposed_vendor_specialty'] ?? null,
                'subtotal'                  => $subtotal,
                'discount_amount'           => $discount,
                'ppn_percent'               => $ppnPercent,
                'ppn_amount'                => $ppnAmount,
                'grand_total'               => $grandTotal,
                'terbilang_text'            => $terbilangText,
                'notes'                     => !empty($cleanNotes) ? $cleanNotes : null,
                'year'                      => now()->year,
                'po_status'                 => 'draft',
                'created_by'                => $user->id,
            ]);

            foreach ($items as $item) {
                $qty = (int) $item['order_quantity'];
                $price = (float) $item['unit_price'];
                PoItem::create([
                    'purchase_order_id' => $po->id,
                    'item_description'  => $item['item_description'],
                    'order_quantity'    => $qty,
                    'unit_metric'       => $item['unit_metric'] ?? 'Unit',
                    'unit_price'        => $price,
                    'item_subtotal'     => $qty * $price,
                    'notes'             => $item['notes'] ?? null,
                ]);
            }

            if ($po->ticket_id) {
                Ticket::where('id', $po->ticket_id)
                    ->where('status', 'approved')
                    ->update(['status' => 'in_progress']);

                // Sinkronkan BAST jika sebelumnya sudah terbentuk tanpa override manual & belum diarsipkan
                $bast = BastDocument::where('ticket_id', $po->ticket_id)->first();
                if ($bast && !$bast->is_executor_manual && $bast->status !== 'signed_archived' && ($bast->executor_or_vendor_name === 'Tim Internal Sarpras' || empty($bast->executor_or_vendor_name))) {
                    $bast->update([
                        'executor_or_vendor_name' => $po->vendor_name_snapshot,
                        'actual_cost'             => $bast->actual_cost ?: $po->grand_total,
                    ]);
                }
            }

            return $po->load(['unit', 'vendor', 'items']);
        });

        $this->audit->log([
            'module'      => 'purchase_order',
            'record_id'   => $po->id,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => 'CREATE_DRAFT_PO',
            'description' => "{$user->name} membuat draf PO #{$po->id} untuk {$po->vendor_name_snapshot}.",
            'new_values'  => ['po_status' => 'draft', 'grand_total' => $po->grand_total],
        ], $request);

        return response()->json(['success' => true, 'message' => 'Draf PO berhasil dibuat.', 'data' => $po], 201);
    }

    /**
     * POST /purchase-orders/{id}/issue-number
     * ──────────────────────────────────────────────────────────────
     * ATOMIC PO Number generation menggunakan DB transaction + lock
     * agar tidak ada nomor yang bentrok/lompat meski request concurrent.
     *
     * Format: [Nomor]/PO/YGPKB/[Romawi Bulan]/[Tahun]
     * Contoh: 001/PO/YGPKB/XII/2026, 002/PO/YGPKB/XII/2026, ..., 1161/PO/YGPKB/VI/2026
     * ──────────────────────────────────────────────────────────────
     */
    public function issueNumber(Request $request, $id)
    {
        $user = $request->user();

        $result = DB::transaction(function () use ($id, $user, $request) {
            // Lock the row untuk prevent race condition
            $po = PurchaseOrder::lockForUpdate()->findOrFail($id);

            if ($po->po_number !== null) {
                throw new \Exception('Nomor PO sudah diterbitkan sebelumnya: '.$po->po_number);
            }
            if ($po->po_status !== 'draft') {
                throw new \Exception('Hanya PO berstatus Draft yang dapat diterbitkan nomornya.');
            }

            $now   = now();
            $year  = (int) $now->year;
            $month = (int) $now->month;

            // Atomic: cari sequence terakhir di tahun ini + lock
            $lastSeq = PurchaseOrder::where('year', $year)
                ->whereNotNull('sequence_number')
                ->lockForUpdate()
                ->max('sequence_number') ?? 0;

            $nextSeq  = $lastSeq + 1;
            $poNumber = PurchaseOrder::formatPoNumber($nextSeq, $month, $year);

            $po->update([
                'year'            => $year,
                'sequence_number' => $nextSeq,
                'po_number'       => $poNumber,
                'po_status'       => 'pending_approval',
                'approved_by'     => $user->id,
                'approved_at'     => $now,
            ]);

            // Otomatis daftarkan rekanan usulan baru ke Master Vendor saat nomor PO resmi diterbitkan
            if ($po->is_new_vendor_proposal && !empty($po->vendor_name_snapshot)) {
                $trimmedName = trim($po->vendor_name_snapshot);
                $vendor = Vendor::where('name', $trimmedName)->first();

                if (!$vendor) {
                    $vendor = Vendor::create([
                        'name'      => $trimmedName,
                        'pic_name'  => $po->vendor_pic_snapshot,
                        'phone'     => $po->vendor_phone_snapshot,
                        'address'   => $po->vendor_address_snapshot,
                        'specialty' => $po->proposed_vendor_specialty,
                        'is_active' => true,
                    ]);
                } else {
                    $updates = [];
                    if (!$vendor->is_active) $updates['is_active'] = true;
                    if (empty($vendor->specialty) && !empty($po->proposed_vendor_specialty)) {
                        $updates['specialty'] = $po->proposed_vendor_specialty;
                    }
                    if (empty($vendor->phone) && !empty($po->vendor_phone_snapshot)) {
                        $updates['phone'] = $po->vendor_phone_snapshot;
                    }
                    if (empty($vendor->pic_name) && !empty($po->vendor_pic_snapshot)) {
                        $updates['pic_name'] = $po->vendor_pic_snapshot;
                    }
                    if (empty($vendor->address) && !empty($po->vendor_address_snapshot)) {
                        $updates['address'] = $po->vendor_address_snapshot;
                    }
                    if (!empty($updates)) {
                        $vendor->update($updates);
                    }
                }

                if ($vendor && $po->vendor_id !== $vendor->id) {
                    $po->update(['vendor_id' => $vendor->id]);
                }
            }

            // Sinkronkan BAST saat nomor PO resmi diterbitkan (kecuali sudah diarsipkan atau override manual)
            if ($po->ticket_id) {
                $bast = BastDocument::where('ticket_id', $po->ticket_id)->first();
                if ($bast && !$bast->is_executor_manual && $bast->status !== 'signed_archived' && ($bast->executor_or_vendor_name === 'Tim Internal Sarpras' || empty($bast->executor_or_vendor_name) || $bast->executor_or_vendor_name !== $po->vendor_name_snapshot)) {
                    $bast->update([
                        'executor_or_vendor_name' => $po->vendor_name_snapshot,
                        'actual_cost'             => $bast->actual_cost ?: $po->grand_total,
                    ]);
                }
            }

            return $po->load(['unit', 'ticket.unit', 'vendor', 'items']);
        });

        $this->audit->logPoIssued($result->id, $result->po_number, $user, $request);

        return response()->json([
            'success'  => true,
            'message'  => 'Nomor PO berhasil diterbitkan: '.$result->po_number,
            'data'     => $result,
        ]);
    }

    /**
     * GET /purchase-orders/{id}/pdf — Cetak / Unduh PDF Purchase Order resmi YGPKB
     */
    public function downloadPdf(Request $request, $id)
    {
        $po = PurchaseOrder::with([
            'unit', 'ticket.unit', 'vendor', 'items', 'createdBy', 'approvedBy',
        ])->findOrFail($id);

        if (!$this->canAccessPo($po, $request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas mengunduh PO unit ini.',
            ], 403);
        }

        $pdf = Pdf::loadView('pdf.purchase_order_pdf', compact('po'))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isPhpEnabled', true);

        $baseName = $po->po_number ?: ('DRAF-PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT));
        $filename = preg_replace('/[\/\\\\]+/', '-', $baseName) . '.pdf';

        return $pdf->download($filename);
    }

    private function canAccessPo(PurchaseOrder $po, $user): bool
    {
        if (!$user) {
            return false;
        }

        return match ($user->role) {
            'kepsek'          => (int) $po->unit_id === (int) $user->unit_id,
            'dept_ygpkb'      => $po->ticket !== null && (int) $po->ticket->user_id === (int) $user->id,
            'asp_wilayah'     => $po->unit?->asp_territory === $user->asp_territory,
            'koordinator_ski' => $po->unit?->category === 'persekolahan',
            default           => true,
        };
    }

    /**
     * POST /purchase-orders/{id}/upload-scan
     */
    public function uploadScan(Request $request, $id)
    {
        $po   = PurchaseOrder::with('unit')->findOrFail($id);
        $user = $request->user();

        if (!$this->canAccessPo($po, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas mengunggah scan PO unit ini.',
            ], 403);
        }

        if ($po->po_status === 'draft' || !$po->po_number) {
            return response()->json([
                'success' => false,
                'message' => 'Scan PO hanya dapat diunggah setelah nomor PO resmi diterbitkan.',
            ], 422);
        }

        if ($po->po_status === 'signed_archived' && $po->scan_document_path) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen PO ini sudah diarsipkan dengan scan bertanda tangan basah dan terkunci permanen.',
            ], 422);
        }

        $request->validate(['scan' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240']);

        $path = $request->file('scan')->store('po-scans', 'public');
        $po->update(['scan_document_path' => $path, 'po_status' => 'signed_archived']);

        $this->audit->log([
            'module'      => 'purchase_order',
            'record_id'   => $po->id,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => 'UPLOAD_SCAN',
            'description' => "{$user->name} mengunggah scan PO {$po->po_number}.",
            'new_values'  => ['scan_document_path' => $path, 'po_status' => 'signed_archived'],
        ], $request);

        return response()->json(['success' => true, 'message' => 'Scan PO berhasil diunggah.', 'data' => $po]);
    }

    /**
     * GET /purchase-orders/{id}/scan — Unduh berkas scan fisik PO bertanda tangan
     */
    public function downloadScan(Request $request, $id)
    {
        $po = PurchaseOrder::with('unit')->findOrFail($id);

        if (!$this->canAccessPo($po, $request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas melihat dokumen scan PO unit ini.',
            ], 403);
        }

        if (!$po->scan_document_path || !Storage::disk('public')->exists($po->scan_document_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas scan fisik PO belum diunggah atau tidak ditemukan.',
            ], 404);
        }

        $bytes = Storage::disk('public')->get($po->scan_document_path);
        $mime = Storage::disk('public')->mimeType($po->scan_document_path) ?? 'application/pdf';
        $ext = pathinfo($po->scan_document_path, PATHINFO_EXTENSION) ?: 'pdf';
        $baseName = $po->po_number ?: ('PO-' . str_pad($po->id, 4, '0', STR_PAD_LEFT));
        $filename = 'SCAN-' . preg_replace('/[\/\\\\]+/', '-', $baseName) . '.' . $ext;

        return response($bytes, 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control'       => 'private, max-age=3600',
        ]);
    }

    /**
     * DELETE /purchase-orders/{id} — Hapus Draf PO (khusus status draft & belum terbit nomor resmi)
     */
    public function destroy(Request $request, $id)
    {
        $po   = PurchaseOrder::with(['unit', 'items'])->findOrFail($id);
        $user = $request->user();

        if (!$this->canAccessPo($po, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas menghapus Draf PO unit ini.',
            ], 403);
        }

        if ($po->po_status !== 'draft' || $po->po_number !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Purchase Order berstatus Draf yang belum memiliki nomor resmi yang dapat dihapus.',
            ], 422);
        }

        $snapshot = [
            'po_id'                => $po->id,
            'ticket_id'            => $po->ticket_id,
            'unit_id'              => $po->unit_id,
            'vendor_name_snapshot' => $po->vendor_name_snapshot,
            'po_status'            => $po->po_status,
            'grand_total'          => $po->grand_total,
        ];

        DB::transaction(function () use ($po) {
            $ticketId = $po->ticket_id;

            $po->items()->delete();
            $po->delete();

            if ($ticketId) {
                $ticket = Ticket::find($ticketId);
                $remainingPo = PurchaseOrder::where('ticket_id', $ticketId)
                    ->where('po_status', '!=', 'rejected')
                    ->first();
                $hasRemainingPo = PurchaseOrder::where('ticket_id', $ticketId)->exists();
                $bast = BastDocument::where('ticket_id', $ticketId)->first();

                if ($bast && !$bast->is_executor_manual && $bast->status !== 'signed_archived') {
                    $bast->update([
                        'executor_or_vendor_name' => $remainingPo?->vendor_name_snapshot ?: 'Tim Internal Sarpras',
                    ]);
                }

                if (
                    $ticket &&
                    $ticket->status === 'in_progress' &&
                    $ticket->slo_current_stage !== 'direct_kd' &&
                    !$hasRemainingPo &&
                    !$bast
                ) {
                    $ticket->update(['status' => 'approved']);
                }
            }
        });

        $this->audit->log([
            'module'      => 'purchase_order',
            'record_id'   => $snapshot['po_id'],
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => 'DELETE_DRAFT_PO',
            'description' => "{$user->name} menghapus Draf PO #{$snapshot['po_id']} ({$snapshot['vendor_name_snapshot']}).",
            'old_values'  => $snapshot,
        ], $request);

        return response()->json([
            'success' => true,
            'message' => "Draf PO #{$snapshot['po_id']} berhasil dihapus.",
        ]);
    }
}
