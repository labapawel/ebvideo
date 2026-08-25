<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_subtitles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('lang_code', 10);
            $table->string('lang_name', 50);
            $table->string('vtt_path');
            $table->timestamps();

            $table->index(['video_id', 'lang_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_subtitles');
    }
};
