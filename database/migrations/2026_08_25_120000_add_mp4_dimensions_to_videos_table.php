<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            // Wymiary wygenerowanego MP4 – trafiają do og:video:width/height,
            // dzięki czemu Discord rezerwuje kafelek o właściwych proporcjach.
            $table->unsignedSmallInteger('mp4_width')->nullable()->after('mp4_path');
            $table->unsignedSmallInteger('mp4_height')->nullable()->after('mp4_width');
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['mp4_width', 'mp4_height']);
        });
    }
};
