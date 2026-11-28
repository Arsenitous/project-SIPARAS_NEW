<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('preventive_schedules', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->default(1)->after('facility_name');
            $table->string('unit_metric', 30)->default('Unit')->after('quantity');
            $table->decimal('estimated_cost', 14, 2)->default(0)->after('unit_metric');
            $table->text('service_scope')->nullable()->after('estimated_cost');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('preventive_schedules', function (Blueprint $table) {
            $table->dropColumn(['quantity', 'unit_metric', 'estimated_cost', 'service_scope']);
        });
    }
};
