<?php

namespace Tests\Feature;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Models\Category;
use App\Models\IpWhitelist;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoAccessTest extends TestCase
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
        $this->category = Category::factory()->create(['slug' => 'test-cat']);
    }

    public function test_guest_can_view_public_video_page_and_embed(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'hls_path' => 'videos/test/master.m3u8',
        ]);

        $this->get(route('videos.show', $video))
            ->assertStatus(200);

        $this->get(route('videos.embed', $video))
            ->assertStatus(200);
    }

    public function test_guest_cannot_view_private_video(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PRIVATE,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $this->get(route('videos.show', $video))
            ->assertStatus(403);

        $this->get(route('videos.embed', $video))
            ->assertStatus(403);
    }

    public function test_authenticated_user_can_view_private_video(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PRIVATE,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $this->actingAs($this->otherUser)
            ->get(route('videos.show', $video))
            ->assertStatus(200);
    }

    public function test_internal_video_is_forbidden_for_unauthorized_ip(): void
    {
        IpWhitelist::create([
            'ip_or_cidr' => '10.0.0.0/8',
            'label' => 'VPN',
        ]);

        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::INTERNAL,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        // Request from public IP 198.51.100.1
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.1'])
            ->get(route('videos.show', $video))
            ->assertStatus(403);
    }

    public function test_internal_video_is_allowed_for_whitelisted_ip_range(): void
    {
        IpWhitelist::create([
            'ip_or_cidr' => '192.168.1.0/24',
            'label' => 'Office',
        ]);

        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::INTERNAL,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.42'])
            ->get(route('videos.show', $video))
            ->assertStatus(200);
    }

    public function test_author_can_always_view_own_video_even_if_processing_or_internal(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::INTERNAL,
            'processing_status' => VideoProcessingStatus::PROCESSING,
        ]);

        $this->actingAs($this->author)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.1'])
            ->get(route('videos.show', $video))
            ->assertStatus(200);
    }
}
