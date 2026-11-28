<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BastDocument;
use App\Models\PreventiveSchedule;
use App\Models\Ticket;
use App\Services\AuditLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BastDocumentController extends Controller
{
    public function __construct(protected AuditLogService $audit) {}

    /**
     * GET /bast-documents
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = BastDocument::with(['ticket.unit', 'ticket.user', 'createdBy'])
            ->latest('id');

        if ($user->role === 'asp_wilayah') {
            $territory = $user->asp_territory;
            $query->whereHas('ticket.unit', function ($q) use ($territory) {
                if ($territory) {
                    $q->where('asp_territory', $territory);
                }
            });
        } elseif (in_array($user->role, ['kepsek', 'dept_ygpkb'])) {
            $query->whereHas('ticket', function ($q) use ($user) {
                $q->where('unit_id', $user->unit_id)
                  ->orWhere('target_unit_id', $user->unit_id);
            });
        } elseif ($user->role === 'koordinator_ski') {
            $query->whereHas('ticket.unit', function ($q) {
                $q->where('category', 'persekolahan');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('bast_type')) {
            $query->where('bast_type', $request->bast_type);
        }

        $basts = $query->get();

        return response()->json([
            'success' => true,
            'data'    => $basts,
        ]);
    }

    /**
     * GET /bast-documents/{ticket_id}
     */
    public function show(Request $request, $ticket_id)
    {
        $ticket = Ticket::with('unit')->findOrFail($ticket_id);

        if (!$this->canAccessTicket($ticket, $request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas melihat BAST unit ini.',
            ], 403);
        }

        $bast = BastDocument::with(['ticket.unit', 'createdBy'])
            ->where('ticket_id', $ticket_id)
            ->first();

        if (!$bast) {
            return response()->json([
                'success' => false,
                'message' => 'BAST tidak ditemukan',
                'data'    => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $bast,
        ]);
    }

    /**
     * POST /bast-documents/generate
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'ticket_id'               => 'required|exists:tickets,id',
            'handover_date'           => 'nullable|date',
            'executor_or_vendor_name' => 'nullable|string|max:150',
            'actual_cost'             => 'nullable|numeric|min:0',
            'general_notes'           => 'nullable|string|max:2000',
        ]);

        $user   = $request->user();
        $ticket = Ticket::with(['unit', 'purchaseOrders', 'preventiveSchedule.defaultVendor'])->findOrFail($validated['ticket_id']);

        if (!$this->canAccessTicket($ticket, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas membuat BAST untuk unit ini.',
            ], 403);
        }

        if (!in_array($ticket->status, ['approved', 'in_progress', 'completed', 'signed_archived'])) {
            return response()->json([
                'success' => false,
                'message' => 'BAST hanya dapat diterbitkan untuk tiket yang sudah disetujui.',
            ], 422);
        }

        $bast = DB::transaction(function () use ($validated, $ticket, $user, $request) {
            $existing = BastDocument::where('ticket_id', $ticket->id)->first();
            $poVendor = $ticket->purchaseOrders->first()?->vendor_name_snapshot;
            $existingExecutor = $existing?->executor_or_vendor_name;

            // Jika ada PO resmi, vendor rekanan PO selalu diprioritaskan dibanding fallback internal lama
            $executor = $validated['executor_or_vendor_name']
                ?? $poVendor
                ?? ($existingExecutor && $existingExecutor !== 'Tim Internal Sarpras' ? $existingExecutor : null)
                ?? $ticket->preventiveSchedule?->defaultVendor?->name
                ?? 'Tim Internal Sarpras';

            $actualCost = array_key_exists('actual_cost', $validated) && $validated['actual_cost'] !== null
                ? (float) $validated['actual_cost']
                : ($existing?->actual_cost ?? $ticket->actual_cost ?? ($ticket->purchaseOrders->sum('grand_total') ?: $ticket->estimated_cost));

            $handoverDate = $validated['handover_date']
                ?? $existing?->handover_date?->toDateString()
                ?? now()->toDateString();

            $generalNotes = array_key_exists('general_notes', $validated)
                ? $validated['general_notes']
                : ($existing?->general_notes ?? $ticket->action_plan);

            $status = $existing?->status === 'signed_archived' ? 'signed_archived' : 'pending_signature';

            $bast = BastDocument::updateOrCreate(
                ['ticket_id' => $ticket->id],
                [
                    'bast_type'               => $ticket->procedure_type,
                    'handover_date'           => $handoverDate,
                    'executor_or_vendor_name' => $executor,
                    'actual_cost'             => $actualCost ?? 0,
                    'general_notes'           => $generalNotes,
                    'status'                  => $status,
                    'created_by'              => $existing?->created_by ?? $user->id,
                ]
            );

            if (array_key_exists('actual_cost', $validated) && $validated['actual_cost'] !== null) {
                $ticket->update(['actual_cost' => $actualCost]);
            } elseif ($ticket->actual_cost === null && $bast->actual_cost !== null && $bast->status === 'signed_archived') {
                $ticket->update(['actual_cost' => $bast->actual_cost]);
            }

            $this->audit->log([
                'module'      => $ticket->procedure_type,
                'record_id'   => $ticket->id,
                'user_id'     => $user->id,
                'role'        => $user->role,
                'action'      => 'BAST_ISSUED',
                'description' => "{$user->name} menerbitkan dokumen BAST ({$ticket->procedure_type}) untuk Tiket #{$ticket->id}.",
                'new_values'  => [
                    'bast_id'       => $bast->id,
                    'bast_type'     => $bast->bast_type,
                    'handover_date' => $handoverDate,
                    'actual_cost'   => $bast->actual_cost,
                ],
            ], $request);

            return $bast;
        });

        return response()->json([
            'success' => true,
            'message' => 'BAST berhasil di-generate',
            'data'    => $bast->load(['ticket.unit', 'createdBy']),
        ], 201);
    }

    /**
     * GET /bast-documents/{ticket_id}/pdf
     */
    public function downloadPdf(Request $request, $ticket_id)
    {
        $ticket = Ticket::with([
            'unit', 'targetUnit', 'user', 'items', 'photos',
            'purchaseOrders', 'aspApprovalBy', 'kdApprovalBy', 'bastDocument',
            'preventiveSchedule.defaultVendor',
        ])->findOrFail($ticket_id);

        if (!$this->canAccessTicket($ticket, $request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas mengunduh BAST unit ini.',
            ], 403);
        }

        $bast = $ticket->bastDocument;
        $poVendor = $ticket->purchaseOrders->first()?->vendor_name_snapshot;

        if (!$bast) {
            if (!in_array($ticket->status, ['approved', 'in_progress', 'completed', 'signed_archived'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'BAST belum tersedia karena tiket belum disetujui.',
                ], 404);
            }

            $bast = new BastDocument([
                'ticket_id'               => $ticket->id,
                'bast_type'               => $ticket->procedure_type,
                'handover_date'           => $ticket->completed_at?->toDateString() ?? now()->toDateString(),
                'executor_or_vendor_name' => $poVendor ?? ($ticket->preventiveSchedule?->defaultVendor?->name ?? 'Tim Internal Sarpras'),
                'actual_cost'             => $ticket->actual_cost ?? ($ticket->purchaseOrders->sum('grand_total') ?: $ticket->estimated_cost),
                'general_notes'           => $ticket->action_plan,
                'status'                  => 'draft',
            ]);
        } else {
            // Jika tiket memiliki PO rekanan vendor, pastikan BAST yang sudah ada otomatis sinkron dengan nama rekanan PO
            if ($poVendor && ($bast->executor_or_vendor_name === 'Tim Internal Sarpras' || empty($bast->executor_or_vendor_name) || $bast->executor_or_vendor_name !== $poVendor)) {
                $bast->executor_or_vendor_name = $poVendor;
                if ($bast->exists) {
                    $bast->save();
                }
            }
        }

        $bastType = $bast->bast_type ?? $ticket->procedure_type;
        $bastTitle = $this->getBastTitle($bastType, $ticket);
        $signatories = $this->buildSignatories($ticket, $bast);

        $pdf = Pdf::loadView('pdf.bast_document_pdf', array_merge(
            compact('ticket', 'bast', 'bastTitle'),
            $signatories
        ))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isPhpEnabled', true);

        $filename = 'BAST-' . strtoupper($bastType) . '-Tiket-' . str_pad($ticket->id, 4, '0', STR_PAD_LEFT) . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * POST /bast-documents/{ticket_id}/upload-scan
     */
    public function uploadScan(Request $request, $ticket_id)
    {
        $validated = $request->validate([
            'scan'                    => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'actual_cost'             => 'nullable|numeric|min:0',
            'handover_date'           => 'nullable|date',
            'executor_or_vendor_name' => 'nullable|string|max:150',
            'general_notes'           => 'nullable|string|max:2000',
        ]);

        $ticket = Ticket::with(['unit', 'purchaseOrders'])->findOrFail($ticket_id);
        $user   = $request->user();

        if (!$this->canAccessTicket($ticket, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas mengunggah scan BAST untuk unit ini.',
            ], 403);
        }

        $path = $request->file('scan')->store('bast-scans', 'public');

        $bast = DB::transaction(function () use ($validated, $ticket, $user, $path, $request) {
            $existing = BastDocument::where('ticket_id', $ticket->id)->first();

            $actualCost = array_key_exists('actual_cost', $validated) && $validated['actual_cost'] !== null
                ? (float) $validated['actual_cost']
                : ($existing?->actual_cost ?? $ticket->actual_cost ?? ($ticket->purchaseOrders->sum('grand_total') ?: $ticket->estimated_cost));

            $handoverDate = $validated['handover_date']
                ?? $existing?->handover_date?->toDateString()
                ?? now()->toDateString();

            $poVendor = $ticket->purchaseOrders->first()?->vendor_name_snapshot;
            $existingExecutor = $existing?->executor_or_vendor_name;

            $executor = $validated['executor_or_vendor_name']
                ?? $poVendor
                ?? ($existingExecutor && $existingExecutor !== 'Tim Internal Sarpras' ? $existingExecutor : null)
                ?? 'Tim Internal Sarpras';

            $bast = BastDocument::updateOrCreate(
                ['ticket_id' => $ticket->id],
                [
                    'bast_type'               => $ticket->procedure_type,
                    'handover_date'           => $handoverDate,
                    'executor_or_vendor_name' => $executor,
                    'actual_cost'             => $actualCost ?? 0,
                    'general_notes'           => $validated['general_notes'] ?? $existing?->general_notes ?? $ticket->action_plan,
                    'scan_document_path'      => $path,
                    'status'                  => 'signed_archived',
                    'created_by'              => $existing?->created_by ?? $user->id,
                ]
            );

            $ticketUpdates = [
                'status'       => 'signed_archived',
                'completed_at' => $ticket->completed_at ?? now(),
                'completed_by' => $ticket->completed_by ?? $user->id,
                'actual_cost'  => $bast->actual_cost,
            ];
            $ticket->update($ticketUpdates);

            if ($ticket->preventive_schedule_id) {
                PreventiveSchedule::where('id', $ticket->preventive_schedule_id)
                    ->update(['last_service_date' => $handoverDate]);
            }

            $this->audit->log([
                'module'      => $ticket->procedure_type,
                'record_id'   => $ticket->id,
                'user_id'     => $user->id,
                'role'        => $user->role,
                'action'      => 'UPLOAD_SCAN',
                'description' => "{$user->name} mengunggah scan BAST bertanda tangan basah untuk Tiket #{$ticket->id}.",
                'new_values'  => [
                    'scan_document_path' => $path,
                    'status'             => 'signed_archived',
                    'actual_cost'        => $bast->actual_cost,
                ],
            ], $request);

            return $bast;
        });

        return response()->json([
            'success' => true,
            'message' => 'Scan BAST berhasil diunggah',
            'data'    => $bast,
        ]);
    }

    /**
     * GET /bast-documents/{ticket_id}/scan
     */
    public function downloadScan(Request $request, $ticket_id)
    {
        $ticket = Ticket::with('unit')->findOrFail($ticket_id);

        if (!$this->canAccessTicket($ticket, $request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas melihat dokumen scan BAST unit ini.',
            ], 403);
        }

        $bast = BastDocument::where('ticket_id', $ticket->id)->first();

        if (!$bast || !$bast->scan_document_path || !Storage::disk('public')->exists($bast->scan_document_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas scan fisik BAST belum diunggah atau tidak ditemukan.',
            ], 404);
        }

        $bytes = Storage::disk('public')->get($bast->scan_document_path);
        $mime = Storage::disk('public')->mimeType($bast->scan_document_path) ?? 'application/pdf';
        $ext = pathinfo($bast->scan_document_path, PATHINFO_EXTENSION) ?: 'pdf';
        $filename = 'SCAN-BAST-' . strtoupper($bast->bast_type ?? $ticket->procedure_type) . '-' . str_pad($ticket->id, 4, '0', STR_PAD_LEFT) . '.' . $ext;

        return response($bytes, 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control'       => 'private, max-age=3600',
        ]);
    }

    private function canAccessTicket(Ticket $ticket, $user): bool
    {
        if (!$user) {
            return false;
        }

        return match ($user->role) {
            'kepsek', 'dept_ygpkb' => (int) $ticket->unit_id === (int) $user->unit_id || (int) $ticket->target_unit_id === (int) $user->unit_id,
            'asp_wilayah'          => $ticket->unit?->asp_territory === $user->asp_territory,
            'koordinator_ski'      => $ticket->unit?->category === 'persekolahan',
            default                => true,
        };
    }

    private function getBastTitle(string $bastType, ?Ticket $ticket = null): string
    {
        if ($bastType === 'pemutihan' && $ticket) {
            return match ($ticket->disposal_action) {
                'dimusnahkan'              => 'BERITA ACARA PEMUSNAHAN ASET',
                'dijual'                   => 'BERITA ACARA PENJUALAN / LELANG ASET',
                'dialihkan_disumbangkan'   => 'BERITA ACARA HIBAH / PENYERAHAN SUMBANGAN ASET',
                default                    => 'BERITA ACARA PEMUTIHAN / PENGHAPUSAN ASET',
            };
        }

        return match ($bastType) {
            'perbaikan'    => 'BERITA ACARA SERAH TERIMA HASIL PERBAIKAN',
            'pemeliharaan' => 'BERITA ACARA PEMELIHARAAN PREVENTIF',
            'pengadaan'    => 'BERITA ACARA SERAH TERIMA PENGADAAN BARANG',
            'mutasi'       => 'BERITA ACARA SERAH TERIMA MUTASI BARANG',
            'pemutihan'    => 'BERITA ACARA PEMUTIHAN / PENGHAPUSAN ASET',
            default        => 'BERITA ACARA SERAH TERIMA (BAST)',
        };
    }

    /**
     * Cari akun ASP Wilayah yang membawahi unit kerja tiket
     */
    private function resolveAspUser(Ticket $ticket): ?\App\Models\User
    {
        // 1. Cek relasi jika tiket sudah diverifikasi oleh ASP tertentu
        if ($ticket->aspApprovalBy) {
            return $ticket->aspApprovalBy;
        }

        // 2. Cek berdasarkan asp_territory pada unit tiket
        $territory = $ticket->unit?->asp_territory;
        if ($territory && strtolower($territory) !== 'none') {
            return \App\Models\User::where('role', 'asp_wilayah')
                ->where(function ($q) use ($territory) {
                    $q->where('asp_territory', $territory)
                      ->orWhere('asp_territory', str_replace('_', ' ', $territory))
                      ->orWhere('asp_territory', str_replace(' ', '_', $territory));
                })
                ->first();
        }

        return null;
    }

    private function buildSignatories(Ticket $ticket, BastDocument $bast): array
    {
        $bastType = $bast->bast_type ?? $ticket->procedure_type;
        $aspUser = $this->resolveAspUser($ticket);
        $territory = $ticket->unit?->asp_territory;
        $isNoneTerritory = empty($territory) || strtolower($territory) === 'none';
        $territoryLabel = $isNoneTerritory ? null : ucwords(str_replace('_', ' ', $territory));

        // Nama resmi ASP Wilayah pengawas unit
        $aspName = $aspUser?->name ?: ($isNoneTerritory ? 'Tim Sarpras Yayasan' : ($territoryLabel ? "ASP Wilayah {$territoryLabel}" : 'ASP Sarpras'));
        $aspRole = $isNoneTerritory ? 'Pengawas Lapangan Sarpras' : ('Pengawas Lapangan (ASP ' . ($territoryLabel ?: 'Wilayah') . ')');

        // Cari identitas kepala unit / departemen pemohon
        $kepsekUser = null;
        if ($ticket->user?->role === 'kepsek' || $ticket->user?->role === 'dept_ygpkb') {
            $kepsekUser = $ticket->user;
        } else {
            $deptUsers = \App\Models\User::whereIn('role', ['kepsek', 'dept_ygpkb'])->where('unit_id', $ticket->unit_id)->get();
            if ($deptUsers->count() === 1) {
                $kepsekUser = $deptUsers->first();
            } elseif ($deptUsers->count() > 1) {
                $loc = strtolower(($ticket->location_name ?? '') . ' ' . ($ticket->specific_location ?? '') . ' ' . ($ticket->title ?? ''));
                foreach ($deptUsers as $du) {
                    $deptKeyword = strtolower(trim(str_ireplace(['kepala departemen', 'kepala dept', 'dept'], '', $du->name)));
                    if (!empty($deptKeyword) && preg_match('/\b' . preg_quote($deptKeyword, '/') . '\b/i', $loc)) {
                        $kepsekUser = $du;
                        break;
                    }
                }
                if (!$kepsekUser) {
                    $kepsekUser = $deptUsers->first();
                }
            }
        }

        $unitName = $ticket->unit?->name ?? '-';
        $isHeadOffice = $ticket->unit?->category === 'kantor_pusat' || $kepsekUser?->role === 'dept_ygpkb';
        $kepsekRolePrefix = $isHeadOffice ? 'Kepala Departemen: ' : 'Kepala Sekolah: ';
        $kepsekName = $kepsekUser?->name ?: ($ticket->unit?->name ? ($isHeadOffice ? 'Kepala Departemen ' : 'Kepala Sekolah ') . $ticket->unit->name : '( .................................... )');
        $kepsekRole = $kepsekRolePrefix . $unitName;

        // Pihak Mengetahui / Menyetujui (KD Sarpras)
        $kdUser = $ticket->kdApprovalBy ?? \App\Models\User::where('role', 'kd_sarpras')->first();
        $kdName = $kdUser ? preg_replace('/\s*\(.*?\)/', '', $kdUser->name) : 'Benny';
        $kdRole = 'KD.SarPras YGPKB';

        // 1. MUTASI (Pemindahan Aset antar Unit)
        // Penyerahan fisik dikontrol dan diserahkan oleh ASP Wilayah, diterima Unit Tujuan
        if ($bastType === 'mutasi') {
            $targetUnitName = $ticket->targetUnit?->name ?? '-';
            $targetKepsek = \App\Models\User::whereIn('role', ['kepsek', 'dept_ygpkb'])->where('unit_id', $ticket->target_unit_id)->first();
            $targetKepsekName = $targetKepsek?->name ?: '( .................................... )';
            $targetRolePrefix = ($ticket->targetUnit?->category === 'kantor_pusat' || $targetKepsek?->role === 'dept_ygpkb') ? 'Kepala Unit: ' : 'Kepala Sekolah: ';

            return [
                'signatoryLeftLabel'   => 'Diserahkan Oleh,',
                'signatoryLeftName'    => $aspName,
                'signatoryLeftRole'    => $aspRole . ($unitName !== '-' ? " ({$unitName})" : ''),
                'signatoryCenterLabel' => 'Diterima Oleh,',
                'signatoryCenterName'  => $targetKepsekName,
                'signatoryCenterRole'  => $targetRolePrefix . $targetUnitName,
                'signatoryRightLabel'  => 'Mengetahui & Menyetujui,',
                'signatoryRightName'   => $kdName,
                'signatoryRightRole'   => $kdRole,
            ];
        }

        // 2. PEMUTIHAN (Pemusnahan, Penjualan/Lelang, atau Sumbangan/Hibah Aset Afkir)
        if ($bastType === 'pemutihan') {
            $disposalAction = $ticket->disposal_action;

            // Kategori A: DISUMBANGKAN / HIBAH
            if ($disposalAction === 'dialihkan_disumbangkan') {
                $recipientName = $ticket->disposal_destination_or_notes ?: '( Pihak / Lembaga Penerima Hibah )';
                return [
                    'signatoryLeftLabel'   => 'Diserahkan Oleh,',
                    'signatoryLeftName'    => $aspName,
                    'signatoryLeftRole'    => $aspRole . ($unitName !== '-' ? " ({$unitName})" : ''),
                    'signatoryCenterLabel' => 'Diterima Oleh (Penerima Hibah),',
                    'signatoryCenterName'  => $recipientName,
                    'signatoryCenterRole'  => 'Pihak Penerima Sumbangan / Hibah',
                    'signatoryRightLabel'  => 'Mengetahui & Menyetujui,',
                    'signatoryRightName'   => $kdName,
                    'signatoryRightRole'   => $kdRole,
                ];
            }

            // Kategori B: DIJUAL / LELANG
            if ($disposalAction === 'dijual') {
                $buyerName = $ticket->disposal_destination_or_notes ?: '( Pembeli / Penampung Lelang )';
                return [
                    'signatoryLeftLabel'   => 'Diserahkan Oleh,',
                    'signatoryLeftName'    => $aspName,
                    'signatoryLeftRole'    => $aspRole . ($unitName !== '-' ? " ({$unitName})" : ''),
                    'signatoryCenterLabel' => 'Diterima Oleh (Pembeli),',
                    'signatoryCenterName'  => $buyerName,
                    'signatoryCenterRole'  => 'Pembeli / Pemenang Lelang',
                    'signatoryRightLabel'  => 'Mengetahui & Menyetujui,',
                    'signatoryRightName'   => $kdName,
                    'signatoryRightRole'   => $kdRole,
                ];
            }

            // Kategori C: DIMUSNAHKAN (Pemusnahan Fisik)
            return [
                'signatoryLeftLabel'   => 'Diserahkan / Dilaksanakan Oleh,',
                'signatoryLeftName'    => $aspName,
                'signatoryLeftRole'    => $aspRole . ($unitName !== '-' ? " ({$unitName})" : ''),
                'signatoryCenterLabel' => 'Disaksikan / Diketahui Oleh,',
                'signatoryCenterName'  => $kepsekName,
                'signatoryCenterRole'  => $kepsekRole,
                'signatoryRightLabel'  => 'Menyetujui,',
                'signatoryRightName'   => $kdName,
                'signatoryRightRole'   => $kdRole,
            ];
        }

        // 3. PENGADAAN (Pengadaan Barang Baru)
        // Konsep: Sarpras (ASP Wilayah) menyerahkan fisik barang pengadaan kepada Unit Pemohon (Kepsek/Kepala Dept)
        if ($bastType === 'pengadaan') {
            return [
                'signatoryLeftLabel'   => 'Diserahkan Oleh,',
                'signatoryLeftName'    => $aspName,
                'signatoryLeftRole'    => $aspRole . ($unitName !== '-' ? " ({$unitName})" : ''),
                'signatoryCenterLabel' => 'Diterima Oleh,',
                'signatoryCenterName'  => $kepsekName,
                'signatoryCenterRole'  => $kepsekRole,
                'signatoryRightLabel'  => 'Mengetahui & Menyetujui,',
                'signatoryRightName'   => $kdName,
                'signatoryRightRole'   => $kdRole,
            ];
        }

        // 4. PERBAIKAN & PEMELIHARAAN
        $isInternal = in_array(strtolower(trim($bast->executor_or_vendor_name ?? '')), [
            '', 'tim internal sarpras', 'internal', 'internal sarpras'
        ]);

        if ($isInternal) {
            // Jika pekerjaan dilaksanakan secara internal oleh Sarpras
            return [
                'signatoryLeftLabel'   => 'Diserahkan Oleh,',
                'signatoryLeftName'    => $aspName,
                'signatoryLeftRole'    => $aspRole . ($unitName !== '-' ? " ({$unitName})" : ''),
                'signatoryCenterLabel' => 'Diterima Oleh,',
                'signatoryCenterName'  => $kepsekName,
                'signatoryCenterRole'  => $kepsekRole,
                'signatoryRightLabel'  => 'Mengetahui & Menyetujui,',
                'signatoryRightName'   => $kdName,
                'signatoryRightRole'   => $kdRole,
            ];
        }

        // Jika dilaksanakan oleh Rekanan / Vendor Eksternal
        return [
            'signatoryLeftLabel'   => 'Dibuat / Diserahkan Oleh,',
            'signatoryLeftName'    => $bast->executor_or_vendor_name ?: '( .................................... )',
            'signatoryLeftRole'    => 'Pelaksana / Rekanan',
            'signatoryCenterLabel' => 'Diperiksa & Diterima Oleh,',
            'signatoryCenterName'  => $aspName,
            'signatoryCenterRole'  => $aspRole . ($unitName !== '-' ? " ({$unitName})" : ''),
            'signatoryRightLabel'  => 'Mengetahui & Menyetujui,',
            'signatoryRightName'   => $kdName,
            'signatoryRightRole'   => $kdRole,
        ];
    }
}
