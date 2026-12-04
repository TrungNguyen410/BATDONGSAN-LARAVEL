<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Databases created before the media migration was made portable to MySQL 8 still carry
 * video_slot; move them to the same video_flag key as a fresh install. A no-op everywhere else.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('media', 'video_slot')) {
            return;
        }

        Schema::table('media', function (Blueprint $table) {
            $table->dropUnique('uk_media_single_video_per_property');
            $table->dropColumn('video_slot');
        });

        Schema::table('media', function (Blueprint $table) {
            $table->unsignedTinyInteger('video_flag')->nullable()
                ->storedAs("IF(media_type IN ('VIDEO_LINK', 'VIDEO_FILE'), 1, NULL)");
            $table->unique(['property_id', 'video_flag'], 'uk_media_single_video_per_property');
        });
    }

    public function down(): void
    {
        // Not reversed: the old video_slot column cannot be created on MySQL 8 or MariaDB 10.11+.
    }
};
