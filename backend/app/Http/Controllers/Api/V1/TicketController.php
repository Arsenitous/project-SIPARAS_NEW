<?php

namespace App\Http\Controllers\Api\V1;

use App\Exports\TicketsReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Room;
use App\Models\Ticket;
use App\Models\TicketItem;
use App\Models\TicketPhoto;
use App\Services\ApprovalRoutingService;
use App\Services\AuditLogService;
use App\Services\MovementNotificationService;
use App\Services\SloCalculationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TicketController extends Controller
{
    public function __construct(
        protected ApprovalRoutingService $routing,
        protected AuditLogService $audit,
        protected SloCalculationService $slo,
        protected MovementNotificationService $movementNotif,
    ) {}

    /**
     * GET /tickets — Daftar tiket dengan isolasi berdasarkan role
     */
    public function index(Request $request)
    {
        $user  = $request->user();
        $query = Ticket::with([
            'unit',
            'room:id,unit_id,area_category,name,floor_level',
            'targetRoom:id,unit_id,area_category,name,floor_level',
            'user',
        ])->withCount(['purchaseOrders', 'bastDocument']);

        // Role-based data isolation
        match ($user->role) {
            'kepsek'          => $query->where('unit_id', $user->unit_id),
            'dept_ygpkb'      => $query->where('user_id', $user->id)->where('procedure_type', '!=', 'pemeliharaan'),
            'asp_wilayah'     => $query->whereHas('unit', fn($q) => $q->where('asp_territory', $user->asp_territory)),
            'koordinator_ski' => $query->whereHas('unit', fn($q) => $q->where('category', 'persekolahan')),
            default           => null, // kd_sarpras, admin, koordinator_utama, superadmin — lihat semua
        };

        // Filter opsional dari query params
        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->unit_id);
        }
        if ($request->filled('status')) {
            $statuses = array_filter(array_map('trim', explode(',', (string) $request->status)));
            if (count($statuses) > 1) {
                $query->whereIn('status', $statuses);
            } else {
                $query->where('status', $statuses[0]);
            }
        }
        if ($request->filled('procedure_type')) {
            $query->where('procedure_type', $request->procedure_type);
        }
        if ($request->filled('urgency_level')) {
            $query->where('urgency_level', $request->urgency_level);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $cleanId = ltrim(preg_replace('/^#0*/', '', $s), '0');
            $query->where(function ($q) use ($s, $cleanId) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('location_name', 'like', "%{$s}%")
                  ->orWhereHas('room', fn($rq) => $rq->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('unit', fn($uq) => $uq->where('name', 'like', "%{$s}%"));
                if (is_numeric($cleanId) && (int)$cleanId > 0) {
                    $q->orWhere('id', (int) $cleanId);
                }
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Sorting
        $sortBy  = $request->input('sort_by', 'created_at');
        $sortDir = $request->input('sort_dir', 'desc');
        $allowed = ['id', 'created_at', 'updated_at', 'status', 'urgency_level', 'title', 'procedure_type'];
        if (in_array($sortBy, $allowed)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        }

        $perPage = $request->input('per_page', 25);
        if ($perPage === 'all' || (int)$perPage > 500) {
            $perPage = 500;
        }
        $tickets = $query->paginate((int) $perPage);

        $tickets->getCollection()->transform(function ($ticket) use ($user) {
            $ticket->can_delete = $this->canUserDeleteTicket($ticket, $user);
            $this->slo->attachSloAttributes($ticket);
            return $ticket;
        });

        return response()->json([
            'success' => true,
            'message' => 'Daftar tiket',
            'data'    => $tickets->items(),
            'meta'    => [
                'current_page' => $tickets->currentPage(),
                'per_page'     => $tickets->perPage(),
                'total'        => $tickets->total(),
                'last_page'    => $tickets->lastPage(),
            ],
        ]);
    }

    /**
     * GET /tickets/export-excel — Ekspor daftar tiket ke Excel (.xlsx) dengan scoping role
     */
    public function exportExcel(Request $request)
    {
        $user  = $request->user();
        $query = Ticket::with(['unit', 'room', 'targetRoom', 'user', 'purchaseOrders']);

        // Role-based data isolation
        match ($user->role) {
            'kepsek'          => $query->where('unit_id', $user->unit_id),
            'dept_ygpkb'      => $query->where('user_id', $user->id)->where('procedure_type', '!=', 'pemeliharaan'),
            'asp_wilayah'     => $query->whereHas('unit', fn($q) => $q->where('asp_territory', $user->asp_territory)),
            'koordinator_ski' => $query->whereHas('unit', fn($q) => $q->where('category', 'persekolahan')),
            default           => null,
        };

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->unit_id);
        }
        if ($request->filled('status')) {
            $statuses = array_filter(array_map('trim', explode(',', (string) $request->status)));
            if (count($statuses) > 1) {
                $query->whereIn('status', $statuses);
            } else {
                $query->where('status', $statuses[0]);
            }
        }
        if ($request->filled('procedure_type') && $request->procedure_type !== 'semua') {
            $query->where('procedure_type', $request->procedure_type);
        }
        if ($request->filled('urgency_level')) {
            $query->where('urgency_level', $request->urgency_level);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $cleanId = ltrim(preg_replace('/^#0*/', '', $s), '0');
            $query->where(function ($q) use ($s, $cleanId) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('location_name', 'like', "%{$s}%")
                  ->orWhereHas('room', fn($rq) => $rq->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('unit', fn($uq) => $uq->where('name', 'like', "%{$s}%"));
                if (is_numeric($cleanId) && (int)$cleanId > 0) {
                    $q->orWhere('id', (int) $cleanId);
                }
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $query->orderBy('id', 'desc');

        $filename = 'Daftar_Tiket_SIPARAS_' . now()->format('Ymd_His') . '.xlsx';
        return TicketsReportExport::streamResponse(new TicketsReportExport([], $query), $filename);
    }

    /**
     * GET /tickets/{id} — Detail tiket
     */
    public function show(Request $request, $id)
    {
        $ticket = Ticket::with([
            'items', 'photos', 'purchaseOrders.vendor', 'purchaseOrders.items',
            'bastDocument', 'unit', 'room',
            'targetUnit', 'targetRoom', 'preventiveSchedule',
            'user', 'aspApprovalBy', 'kdApprovalBy',
            'sloStages.holderUser:id,name,role',
        ])->findOrFail($id);

        if ($request->user() && $request->user()->role === 'dept_ygpkb' && ((int) $ticket->user_id !== (int) $request->user()->id || $ticket->procedure_type === 'pemeliharaan')) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Akun Departemen YGPKB hanya dapat melihat tiket yang Anda ajukan sendiri.',
            ], 403);
        }

        if ($request->user() && $request->user()->role === 'koordinator_ski' && $ticket->unit?->category !== 'persekolahan') {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Koordinator SKI hanya berwenang mengakses data 12 unit persekolahan.',
            ], 403);
        }

        $ticket->can_delete = $this->canUserDeleteTicket($ticket, $request->user());
        $this->slo->attachSloAttributes($ticket);

        return response()->json([
            'success' => true,
            'data'    => $ticket,
        ]);
    }

    /**
     * GET /tickets/{id}/pdf — Download tiket sebagai PDF
     */
    public function downloadPdf($id)
    {
        $ticket = Ticket::with([
            'items', 'photos', 'unit', 'room',
            'targetUnit', 'targetRoom', 'preventiveSchedule',
            'user', 'aspApprovalBy', 'kdApprovalBy',
        ])->findOrFail($id);

        if (request()->user() && request()->user()->role === 'dept_ygpkb' && ((int) $ticket->user_id !== (int) request()->user()->id || $ticket->procedure_type === 'pemeliharaan')) {
            abort(403, 'Akses Ditolak: Akun Departemen YGPKB hanya dapat mengunduh tiket yang Anda ajukan sendiri.');
        }

        if (request()->user() && request()->user()->role === 'koordinator_ski' && $ticket->unit?->category !== 'persekolahan') {
            abort(403, 'Akses Ditolak: Koordinator SKI hanya berwenang mengakses data 12 unit persekolahan.');
        }

        $pdf = Pdf::loadView('pdf.ticket-detail', compact('ticket'))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isPhpEnabled', true);

        $filename = 'Tiket-SIPARAS-' . str_pad($ticket->id, 4, '0', STR_PAD_LEFT) . '-' . now()->format('Ymd') . '.pdf';

        return $pdf->download($filename);
    }


    /**
     * POST /tickets — Buat tiket baru
     */
    public function store(StoreTicketRequest $request)
    {
        $user    = $request->user();

        if ($user->role === 'dept_ygpkb' && $request->input('procedure_type') === 'pemeliharaan') {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Prosedur pemeliharaan rutin dikelola langsung oleh Divisi Sarpras.',
            ], 403);
        }

        // Pembatasan wilayah: ASP Wilayah hanya dapat membuat tiket untuk unit di wilayah kerjanya
        if ($user->role === 'asp_wilayah' && $request->filled('unit_id')) {
            $targetUnit = \App\Models\Unit::findOrFail($request->input('unit_id'));
            if ($targetUnit->asp_territory !== $user->asp_territory) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: ASP Wilayah hanya dapat membuat tiket untuk unit kerja di dalam wilayah kerjanya.',
                ], 403);
            }
        }

        $routing = $this->routing->determine($user->role, $request->procedure_type);

        // Resolusi pilihan ruangan (Terdaftar vs Di Luar Ruangan Terdaftar / Lain-lain)
        $locResolved = Room::resolveSelection(
            (int) $request->unit_id,
            $request->filled('room_id') ? (int) $request->room_id : null,
            $request->boolean('is_custom_location'),
            $request->input('location_name'),
        );
        $targetLocResolved = [
            'room_id'            => null,
            'is_custom_location' => false,
            'location_name'      => null,
        ];
        if ($request->procedure_type === 'mutasi') {
            $targetLocResolved = Room::resolveSelection(
                (int) $request->target_unit_id,
                $request->filled('target_room_id') ? (int) $request->target_room_id : null,
                $request->boolean('is_custom_target_location'),
                $request->input('target_location_name'),
                'target_room_id',
                'target_location_name',
                'Ruangan / Lokasi Tujuan',
            );
        }

        DB::beginTransaction();
        try {
            // 1. Hitung estimated_cost dari items (pengadaan) atau paksa 0 untuk pemutihan & mutasi
            $estimatedCost = $request->input('estimated_cost', 0);
            if ($request->procedure_type === 'pengadaan' && $request->has('items')) {
                $estimatedCost = collect($request->items)->sum(fn($item) =>
                    ($item['quantity'] ?? 1) * ($item['estimated_unit_price'] ?? 0)
                );
            } elseif (in_array($request->procedure_type, ['pemutihan', 'mutasi'])) {
                $estimatedCost = 0;
            }

            // 2. Buat tiket lalu mulai clock SLO tangan pertama (hand-off based)
            $submittedAt = now();
            $isDirectKdApproved = ($routing['kd_approval_status'] ?? null) === 'approved';

            $ticket = Ticket::create([
                'user_id'                       => $user->id,
                'unit_id'                        => $request->unit_id,
                'room_id'                        => $locResolved['room_id'],
                'is_custom_location'             => $locResolved['is_custom_location'],
                'preventive_schedule_id'         => $request->input('preventive_schedule_id') ?: null,
                'location_name'                  => $locResolved['location_name'],
                'procedure_type'                 => $request->procedure_type,
                'routing_path'                   => $routing['routing_path'],
                'status'                         => $routing['status'],
                'asp_approval_status'            => $routing['asp_approval_status'],
                'kd_approval_status'             => $routing['kd_approval_status'],
                'target_object_category'         => $request->input('target_object_category'),
                'specific_location'              => $request->input('specific_location'),
                'item_name'                      => $request->input('item_name'),
                'inventory_code'                 => $request->input('inventory_code', '-'),
                'target_unit_id'                 => $request->input('target_unit_id') ?: null,
                'target_room_id'                 => $targetLocResolved['room_id'],
                'is_custom_target_location'      => $targetLocResolved['is_custom_location'],
                'target_location_name'           => $targetLocResolved['location_name'],
                'disposal_action'                => $request->input('disposal_action'),
                'disposal_destination_or_notes'  => $request->input('disposal_destination_or_notes'),
                'estimated_salvage_value'        => ($request->procedure_type === 'pemutihan' && $request->input('disposal_action') === 'dijual')
                    ? (float) $request->input('estimated_salvage_value', 0)
                    : 0,
                'title'                          => $request->title,
                'urgency_level'                  => $request->urgency_level,
                'problem_cause'                  => $request->input('problem_cause'),
                'action_plan'                    => $request->input('action_plan'),
                'estimated_cost'                 => $estimatedCost,
                'submitted_at'                   => $submittedAt,
                'kd_decision_at'                 => $isDirectKdApproved ? $submittedAt : null,
            ]);

            if ($routing['routing_path'] === 'jalur_4_direct_kd') {
                $initialStageKey = 'direct_kd';
                $this->slo->startStage($ticket, 'direct_kd', $user->role, $user->id, $submittedAt);
            } elseif ($routing['status'] === 'submitted_to_kd') {
                $initialStageKey = 'kd_approval';
                $this->slo->startStage($ticket, 'kd_approval', 'kd_sarpras', null, $submittedAt);
            } else {
                $initialStageKey = 'asp_review';
                $this->slo->startStage($ticket, 'asp_review', 'asp_wilayah', null, $submittedAt);
            }

            // 3. Simpan items (pengadaan / mutasi)
            if ($request->has('items') && in_array($request->procedure_type, ['pengadaan', 'mutasi'])) {
                foreach ($request->items as $item) {
                    $subtotal = ($item['quantity'] ?? 1) * ($item['estimated_unit_price'] ?? 0);
                    TicketItem::create([
                        'ticket_id'             => $ticket->id,
                        'inventory_code'        => $item['inventory_code'] ?? '-',
                        'item_description'      => $item['item_description'],
                        'quantity'              => $item['quantity'] ?? 1,
                        'unit_metric'           => $item['unit_metric'] ?? 'Unit',
                        'condition_status'      => $item['condition_status'] ?? null,
                        'estimated_unit_price'  => $item['estimated_unit_price'] ?? 0,
                        'estimated_subtotal'    => $subtotal,
                        'item_notes'            => $item['item_notes'] ?? null,
                    ]);
                }
            }

            // 4. Simpan foto-foto
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $photo) {
                    $path = $photo->store('ticket-photos/'.$ticket->id, 'public');
                    TicketPhoto::create([
                        'ticket_id'    => $ticket->id,
                        'photo_type'   => 'photo_before',
                        'file_path'    => $path,
                        'file_size_kb' => (int) round($photo->getSize() / 1024),
                    ]);
                }
            }

            // 5. Catat ke audit_log & kirim notifikasi perpindahan tangan
            $this->audit->logTicketSubmit(
                $ticket->id,
                $ticket->procedure_type,
                $user,
                $request,
                $ticket->status,
                $initialStageKey,
                $ticket->problem_cause
            );
            $this->movementNotif->notifySubmitted($ticket, $user);

            DB::commit();

            $freshTicket = $ticket->fresh(['unit', 'room', 'targetUnit', 'targetRoom', 'items', 'photos', 'sloStages.holderUser:id,name,role']);
            $this->slo->attachSloAttributes($freshTicket);

            return response()->json([
                'success' => true,
                'message' => 'Tiket berhasil diajukan.',
                'data'    => $freshTicket,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan tiket: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /tickets/{id}/photos — Unggah foto lampiran tambahan (misal saat revisi atau update progres)
     */
    public function uploadPhotos(Request $request, $id)
    {
        $ticket = Ticket::with('unit')->findOrFail($id);
        $user   = $request->user();

        // Otorisasi hak akses upload foto
        $canUpload = match ($user->role) {
            'kepsek'               => (int) $ticket->unit_id === (int) $user->unit_id || (int) $ticket->user_id === (int) $user->id,
            'dept_ygpkb'           => (int) $ticket->user_id === (int) $user->id,
            'asp_wilayah'          => $ticket->unit?->asp_territory === $user->asp_territory || (int) $ticket->user_id === (int) $user->id,
            'superadmin', 'admin_sarpras', 'kd_sarpras' => true,
            default                => false,
        };

        if (!$canUpload) {
            return response()->json(['success' => false, 'message' => 'Akses Ditolak: Anda tidak berwenang mengunggah foto untuk tiket ini.'], 403);
        }

        $request->validate([
            'photos'   => 'nullable|array|max:5',
            'photos.*' => 'required|file|image|max:5120',
            'photo'    => 'nullable|file|image|max:5120',
        ]);

        $files = $request->file('photos', []);
        if (empty($files) && $request->hasFile('photo')) {
            $files = [$request->file('photo')];
        }

        if (empty($files)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada berkas foto yang diunggah.'], 422);
        }

        $photoType = $request->input('photo_type', 'photo_before');
        $isAfter = in_array($photoType, ['photo_after', 'photo_handover', 'sesudah', 'serah_terima']);

        if ($isAfter) {
            $canEditBastPhoto = match ($user->role) {
                'superadmin', 'admin_sarpras', 'kd_sarpras' => true,
                'asp_wilayah' => $ticket->unit?->asp_territory === $user->asp_territory || (int) $ticket->user_id === (int) $user->id,
                default       => false,
            };

            if (!$canEditBastPhoto) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: Foto hasil BAST hanya dapat diunggah melalui menu Detail / Edit Berita Acara oleh pengelola Sarpras.',
                ], 403);
            }

            if ($ticket->bastDocument?->status === 'signed_archived' || $ticket->status === 'signed_archived') {
                return response()->json([
                    'success' => false,
                    'message' => 'Foto dokumentasi Berita Acara tidak dapat ditambahkan karena BAST sudah diarsipkan dan terkunci permanen.',
                ], 422);
            }

            if (!in_array($ticket->status, ['approved', 'in_progress', 'completed'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Foto dokumentasi Berita Acara hanya dapat diunggah setelah tiket disetujui KD Sarpras.',
                ], 422);
            }
        }

        // Validasi kuota maks 5 foto per kategori (sebelum vs sesudah/BAST)
        $existingCount = TicketPhoto::where('ticket_id', $ticket->id)
            ->when($isAfter, function ($q) {
                $q->whereIn('photo_type', ['photo_after', 'photo_handover', 'sesudah', 'serah_terima']);
            }, function ($q) {
                $q->whereNotIn('photo_type', ['photo_after', 'photo_handover', 'sesudah', 'serah_terima']);
            })
            ->count();

        if ($existingCount + count($files) > 5) {
            $categoryName = $isAfter ? 'serah terima fisik (BAST)' : 'kondisi awal / usulan barang';
            return response()->json([
                'success' => false,
                'message' => "Maksimal 5 foto untuk kategori {$categoryName}. Saat ini sudah tersimpan {$existingCount} foto."
            ], 422);
        }

        $uploaded = [];
        foreach ($files as $photo) {
            $path = $photo->store('ticket-photos/'.$ticket->id, 'public');
            $p = TicketPhoto::create([
                'ticket_id'    => $ticket->id,
                'photo_type'   => $photoType,
                'file_path'    => $path,
                'file_size_kb' => (int) round($photo->getSize() / 1024),
                'caption'      => $request->input('caption'),
            ]);
            $uploaded[] = $p;
        }

        $this->audit->log([
            'module'      => $ticket->procedure_type,
            'record_id'   => $ticket->id,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => 'UPLOAD_PHOTO',
            'description' => "{$user->name} mengunggah " . count($uploaded) . " foto lampiran untuk tiket #{$ticket->id}.",
        ], $request);

        return response()->json([
            'success' => true,
            'message' => count($uploaded) . ' foto lampiran berhasil diunggah.',
            'data'    => $uploaded,
        ]);
    }

    /**
     * DELETE /tickets/{id}/photos/{photoId} — Hapus foto lampiran tiket
     */
    public function deletePhoto(Request $request, $id, $photoId)
    {
        $ticket = Ticket::with('unit')->findOrFail($id);
        $user   = $request->user();

        // Otorisasi: pemilik tiket (khususnya saat revisi atau draft) atau admin/ASP berwenang
        $canDelete = match ($user->role) {
            'kepsek'               => (int) $ticket->unit_id === (int) $user->unit_id || (int) $ticket->user_id === (int) $user->id,
            'dept_ygpkb'           => (int) $ticket->user_id === (int) $user->id,
            'asp_wilayah'          => $ticket->unit?->asp_territory === $user->asp_territory || (int) $ticket->user_id === (int) $user->id,
            'superadmin', 'admin_sarpras', 'kd_sarpras' => true,
            default                => false,
        };

        if (!$canDelete) {
            return response()->json(['success' => false, 'message' => 'Akses Ditolak: Anda tidak berwenang menghapus foto pada tiket ini.'], 403);
        }

        $photo = $ticket->photos()->findOrFail($photoId);
        $isAfter = in_array($photo->photo_type, ['photo_after', 'photo_handover', 'sesudah', 'serah_terima']);

        if ($isAfter) {
            $canDeleteBastPhoto = match ($user->role) {
                'superadmin', 'admin_sarpras', 'kd_sarpras' => true,
                'asp_wilayah' => $ticket->unit?->asp_territory === $user->asp_territory || (int) $ticket->user_id === (int) $user->id,
                default       => false,
            };

            if (!$canDeleteBastPhoto) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: Foto hasil BAST hanya dapat dihapus melalui menu Detail / Edit Berita Acara oleh pengelola Sarpras.',
                ], 403);
            }

            if ($ticket->bastDocument?->status === 'signed_archived' || $ticket->status === 'signed_archived') {
                return response()->json([
                    'success' => false,
                    'message' => 'Foto hasil BAST tidak dapat dihapus karena Berita Acara sudah diarsipkan dan terkunci permanen.',
                ], 422);
            }
        }

        // Hapus fisik berkas dari storage
        if (Storage::disk('public')->exists($photo->file_path)) {
            Storage::disk('public')->delete($photo->file_path);
        }

        $photo->delete();

        $this->audit->log([
            'module'      => $ticket->procedure_type,
            'record_id'   => $ticket->id,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => 'DELETE_PHOTO',
            'description' => "{$user->name} menghapus foto lampiran #{$photoId} dari tiket #{$ticket->id}.",
        ], $request);

        return response()->json([
            'success' => true,
            'message' => 'Foto lampiran berhasil dihapus.',
        ]);
    }

    /**
     * GET /tickets/{id}/photos/{photoId} — Stream lampiran foto tiket terautentikasi
     */
    public function showPhoto(Request $request, $id, $photoId)
    {
        $ticket = Ticket::with('unit')->findOrFail($id);
        $user   = $request->user();

        $canAccess = match ($user->role) {
            'kepsek'               => (int) $ticket->unit_id === (int) $user->unit_id
                || (int) $ticket->target_unit_id === (int) $user->unit_id
                || (int) $ticket->user_id === (int) $user->id,
            'dept_ygpkb'           => (int) $ticket->user_id === (int) $user->id,
            'asp_wilayah'          => $ticket->unit?->asp_territory === $user->asp_territory || (int) $ticket->user_id === (int) $user->id,
            'koordinator_ski'      => $ticket->unit?->category === 'persekolahan',
            default                => true,
        };

        if (!$canAccess) {
            return response()->json(['success' => false, 'message' => 'Akses Ditolak.'], 403);
        }

        $photo = $ticket->photos()->findOrFail($photoId);
        $disk  = Storage::disk('public');

        if (!$disk->exists($photo->file_path)) {
            return response()->json(['success' => false, 'message' => 'Berkas foto tidak ditemukan.'], 404);
        }

        return response()->file($disk->path($photo->file_path));
    }

    /**
     * PUT /tickets/{id}/revision — Submit revisi oleh pemohon (Mendukung full edit: parameter tiket & daftar items belanja/mutasi)
     */
    public function submitRevision(Request $request, $id)
    {
        $ticket = Ticket::with(['unit', 'items'])->findOrFail($id);
        $user   = $request->user();

        if ($ticket->status !== 'revision_required') {
            return response()->json(['success' => false, 'message' => 'Tiket tidak dalam status revisi.'], 422);
        }

        // Validasi kepemilikan pengajuan
        $canRevise = match ($user->role) {
            'kepsek'               => (int) $ticket->unit_id === (int) $user->unit_id || (int) $ticket->user_id === (int) $user->id,
            'dept_ygpkb'           => (int) $ticket->user_id === (int) $user->id,
            'asp_wilayah'          => (int) $ticket->user_id === (int) $user->id,
            default                => true,
        };
        if (!$canRevise) {
            return response()->json(['success' => false, 'message' => 'Akses Ditolak: Anda tidak berwenang merevisi tiket ini.'], 403);
        }

        $rules = [
            'title'                         => 'sometimes|string|max:200',
            'urgency_level'                 => 'sometimes|in:rendah,sedang,tinggi_darurat',
            'room_id'                       => 'sometimes|nullable|integer|exists:rooms,id',
            'is_custom_location'            => 'sometimes|boolean',
            'location_name'                 => 'sometimes|nullable|string|max:150',
            'specific_location'             => 'sometimes|nullable|string|max:255',
            'problem_cause'                 => 'sometimes|nullable|string|max:2000',
            'action_plan'                   => 'sometimes|nullable|string|max:2000',
            'estimated_cost'                => 'sometimes|nullable|numeric|min:0',
            'target_object_category'        => 'sometimes|nullable|in:fasilitas_ruangan,barang_inventaris',
            'item_name'                     => 'sometimes|nullable|string|max:150',
            'inventory_code'                => 'sometimes|nullable|string|max:80',
            'disposal_action'               => 'sometimes|nullable|in:dimusnahkan,dijual,dialihkan_disumbangkan',
            'disposal_destination_or_notes' => 'sometimes|nullable|string|max:1000',
            'estimated_salvage_value'       => 'sometimes|nullable|numeric|min:0',
            'target_unit_id'                => 'sometimes|nullable|exists:units,id',
            'target_room_id'                => 'sometimes|nullable|integer|exists:rooms,id',
            'is_custom_target_location'     => 'sometimes|boolean',
            'target_location_name'          => 'sometimes|nullable|string|max:150',
        ];

        // Validasi daftar item belanja / mutasi hanya jika prosedur mendukung dan item disertakan
        $isItemProcedure = in_array($ticket->procedure_type, ['pengadaan', 'mutasi']);
        if ($isItemProcedure && $request->has('items') && is_array($request->input('items'))) {
            $rules['items']                        = 'nullable|array';
            $rules['items.*.item_description']     = 'required_with:items|string|max:255';
            $rules['items.*.quantity']             = 'required_with:items|integer|min:1';
            $rules['items.*.unit_metric']          = 'nullable|string|max:30';
            $rules['items.*.estimated_unit_price'] = 'nullable|numeric|min:0';
            $rules['items.*.estimated_subtotal']   = 'nullable|numeric|min:0';
            $rules['items.*.condition_status']     = 'nullable|string|max:50';
            $rules['items.*.inventory_code']       = 'nullable|string|max:80';
            $rules['items.*.item_notes']           = 'nullable|string|max:255';
        }

        $request->validate($rules);

        if ($ticket->procedure_type === 'mutasi' && $request->filled('target_unit_id')) {
            if ((int) $request->input('target_unit_id') === (int) $ticket->unit_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unit tujuan mutasi tidak boleh sama dengan unit asal.',
                ], 422);
            }
        }

        // Tentukan antrean tujuan setelah revisi
        $returnToKd = in_array($ticket->routing_path, ['jalur_2_kantor_pusat', 'jalur_3_temuan_asp'])
            || in_array($ticket->asp_approval_status, ['approved', 'bypass'])
            || $ticket->kd_approval_status === 'revision_required';

        DB::beginTransaction();
        try {
            $old = $ticket->only([
                'title', 'urgency_level', 'location_name', 'specific_location',
                'problem_cause', 'action_plan', 'estimated_cost', 'status',
                'target_object_category', 'item_name', 'inventory_code',
                'target_unit_id', 'target_room_id', 'target_location_name',
                'disposal_action', 'disposal_destination_or_notes', 'estimated_salvage_value'
            ]);

            $scalarFields = [
                'title', 'urgency_level', 'location_name', 'specific_location',
                'problem_cause', 'action_plan', 'target_object_category',
                'item_name', 'inventory_code', 'disposal_action',
                'disposal_destination_or_notes', 'estimated_salvage_value',
                'target_unit_id', 'target_location_name'
            ];
            $updates = [];
            foreach ($scalarFields as $field) {
                if ($request->has($field)) {
                    $updates[$field] = $request->input($field);
                }
            }

            // Sinkronisasi ruangan asal jika dikirim dalam payload revisi
            if ($request->hasAny(['room_id', 'is_custom_location', 'location_name'])) {
                $isCustomLoc = $request->has('is_custom_location')
                    ? $request->boolean('is_custom_location')
                    : (bool) $ticket->is_custom_location;
                $roomIdInput = $request->has('room_id')
                    ? ($request->filled('room_id') ? (int) $request->input('room_id') : null)
                    : ($isCustomLoc ? null : $ticket->room_id);
                $locNameInput = $request->has('location_name')
                    ? $request->input('location_name')
                    : $ticket->location_name;

                $locRes = Room::resolveSelection(
                    (int) $ticket->unit_id,
                    $roomIdInput,
                    $isCustomLoc,
                    $locNameInput,
                );
                $updates['room_id']            = $locRes['room_id'];
                $updates['is_custom_location'] = $locRes['is_custom_location'];
                $updates['location_name']      = $locRes['location_name'];
            }

            // Sinkronisasi ruangan tujuan (khusus Mutasi) jika dikirim dalam revisi
            if ($ticket->procedure_type === 'mutasi' && $request->hasAny(['target_unit_id', 'target_room_id', 'is_custom_target_location', 'target_location_name'])) {
                $effectiveTargetUnit = (int) ($updates['target_unit_id'] ?? $ticket->target_unit_id);
                $isCustomTargetLoc = $request->has('is_custom_target_location')
                    ? $request->boolean('is_custom_target_location')
                    : (bool) $ticket->is_custom_target_location;
                $targetRoomIdInput = $request->has('target_room_id')
                    ? ($request->filled('target_room_id') ? (int) $request->input('target_room_id') : null)
                    : ($isCustomTargetLoc ? null : $ticket->target_room_id);
                $targetLocNameInput = $request->has('target_location_name')
                    ? $request->input('target_location_name')
                    : $ticket->target_location_name;

                $targetRes = Room::resolveSelection(
                    $effectiveTargetUnit,
                    $targetRoomIdInput,
                    $isCustomTargetLoc,
                    $targetLocNameInput,
                    'target_room_id',
                    'target_location_name',
                    'Ruangan / Lokasi Tujuan',
                );
                $updates['target_room_id']            = $targetRes['room_id'];
                $updates['is_custom_target_location'] = $targetRes['is_custom_location'];
                $updates['target_location_name']      = $targetRes['location_name'];
            }

            // Aturan Pemutihan: Nilai sisa hanya relevan jika tindakan dijual/dilelang
            if ($ticket->procedure_type === 'pemutihan') {
                $effectiveAction = $updates['disposal_action'] ?? $ticket->disposal_action;
                if ($effectiveAction !== 'dijual') {
                    $updates['estimated_salvage_value'] = 0;
                }
            }

            // Sinkronisasi daftar item belanja/mutasi jika disediakan
            if ($request->has('items') && in_array($ticket->procedure_type, ['pengadaan', 'mutasi'])) {
                TicketItem::where('ticket_id', $ticket->id)->delete();

                $itemsInput = $request->input('items', []);
                $computedTotal = 0;

                foreach ($itemsInput as $item) {
                    $qty = max(1, (int) ($item['quantity'] ?? 1));
                    $price = max(0, (float) ($item['estimated_unit_price'] ?? 0));
                    $subtotal = $qty * $price;
                    $computedTotal += $subtotal;

                    TicketItem::create([
                        'ticket_id'            => $ticket->id,
                        'inventory_code'       => $item['inventory_code'] ?? '-',
                        'item_description'     => $item['item_description'] ?? 'Barang',
                        'quantity'             => $qty,
                        'unit_metric'          => $item['unit_metric'] ?? 'Unit',
                        'condition_status'     => $item['condition_status'] ?? null,
                        'estimated_unit_price' => $price,
                        'estimated_subtotal'   => $subtotal,
                        'item_notes'           => $item['item_notes'] ?? null,
                    ]);
                }

                if ($ticket->procedure_type === 'pengadaan') {
                    $updates['estimated_cost'] = $computedTotal;
                } elseif (in_array($ticket->procedure_type, ['pemutihan', 'mutasi'])) {
                    $updates['estimated_cost'] = 0;
                } elseif ($request->has('estimated_cost')) {
                    $updates['estimated_cost'] = $request->input('estimated_cost');
                }
            } elseif (in_array($ticket->procedure_type, ['pemutihan', 'mutasi'])) {
                $updates['estimated_cost'] = 0;
            } elseif ($request->has('estimated_cost')) {
                $updates['estimated_cost'] = $request->input('estimated_cost');
            }

            // Kembalikan ke antrean pemeriksa yang meminta revisi
            if ($returnToKd) {
                $updates['status']             = 'submitted_to_kd';
                $updates['kd_approval_status'] = 'pending';
            } else {
                $updates['status']              = 'submitted_to_asp';
                $updates['asp_approval_status'] = 'pending';
            }

            $ticket->update($updates);
            $ticket->refresh();

            // Tutup clock revisi pemohon, lalu mulai clock baru untuk tangan penerima (ASP atau KD)
            $revisionOutcome = $this->slo->closeCurrentStage($ticket, 'resubmitted', false);
            if ($returnToKd) {
                $this->slo->startStage($ticket, 'kd_approval', 'kd_sarpras');
            } else {
                $this->slo->startStage($ticket, 'asp_review', 'asp_wilayah');
            }

            $newAuditValues = array_merge(
                $ticket->only(['title', 'problem_cause', 'estimated_cost', 'status', 'urgency_level']),
                [
                    'status_from'   => 'revision_required',
                    'status_to'     => $updates['status'],
                    'slo_outcome'   => $revisionOutcome,
                    'slo_stage_key' => 'applicant_revision',
                ]
            );

            $this->audit->log([
                'module'      => $ticket->procedure_type,
                'record_id'   => $ticket->id,
                'user_id'     => $user->id,
                'role'        => $user->role,
                'action'      => 'REVISE',
                'description' => "{$user->name} mengirimkan revisi tiket #{$ticket->id}.",
                'old_values'  => $old,
                'new_values'  => $newAuditValues,
            ], $request);

            $this->movementNotif->notifyRevisionResubmitted($ticket, $user, $returnToKd);

            DB::commit();

            $freshTicket = $ticket->fresh(['unit', 'room', 'targetUnit', 'targetRoom', 'user', 'items', 'photos', 'aspApprovalBy', 'kdApprovalBy', 'sloStages.holderUser:id,name,role']);
            $this->slo->attachSloAttributes($freshTicket);

            return response()->json([
                'success' => true,
                'message' => 'Revisi tiket berhasil disimpan dan diajukan kembali.',
                'data'    => $freshTicket,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan revisi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /tickets/{id}/review-asp — ASP melakukan review
     */
    public function reviewAsp(Request $request, $id)
    {
        $request->validate([
            'decision' => 'required|in:approved,revision_required,rejected',
            'notes'    => 'required_if:decision,revision_required,rejected|nullable|string|max:500',
        ], [
            'notes.required_if' => 'Alasan / catatan wajib diisi saat meminta revisi atau menolak tiket.',
        ]);

        $ticket    = Ticket::with(['unit', 'user'])->findOrFail($id);
        $user      = $request->user();
        $oldStatus = $ticket->status;

        if ($user->asp_territory && $ticket->unit && $ticket->unit->asp_territory !== $user->asp_territory) {
            return response()->json(['success' => false, 'message' => 'Akses Ditolak: Tiket ini di luar wilayah kerja ASP Anda.'], 403);
        }

        if (!in_array($ticket->status, ['submitted_to_asp'])) {
            return response()->json(['success' => false, 'message' => 'Tiket tidak dalam antrean review ASP.'], 422);
        }

        $decision  = $request->decision;
        $newStatus = match ($decision) {
            'approved'          => 'submitted_to_kd',
            'revision_required' => 'revision_required',
            'rejected'          => 'rejected',
        };

        $ticket->update([
            'asp_approval_status' => $decision,
            'asp_approval_by'     => $user->id,
            'asp_approval_at'     => now(),
            'asp_notes'           => $request->notes,
            'status'              => $newStatus,
        ]);

        // Perpindahan tangan SLO & notifikasi pergerakan
        $aspStageOutcome = $this->slo->closeCurrentStage($ticket, $decision, $decision === 'rejected', false);
        if ($decision === 'approved') {
            $this->slo->startStage($ticket, 'kd_approval', 'kd_sarpras');
            $this->movementNotif->notifyHandoffToKd($ticket, $user);
        } elseif ($decision === 'revision_required') {
            $holderRole = $ticket->user?->role ?? ($ticket->routing_path === 'jalur_2_kantor_pusat' ? 'dept_ygpkb' : 'kepsek');
            $this->slo->startStage($ticket, 'applicant_revision', $holderRole, $ticket->user_id);
            $this->movementNotif->notifyReturnedForRevision($ticket, $user, $request->notes, $oldStatus);
        } elseif ($decision === 'rejected') {
            $this->movementNotif->notifyFinalDecision($ticket, $user, 'rejected', $request->notes);
        }

        $this->audit->logAspReview(
            $ticket->id,
            $decision,
            $oldStatus,
            $newStatus,
            $user,
            $request,
            $ticket->procedure_type,
            $request->notes,
            $aspStageOutcome,
            'asp_review'
        );

        $freshTicket = $ticket->fresh(['unit', 'room', 'targetUnit', 'targetRoom', 'user', 'aspApprovalBy', 'kdApprovalBy', 'sloStages.holderUser:id,name,role']);
        $this->slo->attachSloAttributes($freshTicket);

        return response()->json(['success' => true, 'message' => 'Review ASP berhasil disimpan.', 'data' => $freshTicket]);
    }

    /**
     * POST /tickets/{id}/approval-kd — KD melakukan approval
     */
    public function approvalKd(Request $request, $id)
    {
        $request->validate([
            'decision' => 'required|in:approved,revision_required,rejected',
            'notes'    => 'required_if:decision,revision_required,rejected|nullable|string|max:500',
        ], [
            'notes.required_if' => 'Alasan / catatan wajib diisi saat meminta revisi atau menolak tiket.',
        ]);

        $ticket    = Ticket::with(['unit', 'user'])->findOrFail($id);
        $user      = $request->user();
        $oldStatus = $ticket->status;

        if (!in_array($ticket->status, ['submitted_to_kd'])) {
            return response()->json(['success' => false, 'message' => 'Tiket tidak dalam antrean approval KD.'], 422);
        }

        $decision  = $request->decision;
        $newStatus = match ($decision) {
            'approved'          => 'approved',
            'revision_required' => 'revision_required',
            'rejected'          => 'rejected',
        };

        $ticket->update([
            'kd_approval_status' => $decision,
            'kd_approval_by'     => $user->id,
            'kd_approval_at'     => now(),
            'kd_notes'           => $request->notes,
            'status'             => $newStatus,
        ]);

        // Perpindahan tangan SLO & notifikasi pergerakan
        $isFinal = in_array($decision, ['approved', 'rejected'], true);
        $kdStageOutcome = $this->slo->closeCurrentStage($ticket, $decision, $isFinal, $isFinal);

        if ($decision === 'revision_required') {
            $holderRole = $ticket->user?->role ?? match ($ticket->routing_path) {
                'jalur_2_kantor_pusat' => 'dept_ygpkb',
                'jalur_3_temuan_asp'   => 'asp_wilayah',
                default                => 'kepsek',
            };
            $this->slo->startStage($ticket, 'applicant_revision', $holderRole, $ticket->user_id);
            $this->movementNotif->notifyReturnedForRevision($ticket, $user, $request->notes, $oldStatus);
        } elseif ($isFinal) {
            $this->movementNotif->notifyFinalDecision($ticket, $user, $decision, $request->notes);
        }

        $this->audit->logKdApproval(
            $ticket->id,
            $decision,
            $oldStatus,
            $newStatus,
            $user,
            $request,
            $ticket->procedure_type,
            $request->notes,
            $kdStageOutcome,
            'kd_approval'
        );

        $freshTicket = $ticket->fresh(['unit', 'room', 'targetUnit', 'targetRoom', 'user', 'aspApprovalBy', 'kdApprovalBy', 'sloStages.holderUser:id,name,role']);
        $this->slo->attachSloAttributes($freshTicket);

        return response()->json(['success' => true, 'message' => 'Approval KD berhasil disimpan.', 'data' => $freshTicket]);
    }

    /**
     * DELETE /tickets/{id} — Hapus tiket sesuai alur/prosedur SIPARAS
     */
    public function destroy(Request $request, $id)
    {
        $ticket = Ticket::with(['purchaseOrders', 'bastDocument'])->findOrFail($id);
        $user   = $request->user();

        // 1. Cek ketergantungan dokumen hilir (PO & BAST)
        if ($ticket->purchaseOrders && $ticket->purchaseOrders->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket tidak dapat dihapus karena sudah memiliki dokumen Purchase Order (PO) terkait.',
            ], 422);
        }

        if ($ticket->bastDocument) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket tidak dapat dihapus karena sudah memiliki Berita Acara Serah Terima (BAST).',
            ], 422);
        }

        if (in_array($ticket->status, ['completed', 'signed_archived'])) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket tidak dapat dihapus karena sudah berstatus selesai atau diarsipkan.',
            ], 422);
        }

        // 2. Evaluasi izin hapus berdasarkan role dan alur approval
        $canDelete = false;
        $errorMessage = 'Anda tidak memiliki wewenang untuk menghapus tiket ini.';

        if (in_array($user->role, ['superadmin', 'admin_sarpras'])) {
            $canDelete = true;
        } elseif ($user->role === 'kepsek') {
            $isOwner = ((int)$ticket->unit_id === (int)$user->unit_id) || ((int)$ticket->user_id === (int)$user->id);
            if (!$isOwner) {
                $errorMessage = 'Anda hanya dapat menghapus tiket yang berasal dari unit sekolah Anda.';
            } elseif ($ticket->status !== 'submitted_to_asp' || $ticket->asp_approval_status !== 'pending') {
                $errorMessage = 'Tiket tidak dapat dihapus oleh Kepsek karena sudah diteruskan ke KD Sarpras atau sudah selesai direviu ASP.';
            } else {
                $canDelete = true;
            }
        } elseif ($user->role === 'dept_ygpkb') {
            $isOwner = (int)$ticket->user_id === (int)$user->id;
            if (!$isOwner) {
                $errorMessage = 'Anda hanya dapat menghapus tiket yang Anda ajukan sendiri.';
            } elseif ($ticket->kd_approval_status === 'pending' && in_array($ticket->status, ['submitted_to_kd', 'submitted_to_asp'])) {
                $canDelete = true;
            } else {
                $errorMessage = 'Tiket tidak dapat dihapus karena KD Sarpras sudah mereviu tiket ini.';
            }
        } elseif ($user->role === 'asp_wilayah') {
            $isCreator = ((int)$ticket->user_id === (int)$user->id) || ($ticket->routing_path === 'jalur_3_temuan_asp');
            if (!$isCreator) {
                $errorMessage = 'ASP Wilayah hanya dapat menghapus tiket temuan lapangan yang diajukan sendiri.';
            } elseif ($ticket->kd_approval_status === 'pending' && $ticket->status === 'submitted_to_kd') {
                $canDelete = true;
            } else {
                $errorMessage = 'Tiket tidak dapat dihapus karena KD Sarpras sudah mereviu tiket ini.';
            }
        } elseif ($user->role === 'kd_sarpras') {
            $isCreator = ((int)$ticket->user_id === (int)$user->id);
            if ($isCreator && in_array($ticket->status, ['submitted_to_kd', 'submitted_to_asp']) && $ticket->kd_approval_status === 'pending') {
                $canDelete = true;
            } else {
                $errorMessage = 'KD Sarpras bertindak sebagai pejabat penyetuju (Approver). Tiket yang sudah diajukan oleh pemohon tidak boleh dihapus, melainkan harus diputuskan melalui opsi Setujui, Tolak, atau Minta Revisi.';
            }
        }

        if (!$canDelete) {
            return response()->json([
                'success' => false,
                'message' => $errorMessage,
            ], 403);
        }

        // 3. Eksekusi penghapusan tiket
        DB::beginTransaction();
        try {
            // Catat log audit sebelum tiket dihapus
            $this->audit->log([
                'module'      => $ticket->procedure_type,
                'record_id'   => $ticket->id,
                'user_id'     => $user->id,
                'role'        => $user->role,
                'action'      => 'DELETE',
                'description' => "{$user->name} ({$user->role}) menghapus tiket #{$ticket->id}: {$ticket->title}.",
                'old_values'  => [
                    'id'                  => $ticket->id,
                    'title'               => $ticket->title,
                    'procedure_type'      => $ticket->procedure_type,
                    'routing_path'        => $ticket->routing_path,
                    'status'              => $ticket->status,
                    'asp_approval_status' => $ticket->asp_approval_status,
                    'kd_approval_status'  => $ticket->kd_approval_status,
                ],
            ], $request);

            // Hapus file fisik dari storage
            Storage::disk('public')->deleteDirectory('ticket-photos/' . $ticket->id);

            // Hapus items dan photos
            $ticket->photos()->delete();
            $ticket->items()->delete();

            // Hapus tiket
            $ticket->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Tiket #' . str_pad($id, 4, '0', STR_PAD_LEFT) . ' berhasil dihapus.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus tiket: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper evaluasi apakah user saat ini dapat menghapus tiket sesuai alur/prosedur
     */
    public function canUserDeleteTicket(Ticket $ticket, $user): bool
    {
        if (!$user) {
            return false;
        }

        // Cek jika ada PO
        $hasPo = isset($ticket->purchase_orders_count)
            ? (int)$ticket->purchase_orders_count > 0
            : ($ticket->purchaseOrders && $ticket->purchaseOrders->count() > 0);
        if ($hasPo) {
            return false;
        }

        // Cek jika ada BAST
        $hasBast = isset($ticket->bast_document_count)
            ? (int)$ticket->bast_document_count > 0
            : (bool)$ticket->bastDocument;
        if ($hasBast) {
            return false;
        }

        // Cek status akhir
        if (in_array($ticket->status, ['completed', 'signed_archived'])) {
            return false;
        }

        $role = $user->role;

        if (in_array($role, ['superadmin', 'admin_sarpras'])) {
            return true;
        }

        if ($role === 'kepsek') {
            $isOwner = ((int)$ticket->unit_id === (int)$user->unit_id) || ((int)$ticket->user_id === (int)$user->id);
            if (!$isOwner) return false;

            // Kepsek hanya boleh hapus selama tiket masih di tahap awal belum direviu ASP
            // Begitu sudah sampai ke KD Sarpras atau sudah selesai direviu ASP, Kepsek tidak boleh hapus
            return $ticket->status === 'submitted_to_asp' && $ticket->asp_approval_status === 'pending';
        }

        if ($role === 'dept_ygpkb') {
            $isOwner = (int)$ticket->user_id === (int)$user->id;
            if (!$isOwner) return false;

            return $ticket->kd_approval_status === 'pending' && in_array($ticket->status, ['submitted_to_kd', 'submitted_to_asp']);
        }

        if ($role === 'asp_wilayah') {
            $isCreator = ((int)$ticket->user_id === (int)$user->id) || ($ticket->routing_path === 'jalur_3_temuan_asp');
            if (!$isCreator) return false;

            return $ticket->kd_approval_status === 'pending' && $ticket->status === 'submitted_to_kd';
        }

        if ($role === 'kd_sarpras') {
            $isCreator = ((int)$ticket->user_id === (int)$user->id);
            return $isCreator && in_array($ticket->status, ['submitted_to_kd', 'submitted_to_asp']) && $ticket->kd_approval_status === 'pending';
        }

        return false;
    }
}
