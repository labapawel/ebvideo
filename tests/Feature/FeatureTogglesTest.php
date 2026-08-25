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

/**
 * Przełączniki z .env: FEATURE_COMMENTS i FEATURE_VOTES.
 *
 * Wyłączenie funkcji ma nie tylko chować przyciski, ale też odrzucać akcje
 * wywołane bezpośrednim żądaniem do komponentu Livewire.
 */
class FeatureTogglesTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Video $video;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->video = Video::factory()->create([
            'user_id' => User::factory()->create()->id,
            'category_id' => Category::factory()->create()->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'duration_seconds' => 100,
        ]);
    }

    // --- Komentarze ---

    public function test_comments_are_enabled_by_default(): void
    {
        Livewire::actingAs($this->user)
            ->test(Comments::class, ['video' => $this->video])
            ->set('body', 'Komentarz przy włączonej funkcji')
            ->call('addComment');

        $this->assertDatabaseHas('comments', [
            'video_id' => $this->video->id,
            'body' => 'Komentarz przy włączonej funkcji',
        ]);
    }

    public function test_disabled_comments_reject_adding(): void
    {
        config()->set('features.comments', false);

        Livewire::actingAs($this->user)
            ->test(Comments::class, ['video' => $this->video])
            ->set('body', 'Nie powinno przejść')
            ->call('addComment')
            ->assertStatus(403);

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_disabled_comments_reject_replies_and_edits(): void
    {
        $comment = Comment::query()->create([
            'user_id' => $this->user->id,
            'video_id' => $this->video->id,
            'parent_id' => null,
            'body' => 'Komentarz sprzed wyłączenia funkcji',
        ]);

        config()->set('features.comments', false);

        Livewire::actingAs($this->user)
            ->test(Comments::class, ['video' => $this->video])
            ->call('startReply', $comment->id)
            ->assertStatus(403);

        Livewire::actingAs($this->user)
            ->test(Comments::class, ['video' => $this->video])
            ->call('startEdit', $comment->id)
            ->assertStatus(403);
    }

    public function test_disabled_comments_hide_existing_thread_on_video_page(): void
    {
        Comment::query()->create([
            'user_id' => $this->user->id,
            'video_id' => $this->video->id,
            'parent_id' => null,
            'body' => 'Stary komentarz do ukrycia',
        ]);

        config()->set('features.comments', false);

        Livewire::actingAs($this->user)
            ->test(Comments::class, ['video' => $this->video])
            ->assertDontSee('Stary komentarz do ukrycia')
            ->assertDontSee('Dodaj komentarz...');
    }

    // --- Oceny (łapki) ---

    public function test_votes_are_enabled_by_default(): void
    {
        Livewire::actingAs($this->user)
            ->test(Votes::class, ['video' => $this->video])
            ->call('vote', 'like')
            ->assertSet('likes', 1);
    }

    public function test_disabled_votes_reject_voting(): void
    {
        config()->set('features.votes', false);

        Livewire::actingAs($this->user)
            ->test(Votes::class, ['video' => $this->video])
            ->call('vote', 'like')
            ->assertStatus(403);

        $this->assertDatabaseCount('video_votes', 0);
    }

    public function test_disabled_votes_hide_counters(): void
    {
        config()->set('features.votes', false);

        Livewire::actingAs($this->user)
            ->test(Votes::class, ['video' => $this->video])
            ->assertDontSee('Lubię to')
            ->assertDontSee('Zaloguj się, aby zagłosować');
    }
}
