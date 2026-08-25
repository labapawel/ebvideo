<?php

namespace Database\Factories;

use App\Models\Video;
use App\Models\VideoChapterTrack;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoChapterTrack>
 */
class VideoChapterTrackFactory extends Factory
{
    protected $model = VideoChapterTrack::class;

    public function definition(): array
    {
        return [
            'video_id' => Video::factory(),
            'lang_code' => 'pl',
            'lang_name' => 'Polski',
            'json_path' => 'videos/'.$this->faker->uuid().'/chapters/pl.json',
            'is_default' => true,
        ];
    }
}
