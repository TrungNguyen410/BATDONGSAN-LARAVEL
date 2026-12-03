<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('broker_id')->constrained('users');
            $table->foreignId('category_id')->constrained('categories');
            $table->string('title', 255);
            $table->string('address', 500);
            $table->decimal('price', 19, 2);
            $table->string('status', 20)->default('AVAILABLE');
            $table->json('attributes');
            // Read-only index helpers replacing Postgres' GIN(attributes) for the two most-filtered keys.
            $table->string('attr_ward', 100)->nullable()
                ->storedAs("LEFT(JSON_UNQUOTE(JSON_EXTRACT(`attributes`, '$.ward')), 100)");
            $table->string('attr_transaction', 50)->nullable()
                ->storedAs("LEFT(JSON_UNQUOTE(JSON_EXTRACT(`attributes`, '$.transaction')), 50)");
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->index(['category_id', 'status', 'created_at'], 'idx_properties_category_status_created');
            $table->index(['status', 'created_at'], 'idx_properties_status_created');
            $table->index('attr_ward', 'idx_properties_attr_ward');
            $table->index('attr_transaction', 'idx_properties_attr_transaction');
            $table->index('price', 'idx_properties_price');
        });

        DB::statement('ALTER TABLE properties ADD CONSTRAINT chk_properties_price CHECK (price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
