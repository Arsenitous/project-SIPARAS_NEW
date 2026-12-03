<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_slo_stages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->enum('stage_key', ['asp_review', 'kd_approval', 'applicant_revision', 'direct_kd']);
            $table->string('holder_role', 40);
            $table->unsignedBigInteger('holder_user_id')->nullable();
            $table->unsignedInteger('target_hours');
            $table->timestamp('started_at');
            $table->timestamp('deadline_at');
            $table->timestamp('completed_at')->nullable();
            $table->string('action_taken', 40)->nullable();
            $table->enum('outcome', ['active', 'met_sla', 'breached_sla'])->default('active');
            $table->timestamps();

            $table->index(['ticket_id', 'outcome'], 'idx_slo_stage_ticket_outcome');
            $table->foreign('ticket_id')->references('id')->on('tickets')->cascadeOnDelete();
            $table->foreign('holder_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_slo_stages');
    }
};
