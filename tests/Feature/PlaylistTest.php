<?php

namespace Tests\Feature;

use App\Enums\PlaylistVisibility;
use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Livewire\Playlist\Create;
use App\Livewire\Playlist\Edit;
use App\Livewire\Playlist\Index;
use App\Livewire\Playlist\Show as PlaylistShow;
use App\Livewire\Playlist\UserPlaylists;
use App\Livewire\Video\Show as VideoShow;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlaylistTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $otherUser;
    protected Category $category;
    protected Video $video1;
    protected Video $video2;
    protected Video $video3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
        $this->category = Category::factory()->create();

        $this->video1 = Video::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => 'Film 1',
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'duration_seconds' => 120,
        ]);

        $this->video2 = Video::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => 'Film 2',
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'duration_seconds' => 180,
        ]);

        $this->video3 = Video::factory()->create([
            'user_id' => $this->otherUser->id,
            'category_id' => $this->category->id,
            'title' => 'Film 3',
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'duration_seconds' => 240,
        ]);
    }

    public function test_guest_can_view_public_playlists_index_and_show(): void
    {
        $publicPlaylist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Publiczna lista',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $privatePlaylist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Prywatna lista',
            'visibility' => PlaylistVisibility::PRIVATE,
        ]);

        $response = $this->get(route('playlists.index'));
        $response->assertOk();
        $response->assertSee('Publiczna lista');
        $response->assertDontSee('Prywatna lista');

        $showResponse = $this->get(route('playlists.show', $publicPlaylist));
        $showResponse->assertOk();
        $showResponse->assertSee('Publiczna lista');
    }

    public function test_guest_cannot_view_private_playlist(): void
    {
        $privatePlaylist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Prywatna lista',
            'visibility' => PlaylistVisibility::PRIVATE,
        ]);

        $response = $this->get(route('playlists.show', $privatePlaylist));
        $response->assertForbidden();
    }

    public function test_owner_can_view_own_private_playlist(): void
    {
        $privatePlaylist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Moja prywatna lista',
            'visibility' => PlaylistVisibility::PRIVATE,
        ]);

        $response = $this->actingAs($this->user)->get(route('playlists.show', $privatePlaylist));
        $response->assertOk();
        $response->assertSee('Moja prywatna lista');
    }

    public function test_user_can_create_playlist(): void
    {
        Livewire::actingAs($this->user)
            ->test(Create::class)
            ->set('title', 'Nowa wspaniała playlista')
            ->set('description', 'Opis playlisty')
            ->set('visibility', 'public')
            ->set('selectedVideos', [$this->video1->id, $this->video2->id])
            ->call('save')
            ->assertHasNoErrors();

        $playlist = Playlist::where('title', 'Nowa wspaniała playlista')->first();
        $this->assertNotNull($playlist);
        $this->assertEquals($this->user->id, $playlist->user_id);
        $this->assertCount(2, $playlist->videos);
    }

    public function test_user_can_edit_playlist_add_remove_and_reorder_videos(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Do edycji',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $item1 = $playlist->items()->create(['video_id' => $this->video1->id, 'position' => 0]);
        $item2 = $playlist->items()->create(['video_id' => $this->video2->id, 'position' => 1]);

        Livewire::actingAs($this->user)
            ->test(Edit::class, ['playlist' => $playlist])
            ->set('title', 'Zmieniony tytuł')
            ->call('saveDetails')
            ->assertHasNoErrors();

        $this->assertEquals('Zmieniony tytuł', $playlist->fresh()->title);

        // Dodanie wideo 3
        Livewire::actingAs($this->user)
            ->test(Edit::class, ['playlist' => $playlist])
            ->call('addVideo', $this->video3->id);

        $this->assertCount(3, $playlist->fresh()->videos);

        // Zmiana kolejności (moveDown dla pierwszego elementu)
        Livewire::actingAs($this->user)
            ->test(Edit::class, ['playlist' => $playlist])
            ->call('moveDown', $item1->id);

        $freshItems = $playlist->fresh()->items()->orderBy('position')->get();
        $this->assertEquals($this->video2->id, $freshItems[0]->video_id);
        $this->assertEquals($this->video1->id, $freshItems[1]->video_id);

        // Usunięcie elementu
        Livewire::actingAs($this->user)
            ->test(Edit::class, ['playlist' => $playlist])
            ->call('removeVideo', $item1->id);

        $this->assertCount(2, $playlist->fresh()->videos);
    }

    public function test_other_user_cannot_edit_playlist(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Playlista usera',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $response = $this->actingAs($this->otherUser)->get(route('playlists.edit', $playlist));
        $response->assertForbidden();
    }

    public function test_user_can_save_video_to_playlist_from_watch_page(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Moje ulubione',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        Livewire::actingAs($this->user)
            ->test(VideoShow::class, ['video' => $this->video1])
            ->call('toggleVideoInPlaylist', $playlist->id);

        $this->assertTrue($playlist->fresh()->videos->contains('id', $this->video1->id));

        // Toggle off
        Livewire::actingAs($this->user)
            ->test(VideoShow::class, ['video' => $this->video1])
            ->call('toggleVideoInPlaylist', $playlist->id);

        $this->assertFalse($playlist->fresh()->videos->contains('id', $this->video1->id));

        // Create new playlist and add
        Livewire::actingAs($this->user)
            ->test(VideoShow::class, ['video' => $this->video1])
            ->set('newPlaylistTitle', 'Utworzona z poziomu filmu')
            ->set('newPlaylistVisibility', 'private')
            ->call('createPlaylistAndAdd');

        $newPl = Playlist::where('title', 'Utworzona z poziomu filmu')->first();
        $this->assertNotNull($newPl);
        $this->assertTrue($newPl->videos->contains('id', $this->video1->id));
    }

    public function test_video_page_loads_playlist_context_with_next_and_prev(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Lista odtwarzania',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $playlist->items()->create(['video_id' => $this->video1->id, 'position' => 0]);
        $playlist->items()->create(['video_id' => $this->video2->id, 'position' => 1]);
        $playlist->items()->create(['video_id' => $this->video3->id, 'position' => 2]);

        // Oglądanie filmu środkowego (video2)
        $component = Livewire::test(VideoShow::class, [
            'video' => $this->video2,
            'list' => $playlist->uuid,
        ]);

        $component->assertSet('playlistIndex', 2)
            ->assertSet('playlistTotal', 3)
            ->assertSet('prevVideo.id', $this->video1->id)
            ->assertSet('nextVideo.id', $this->video3->id)
            ->assertSee('Lista odtwarzania')
            ->assertSee('Poprzedni')
            ->assertSee('Następny');
    }

    public function test_video_page_handles_loop_modes_in_playlist(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Lista odtwarzania',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $playlist->items()->create(['video_id' => $this->video1->id, 'position' => 0]);
        $playlist->items()->create(['video_id' => $this->video2->id, 'position' => 1]);

        // Test toggleLoop: off -> all -> one -> off
        $component = Livewire::test(VideoShow::class, [
            'video' => $this->video2, // Ostatni film
            'list' => $playlist->uuid,
        ]);

        $component->assertSet('loopMode', 'off')
            ->assertSet('nextVideo', null)
            ->call('toggleLoop')
            ->assertSet('loopMode', 'all')
            ->assertSet('nextVideo.id', $this->video1->id) // Pętla całej playlisty wraca do początku
            ->call('toggleLoop')
            ->assertSet('loopMode', 'one')
            ->call('toggleLoop')
            ->assertSet('loopMode', 'off');
    }

    public function test_video_page_handles_shuffle_mode_in_playlist(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Lista z wieloma filmami',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $playlist->items()->create(['video_id' => $this->video1->id, 'position' => 0]);
        $playlist->items()->create(['video_id' => $this->video2->id, 'position' => 1]);
        $playlist->items()->create(['video_id' => $this->video3->id, 'position' => 2]);

        $component = Livewire::test(VideoShow::class, [
            'video' => $this->video1,
            'list' => $playlist->uuid,
        ]);

        $component->assertSet('shuffle', false)
            ->call('toggleShuffle')
            ->assertSet('shuffle', true);

        // Następny film powinien być wybrany spośród pozostałych (video2 lub video3)
        $next = $component->get('nextVideo');
        $this->assertNotNull($next);
        $this->assertContains($next->id, [$this->video2->id, $this->video3->id]);
    }

    public function test_video_page_handles_autoplay_in_playlist(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->user->id,
            'title' => 'Lista testowa autostartu',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $playlist->items()->create(['video_id' => $this->video1->id, 'position' => 0]);
        $playlist->items()->create(['video_id' => $this->video2->id, 'position' => 1]);

        // Domyślnie w kontekście playlisty autoplay jest włączony
        $component = Livewire::test(VideoShow::class, [
            'video' => $this->video1,
            'list' => $playlist->uuid,
        ]);

        $component->assertSet('autoplay', true)
            ->assertSee('Autostart')
            ->call('toggleAutoplay')
            ->assertSet('autoplay', false);
    }
}
