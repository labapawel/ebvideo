<?php

namespace Tests\Feature;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Livewire\Video\Comments;
use App\Livewire\Video\Votes;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VideoInteractionTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Video $video;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $author = User::factory()->create();
        $category = Category::factory()->create();

        $this->video = Video::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'duration_seconds' => 100,
        ]);
    }

    public function test_user_can_vote_like_and_toggle_vote(): void
    {
        Livewire::actingAs($this->user)
            ->test(Votes::class, ['video' => $this->video])
            ->call('vote', 'like')
            ->assertSet('myVote', 'like')
            ->assertSet('likes', 1)
            ->call('vote', 'like') // toggle off
            ->assertSet('myVote', null)
            ->assertSet('likes', 0);
    }

    public function test_user_can_switch_vote_from_like_to_dislike(): void
    {
        Livewire::actingAs($this->user)
            ->test(Votes::class, ['video' => $this->video])
            ->call('vote', 'like')
            ->assertSet('myVote', 'like')
            ->assertSet('likes', 1)
            ->assertSet('dislikes', 0)
            ->call('vote', 'dislike')
            ->assertSet('myVote', 'dislike')
            ->assertSet('likes', 0)
            ->assertSet('dislikes', 1);
    }

    public function test_user_can_post_comment_and_reply(): void
    {
        Livewire::actingAs($this->user)
            ->test(Comments::class, ['video' => $this->video])
            ->set('body', 'Pierwszy komentarz testowy')
            ->call('addComment')
            ->assertSet('body', '');

        $this->assertDatabaseHas('comments', [
            'video_id' => $this->video->id,
            'user_id' => $this->user->id,
            'body' => 'Pierwszy komentarz testowy',
            'parent_id' => null,
        ]);

        $parentComment = Comment::where('video_id', $this->video->id)->first();

        Livewire::actingAs($this->user)
            ->test(Comments::class, ['video' => $this->video])
            ->call('startReply', $parentComment->id)
            ->set('replyBody', 'Odpowiedź do komentarza')
            ->call('addReply');

        $this->assertDatabaseHas('comments', [
            'video_id' => $this->video->id,
            'user_id' => $this->user->id,
            'body' => 'Odpowiedź do komentarza',
            'parent_id' => $parentComment->id,
        ]);
    }

    public function test_watch_progress_endpoint_stores_progress(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('videos.progress', $this->video), [
                'progress_seconds' => 45,
            ]);

        $response->assertStatus(204);

        $this->assertDatabaseHas('watch_histories', [
            'user_id' => $this->user->id,
            'video_id' => $this->video->id,
            'progress_seconds' => 45,
            'completed' => false,
        ]);
    }

    public function test_watch_progress_marks_completed_when_threshold_reached(): void
    {
        // 95 seconds on a 100 seconds video is 95% > 92% threshold
        $response = $this->actingAs($this->user)
            ->postJson(route('videos.progress', $this->video), [
                'progress_seconds' => 95,
            ]);

        $response->assertStatus(204);

        $this->assertDatabaseHas('watch_histories', [
            'user_id' => $this->user->id,
            'video_id' => $this->video->id,
            'completed' => true,
        ]);
    }
}
