<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rooms')) {
            $roomIndexes = collect(Schema::getIndexes('rooms'))->pluck('name')->all();
            Schema::table('rooms', function (Blueprint $table) use ($roomIndexes) {
                if (in_array('idx_rooms_unit_origin', $roomIndexes, true)) {
                    $table->dropIndex('idx_rooms_unit_origin');
                }
                $dropRoomCols = [];
                foreach (['origin_location', 'is_custom_origin'] as $col) {
                    if (Schema::hasColumn('rooms', $col)) {
                        $dropRoomCols[] = $col;
                    }
                }
                if (!empty($dropRoomCols)) {
                    $table->dropColumn($dropRoomCols);
                }
            });
        }

        if (Schema::hasTable('preventive_schedules')) {
            $prevFks = collect(Schema::getForeignKeys('preventive_schedules'))->pluck('name')->all();
            Schema::table('preventive_schedules', function (Blueprint $table) use ($prevFks) {
                if (in_array('fk_prev_vendor_id', $prevFks, true)) {
                    $table->dropForeign('fk_prev_vendor_id');
                }
                $dropPrevCols = [];
                foreach (['default_vendor_id', 'estimated_cost', 'inventory_code'] as $col) {
                    if (Schema::hasColumn('preventive_schedules', $col)) {
                        $dropPrevCols[] = $col;
                    }
                }
                if (!empty($dropPrevCols)) {
                    $table->dropColumn($dropPrevCols);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rooms')) {
            Schema::table('rooms', function (Blueprint $table) {
                if (!Schema::hasColumn('rooms', 'origin_location')) {
                    $table->string('origin_location', 120)->nullable()->after('area_category');
                }
                if (!Schema::hasColumn('rooms', 'is_custom_origin')) {
                    $table->boolean('is_custom_origin')->default(false)->after('origin_location');
                }
                $table->index(['unit_id', 'origin_location'], 'idx_rooms_unit_origin');
            });
        }

        if (Schema::hasTable('preventive_schedules')) {
            Schema::table('preventive_schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('preventive_schedules', 'estimated_cost')) {
                    $table->decimal('estimated_cost', 14, 2)->default(0)->after('unit_metric');
                }
                if (!Schema::hasColumn('preventive_schedules', 'inventory_code')) {
                    $table->string('inventory_code', 80)->nullable()->default('-')->after('service_scope');
                }
                if (!Schema::hasColumn('preventive_schedules', 'default_vendor_id')) {
                    $table->unsignedBigInteger('default_vendor_id')->nullable()->after('last_service_date');
                    $table->foreign('default_vendor_id', 'fk_prev_vendor_id')
                        ->references('id')->on('vendors')
                        ->nullOnDelete()->cascadeOnUpdate();
                }
            });
        }
    }
};
