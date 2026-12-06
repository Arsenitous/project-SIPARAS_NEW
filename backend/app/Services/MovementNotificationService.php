<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Models\UserNotification;

class MovementNotificationService
{
    public function __construct(
        protected SloCalculationService $slo,
    ) {}

    /**
     * Notifikasi saat tiket baru diajukan (atau dipicu dari Preventive).
     */
    public function notifySubmitted(Ticket $ticket, User $actor): void
    {
        $ticket->loadMissing(['unit', 'user']);
        $code = $this->ticketCode($ticket);
        $unitName = $ticket->unit?->name ?? 'Unit';
        $targetStr = $this->formatStageTarget($ticket);

        if ($ticket->status === 'submitted_to_asp') {
            $aspIds = $this->aspUserIdsForTicket($ticket, $actor->id);
            $this->dispatch(
                userIds: $aspIds,
                ticket: $ticket,
                actor: $actor,
                eventType: 'handoff_to_asp',
                severity: 'info',
                title: "{$code} • Masuk Antrean Review ASP",
                actionSummary: 'Pengajuan Baru ➔ Review ASP',
                statusFrom: null,
                statusTo: 'submitted_to_asp',
                message: "{$actor->name} ({$unitName}) mengajukan '{$ticket->title}'" . ($targetStr ? " — Target Review ASP: {$targetStr}" : '.'),
                movementNotes: $ticket->problem_cause ? mb_strimwidth((string) $ticket->problem_cause, 0, 220, '…') : null,
                sloSnapshotLabel: $targetStr ? "Target {$targetStr}" : null,
            );
            return;
        }

        if ($ticket->status === 'submitted_to_kd') {
            $kdIds = $this->roleUserIds(['kd_sarpras'], $actor->id);
            $this->dispatch(
                userIds: $kdIds,
                ticket: $ticket,
                actor: $actor,
                eventType: 'handoff_to_kd',
                severity: 'info',
                title: "{$code} • Pengajuan Baru ke KD Sarpras",
                actionSummary: 'Pengajuan Baru ➔ Approval KD',
                statusFrom: null,
                statusTo: 'submitted_to_kd',
                message: "{$actor->name} ({$unitName}) mengajukan '{$ticket->title}'" . ($targetStr ? " — Target Approval KD: {$targetStr}" : '.'),
                movementNotes: $ticket->problem_cause ? mb_strimwidth((string) $ticket->problem_cause, 0, 220, '…') : null,
                sloSnapshotLabel: $targetStr ? "Target {$targetStr}" : null,
            );
            return;
        }

        if ($ticket->status === 'in_progress') {
            $recipients = array_merge(
                $this->roleUserIds(['admin_sarpras'], $actor->id),
                $this->requesterSideUserIds($ticket, $actor->id)
            );
            $this->dispatch(
                userIds: $recipients,
                ticket: $ticket,
                actor: $actor,
                eventType: 'ticket_direct_kd',
                severity: 'success',
                title: "{$code} • Pengajuan Langsung KD Sarpras",
                actionSummary: 'Pengajuan Langsung KD ➔ Diproses',
                statusFrom: null,
                statusTo: 'in_progress',
                message: "{$actor->name} membuat '{$ticket->title}' ({$unitName}) dan langsung diproses.",
                movementNotes: $ticket->action_plan ? mb_strimwidth((string) $ticket->action_plan, 0, 220, '…') : null,
                sloSnapshotLabel: 'Langsung',
            );
        }
    }

