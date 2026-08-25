<?php

namespace Tests\Feature;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoEmbedTest extends TestCase
{
    use RefreshDatabase;

    protected User $author;
    protected User $otherUser;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->create();
        $this->otherUser = User::factory()->create();
        $this->category = Category::factory()->create(['slug' => 'filmy-testowe']);
    }

    public function test_guest_can_embed_public_video_with_timestamp_and_autoplay(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'hls_path' => 'videos/sample/master.m3u8',
            'duration_seconds' => 120,
        ]);

        $response = $this->get(route('videos.embed', [
            'video' => $video,
            't' => 45,
            'autoplay' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee('start: 45', false);
        $response->assertSee('autoplay: true', false);
    }

    public function test_guest_cannot_embed_private_video(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PRIVATE,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $this->get(route('videos.embed', $video))
            ->assertStatus(403);
    }

    public function test_author_can_embed_private_video(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PRIVATE,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $this->actingAs($this->author)
            ->get(route('videos.embed', $video))
            ->assertStatus(200);
    }

    public function test_embed_component_renders_subtitles_if_available(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'hls_path' => 'videos/sample/master.m3u8',
        ]);

        $video->subtitles()->create([
            'lang_code' => 'pl',
            'lang_name' => 'Polski',
            'vtt_path' => 'subtitles/test.vtt',
        ]);

        $this->get(route('videos.embed', $video))
            ->assertStatus(200)
            ->assertSee('srclang="pl"', false)
            ->assertSee('label="Polski"', false);
    }

    public function test_show_view_contains_share_modal_and_embed_triggers(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'hls_path' => 'videos/sample/master.m3u8',
        ]);

        $response = $this->get(route('videos.show', $video));
        $response->assertStatus(200);
        $response->assertSee('Udostępnij');
        $response->assertSee('Osadź (iFrame)');
        $response->assertSee('Link bezpośredni');
    }

    public function test_show_view_renders_direct_mp4_meta_tags_for_discord_when_public(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'hls_path' => 'videos/sample/master.m3u8',
            'mp4_path' => 'videos/sample/video.mp4',
        ]);

        $response = $this->get(route('videos.show', $video));
        $response->assertStatus(200);
        $response->assertSee('property="og:video"', false);
        $response->assertSee('content="video/mp4"', false);
        $response->assertSee(route('videos.stream.direct', $video), false);
        $response->assertSee('name="twitter:player:stream"', false);
    }

    public function test_direct_stream_endpoint_serves_mp4(): void
    {
        \Illuminate\Support\Facades\Storage::fake(config('media.disk', 'local'));

        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'mp4_path' => 'videos/sample/video.mp4',
        ]);

        \Illuminate\Support\Facades\Storage::disk(config('media.disk', 'local'))
            ->put('videos/sample/video.mp4', 'fake-mp4-content');

        $response = $this->get(route('videos.stream.direct', $video));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'video/mp4');
        $response->assertHeader('Accept-Ranges', 'bytes');
    }
}
