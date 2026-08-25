<?php

namespace Database\Factories;

use App\Models\Video;
use App\Models\VideoSubtitle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoSubtitle>
 */
class VideoSubtitleFactory extends Factory
{
    protected $model = VideoSubtitle::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'video_id' => Video::factory(),
            'lang_code' => fake()->randomElement(['pl', 'en', 'de', 'es']),
            'lang_name' => fake()->randomElement(['Polski', 'English', 'Deutsch', 'Español']),
            'vtt_path' => 'subtitles/'.fake()->uuid().'.vtt',
        ];
    }
}