    /**
     * Notifikasi perpindahan tangan saat ASP menyetujui pengajuan menuju KD Sarpras.
     */
    public function notifyHandoffToKd(Ticket $ticket, User $aspUser): void
    {
        $ticket->loadMissing(['unit', 'user']);
        $code = $this->ticketCode($ticket);
        $unitName = $ticket->unit?->name ?? 'Unit';
        $targetStr = $this->formatStageTarget($ticket);
        $notes = $ticket->asp_notes ?: "Telah diverifikasi oleh {$aspUser->name} ({$unitName}).";

        $kdIds = $this->roleUserIds(['kd_sarpras'], $aspUser->id);
        $this->dispatch(
            userIds: $kdIds,
            ticket: $ticket,
            actor: $aspUser,
            eventType: 'handoff_to_kd',
            severity: 'info',
            title: "{$code} • Lolos Review ASP → Meja KD",
            actionSummary: 'Lolos Review ASP ➔ Meja KD',
            statusFrom: 'submitted_to_asp',
            statusTo: 'submitted_to_kd',
            message: "{$aspUser->name} meneruskan '{$ticket->title}' ({$unitName})" . ($targetStr ? " — Target Approval KD: {$targetStr}" : '.'),
            movementNotes: $notes,
            sloSnapshotLabel: $targetStr ? "Target {$targetStr}" : null,
        );

        $requesterIds = $this->requesterSideUserIds($ticket, $aspUser->id);
        $this->dispatch(
            userIds: $requesterIds,
            ticket: $ticket,
            actor: $aspUser,
            eventType: 'handoff_to_kd',
            severity: 'info',
            title: "{$code} • Disetujui ASP → Diteruskan ke KD",
            actionSummary: 'Disetujui ASP ➔ Diteruskan ke KD',
            statusFrom: 'submitted_to_asp',
            statusTo: 'submitted_to_kd',
            message: "Pengajuan '{$ticket->title}' telah disetujui {$aspUser->name} dan berpindah ke KD Sarpras.",
            movementNotes: $notes,
            sloSnapshotLabel: $targetStr ? "Target {$targetStr}" : null,
        );
    }

    /**
     * Notifikasi perpindahan tangan kembali ke Pemohon (dan ASP Wilayah saat KD meminta revisi Jalur 1).
     */
    public function notifyReturnedForRevision(Ticket $ticket, User $reviewer, ?string $notes = null, ?string $statusFrom = null): void
    {
        $ticket->loadMissing(['unit', 'user']);
        $code = $this->ticketCode($ticket);
        $targetStr = $this->formatStageTarget($ticket);
        $noteSuffix = $notes ? " Catatan: {$notes}" : '';
        $from = $statusFrom ?: ($reviewer->role === 'kd_sarpras' ? 'submitted_to_kd' : 'submitted_to_asp');

        $recipients = $this->requesterSideUserIds($ticket, $reviewer->id);
        if ($reviewer->role === 'kd_sarpras' && $ticket->unit?->asp_territory && $ticket->unit->asp_territory !== 'none') {
            $recipients = array_merge($recipients, $this->aspUserIdsForTicket($ticket, $reviewer->id));
        }

        $this->dispatch(
            userIds: $recipients,
            ticket: $ticket,
            actor: $reviewer,
            eventType: 'handoff_to_revision',
            severity: 'danger',
            title: "{$code} • Dikembalikan untuk Revisi",
            actionSummary: 'Minta Revisi Pemohon',
            statusFrom: $from,
            statusTo: 'revision_required',
            message: "{$reviewer->name} meminta revisi '{$ticket->title}'." . ($targetStr ? " Batas waktu revisi: {$targetStr}." : '') . $noteSuffix,
            movementNotes: $notes ?: ($targetStr ? "Batas waktu revisi pemohon: {$targetStr}." : null),
            sloSnapshotLabel: $targetStr ? "Batas {$targetStr}" : null,
        );
    }

