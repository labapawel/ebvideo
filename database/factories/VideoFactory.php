<?php

namespace Database\Factories;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    protected $model = Video::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = (string) Str::uuid();
        $title = fake()->sentence(4);

        return [
            'uuid' => $uuid,
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.substr($uuid, 0, 8),
            'description' => fake()->paragraph(),
            'source_path' => "videos/{$uuid}/source.mp4",
            'hls_path' => "videos/{$uuid}/master.m3u8",
            'thumbnail_path' => "thumbnails/{$uuid}.jpg",
            'duration_seconds' => fake()->numberBetween(30, 3600),
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'views_count' => fake()->numberBetween(0, 10000),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'processing_status' => VideoProcessingStatus::PENDING,
            'hls_path' => null,
            'thumbnail_path' => null,
            'duration_seconds' => 0,
        ]);
    }

    public function internal(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => VideoVisibility::INTERNAL,
        ]);
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => VideoVisibility::PRIVATE,
        ]);
    }
}
