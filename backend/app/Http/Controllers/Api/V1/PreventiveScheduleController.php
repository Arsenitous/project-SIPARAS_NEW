<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PreventiveSchedule;
use App\Models\Room;
use App\Models\Ticket;
use App\Services\ApprovalRoutingService;
use App\Services\AuditLogService;
use App\Services\MovementNotificationService;
use App\Services\SloCalculationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PreventiveScheduleController extends Controller
{
    public function __construct(
        protected ApprovalRoutingService $routing,
        protected AuditLogService $audit,
        protected SloCalculationService $slo,
        protected MovementNotificationService $movementNotif,
    ) {}

    public function index(Request $request)
    {
        $user  = $request->user();
        $query = PreventiveSchedule::with([
            'unit',
            'room:id,unit_id,area_category,origin_location,name,floor_level',
            'defaultVendor',
        ]);

        // Role-based data isolation
        match ($user->role) {
            'kepsek', 'dept_ygpkb' => $query->where('unit_id', $user->unit_id),
            'asp_wilayah'          => $query->whereHas('unit', fn($q) => $q->where('asp_territory', $user->asp_territory)),
            'koordinator_ski'      => $query->whereHas('unit', fn($q) => $q->where('category', 'persekolahan')),
            default                => null,
        };

        if ($request->filled('unit_id') && $request->unit_id !== 'semua') {
            $query->where('unit_id', $request->unit_id);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function($sub) use ($q) {
                $sub->where('facility_name', 'like', "%{$q}%")
                    ->orWhere('location_name', 'like', "%{$q}%")
                    ->orWhere('inventory_code', 'like', "%{$q}%");
            });
        }

        $allSchedules = $query->orderBy('next_due_date', 'asc')->get();

        $today = Carbon::today();

        // Active ongoing tickets linked to preventive schedules
        $activeTickets = Ticket::whereNotNull('preventive_schedule_id')
            ->whereNotIn('status', ['completed', 'signed_archived', 'rejected'])
            ->get()
            ->keyBy('preventive_schedule_id');

        $safeCount    = 0;
        $dueCount     = 0;
        $overdueCount = 0;

        $processed = $allSchedules->map(function ($s) use ($today, $activeTickets, &$safeCount, &$dueCount, &$overdueCount) {
            $dueDate = Carbon::parse($s->next_due_date);
            $diffDays = (int) $today->diffInDays($dueDate, false);

            if ($diffDays < 0) {
                $statusIndicator = 'overdue';
                $overdueCount++;
            } elseif ($diffDays <= 30) {
                $statusIndicator = 'due';
                $dueCount++;
            } else {
                $statusIndicator = 'safe';
                $safeCount++;
            }

            $activeTicket = $activeTickets->get($s->id);

            return [
                'id'                 => $s->id,
                'unit_id'            => $s->unit_id,
                'unit'               => $s->unit,
                'room_id'            => $s->room_id,
                'is_custom_location' => (bool) $s->is_custom_location,
                'room'               => $s->room,
                'location_name'      => $s->location_name,
                'facility_name'     => $s->facility_name,
                'quantity'          => $s->quantity ?? 1,
                'unit_metric'       => $s->unit_metric ?? 'Unit',
                'estimated_cost'    => (float) ($s->estimated_cost ?? 0),
                'service_scope'     => $s->service_scope,
                'inventory_code'    => $s->inventory_code,
                'frequency_months'  => $s->frequency_months,
                'last_service_date' => $s->last_service_date ? $s->last_service_date->format('Y-m-d') : null,
                'next_due_date'     => $s->next_due_date ? $s->next_due_date->format('Y-m-d') : null,
                'default_vendor_id' => $s->default_vendor_id,
                'default_vendor'    => $s->defaultVendor,
                'is_active'         => $s->is_active,
                'days_remaining'    => $diffDays,
                'status_indicator'  => $statusIndicator,
                'active_ticket'     => $activeTicket ? [
                    'id'     => $activeTicket->id,
                    'status' => $activeTicket->status,
                    'title'  => $activeTicket->title,
                ] : null,
            ];
        });

        // Filter status jika dipilih
        if ($request->filled('status') && in_array($request->status, ['safe', 'due', 'overdue'])) {
            $filtered = $processed->where('status_indicator', $request->status)->values();
        } else {
            $filtered = $processed->values();
        }

        $totalProjectedCost = (float) $allSchedules->sum('estimated_cost');

        return response()->json([
            'success' => true,
            'data'    => $filtered,
            'summary' => [
                'total'                => $allSchedules->count(),
                'safe'                 => $safeCount,
                'due'                  => $dueCount,
                'overdue'              => $overdueCount,
                'total_projected_cost' => $totalProjectedCost,
            ]
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'unit_id'               => 'required|exists:units,id',
            'room_id'               => 'nullable|integer|exists:rooms,id',
            'is_custom_location'    => 'boolean',
            'location_name'         => 'nullable|string|max:150',
            'items'                 => 'nullable|array|min:1|max:50',
            'items.*.facility_name' => 'required_with:items|string|max:150',
            'items.*.quantity'      => 'required_with:items|integer|min:1',
            'items.*.unit_metric'   => 'nullable|string|max:30',
            'facility_name'         => 'required_without:items|string|max:150',
            'quantity'              => 'required_without:items|integer|min:1',
            'unit_metric'           => 'nullable|string|max:30',
            'estimated_cost'        => 'nullable|numeric|min:0',
            'service_scope'         => 'nullable|string|max:1000',
            'inventory_code'        => 'nullable|string|max:80',
            'frequency_months'      => 'required|integer|min:1|max:12',
            'last_service_date'     => 'required|date',
            'default_vendor_id'     => 'nullable|exists:vendors,id',
        ], [
            'frequency_months.required'           => 'Interval servis rutin wajib diisi.',
            'frequency_months.integer'            => 'Interval servis harus berupa angka bulat bulan.',
            'frequency_months.min'                => 'Interval servis minimal 1 bulan.',
            'frequency_months.max'                => 'Interval servis maksimal 12 bulan.',
            'items.*.facility_name.required_with' => 'Nama fasilitas/barang servis wajib diisi pada setiap baris.',
            'items.*.quantity.min'                => 'Jumlah unit (Qty) minimal 1 pada setiap baris.',
        ]);

        if ($user->role === 'asp_wilayah') {
            $targetUnit = \App\Models\Unit::findOrFail($request->unit_id);
            if ($targetUnit->asp_territory !== $user->asp_territory) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: Anda hanya dapat menambahkan jadwal untuk unit di wilayah kerja Anda.'
                ], 403);
            }
        }

        $loc = Room::resolveSelection(
            (int) $request->unit_id,
            $request->filled('room_id') ? (int) $request->room_id : null,
            $request->boolean('is_custom_location'),
            $request->input('location_name'),
        );

        $isBatch = $request->has('items') && is_array($request->input('items'));
        $itemRows = $isBatch
            ? $request->input('items')
            : [[
                'facility_name' => $request->facility_name,
                'quantity'      => $request->input('quantity', 1),
                'unit_metric'   => $request->input('unit_metric', 'Unit'),
            ]];

        $created = DB::transaction(function () use ($itemRows, $request, $loc, $user) {
            $list = [];
            foreach ($itemRows as $row) {
                $schedule = PreventiveSchedule::create([
                    'unit_id'            => $request->unit_id,
                    'room_id'            => $loc['room_id'],
                    'is_custom_location' => $loc['is_custom_location'],
                    'location_name'      => $loc['location_name'],
                    'facility_name'      => trim((string) $row['facility_name']),
                    'quantity'           => max(1, (int) ($row['quantity'] ?? 1)),
                    'unit_metric'        => !empty($row['unit_metric']) ? (string) $row['unit_metric'] : 'Unit',
                    'estimated_cost'     => max(0, (float) $request->input('estimated_cost', 0)),
                    'service_scope'      => $request->input('service_scope'),
                    'inventory_code'     => $request->input('inventory_code') ?: '-',
                    'frequency_months'   => (int) $request->frequency_months,
                    'last_service_date'  => $request->last_service_date,
                    'default_vendor_id'  => $request->default_vendor_id ?: null,
                    'is_active'          => true,
                ]);

                $this->audit->log([
                    'module'      => 'pemeliharaan',
                    'record_id'   => $schedule->id,
                    'user_id'     => $user->id,
                    'role'        => $user->role,
                    'action'      => 'CREATE_PREVENTIVE',
                    'description' => "{$user->name} mendaftarkan jadwal preventif: {$schedule->facility_name} di {$schedule->location_name}.",
                    'new_values'  => $schedule->toArray(),
                ], $request);

                $list[] = $schedule->fresh(['unit', 'room', 'defaultVendor']);
            }
            return $list;
        });

        if ($isBatch) {
            $count = count($created);
            return response()->json([
                'success'       => true,
                'message'       => "{$count} fasilitas servis preventif berhasil didaftarkan.",
                'created_count' => $count,
                'data'          => $created,
            ], 201);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jadwal servis preventif berhasil didaftarkan.',
            'data'    => $created[0],
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user     = $request->user();
        $schedule = PreventiveSchedule::findOrFail($id);

        $request->validate([
            'room_id'            => 'nullable|integer|exists:rooms,id',
            'is_custom_location' => 'boolean',
            'facility_name'      => 'required|string|max:150',
            'location_name'      => 'nullable|string|max:150',
            'quantity'           => 'required|integer|min:1',
            'unit_metric'        => 'nullable|string|max:30',
            'estimated_cost'     => 'nullable|numeric|min:0',
            'service_scope'      => 'nullable|string|max:1000',
            'inventory_code'     => 'nullable|string|max:80',
            'frequency_months'   => 'required|integer|min:1|max:12',
            'last_service_date'  => 'required|date',
            'default_vendor_id'  => 'nullable|exists:vendors,id',
        ], [
            'frequency_months.required' => 'Interval servis rutin wajib diisi.',
            'frequency_months.integer'  => 'Interval servis harus berupa angka bulat bulan.',
            'frequency_months.min'      => 'Interval servis minimal 1 bulan.',
            'frequency_months.max'      => 'Interval servis maksimal 12 bulan.',
        ]);

        if ($user->role === 'asp_wilayah') {
            $targetUnit = \App\Models\Unit::findOrFail($schedule->unit_id);
            if ($targetUnit->asp_territory !== $user->asp_territory) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: Jadwal ini di luar wilayah kerja Anda.'
                ], 403);
            }
        }

        $loc = Room::resolveSelection(
            (int) $schedule->unit_id,
            $request->filled('room_id') ? (int) $request->room_id : null,
            $request->boolean('is_custom_location'),
            $request->input('location_name'),
        );

        $old = $schedule->toArray();
        $schedule->update([
            'room_id'            => $loc['room_id'],
            'is_custom_location' => $loc['is_custom_location'],
            'facility_name'      => $request->facility_name,
            'location_name'      => $loc['location_name'],
            'quantity'           => max(1, (int) $request->input('quantity', 1)),
            'unit_metric'        => $request->input('unit_metric', 'Unit') ?: 'Unit',
            'estimated_cost'     => max(0, (float) $request->input('estimated_cost', 0)),
            'service_scope'      => $request->input('service_scope'),
            'inventory_code'     => $request->inventory_code ?: '-',
            'frequency_months'   => $request->frequency_months,
            'last_service_date'  => $request->last_service_date,
            'default_vendor_id'  => $request->default_vendor_id ?: null,
            'is_active'          => $request->boolean('is_active', true),
        ]);

        $this->audit->log([
            'module'      => 'pemeliharaan',
            'record_id'   => $schedule->id,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => 'UPDATE_PREVENTIVE',
            'description' => "{$user->name} memperbarui jadwal preventif: {$schedule->facility_name}.",
            'old_values'  => $old,
            'new_values'  => $schedule->toArray(),
        ], $request);

        return response()->json([
            'success' => true,
            'message' => 'Jadwal servis preventif berhasil diperbarui.',
            'data'    => $schedule->fresh(['unit', 'room', 'defaultVendor']),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user     = $request->user();
        $schedule = PreventiveSchedule::findOrFail($id);

        if ($user->role === 'asp_wilayah') {
            $targetUnit = \App\Models\Unit::findOrFail($schedule->unit_id);
            if ($targetUnit->asp_territory !== $user->asp_territory) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses Ditolak: Jadwal ini di luar wilayah kerja Anda.'
                ], 403);
            }
        }

        $schedule->delete();

        return response()->json([
            'success' => true,
            'message' => 'Jadwal servis preventif berhasil dihapus.',
        ]);
    }

    public function triggerService(Request $request, $id)
    {
        $user     = $request->user();
        $schedule = PreventiveSchedule::with('unit')->findOrFail($id);

        if ($user->role === 'koordinator_ski' && $schedule->unit?->category !== 'persekolahan') {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak: Koordinator SKI hanya berwenang untuk 12 unit persekolahan.',
            ], 403);
        }

        // Cek jika sudah ada tiket servis yang sedang berjalan
        $activeTicket = Ticket::where('preventive_schedule_id', $schedule->id)
            ->whereNotIn('status', ['completed', 'signed_archived', 'rejected'])
            ->first();

        if ($activeTicket) {
            return response()->json([
                'success' => false,
                'message' => "Fasilitas ini sudah memiliki tiket servis yang sedang aktif (#{$activeTicket->id}: {$activeTicket->title}).",
                'ticket_id' => $activeTicket->id,
            ], 422);
        }

        $routing = $this->routing->determine($user->role, 'pemeliharaan');
        $isOverdue = $schedule->next_due_date && Carbon::parse($schedule->next_due_date)->isPast();
        $qtyLabel = ($schedule->quantity && $schedule->quantity > 0) ? " ({$schedule->quantity} {$schedule->unit_metric})" : "";
        $actionPlan = $schedule->service_scope ?: "Pembersihan menyeluruh, pengecekan fungsi kerja komponen utama, dan servis perawatan berkala.";
        $estimatedCost = (float) ($schedule->estimated_cost ?? 0);

        $ticket = Ticket::create([
            'user_id'                => $user->id,
            'unit_id'                => $schedule->unit_id,
            'room_id'                => $schedule->room_id,
            'is_custom_location'     => (bool) $schedule->is_custom_location,
            'preventive_schedule_id' => $schedule->id,
            'location_name'          => $schedule->location_name,
            'specific_location'      => $schedule->location_name,
            'procedure_type'         => 'pemeliharaan',
            'routing_path'           => $routing['routing_path'],
            'status'                 => $routing['status'],
            'asp_approval_status'    => $routing['asp_approval_status'],
            'kd_approval_status'     => $routing['kd_approval_status'],
            'item_name'              => $schedule->facility_name,
            'inventory_code'         => $schedule->inventory_code ?: '-',
            'title'                  => "Servis Rutin Berkala — {$schedule->facility_name}{$qtyLabel}",
            'urgency_level'          => $isOverdue ? 'tinggi_darurat' : 'sedang',
            'problem_cause'          => "Jadwal servis preventif rutin ({$schedule->frequency_months} bulanan) telah jatuh tempo pada tanggal " . ($schedule->next_due_date ? Carbon::parse($schedule->next_due_date)->format('d M Y') : 'hari ini') . ". Perlu perawatan berkala untuk menjaga performa fasilitas.",
            'action_plan'            => $actionPlan,
            'estimated_cost'         => $estimatedCost,
        ]);

        // Inisialisasi target SLO tangan pertama & kirim notifikasi pergerakan
        if ($routing['routing_path'] === 'jalur_4_direct_kd') {
            $initialStageKey = 'direct_kd';
            $this->slo->startStage($ticket, 'direct_kd', $user->role, $user->id);
        } elseif ($routing['status'] === 'submitted_to_kd') {
            $initialStageKey = 'kd_approval';
            $this->slo->startStage($ticket, 'kd_approval', 'kd_sarpras');
        } else {
            $initialStageKey = 'asp_review';
            $this->slo->startStage($ticket, 'asp_review', 'asp_wilayah');
        }
        $this->movementNotif->notifySubmitted($ticket, $user);

        $this->audit->log([
            'module'      => 'pemeliharaan',
            'record_id'   => $ticket->id,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => 'TRIGGER_PREVENTIVE',
            'description' => "{$user->name} menerbitkan tiket servis preventif #{$ticket->id} untuk fasilitas {$schedule->facility_name}.",
            'new_values'  => array_merge($ticket->toArray(), [
                'status_from'   => null,
                'status_to'     => $ticket->status,
                'slo_stage_key' => $initialStageKey,
            ]),
        ], $request);

        return response()->json([
            'success'   => true,
            'message'   => "Tiket servis preventif #{$ticket->id} berhasil diterbitkan dan masuk antrean proses.",
            'ticket_id' => $ticket->id,
            'data'      => $ticket,
        ], 201);
    }
}