    /**
     * Notifikasi perpindahan tangan saat Pemohon mengirim ulang revisi ke pemeriksa.
     */
    public function notifyRevisionResubmitted(Ticket $ticket, User $pemohon, bool $toKd): void
    {
        $ticket->loadMissing(['unit', 'user']);
        $code = $this->ticketCode($ticket);
        $unitName = $ticket->unit?->name ?? 'Unit';
        $targetStr = $this->formatStageTarget($ticket);

        if ($toKd) {
            $kdIds = $this->roleUserIds(['kd_sarpras'], $pemohon->id);
            $this->dispatch(
                userIds: $kdIds,
                ticket: $ticket,
                actor: $pemohon,
                eventType: 'revision_resubmitted',
                severity: 'info',
                title: "{$code} • Revisi Dikirim Ulang ke KD",
                actionSummary: 'Revisi Dikirim Ulang ➔ KD',
                statusFrom: 'revision_required',
                statusTo: 'submitted_to_kd',
                message: "{$pemohon->name} ({$unitName}) mengirim revisi '{$ticket->title}'" . ($targetStr ? " — Target Approval KD: {$targetStr}" : '.'),
                movementNotes: "Pemohon memperbarui pengajuan {$unitName} dan mengirim ulang ke KD Sarpras.",
                sloSnapshotLabel: $targetStr ? "Target {$targetStr}" : null,
            );
            return;
        }

        $aspIds = $this->aspUserIdsForTicket($ticket, $pemohon->id);
        $this->dispatch(
            userIds: $aspIds,
            ticket: $ticket,
            actor: $pemohon,
            eventType: 'revision_resubmitted',
            severity: 'info',
            title: "{$code} • Revisi Dikirim Ulang ke ASP",
            actionSummary: 'Revisi Dikirim Ulang ➔ ASP',
            statusFrom: 'revision_required',
            statusTo: 'submitted_to_asp',
            message: "{$pemohon->name} ({$unitName}) mengirim revisi '{$ticket->title}'" . ($targetStr ? " — Target Review ASP: {$targetStr}" : '.'),
            movementNotes: "Pemohon memperbarui pengajuan {$unitName} dan mengirim ulang ke ASP Wilayah.",
            sloSnapshotLabel: $targetStr ? "Target {$targetStr}" : null,
        );
    }

    /**
     * Notifikasi keputusan final (Disetujui KD atau Ditolak ASP/KD).
     */
    public function notifyFinalDecision(Ticket $ticket, User $decider, string $decision, ?string $notes = null): void
    {
        $ticket->loadMissing(['unit', 'user']);
        $code = $this->ticketCode($ticket);
        $unitName = $ticket->unit?->name ?? 'Unit';
        $statusFrom = $decider->role === 'asp_wilayah' ? 'submitted_to_asp' : 'submitted_to_kd';
        $sloTag = $ticket->slo_status === 'breached_sla' ? '⚠ Terlewat' : '✓ Tepat Waktu';

        $requesterAndAsp = $this->requesterSideUserIds($ticket, $decider->id);
        if ($decider->role === 'kd_sarpras' && $ticket->unit?->asp_territory && $ticket->unit->asp_territory !== 'none') {
            $requesterAndAsp = array_merge($requesterAndAsp, $this->aspUserIdsForTicket($ticket, $decider->id));
        }

        if ($decision === 'approved') {
            $this->dispatch(
                userIds: $requesterAndAsp,
                ticket: $ticket,
                actor: $decider,
                eventType: 'ticket_approved',
                severity: 'success',
                title: "{$code} • Disetujui KD Sarpras",
                actionSummary: 'Disetujui Final KD Sarpras',
                statusFrom: $statusFrom,
                statusTo: 'approved',
                message: "{$decider->name} menyetujui pengajuan '{$ticket->title}' ({$unitName}).",
                movementNotes: $notes ?: "Pengajuan disetujui KD Sarpras untuk {$unitName}.",
                sloSnapshotLabel: $sloTag,
            );

            if (in_array($ticket->procedure_type, ['perbaikan', 'pengadaan', 'pemeliharaan'], true)) {
                $adminIds = $this->roleUserIds(['admin_sarpras'], $decider->id);
                $this->dispatch(
                    userIds: $adminIds,
                    ticket: $ticket,
                    actor: $decider,
                    eventType: 'ticket_approved',
                    severity: 'success',
                    title: "{$code} • Disetujui, Siap Proses PO",
                    actionSummary: 'Disetujui Final ➔ Siap Proses PO',
                    statusFrom: $statusFrom,
                    statusTo: 'approved',
                    message: "'{$ticket->title}' ({$unitName}) disetujui KD Sarpras dan siap dibuatkan PO.",
                    movementNotes: $notes ?: "Silakan proses draf Purchase Order (PO) untuk {$unitName}.",
                    sloSnapshotLabel: $sloTag,
                );
            }
            return;
        }

        if ($decision === 'rejected') {
            $noteSuffix = $notes ? " Alasan: {$notes}" : '';
            $summary = $decider->role === 'asp_wilayah' ? 'Ditolak ASP Wilayah' : 'Ditolak KD Sarpras';
            $this->dispatch(
                userIds: $requesterAndAsp,
                ticket: $ticket,
                actor: $decider,
                eventType: 'ticket_rejected',
                severity: 'danger',
                title: "{$code} • Pengajuan Ditolak",
                actionSummary: $summary,
                statusFrom: $statusFrom,
                statusTo: 'rejected',
                message: "{$decider->name} menolak '{$ticket->title}' ({$unitName}).{$noteSuffix}",
                movementNotes: $notes,
                sloSnapshotLabel: $sloTag,
            );
        }
    }

