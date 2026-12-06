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
        $query = BastDocument::with(['ticket.unit', 'ticket.targetUnit', 'ticket.user', 'ticket.purchaseOrders', 'createdBy', 'updatedBy'])
            ->latest('id');

        if ($user->role === 'asp_wilayah') {
            $territory = $user->asp_territory;
            $query->whereHas('ticket.unit', function ($q) use ($territory) {
                if ($territory) {
                    $q->where('asp_territory', $territory);
                }
            });
        } elseif ($user->role === 'kepsek') {
            $query->whereHas('ticket', function ($q) use ($user) {
                $q->where('unit_id', $user->unit_id)
                  ->orWhere('target_unit_id', $user->unit_id);
            });
        } elseif ($user->role === 'dept_ygpkb') {
            $query->whereHas('ticket', function ($q) use ($user) {
                $q->where('user_id', $user->id);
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

        $bast = BastDocument::with([
            'ticket.unit', 'ticket.targetUnit', 'ticket.room',
            'ticket.items', 'ticket.photos', 'ticket.purchaseOrders.items',
            'createdBy', 'updatedBy',
        ])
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
     * Buat atau perbarui isi Berita Acara sebelum/saat dicetak PDF.
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'ticket_id'                         => 'required|exists:tickets,id',
            'handover_date'                     => 'nullable|date',
            'executor_or_vendor_name'           => 'nullable|string|max:150',
            'is_executor_manual'                => 'nullable|boolean',
            'actual_cost'                       => 'nullable|numeric|min:0',
            'work_details'                      => 'nullable|string|max:4000',
            'result_status'                     => 'nullable|string|max:100',
            'actual_salvage_value'              => 'nullable|numeric|min:0',
            'disposal_recipient'                => 'nullable|string|max:255',
            'general_notes'                     => 'nullable|string|max:2000',
            'location_override'                 => 'nullable|string|max:255',
            'reset_custom_details'              => 'nullable|boolean',
            'items_snapshot'                    => 'nullable|array',
            'items_snapshot.*.inventory_code'   => 'nullable|string|max:80',
            'items_snapshot.*.item_description' => 'required_with:items_snapshot|string|max:255',
            'items_snapshot.*.quantity'         => 'required_with:items_snapshot|integer|min:1',
            'items_snapshot.*.unit_metric'      => 'nullable|string|max:30',
            'items_snapshot.*.condition_status' => 'nullable|string|max:50',
            'items_snapshot.*.item_notes'       => 'nullable|string|max:255',
        ]);

        $user   = $request->user();
        $ticket = Ticket::with(['unit', 'purchaseOrders'])->findOrFail($validated['ticket_id']);

        if (!$this->canAccessTicket($ticket, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas membuat atau mengedit Berita Acara untuk unit ini.',
            ], 403);
        }

        if (!in_array($ticket->status, ['approved', 'in_progress', 'completed', 'signed_archived'])) {
            return response()->json([
                'success' => false,
                'message' => 'Berita Acara hanya dapat dibuat untuk tiket yang sudah disetujui.',
            ], 422);
        }

        $existing = BastDocument::where('ticket_id', $ticket->id)->first();
        if ($existing && $existing->status === 'signed_archived') {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen Berita Acara ini sudah diarsipkan dengan scan bertanda tangan basah dan terkunci permanen.',
            ], 422);
        }

        $wasExisting = $existing !== null;

        $bast = DB::transaction(function () use ($validated, $ticket, $user, $request, $existing) {
            $autoExecutor = $this->resolveBastExecutor($ticket);

            if (array_key_exists('executor_or_vendor_name', $validated)) {
                $trimmedExecutor = trim((string) ($validated['executor_or_vendor_name'] ?? ''));
                if ($trimmedExecutor === '') {
                    $executor = $autoExecutor;
                    $isExecutorManual = false;
                } else {
                    $executor = $trimmedExecutor;
                    $isExecutorManual = array_key_exists('is_executor_manual', $validated)
                        ? (bool) $validated['is_executor_manual']
                        : ($trimmedExecutor !== $autoExecutor);
                }
            } elseif ($existing && $existing->is_executor_manual && !empty($existing->executor_or_vendor_name)) {
                $executor = $existing->executor_or_vendor_name;
                $isExecutorManual = true;
            } else {
                $executor = $autoExecutor;
                $isExecutorManual = false;
            }

            $actualCost = array_key_exists('actual_cost', $validated) && $validated['actual_cost'] !== null
                ? (float) $validated['actual_cost']
                : ($ticket->procedure_type === 'pemutihan'
                    ? 0.0
                    : ($existing?->actual_cost ?? ($ticket->purchaseOrders->where('po_status', '!=', 'rejected')->sum('grand_total') ?: $ticket->estimated_cost)));

            $handoverDate = $validated['handover_date']
                ?? $existing?->handover_date?->toDateString()
                ?? now()->toDateString();

            $workDetails = array_key_exists('work_details', $validated)
                ? (trim((string) ($validated['work_details'] ?? '')) ?: null)
                : ($existing?->work_details ?? $ticket->action_plan);

            $resultStatus = array_key_exists('result_status', $validated)
                ? (trim((string) ($validated['result_status'] ?? '')) ?: null)
                : $existing?->result_status;

            $actualSalvageValue = array_key_exists('actual_salvage_value', $validated)
                ? ($validated['actual_salvage_value'] !== null ? (float) $validated['actual_salvage_value'] : null)
                : ($existing?->actual_salvage_value ?? ($ticket->procedure_type === 'pemutihan' && $ticket->disposal_action === 'dijual' ? $ticket->estimated_salvage_value : null));

            $disposalRecipient = array_key_exists('disposal_recipient', $validated)
                ? (trim((string) ($validated['disposal_recipient'] ?? '')) ?: null)
                : ($existing?->disposal_recipient ?? ($ticket->procedure_type === 'pemutihan' ? $ticket->disposal_destination_or_notes : null));

            $generalNotes = array_key_exists('general_notes', $validated)
                ? (trim((string) ($validated['general_notes'] ?? '')) ?: null)
                : $existing?->general_notes;

            if (!empty($validated['reset_custom_details'])) {
                $locationOverride = null;
                $itemsSnapshot = null;
            } else {
                $locationOverride = array_key_exists('location_override', $validated)
                    ? (trim((string) ($validated['location_override'] ?? '')) ?: null)
                    : $existing?->location_override;

                if (array_key_exists('items_snapshot', $validated)) {
                    $itemsSnapshot = $validated['items_snapshot'] !== null
                        ? collect($validated['items_snapshot'])->map(fn ($row) => [
                            'inventory_code'   => trim((string) ($row['inventory_code'] ?? '-')) ?: '-',
                            'item_description' => trim((string) $row['item_description']),
                            'quantity'         => max(1, (int) $row['quantity']),
                            'unit_metric'      => trim((string) ($row['unit_metric'] ?? 'Unit')) ?: 'Unit',
                            'condition_status' => trim((string) ($row['condition_status'] ?? 'baik')) ?: 'baik',
                            'item_notes'       => trim((string) ($row['item_notes'] ?? '')) ?: null,
                        ])->values()->all()
                        : null;
                } else {
                    $itemsSnapshot = $existing?->items_snapshot;
                }
            }

            $bast = BastDocument::updateOrCreate(
                ['ticket_id' => $ticket->id],
                [
                    'bast_type'               => $ticket->procedure_type,
                    'handover_date'           => $handoverDate,
                    'executor_or_vendor_name' => $executor,
                    'is_executor_manual'      => $isExecutorManual,
                    'actual_cost'             => $actualCost ?? 0,
                    'work_details'            => $workDetails,
                    'result_status'           => $resultStatus,
                    'actual_salvage_value'    => $actualSalvageValue,
                    'disposal_recipient'      => $disposalRecipient,
                    'general_notes'           => $generalNotes,
                    'location_override'       => $locationOverride,
                    'items_snapshot'          => $itemsSnapshot,
                    'status'                  => 'pending_signature',
                    'created_by'              => $existing?->created_by ?? $user->id,
                    'updated_by'              => $user->id,
                ]
            );

            // Biaya riil disimpan sebagai Draf BAST dulu (tickets.actual_cost baru diisi final saat uploadScan() / signed_archived)
            $action = $existing ? 'BAST_UPDATED' : 'BAST_ISSUED';
            $actionVerb = $existing ? 'memperbarui' : 'menerbitkan';

            $this->audit->log([
                'module'      => $ticket->procedure_type,
                'record_id'   => $ticket->id,
                'user_id'     => $user->id,
                'role'        => $user->role,
                'action'      => $action,
                'description' => "{$user->name} {$actionVerb} Berita Acara ({$ticket->procedure_type}) untuk Tiket #{$ticket->id}.",
                'new_values'  => [
                    'bast_id'              => $bast->id,
                    'bast_type'            => $bast->bast_type,
                    'handover_date'        => $handoverDate,
                    'executor'             => $executor,
                    'actual_cost'          => $bast->actual_cost,
                    'result_status'        => $resultStatus,
                    'actual_salvage_value' => $actualSalvageValue,
                ],
            ], $request);

            return $bast;
        });

        return response()->json([
            'success' => true,
            'message' => $wasExisting ? 'Isi Berita Acara berhasil diperbarui.' : 'Berita Acara berhasil disimpan.',
            'data'    => $bast->load([
                'ticket.unit', 'ticket.targetUnit', 'ticket.room',
                'ticket.items', 'ticket.photos', 'ticket.purchaseOrders',
                'createdBy', 'updatedBy',
            ]),
        ], 201);
    }

    /**
     * GET /bast-documents/{ticket_id}/pdf
     */
    public function downloadPdf(Request $request, $ticket_id)
    {
        $ticket = Ticket::with([
            'unit', 'targetUnit', 'targetRoom', 'room', 'user', 'items', 'photos',
            'purchaseOrders.items', 'aspApprovalBy', 'kdApprovalBy', 'bastDocument',
        ])->findOrFail($ticket_id);

        if (!$this->canAccessTicket($ticket, $request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas mengunduh BAST unit ini.',
            ], 403);
        }

        $bast = $ticket->bastDocument;
        $expectedExecutor = $this->resolveBastExecutor($ticket);

        if (!$bast) {
            if (!in_array($ticket->status, ['approved', 'in_progress', 'completed', 'signed_archived'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'BAST belum tersedia karena tiket belum disetujui.',
                ], 404);
            }

            $activePoTotal = $ticket->purchaseOrders->where('po_status', '!=', 'rejected')->sum('grand_total');
            $bast = new BastDocument([
                'ticket_id'               => $ticket->id,
                'bast_type'               => $ticket->procedure_type,
                'handover_date'           => $ticket->completed_at?->toDateString() ?? now()->toDateString(),
                'executor_or_vendor_name' => $expectedExecutor,
                'is_executor_manual'      => false,
                'actual_cost'             => $ticket->procedure_type === 'pemutihan'
                    ? 0.0
                    : ($ticket->actual_cost ?? ($activePoTotal ?: $ticket->estimated_cost)),
                'work_details'            => $ticket->action_plan,
                'actual_salvage_value'    => $ticket->procedure_type === 'pemutihan' && $ticket->disposal_action === 'dijual' ? $ticket->estimated_salvage_value : null,
                'disposal_recipient'      => $ticket->procedure_type === 'pemutihan' ? $ticket->disposal_destination_or_notes : null,
                'general_notes'           => null,
                'status'                  => 'draft',
            ]);
        } elseif (!$bast->is_executor_manual && $bast->status !== 'signed_archived' && $bast->executor_or_vendor_name !== $expectedExecutor) {
            // Hanya sinkronkan pelaksana otomatis bila belum diisi manual oleh user dan belum diarsipkan
            $bast->executor_or_vendor_name = $expectedExecutor;
            if ($bast->exists) {
                $bast->save();
            }
        }

        $bastType = $bast->bast_type ?? $ticket->procedure_type;
        $bastTitle = $this->getBastTitle($bastType, $ticket);
        $signatories = $this->buildSignatories($ticket, $bast);
        $isInternalExecutor = BastDocument::isInternalExecutorName($bast->executor_or_vendor_name);

        $pdf = Pdf::loadView('pdf.bast_document_pdf', array_merge(
            compact('ticket', 'bast', 'bastTitle', 'isInternalExecutor'),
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
     * Mengarsipkan scan TTD basah dengan mengacu penuh pada data final Berita Acara (BA).
     */
    public function uploadScan(Request $request, $ticket_id)
    {
        $request->validate([
            'scan' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $ticket = Ticket::with(['unit', 'purchaseOrders'])->findOrFail($ticket_id);
        $user   = $request->user();

        if (!$this->canAccessTicket($ticket, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Anda tidak memiliki otoritas mengunggah scan BAST untuk unit ini.',
            ], 403);
        }

        $existing = BastDocument::where('ticket_id', $ticket->id)->first();
        if (!$existing) {
            return response()->json([
                'success' => false,
                'message' => 'Berita Acara harus diisi dan disimpan terlebih dahulu melalui menu Isi / Edit BA sebelum mengunggah berkas scan TTD.',
            ], 422);
        }

        if ($existing->status === 'signed_archived') {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen Berita Acara sudah diarsipkan dengan scan bertanda tangan basah dan terkunci permanen.',
            ], 422);
        }

        $path = $request->file('scan')->store('bast-scans', 'public');

        $bast = DB::transaction(function () use ($ticket, $user, $path, $request, $existing) {
            $handoverDate = $existing->handover_date?->toDateString() ?? now()->toDateString();
            $finalActualCost = $ticket->procedure_type === 'pemutihan'
                ? 0.0
                : (float) ($existing->actual_cost ?? 0);

            $existing->update([
                'actual_cost'        => $finalActualCost,
                'scan_document_path' => $path,
                'status'             => 'signed_archived',
                'updated_by'         => $user->id,
            ]);

            $ticket->update([
                'status'       => 'signed_archived',
                'completed_at' => $ticket->completed_at ?? now(),
                'completed_by' => $ticket->completed_by ?? $user->id,
                'actual_cost'  => $existing->actual_cost,
            ]);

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
                    'actual_cost'        => $existing->actual_cost,
                ],
            ], $request);

            return $existing->fresh();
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
            'kepsek'          => (int) $ticket->unit_id === (int) $user->unit_id
                || (int) $ticket->target_unit_id === (int) $user->unit_id
                || (int) $ticket->user_id === (int) $user->id,
            'dept_ygpkb'      => (int) $ticket->user_id === (int) $user->id,
            'asp_wilayah'     => $ticket->unit?->asp_territory === $user->asp_territory || (int) $ticket->user_id === (int) $user->id,
            'koordinator_ski' => $ticket->unit?->category === 'persekolahan',
            default           => true,
        };
    }

    private function getBastTitle(string $bastType, ?Ticket $ticket = null): string
    {
        return match ($bastType) {
            'pengadaan'    => 'BERITA ACARA SERAH TERIMA PENGADAAN',
            'perbaikan'    => 'BERITA ACARA HASIL PERBAIKAN',
            'pemeliharaan' => 'BERITA ACARA HASIL PEMELIHARAAN',
            'pemutihan'    => 'BERITA ACARA HASIL PEMUTIHAN',
            'mutasi'       => 'BERITA ACARA SERAH TERIMA MUTASI',
            default        => 'BERITA ACARA SERAH TERIMA',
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
            $customRecipient = $bast->disposal_recipient ?: $ticket->disposal_destination_or_notes;

            // Kategori A: DISUMBANGKAN / HIBAH
            if ($disposalAction === 'dialihkan_disumbangkan') {
                $recipientName = $customRecipient ?: '( Pihak / Lembaga Penerima Hibah )';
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
                $buyerName = $customRecipient ?: '( Pembeli / Penampung Lelang )';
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
        $isInternal = BastDocument::isInternalExecutorName($bast->executor_or_vendor_name);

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

    /**
     * Tentukan nama pelaksana BAST secara konsisten:
     * hanya memakai vendor eksternal jika ada override eksplisit atau PO aktif pada tiket;
     * selain itu selalu memakai 'Tim Internal Sarpras'.
     */
    private function resolveBastExecutor(Ticket $ticket, ?string $override = null): string
    {
        $trimmedOverride = is_string($override) ? trim($override) : '';
        if ($trimmedOverride !== '') {
            return $trimmedOverride;
        }

        $activePo = $ticket->purchaseOrders
            ->first(fn ($po) => $po->po_status !== 'rejected');

        $poVendor = trim((string) ($activePo?->vendor_name_snapshot ?? ''));
        return $poVendor !== '' ? $poVendor : 'Tim Internal Sarpras';
    }
}
