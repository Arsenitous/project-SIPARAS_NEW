<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rooms')) {
            Schema::create('rooms', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('unit_id');
                $table->enum('area_category', ['ruangan', 'area_luar'])->default('ruangan');
                $table->string('origin_location', 120);
                $table->boolean('is_custom_origin')->default(false);
                $table->string('name', 120);
                $table->string('floor_level', 40)->nullable();
                $table->string('notes', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['unit_id', 'is_active', 'area_category'], 'idx_rooms_unit_active_cat');
                $table->index(['unit_id', 'origin_location'], 'idx_rooms_unit_origin');
                $table->foreign('unit_id', 'fk_rooms_unit_id')->references('id')->on('units')->cascadeOnDelete();
                $table->foreign('created_by', 'fk_rooms_created_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'room_id')) {
                $table->unsignedBigInteger('room_id')->nullable()->after('unit_id');
                $table->foreign('room_id', 'fk_tickets_room_id')->references('id')->on('rooms')->nullOnDelete();
            }
            if (!Schema::hasColumn('tickets', 'is_custom_location')) {
                $table->boolean('is_custom_location')->default(false)->after('room_id');
            }
            if (!Schema::hasColumn('tickets', 'target_room_id')) {
                $table->unsignedBigInteger('target_room_id')->nullable()->after('target_unit_id');
                $table->foreign('target_room_id', 'fk_tickets_target_room_id')->references('id')->on('rooms')->nullOnDelete();
            }
            if (!Schema::hasColumn('tickets', 'is_custom_target_location')) {
                $table->boolean('is_custom_target_location')->default(false)->after('target_room_id');
            }
        });

        Schema::table('preventive_schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('preventive_schedules', 'room_id')) {
                $table->unsignedBigInteger('room_id')->nullable()->after('unit_id');
                $table->foreign('room_id', 'fk_prev_room_id')->references('id')->on('rooms')->nullOnDelete();
            }
            if (!Schema::hasColumn('preventive_schedules', 'is_custom_location')) {
                $table->boolean('is_custom_location')->default(false)->after('room_id');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `audit_logs` MODIFY COLUMN `module` ENUM('perbaikan', 'pemeliharaan', 'pengadaan', 'mutasi', 'pemutihan', 'master_vendor', 'master_room', 'purchase_order', 'user_auth') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `audit_logs` MODIFY COLUMN `module` ENUM('perbaikan', 'pemeliharaan', 'pengadaan', 'mutasi', 'pemutihan', 'master_vendor', 'purchase_order', 'user_auth') NOT NULL");
        }

        Schema::table('preventive_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('preventive_schedules', 'room_id')) {
                $table->dropForeign('fk_prev_room_id');
                $table->dropColumn('room_id');
            }
            if (Schema::hasColumn('preventive_schedules', 'is_custom_location')) {
                $table->dropColumn('is_custom_location');
            }
        });

        Schema::table('tickets', function (Blueprint $table) {
            if (Schema::hasColumn('tickets', 'target_room_id')) {
                $table->dropForeign('fk_tickets_target_room_id');
                $table->dropColumn('target_room_id');
            }
            if (Schema::hasColumn('tickets', 'is_custom_target_location')) {
                $table->dropColumn('is_custom_target_location');
            }
            if (Schema::hasColumn('tickets', 'room_id')) {
                $table->dropForeign('fk_tickets_room_id');
                $table->dropColumn('room_id');
            }
            if (Schema::hasColumn('tickets', 'is_custom_location')) {
                $table->dropColumn('is_custom_location');
            }
        });

        Schema::dropIfExists('rooms');
    }
};