    protected function formatStageTarget(Ticket $ticket): ?string
    {
        if (!$ticket->slo_target_hours) {
            return null;
        }
        return $this->slo->formatDurationCompact((int) $ticket->slo_target_hours * 60);
    }

    protected function ticketCode(Ticket $ticket): string
    {
        return '#' . str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT);
    }

    protected function roleUserIds(array $roles, ?int $excludeUserId = null): array
    {
        return User::active()
            ->whereIn('role', $roles)
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->pluck('id')
            ->all();
    }

    protected function aspUserIdsForTicket(Ticket $ticket, ?int $excludeUserId = null): array
    {
        $territory = $ticket->unit?->asp_territory;
        if (!$territory || $territory === 'none') {
            return [];
        }

        return User::active()
            ->where('role', 'asp_wilayah')
            ->where('asp_territory', $territory)
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->pluck('id')
            ->all();
    }

    protected function requesterSideUserIds(Ticket $ticket, ?int $excludeUserId = null): array
    {
        $ids = [];
        if ($ticket->user_id && (int) $ticket->user_id !== (int) $excludeUserId) {
            $ids[] = (int) $ticket->user_id;
        }

        // Khusus Jalur 1 Sekolah boleh dibagikan ke user Kepsek unit terkait;
        // Jalur 2 Departemen YGPKB hanya dinotifikasikan ke user pengaju tiket terkait.
        if ($ticket->unit_id && $ticket->routing_path === 'jalur_1_sekolah') {
            $unitUserIds = User::active()
                ->where('role', 'kepsek')
                ->where('unit_id', $ticket->unit_id)
                ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
                ->pluck('id')
                ->all();
            $ids = array_merge($ids, $unitUserIds);
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    protected function dispatch(
        array $userIds,
        Ticket $ticket,
        User $actor,
        string $eventType,
        string $severity,
        string $title,
        string $actionSummary,
        ?string $statusFrom,
        ?string $statusTo,
        string $message,
        ?string $movementNotes = null,
        ?string $sloSnapshotLabel = null,
    ): void {
        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($uniqueIds)) {
            return;
        }

        $now = now();
        $code = $this->ticketCode($ticket);
        $unitSuffix = $ticket->unit?->name ? " ({$ticket->unit->name})" : '';
        $rows = [];

        foreach ($uniqueIds as $uid) {
            $rows[] = [
                'user_id'            => $uid,
                'ticket_id'          => $ticket->id,
                'ticket_code'        => $code,
                'ticket_title'       => mb_strimwidth("{$ticket->title}{$unitSuffix}", 0, 220, '…'),
                'actor_id'           => $actor->id,
                'actor_name'         => mb_strimwidth((string) ($actor->name ?? 'Pengguna'), 0, 120, '…'),
                'actor_role'         => mb_strimwidth((string) ($actor->role ?? ''), 0, 40, ''),
                'event_type'         => $eventType,
                'severity'           => $severity,
                'title'              => mb_strimwidth($title, 0, 180, '…'),
                'action_summary'     => mb_strimwidth($actionSummary, 0, 180, '…'),
                'status_from'        => $statusFrom,
                'status_to'          => $statusTo,
                'message'            => mb_strimwidth($message, 0, 500, '…'),
                'movement_notes'     => $movementNotes ? mb_strimwidth($movementNotes, 0, 500, '…') : null,
                'slo_snapshot_label' => $sloSnapshotLabel ? mb_strimwidth($sloSnapshotLabel, 0, 40, '') : null,
                'route'              => "/tickets/{$ticket->id}",
                'is_seen'            => false,
                'read_at'            => null,
                'created_at'         => $now,
                'updated_at'         => $now,
            ];
        }

        UserNotification::insert($rows);
    }
}
