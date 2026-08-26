<?php

namespace Tests\Feature;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoSlugTest extends TestCase
{
    use RefreshDatabase;

    protected User $author;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->create();
        $this->category = Category::factory()->create(['slug' => 'filmy-testowe']);
    }

    private function makeVideo(array $attributes = []): Video
    {
        return Video::factory()->create(array_merge([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'hls_path' => 'videos/sample/master.m3u8',
        ], $attributes));
    }

    public function test_slug_is_generated_from_title(): void
    {
        $video = Video::create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'title' => 'Zażółć gęślą jaźń',
        ]);

        $this->assertSame('zazolc-gesla-jazn', $video->slug);
    }

    public function test_duplicate_titles_receive_distinct_slugs(): void
    {
        $first = Video::create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'title' => 'Ten sam tytuł',
        ]);

        $second = Video::create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'title' => 'Ten sam tytuł',
        ]);

        $this->assertSame('ten-sam-tytul', $first->slug);
        $this->assertSame('ten-sam-tytul-2', $second->slug);
    }

    public function test_title_without_sluggable_characters_falls_back_to_uuid(): void
    {
        $video = Video::create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'title' => '???',
        ]);

        $this->assertNotEmpty($video->slug);
        $this->assertStringStartsWith('film-', $video->slug);
    }

    public function test_video_url_uses_slug_not_uuid(): void
    {
        $video = $this->makeVideo(['title' => 'Wakacje w Grecji']);

        $url = route('videos.show', $video);

        $this->assertStringContainsString($video->slug, $url);
        $this->assertStringNotContainsString($video->uuid, $url);
    }

    public function test_video_is_reachable_by_slug(): void
    {
        $video = $this->makeVideo(['title' => 'Film o kotach']);

        $this->get('/video/'.$video->slug)->assertStatus(200);
    }

    public function test_legacy_uuid_url_still_resolves(): void
    {
        $video = $this->makeVideo(['title' => 'Stary link']);

        // Linki wysłane przed migracją na slugi nadal muszą działać.
        $this->get('/video/'.$video->uuid)->assertStatus(200);
    }

    public function test_changing_title_updates_slug(): void
    {
        $video = $this->makeVideo(['title' => 'Pierwsza wersja']);

        $video->update(['title' => 'Druga wersja']);

        $this->assertSame('druga-wersja', $video->fresh()->slug);
    }

    public function test_changing_only_description_keeps_slug(): void
    {
        $video = $this->makeVideo(['title' => 'Bez zmian']);
        $originalSlug = $video->slug;

        $video->update(['description' => 'Nowy opis']);

        $this->assertSame($originalSlug, $video->fresh()->slug);
    }

    public function test_stream_routes_use_slug(): void
    {
        $video = $this->makeVideo(['title' => 'Strumień testowy']);

        $this->assertStringContainsString($video->slug, $video->streamUrl());
        $this->assertStringContainsString($video->slug, $video->directMp4Url());
    }
}
