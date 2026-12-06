<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bersihkan notifikasi lintas departemen dan notifikasi pemeliharaan
     * yang sempat terkirim ke akun ber-role dept_ygpkb sebelum aturan isolasi per user berlaku.
     */
    public function up(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            return;
        }

        $deptUserIds = DB::table('users')
            ->where('role', 'dept_ygpkb')
            ->pluck('id')
            ->all();

        if (empty($deptUserIds)) {
            return;
        }

        $notifs = DB::table('user_notifications')
            ->whereIn('user_id', $deptUserIds)
            ->whereNotNull('ticket_id')
            ->get(['id', 'user_id', 'ticket_id']);

        if ($notifs->isEmpty()) {
            return;
        }

        $tickets = DB::table('tickets')
            ->whereIn('id', $notifs->pluck('ticket_id')->unique()->all())
            ->get(['id', 'user_id', 'procedure_type'])
            ->keyBy('id');

        $idsToDelete = [];
        foreach ($notifs as $notif) {
            $ticket = $tickets->get($notif->ticket_id);
            if (!$ticket || (int) $ticket->user_id !== (int) $notif->user_id || $ticket->procedure_type === 'pemeliharaan') {
                $idsToDelete[] = $notif->id;
            }
        }

        if (!empty($idsToDelete)) {
            DB::table('user_notifications')->whereIn('id', $idsToDelete)->delete();
        }
    }

    public function down(): void
    {
        // Tidak memulihkan notifikasi lintas akun yang memang tidak seharusnya tampil
    }
};
