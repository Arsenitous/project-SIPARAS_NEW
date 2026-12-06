<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bast_documents', function (Blueprint $table) {
            $table->text('work_details')->nullable()->after('actual_cost');
            $table->string('result_status', 100)->nullable()->after('work_details');
            $table->decimal('actual_salvage_value', 15, 2)->nullable()->after('result_status');
            $table->string('disposal_recipient', 255)->nullable()->after('actual_salvage_value');
            $table->string('location_override', 255)->nullable()->after('general_notes');
            $table->json('items_snapshot')->nullable()->after('location_override');
            $table->boolean('is_executor_manual')->default(false)->after('executor_or_vendor_name');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');

            $table->foreign('updated_by', 'fk_bast_updated_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bast_documents', function (Blueprint $table) {
            $table->dropForeign('fk_bast_updated_by');
            $table->dropColumn([
                'work_details',
                'result_status',
                'actual_salvage_value',
                'disposal_recipient',
                'location_override',
                'items_snapshot',
                'is_executor_manual',
                'updated_by',
            ]);
        });
    }
};
