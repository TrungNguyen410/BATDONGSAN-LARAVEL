<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Final shape of the Java `users` table after Flyway V1, V7, V10, V14, V17, V18, V19, V21, V24.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('username', 50)->unique('users_username_key');
            $table->string('password_hash', 255);
            $table->string('full_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            // Mirrors V10's unique index on regexp_replace(phone, '\s+', ''): whitespace-stripped,
            // blank phones become NULL so they never collide (UNIQUE allows many NULLs).
            $table->string('phone_normalized', 30)
                ->nullable()
                ->storedAs("NULLIF(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(phone), ' ', ''), '\\t', ''), '\\n', ''), '\\r', ''), '')")
                ->unique('users_phone_normalized_unique');
            $table->string('email', 254)->unique('users_email_key');
            $table->string('role', 20);
            $table->string('status', 20)->default('ACTIVE');
            $table->string('avatar_url', 2048)->nullable();
            $table->string('facebook_url', 2048)->nullable();
            $table->string('tiktok_url', 2048)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('password_changed_at')->useCurrent();

            $table->index(['role', 'status'], 'idx_users_role_status');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
