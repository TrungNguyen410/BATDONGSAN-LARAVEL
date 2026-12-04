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
            // video_flag is 1 for a video and NULL otherwise, and the unique key ignores NULLs, so
            // images are not limited by it. The generated column must not be derived from
            // property_id: MySQL 8 refuses a cascading foreign key on a stored generated column's
            // base column (error 1215), and MariaDB 10.11+ refuses an IF() returning a CHAR column
            // (error 1901).
            $table->unsignedTinyInteger('video_flag')->nullable()
                ->storedAs("IF(media_type IN ('VIDEO_LINK', 'VIDEO_FILE'), 1, NULL)");
            $table->unique(['property_id', 'video_flag'], 'uk_media_single_video_per_property');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
