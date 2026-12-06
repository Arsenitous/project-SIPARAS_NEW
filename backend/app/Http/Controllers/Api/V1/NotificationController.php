<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PreventiveSchedule;
use App\Models\Ticket;
use App\Models\UserNotification;
use App\Services\SloCalculationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    protected const ROLE_LABELS = [
        'superadmin'        => 'Super Admin',
        'kepsek'            => 'Kepala Sekolah',
        'dept_ygpkb'        => 'Dept. YGPKB',
        'asp_wilayah'       => 'ASP Wilayah',
        'kd_sarpras'        => 'KD Sarpras',
        'admin_sarpras'     => 'Admin Sarpras',
        'koordinator_ski'   => 'Koordinator SKI',
        'koordinator_utama' => 'Koordinator Utama',
    ];

    public function __construct(
        protected SloCalculationService $slo,
    ) {}

    /**
     * GET /api/v1/notifications
     * Daftar notifikasi inbox gaya Gmail 100% dari tabel persisten user_notifications.
     * Antrean kerja aktif (badge merah Sidebar) dihitung terpisah agar tidak hilang saat notifikasi dihapus.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $filter = $request->query('filter', 'all'); // 'all' | 'unseen'
        $search = trim((string) $request->query('search', ''));
        $limit = min(100, max(10, (int) $request->query('limit', 50)));

        $baseQuery = UserNotification::where('user_id', $user->id);

        if ($user->role === 'dept_ygpkb') {
            $ownScope = function ($q) use ($user) {
                $q->whereNull('ticket_id')
                  ->orWhereHas('ticket', fn ($tq) => $tq->where('user_id', $user->id)->where('procedure_type', '!=', 'pemeliharaan'));
            };
            $baseQuery->where($ownScope);
        }

        $totalNotifications = (clone $baseQuery)->count();
        $newCount = (clone $baseQuery)->where('is_seen', false)->count();

        $listQuery = (clone $baseQuery)->with('actor:id,name,role');

        if ($filter === 'unseen') {
            $listQuery->where('is_seen', false);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $listQuery->where(function ($q) use ($like) {
                $q->where('ticket_code', 'like', $like)
                    ->orWhere('ticket_title', 'like', $like)
                    ->orWhere('actor_name', 'like', $like)
                    ->orWhere('action_summary', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('message', 'like', $like)
                    ->orWhere('movement_notes', 'like', $like);
            });
        }

        $notifications = $listQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $ticketIds = $notifications->pluck('ticket_id')->filter()->unique()->values()->all();
        $tickets = empty($ticketIds)
            ? collect()
            : Ticket::with('unit:id,name')->whereIn('id', $ticketIds)->get()->keyBy('id');

        $items = $notifications->map(function (UserNotification $mv) use ($tickets) {
            $relTicket = $mv->ticket_id ? $tickets->get($mv->ticket_id) : null;
            $sloLabel = $mv->slo_snapshot_label;
            $effectiveSeverity = $mv->severity;

            if ($relTicket && in_array($relTicket->status, SloCalculationService::ACTIVE_TICKET_STATUSES, true)) {
                $snap = $this->slo->getSloSnapshot($relTicket);
                if ($snap['compact_label'] !== '—') {
                    $sloLabel = $snap['realtime_status'] === 'breached'
                        ? $snap['compact_label']
                        : ($relTicket->status === 'revision_required' ? $snap['compact_label'] : "Sisa {$snap['compact_label']}");
                }
                if ($snap['realtime_status'] === 'breached') {
                    $effectiveSeverity = 'danger';
                }
            }

            $actorName = $mv->actor_name ?: ($mv->actor?->name ?? 'Sistem');
            $actorRole = $mv->actor_role ?: ($mv->actor?->role ?? '');
            $ticketCode = $mv->ticket_code ?: ($relTicket ? ('#' . str_pad((string) $relTicket->id, 4, '0', STR_PAD_LEFT)) : null);
            $ticketTitle = $mv->ticket_title;
            if (!$ticketTitle && $relTicket) {
                $unitSuffix = $relTicket->unit?->name ? " ({$relTicket->unit->name})" : '';
                $ticketTitle = "{$relTicket->title}{$unitSuffix}";
            }

            return [
                'id'                 => $mv->id,
                'notification_id'    => $mv->id,
                'ticket_id'          => $mv->ticket_id,
                'ticket_code'        => $ticketCode,
                'ticket_title'       => $ticketTitle,
                'actor_id'           => $mv->actor_id,
                'actor_name'         => $actorName,
                'actor_role'         => $actorRole,
                'actor_role_label'   => self::ROLE_LABELS[$actorRole] ?? ($actorRole ?: 'Pengguna'),
                'type'               => $mv->event_type,
                'event_type'         => $mv->event_type,
                'severity'           => $effectiveSeverity,
                'title'              => $mv->title,
                'action_summary'     => $mv->action_summary ?: $mv->title,
                'status_from'        => $mv->status_from,
                'status_to'          => $mv->status_to,
                'message'            => $mv->message,
                'movement_notes'     => $mv->movement_notes ?: $mv->message,
                'slo_label'          => $sloLabel,
                'route'              => $mv->route,
                'is_seen'            => (bool) $mv->is_seen,
                'is_movement'        => true,
                'is_unread'          => !$mv->is_seen,
                'created_at'         => $mv->created_at?->toISOString(),
            ];
        })->values()->all();

        $queueSummary = $this->computeActionQueueSummary($user);

        return response()->json([
            'success' => true,
            'data'    => [
                'summary' => [
                    'total_notifications'      => $totalNotifications,
                    'total_alerts'             => $totalNotifications,
                    'new_count'                => $newCount,
                    'unread_movement_count'    => $newCount,
                    'action_queue_count'       => $queueSummary['action_queue_count'],
                    'slo_breached_count'       => $queueSummary['slo_breached_count'],
                    'revision_count'           => $queueSummary['revision_count'],
                    'preventive_overdue_count' => $queueSummary['preventive_overdue_count'],
                ],
                'items' => $items,
            ],
        ]);
    }

    /**
     * POST /api/v1/notifications/{id}/seen
     * Menandai baris notifikasi sudah dilihat saat diklik untuk membuka tiket (tanpa menghapus baris).
     */
    public function markSeen(Request $request, $id)
    {
        $notif = UserNotification::where('user_id', $request->user()->id)->findOrFail($id);
        if (!$notif->is_seen || !$notif->read_at) {
            $notif->update([
                'is_seen' => true,
                'read_at' => $notif->read_at ?? now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'data'    => ['id' => $notif->id, 'is_seen' => true],
        ]);
    }

    /**
     * DELETE /api/v1/notifications/{id} (plus alias POST /read)
     * Menghapus satu notifikasi secara permanen dari inbox pengguna.
     */
    public function destroy(Request $request, $id)
    {
        $notif = UserNotification::where('user_id', $request->user()->id)->findOrFail($id);
        $notif->delete();

        return response()->json(['success' => true, 'message' => 'Notifikasi berhasil dihapus.']);
    }

    /**
     * DELETE /api/v1/notifications (plus alias POST /read-all)
     * Menghapus seluruh notifikasi di inbox pengguna sekaligus hingga kosong 0.
     */
    public function destroyAll(Request $request)
    {
        $deleted = UserNotification::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'success'       => true,
            'deleted_count' => $deleted,
            'message'       => 'Seluruh notifikasi berhasil dihapus.',
        ]);
    }

    /**
     * Hitung antrean pekerjaan aktif & statistik monitoring secara terpisah untuk badge Sidebar & Dashboard.
     */
    protected function computeActionQueueSummary($user): array
    {
        $role = $user->role;

        $ticketQuery = Ticket::with('unit:id,asp_territory,category')
            ->whereIn('status', SloCalculationService::ACTIVE_TICKET_STATUSES);

        match ($role) {
            'kepsek'          => $ticketQuery->where('unit_id', $user->unit_id),
            'dept_ygpkb'      => $ticketQuery->where('user_id', $user->id)->where('procedure_type', '!=', 'pemeliharaan'),
            'asp_wilayah'     => $ticketQuery->whereHas('unit', fn ($q) => $q->where('asp_territory', $user->asp_territory)),
            'koordinator_ski' => $ticketQuery->whereHas('unit', fn ($q) => $q->where('category', 'persekolahan')),
            default           => null,
        };

        $tickets = $ticketQuery->get([
            'id', 'unit_id', 'user_id', 'routing_path', 'status',
            'slo_started_at', 'submitted_at', 'slo_target_hours',
            'slo_deadline_at', 'slo_current_stage', 'slo_status', 'kd_decision_at',
        ]);

        $actionQueueCount = 0;
        $sloBreachedCount = 0;
        $revisionCount = 0;

        foreach ($tickets as $ticket) {
            $snap = $this->slo->getSloSnapshot($ticket);
            if ($snap['realtime_status'] === 'breached') {
                $sloBreachedCount++;
            }

            $isAspQueue = ($role === 'asp_wilayah' && $ticket->status === 'submitted_to_asp');
            $isKdQueue = ($role === 'kd_sarpras' && $ticket->status === 'submitted_to_kd');
            if ($isAspQueue || $isKdQueue) {
                $actionQueueCount++;
            }

            if ($ticket->status === 'revision_required') {
                $revisionCount++;
                $isRevisionMine = $role === 'kepsek'
                    || ($role === 'dept_ygpkb' && (int) $ticket->user_id === (int) $user->id)
                    || ($role === 'asp_wilayah' && ((int) $ticket->user_id === (int) $user->id || $ticket->routing_path === 'jalur_3_temuan_asp'));
                if ($isRevisionMine) {
                    $actionQueueCount++;
                }
            }
        }

        $preventiveOverdueCount = 0;
        if (in_array($role, ['superadmin', 'admin_sarpras', 'kd_sarpras', 'asp_wilayah', 'kepsek'], true)) {
            $activeScheduleIds = Ticket::whereNotNull('preventive_schedule_id')
                ->whereNotIn('status', ['completed', 'signed_archived', 'rejected'])
                ->pluck('preventive_schedule_id')
                ->all();

            $prevQuery = PreventiveSchedule::where('is_active', true)
                ->whereDate('next_due_date', '<', Carbon::today());

            if (!empty($activeScheduleIds)) {
                $prevQuery->whereNotIn('id', $activeScheduleIds);
            }

            match ($role) {
                'kepsek'      => $prevQuery->where('unit_id', $user->unit_id),
                'asp_wilayah' => $prevQuery->whereHas('unit', fn ($q) => $q->where('asp_territory', $user->asp_territory)),
                default       => null,
            };

            $preventiveOverdueCount = $prevQuery->count();
        }

        return [
            'action_queue_count'       => $actionQueueCount,
            'slo_breached_count'       => $sloBreachedCount,
            'revision_count'           => $revisionCount,
            'preventive_overdue_count' => $preventiveOverdueCount,
        ];
    }
}
