<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('media_type', 20);
            $table->string('url', 2048);
            $table->boolean('is_thumbnail')->default(false);
            $table->timestamp('uploaded_at')->useCurrent();
            // Mirrors V2's partial unique index: at most one VIDEO_LINK/VIDEO_FILE per property.
            $table->char('video_slot', 36)->nullable()
                ->storedAs("IF(media_type IN ('VIDEO_LINK', 'VIDEO_FILE'), property_id, NULL)")
                ->unique('uk_media_single_video_per_property');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
