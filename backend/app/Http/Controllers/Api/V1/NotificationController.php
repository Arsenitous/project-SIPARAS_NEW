<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PreventiveSchedule;
use App\Models\Ticket;
use App\Services\SloCalculationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        protected SloCalculationService $slo,
    ) {}

    /**
     * GET /api/v1/notifications
     * Daftar notifikasi operasional & peringatan SLO berbasis role pengguna.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user->role;

        $ticketQuery = Ticket::with(['unit:id,name,asp_territory,category', 'user:id,name'])
            ->withCount('purchaseOrders')
            ->whereIn('status', ['submitted_to_asp', 'submitted_to_kd', 'revision_required', 'approved']);

        // Isolasi data sesuai cakupan role
        match ($role) {
            'kepsek', 'dept_ygpkb' => $ticketQuery->where('unit_id', $user->unit_id),
            'asp_wilayah'          => $ticketQuery->whereHas('unit', fn ($q) => $q->where('asp_territory', $user->asp_territory)),
            'koordinator_ski'      => $ticketQuery->whereHas('unit', fn ($q) => $q->where('category', 'persekolahan')),
            default                => null,
        };

        $tickets = $ticketQuery->orderBy('created_at', 'desc')->get();

        $items = [];
        $actionQueueCount = 0;
        $sloBreachedCount = 0;
        $sloWarningCount = 0;
        $revisionCount = 0;
        $preventiveOverdueCount = 0;

        foreach ($tickets as $ticket) {
            $snap = $this->slo->getSloSnapshot($ticket);
            $rtStatus = $snap['realtime_status'];
            $ticketCode = '#' . str_pad($ticket->id, 4, '0', STR_PAD_LEFT);
            $unitName = $ticket->unit?->name ?? '—';

            // 1. Evaluasi antrean aksi utama & visibilitas SLO berdasarkan role
            $isAspQueue = ($role === 'asp_wilayah' && $ticket->status === 'submitted_to_asp');
            $isKdQueue  = ($role === 'kd_sarpras' && $ticket->status === 'submitted_to_kd');
            $isPrimaryQueue = $isAspQueue || $isKdQueue;

            if ($isPrimaryQueue) {
                $actionQueueCount++;
            }

            if ($rtStatus === 'breached') {
                $sloBreachedCount++;
            } elseif ($rtStatus === 'warning') {
                $sloWarningCount++;
            }

            // Antrean revisi pemohon / penandaan revisi tertahan lama
            $isRevisionMine = ($ticket->status === 'revision_required') && (
                in_array($role, ['kepsek', 'dept_ygpkb']) ||
                ($role === 'asp_wilayah' && ((int) $ticket->user_id === (int) $user->id || $ticket->routing_path === 'jalur_3_temuan_asp'))
            );
            if ($isRevisionMine) {
                $actionQueueCount++;
                $revisionCount++;
            } elseif ($ticket->status === 'revision_required') {
                $revisionCount++;
            }

            // Bangun item notifikasi yang relevan bagi role
            if ($isPrimaryQueue) {
                $stageText = $isKdQueue ? 'Menunggu Approval KD' : 'Menunggu Review ASP';
                if ($rtStatus === 'breached') {
                    $items[] = $this->makeItem(
                        key: "ticket-{$ticket->id}-breached",
                        priority: 10,
                        sortScore: (int) ($snap['remaining_minutes'] ?? 0),
                        type: 'slo_breached',
                        severity: 'danger',
                        title: "{$ticketCode} • Melewati Batas SLO",
                        message: "{$ticket->title} ({$unitName}) — {$stageText}",
                        sloLabel: $snap['compact_label'],
                        route: "/tickets/{$ticket->id}",
                        createdAt: $ticket->submitted_at?->toISOString() ?? $ticket->created_at?->toISOString(),
                    );
                } elseif ($rtStatus === 'warning') {
                    $items[] = $this->makeItem(
                        key: "ticket-{$ticket->id}-warning",
                        priority: 30,
                        sortScore: (int) ($snap['remaining_minutes'] ?? 999999),
                        type: 'slo_warning',
                        severity: 'warning',
                        title: "{$ticketCode} • Mendekati Deadline SLO",
                        message: "{$ticket->title} ({$unitName}) — {$stageText}",
                        sloLabel: "Sisa {$snap['compact_label']}",
                        route: "/tickets/{$ticket->id}",
                        createdAt: $ticket->submitted_at?->toISOString() ?? $ticket->created_at?->toISOString(),
                    );
                } elseif ($ticket->urgency_level === 'tinggi_darurat') {
                    $items[] = $this->makeItem(
                        key: "ticket-{$ticket->id}-urgent",
                        priority: 40,
                        sortScore: (int) ($snap['remaining_minutes'] ?? 999999),
                        type: 'pending_urgent',
                        severity: 'warning',
                        title: "{$ticketCode} • Darurat ({$stageText})",
                        message: "{$ticket->title} ({$unitName})",
                        sloLabel: $snap['compact_label'] !== '—' ? "Sisa {$snap['compact_label']}" : null,
                        route: "/tickets/{$ticket->id}",
                        createdAt: $ticket->created_at?->toISOString(),
                    );
                } else {
                    $items[] = $this->makeItem(
                        key: "ticket-{$ticket->id}-queue",
                        priority: 60,
                        sortScore: (int) ($snap['remaining_minutes'] ?? 999999),
                        type: 'pending_action',
                        severity: 'info',
                        title: "{$ticketCode} • {$stageText}",
                        message: "{$ticket->title} ({$unitName})",
                        sloLabel: $snap['compact_label'] !== '—' ? "Sisa {$snap['compact_label']}" : null,
                        route: "/tickets/{$ticket->id}",
                        createdAt: $ticket->created_at?->toISOString(),
                    );
                }
                continue;
            }

            // Revisi milik user/unit
            if ($isRevisionMine) {
                $pausedDays = (int) ($snap['paused_days'] ?? 0);
                $items[] = $this->makeItem(
                    key: "ticket-{$ticket->id}-rev",
                    priority: 20,
                    sortScore: -$pausedDays,
                    type: 'revision_required',
                    severity: $pausedDays >= 3 ? 'warning' : 'info',
                    title: "{$ticketCode} • Perlu Revisi Segera",
                    message: "{$ticket->title} ({$unitName})" . ($pausedDays >= 1 ? " — tertunda {$pausedDays} hari" : ''),
                    sloLabel: '⏸️ Dijeda',
                    route: "/tickets/{$ticket->id}",
                    createdAt: $ticket->updated_at?->toISOString(),
                );
                continue;
            }

            // Pemantauan SLO kritis/warning untuk tiket aktif di tahap lain (KD lihat bottleneck ASP, Admin/Koordinator/Unit pantau progres)
            if (in_array($ticket->status, ['submitted_to_asp', 'submitted_to_kd']) && in_array($rtStatus, ['breached', 'warning'])) {
                $stageText = $ticket->status === 'submitted_to_kd' ? 'di Meja KD' : 'di Antrean ASP';
                $isBreached = $rtStatus === 'breached';
                $items[] = $this->makeItem(
                    key: "ticket-{$ticket->id}-monitor",
                    priority: $isBreached ? 15 : 35,
                    sortScore: (int) ($snap['remaining_minutes'] ?? 0),
                    type: $isBreached ? 'slo_breached' : 'slo_warning',
                    severity: $isBreached ? 'danger' : 'warning',
                    title: $isBreached
                        ? "{$ticketCode} • Lewat Batas SLO ({$stageText})"
                        : "{$ticketCode} • Mendekati SLO ({$stageText})",
                    message: "{$ticket->title} ({$unitName})",
                    sloLabel: $isBreached ? $snap['compact_label'] : "Sisa {$snap['compact_label']}",
                    route: "/tickets/{$ticket->id}",
                    createdAt: $ticket->submitted_at?->toISOString() ?? $ticket->created_at?->toISOString(),
                );
                continue;
            }

            // Revisi macet >= 3 hari (untuk monitoring KD / Admin / Koordinator)
            if (
                $ticket->status === 'revision_required' &&
                in_array($role, ['kd_sarpras', 'admin_sarpras', 'superadmin', 'koordinator_ski', 'koordinator_utama']) &&
                ($snap['paused_days'] ?? 0) >= 3
            ) {
                $pausedDays = (int) $snap['paused_days'];
                $items[] = $this->makeItem(
                    key: "ticket-{$ticket->id}-stalled-rev",
                    priority: 45,
                    sortScore: -$pausedDays,
                    type: 'revision_required',
                    severity: 'warning',
                    title: "{$ticketCode} • Revisi Belum Dikirim ({$pausedDays}d)",
                    message: "{$ticket->title} ({$unitName}) — menanti revisi pemohon",
                    sloLabel: "⏸️ {$pausedDays}d",
                    route: "/tickets/{$ticket->id}",
                    createdAt: $ticket->updated_at?->toISOString(),
                );
                continue;
            }

            // Tiket sudah disetujui tetapi belum ada PO (hanya prosedur pengadaan/perbaikan/pemeliharaan)
            if (
                $ticket->status === 'approved' &&
                in_array($ticket->procedure_type, ['perbaikan', 'pengadaan', 'pemeliharaan']) &&
                (int) $ticket->purchase_orders_count === 0 &&
                in_array($role, ['admin_sarpras', 'superadmin', 'asp_wilayah'])
            ) {
                $items[] = $this->makeItem(
                    key: "ticket-{$ticket->id}-approved-nopo",
                    priority: 70,
                    sortScore: (int) $ticket->id,
                    type: 'pending_po',
                    severity: 'success',
                    title: "{$ticketCode} • Disetujui, Siap Buat PO",
                    message: "{$ticket->title} ({$unitName})",
                    sloLabel: null,
                    route: "/tickets/{$ticket->id}",
                    createdAt: $ticket->kd_decision_at?->toISOString() ?? $ticket->updated_at?->toISOString(),
                );
            }
        }

        // 2. Jadwal Pemeliharaan Preventif yang sudah Overdue dan belum ada tiket servis aktif
        if (in_array($role, ['superadmin', 'admin_sarpras', 'kd_sarpras', 'asp_wilayah', 'kepsek', 'dept_ygpkb'])) {
            $activeScheduleIds = Ticket::whereNotNull('preventive_schedule_id')
                ->whereNotIn('status', ['completed', 'signed_archived', 'rejected'])
                ->pluck('preventive_schedule_id')
                ->all();

            $prevQuery = PreventiveSchedule::with('unit:id,name')
                ->where('is_active', true)
                ->whereDate('next_due_date', '<', Carbon::today());

            if (!empty($activeScheduleIds)) {
                $prevQuery->whereNotIn('id', $activeScheduleIds);
            }

            match ($role) {
                'kepsek', 'dept_ygpkb' => $prevQuery->where('unit_id', $user->unit_id),
                'asp_wilayah'          => $prevQuery->whereHas('unit', fn ($q) => $q->where('asp_territory', $user->asp_territory)),
                default                => null,
            };

            $overdueSchedules = $prevQuery->orderBy('next_due_date', 'asc')->limit(10)->get();
            $preventiveOverdueCount = $overdueSchedules->count();

            foreach ($overdueSchedules as $sched) {
                $daysOverdue = max(1, (int) Carbon::parse($sched->next_due_date)->diffInDays(Carbon::today()));
                $items[] = $this->makeItem(
                    key: "prev-{$sched->id}-overdue",
                    priority: 50,
                    sortScore: -$daysOverdue,
                    type: 'preventive_overdue',
                    severity: 'danger',
                    title: "Jadwal Servis Terlewat {$daysOverdue}d",
                    message: "{$sched->facility_name} ({$sched->unit?->name})",
                    sloLabel: "⚠ {$daysOverdue}d",
                    route: '/preventive',
                    createdAt: $sched->next_due_date ? Carbon::parse($sched->next_due_date)->toISOString() : null,
                );
            }
        }

        // Urutkan berdasarkan prioritas & urgensi waktu
        usort($items, function ($a, $b) {
            if ($a['priority'] !== $b['priority']) {
                return $a['priority'] <=> $b['priority'];
            }
            return $a['sort_score'] <=> $b['sort_score'];
        });

        $totalAlerts = count($items);
        $trimmedItems = array_map(function ($row) {
            unset($row['priority'], $row['sort_score']);
            return $row;
        }, array_slice($items, 0, 30));

        return response()->json([
            'success' => true,
            'data'    => [
                'summary' => [
                    'total_alerts'             => $totalAlerts,
                    'action_queue_count'       => $actionQueueCount,
                    'slo_breached_count'       => $sloBreachedCount,
                    'slo_warning_count'        => $sloWarningCount,
                    'revision_count'           => $revisionCount,
                    'preventive_overdue_count' => $preventiveOverdueCount,
                ],
                'items' => $trimmedItems,
            ],
        ]);
    }

    protected function makeItem(
        string $key,
        int $priority,
        int $sortScore,
        string $type,
        string $severity,
        string $title,
        string $message,
        ?string $sloLabel,
        string $route,
        ?string $createdAt,
    ): array {
        return [
            'id'         => $key,
            'priority'   => $priority,
            'sort_score' => $sortScore,
            'type'       => $type,
            'severity'   => $severity,
            'title'      => $title,
            'message'    => $message,
            'slo_label'  => $sloLabel,
            'route'      => $route,
            'created_at' => $createdAt,
        ];
    }
}
