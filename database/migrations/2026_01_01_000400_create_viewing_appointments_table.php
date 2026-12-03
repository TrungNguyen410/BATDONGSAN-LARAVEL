<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('viewing_appointments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('room_label', 100)->nullable();
            $table->string('visitor_name', 150);
            $table->string('visitor_phone', 30);
            $table->text('note')->nullable();
            $table->string('expected_move_in', 50)->nullable();
            $table->integer('occupants')->nullable();
            $table->integer('vehicles')->nullable();
            $table->boolean('pets')->nullable();
            // DATETIME (stored as UTC) rather than TIMESTAMP so visit dates past 2038 stay valid.
            $table->dateTime('requested_at')->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at', 'idx_viewing_appointments_created');
            $table->index(['status', 'created_at'], 'idx_viewing_appointments_status_created');
            $table->index('visitor_phone', 'idx_viewing_appointments_visitor_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('viewing_appointments');
    }
};
