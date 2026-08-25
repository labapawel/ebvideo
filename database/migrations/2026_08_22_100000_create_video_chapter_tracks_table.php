<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_chapter_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('lang_code', 10);
            $table->string('lang_name', 50);
            $table->string('json_path');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->unique(['video_id', 'lang_code']);
            $table->index(['video_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_chapter_tracks');
    }
};
