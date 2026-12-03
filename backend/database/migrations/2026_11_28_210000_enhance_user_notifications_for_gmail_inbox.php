<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('user_notifications', 'actor_name')) {
                $table->string('actor_name', 120)->nullable()->after('actor_id');
            }
            if (!Schema::hasColumn('user_notifications', 'actor_role')) {
                $table->string('actor_role', 40)->nullable()->after('actor_name');
            }
            if (!Schema::hasColumn('user_notifications', 'ticket_code')) {
                $table->string('ticket_code', 20)->nullable()->after('ticket_id');
            }
            if (!Schema::hasColumn('user_notifications', 'ticket_title')) {
                $table->string('ticket_title', 220)->nullable()->after('ticket_code');
            }
            if (!Schema::hasColumn('user_notifications', 'action_summary')) {
                $table->string('action_summary', 180)->nullable()->after('title');
            }
            if (!Schema::hasColumn('user_notifications', 'status_from')) {
                $table->string('status_from', 40)->nullable()->after('action_summary');
            }
            if (!Schema::hasColumn('user_notifications', 'status_to')) {
                $table->string('status_to', 40)->nullable()->after('status_from');
            }
            if (!Schema::hasColumn('user_notifications', 'movement_notes')) {
                $table->string('movement_notes', 500)->nullable()->after('message');
            }
            if (!Schema::hasColumn('user_notifications', 'slo_snapshot_label')) {
                $table->string('slo_snapshot_label', 40)->nullable()->after('movement_notes');
            }
            if (!Schema::hasColumn('user_notifications', 'is_seen')) {
                $table->boolean('is_seen')->default(false)->after('route');
            }

            $table->index(['user_id', 'is_seen', 'created_at'], 'idx_user_notif_seen');
        });

        // Sinkronkan status is_seen dari read_at historis jika sudah ada
        DB::table('user_notifications')
            ->whereNotNull('read_at')
            ->update(['is_seen' => true]);
    }

    public function down(): void
    {
        Schema::table('user_notifications', function (Blueprint $table) {
            $table->dropIndex('idx_user_notif_seen');
            $cols = [
                'actor_name',
                'actor_role',
                'ticket_code',
                'ticket_title',
                'action_summary',
                'status_from',
                'status_to',
                'movement_notes',
                'slo_snapshot_label',
                'is_seen',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('user_notifications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
