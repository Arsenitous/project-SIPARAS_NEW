<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slo_configurations', function (Blueprint $table) {
            $table->id();
            $table->enum('procedure_type', ['perbaikan', 'pengadaan', 'mutasi', 'pemutihan', 'pemeliharaan']);
            $table->enum('urgency_level', ['rendah', 'sedang', 'tinggi_darurat']);
            $table->unsignedInteger('target_hours')->comment('Target waktu penyelesaian dalam jam');
            $table->unsignedTinyInteger('warning_threshold_pct')->default(75)->comment('Persen waktu terpakai saat mulai warning');
            $table->string('description', 255)->nullable()->comment('Keterangan / catatan SLO');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['procedure_type', 'urgency_level'], 'uq_slo_proc_urgency');
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slo_configurations');
    }
};
