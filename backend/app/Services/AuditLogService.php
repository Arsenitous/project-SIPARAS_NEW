<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;

/**
 * AuditLogService
 *
 * Mencatat setiap perubahan status / aksi penting ke tabel audit_logs
 * secara otomatis. Tabel audit_logs bersifat append-only (diproteksi trigger DB).
 */
class AuditLogService
{
    /**
     * Catat satu entri audit log.
     *
     * @param  array $data
     *   - module:       string  (perbaikan|pengadaan|mutasi|pemutihan|purchase_order|user_auth|...)
     *   - record_id:    int     (ID tiket / ID dokumen terkait)
     *   - user_id:      int
     *   - role:         string
     *   - action:       string  (SUBMIT|ASP_APPROVE|KD_APPROVE|REVISE|REJECT|ISSUE_PO_NUMBER|...)
     *   - description:  string  (Kalimat deskriptif human-readable)
     *   - old_values:   array|null
     *   - new_values:   array|null
     * @param  \Illuminate\Http\Request|null $request
     */
    public function log(array $data, ?Request $request = null): AuditLog
    {
        return AuditLog::create([
            'module'      => $data['module'],
            'record_id'   => $data['record_id'],
            'user_id'     => $data['user_id'],
            'role'        => $data['role'],
            'action'      => $data['action'],
            'description' => $data['description'],
            // Model AuditLog sudah meng-cast old_values & new_values sebagai array; hindari json_encode ganda
            'old_values'  => $this->normalizeJsonField($data['old_values'] ?? null),
            'new_values'  => $this->normalizeJsonField($data['new_values'] ?? null),
            'ip_address'  => $request?->ip(),
            'user_agent'  => $request?->userAgent(),
        ]);
    }

    /**
     * Shortcut: Log aksi submit tiket baru
     */
    public function logTicketSubmit(
        int $ticketId,
        string $procedureType,
        object $user,
        Request $request,
        string $actualStatus = 'submitted_to_asp',
        ?string $sloStageKey = null,
        ?string $notes = null,
    ): void {
        $this->log([
            'module'      => $procedureType,
            'record_id'   => $ticketId,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => 'SUBMIT',
            'description' => "{$user->name} ({$user->role}) mengajukan tiket #{$ticketId} — {$procedureType}.",
            'new_values'  => array_filter([
                'procedure_type' => $procedureType,
                'status'         => $actualStatus,
                'status_from'    => null,
                'status_to'      => $actualStatus,
                'slo_stage_key'  => $sloStageKey,
                'notes'          => $notes ? mb_strimwidth($notes, 0, 500, '…') : null,
            ], fn ($v) => $v !== null),
        ], $request);
    }

    /**
     * Shortcut: Log review/aksi ASP
     */
    public function logAspReview(
        int $ticketId,
        string $decision,
        string $oldStatus,
        string $newStatus,
        object $user,
        Request $request,
        string $module = 'perbaikan',
        ?string $notes = null,
        ?string $sloOutcome = null,
        ?string $sloStageKey = 'asp_review',
    ): void {
        $actionMap = ['approved' => 'ASP_APPROVE', 'revision_required' => 'ASP_REVISION', 'rejected' => 'ASP_REJECT'];
        $labelMap  = ['approved' => 'menyetujui', 'revision_required' => 'meminta revisi pada', 'rejected' => 'menolak'];
        $this->log([
            'module'      => $module,
            'record_id'   => $ticketId,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => $actionMap[$decision] ?? 'ASP_REVIEW',
            'description' => "{$user->name} (ASP Wilayah) {$labelMap[$decision]} tiket #{$ticketId}.",
            'old_values'  => ['status' => $oldStatus, 'asp_approval_status' => 'pending'],
            'new_values'  => array_filter([
                'status'              => $newStatus,
                'status_from'         => $oldStatus,
                'status_to'           => $newStatus,
                'asp_approval_status' => $decision,
                'notes'               => $notes,
                'slo_outcome'         => $sloOutcome,
                'slo_stage_key'       => $sloStageKey,
            ], fn ($v) => $v !== null),
        ], $request);
    }

    /**
     * Shortcut: Log approval/aksi KD
     */
    public function logKdApproval(
        int $ticketId,
        string $decision,
        string $oldStatus,
        string $newStatus,
        object $user,
        Request $request,
        string $module = 'perbaikan',
        ?string $notes = null,
        ?string $sloOutcome = null,
        ?string $sloStageKey = 'kd_approval',
    ): void {
        $actionMap = ['approved' => 'KD_APPROVE', 'revision_required' => 'KD_REVISION', 'rejected' => 'KD_REJECT'];
        $labelMap  = ['approved' => 'menyetujui', 'revision_required' => 'meminta revisi pada', 'rejected' => 'menolak'];
        $this->log([
            'module'      => $module,
            'record_id'   => $ticketId,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => $actionMap[$decision] ?? 'KD_REVIEW',
            'description' => "{$user->name} (KD Sarpras) {$labelMap[$decision]} tiket #{$ticketId}.",
            'old_values'  => ['status' => $oldStatus, 'kd_approval_status' => 'pending'],
            'new_values'  => array_filter([
                'status'             => $newStatus,
                'status_from'        => $oldStatus,
                'status_to'          => $newStatus,
                'kd_approval_status' => $decision,
                'notes'              => $notes,
                'slo_outcome'        => $sloOutcome,
                'slo_stage_key'      => $sloStageKey,
            ], fn ($v) => $v !== null),
        ], $request);
    }

    /**
     * Shortcut: Log penerbitan nomor PO
     */
    public function logPoIssued(int $poId, string $poNumber, object $user, Request $request): void
    {
        $this->log([
            'module'      => 'purchase_order',
            'record_id'   => $poId,
            'user_id'     => $user->id,
            'role'        => $user->role,
            'action'      => 'ISSUE_PO_NUMBER',
            'description' => "{$user->name} menerbitkan nomor PO: {$poNumber}.",
            'new_values'  => ['po_number' => $poNumber, 'status_to' => 'pending_approval'],
        ], $request);
    }

    protected function normalizeJsonField(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : null;
        }
        return null;
    }
}
