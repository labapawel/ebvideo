<?php

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('source_path')->nullable();
            $table->string('hls_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('visibility')->default(VideoVisibility::PUBLIC->value);
            $table->string('processing_status')->default(VideoProcessingStatus::PENDING->value);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();

            $table->index('visibility');
            $table->index('processing_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
