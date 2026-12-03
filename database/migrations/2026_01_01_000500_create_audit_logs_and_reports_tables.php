<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('actor_id')->constrained('users');
            $table->string('action', 40);
            $table->string('entity_name', 100);
            $table->uuid('entity_id')->nullable();
            $table->string('target_label', 255)->nullable();
            $table->string('detail', 500)->nullable();
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            // Postgres timestamptz keeps microseconds; without them two actions in one second would tie on the newest-first list.
            $table->timestamp('timestamp', 6)->useCurrent();

            $table->index(['actor_id', 'timestamp'], 'idx_audit_logs_actor_timestamp');
            $table->index(['entity_name', 'entity_id'], 'idx_audit_logs_entity');
            $table->index('timestamp', 'idx_audit_logs_timestamp');
        });

        // Kept from V1 although no Java controller/service reads or writes it.
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignUuid('reporter_id')->constrained('users');
            $table->text('reason');
            $table->string('status', 20)->default('PENDING');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['status', 'created_at'], 'idx_reports_status_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::dropIfExists('audit_logs');
    }
};
