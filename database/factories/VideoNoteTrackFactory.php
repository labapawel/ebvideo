<?php

namespace Database\Factories;

use App\Models\Video;
use App\Models\VideoNoteTrack;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoNoteTrack>
 */
class VideoNoteTrackFactory extends Factory
{
    protected $model = VideoNoteTrack::class;

    public function definition(): array
    {
        return [
            'video_id' => Video::factory(),
            'lang_code' => 'pl',
            'lang_name' => 'Polski',
            'json_path' => 'videos/'.$this->faker->uuid().'/notes/pl.json',
            'is_default' => true,
        ];
    }
}
