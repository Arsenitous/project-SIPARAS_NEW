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
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'ppn_percent')) {
                $table->decimal('ppn_percent', 5, 2)->default(0)->after('discount_amount');
            }
            if (!Schema::hasColumn('purchase_orders', 'ppn_amount')) {
                $table->decimal('ppn_amount', 15, 2)->default(0)->after('ppn_percent');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_orders', 'ppn_amount')) {
                $table->dropColumn('ppn_amount');
            }
            if (Schema::hasColumn('purchase_orders', 'ppn_percent')) {
                $table->dropColumn('ppn_percent');
            }
        });
    }
};
