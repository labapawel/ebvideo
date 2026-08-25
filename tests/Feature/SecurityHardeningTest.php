<?php

namespace Tests\Feature;

use App\Enums\PlaylistVisibility;
use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Jobs\ProcessVideoJob;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\UserManager;
use App\Livewire\Admin\VideoManager;
use App\Livewire\Playlist\Create as PlaylistCreate;
use App\Livewire\Playlist\Edit as PlaylistEdit;
use App\Livewire\Playlist\Show as PlaylistShow;
use App\Livewire\Video\Comments;
use App\Livewire\Video\Edit as VideoEdit;
use App\Livewire\Video\Show as VideoShow;
use App\Livewire\Video\Upload;
use App\Livewire\Video\Votes;
use App\Models\Category;
use App\Models\Playlist;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Regresja dla poprawek z audytu bezpieczenstwa: autoryzacja w panelu admina,
 * blokada konta w trwajacej sesji, ochrona tras panelu, path traversal
 * w kodzie jezyka napisow oraz wyciek metadanych filmow przez playlisty.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $regularUser;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->regularUser = User::factory()->create(['is_admin' => false]);
        $this->category = Category::factory()->create();
    }

    // --- 1. Autoryzacja akcji w komponentach panelu admina ---

    public function test_non_admin_cannot_mount_admin_components(): void
    {
        Livewire::actingAs($this->regularUser)->test(UserManager::class)->assertStatus(403);
        Livewire::actingAs($this->regularUser)->test(VideoManager::class)->assertStatus(403);
        Livewire::actingAs($this->regularUser)->test(CategoryManager::class)->assertStatus(403);
    }

    public function test_guest_cannot_mount_admin_components(): void
    {
        Livewire::test(UserManager::class)->assertStatus(403);
        Livewire::test(VideoManager::class)->assertStatus(403);
        Livewire::test(CategoryManager::class)->assertStatus(403);
    }

    /**
     * Najwazniejszy przypadek: komponent zostal zamontowany przez admina,
     * po czym konto stracilo uprawnienia. Kolejne wywolania akcji z tego
     * samego, wciaz zywego komponentu musza byc odrzucone.
     */
    public function test_demoted_admin_cannot_toggle_user_block(): void
    {
        $victim = User::factory()->create(['is_blocked' => false]);

        $component = Livewire::actingAs($this->admin)->test(UserManager::class);

        $this->demoteAdmin();

        $component->call('toggleBlock', $victim->id)->assertStatus(403);

        $this->assertFalse($victim->fresh()->is_blocked);
    }

    public function test_demoted_admin_cannot_delete_user(): void
    {
        $victim = User::factory()->create();

        $component = Livewire::actingAs($this->admin)->test(UserManager::class);

        $this->demoteAdmin();

        $component->call('deleteUser', $victim->id)->assertStatus(403);

        $this->assertDatabaseHas('users', ['id' => $victim->id]);
    }

    public function test_demoted_admin_cannot_use_video_manager_actions(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'is_blocked' => false,
        ]);

        // Po odpowiedzi 403 snapshot komponentu jest juz nieuzywalny,
        // wiec kazda akcje testujemy na swiezo zamontowanej instancji.
        $blockAttempt = Livewire::actingAs($this->admin)->test(VideoManager::class);
        $deleteAttempt = Livewire::actingAs($this->admin)->test(VideoManager::class);

        $this->demoteAdmin();

        $blockAttempt->call('toggleBlock', $video->id)->assertStatus(403);
        $this->assertFalse($video->fresh()->is_blocked);

        $deleteAttempt->call('deleteVideo', $video->id)->assertStatus(403);
        $this->assertDatabaseHas('videos', ['id' => $video->id]);
    }

    public function test_demoted_admin_cannot_use_category_manager_actions(): void
    {
        // Po odpowiedzi 403 snapshot komponentu jest juz nieuzywalny,
        // wiec kazda akcje testujemy na swiezo zamontowanej instancji.
        $saveAttempt = Livewire::actingAs($this->admin)
            ->test(CategoryManager::class)
            ->set('name', 'Nielegalna kategoria')
            ->set('slug', 'nielegalna-kategoria');

        $deleteAttempt = Livewire::actingAs($this->admin)->test(CategoryManager::class);

        $this->demoteAdmin();

        $saveAttempt->call('save')->assertStatus(403);
        $this->assertDatabaseMissing('categories', ['slug' => 'nielegalna-kategoria']);

        $deleteAttempt->call('deleteCategory', $this->category->id)->assertStatus(403);
        $this->assertDatabaseHas('categories', ['id' => $this->category->id]);
    }

    public function test_admin_actions_still_work(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'is_blocked' => false,
        ]);

        Livewire::actingAs($this->admin)
            ->test(VideoManager::class)
            ->call('toggleBlock', $video->id);

        $this->assertTrue($video->fresh()->is_blocked);

        Livewire::actingAs($this->admin)
            ->test(UserManager::class)
            ->call('toggleBlock', $this->regularUser->id);

        $this->assertTrue($this->regularUser->fresh()->is_blocked);
    }

    /**
     * Odbiera prawa administratora i odswieza aktywna sesje testowa.
     */
    private function demoteAdmin(): void
    {
        $this->admin->forceFill(['is_admin' => false])->save();

        $this->actingAs($this->admin->fresh());
    }

    // --- 2. Zablokowany uzytkownik w aktywnej sesji ---

    public function test_blocked_user_is_logged_out_mid_session(): void
    {
        $this->actingAs($this->regularUser);

        $this->get(route('dashboard'))->assertOk();

        // Admin blokuje konto juz po zalogowaniu uzytkownika.
        $this->regularUser->forceFill(['is_blocked' => true])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_blocked_user_session_is_terminated_with_error_message(): void
    {
        $this->regularUser->forceFill([
            'is_blocked' => true,
            'blocked_reason' => 'Naruszenie regulaminu',
        ])->save();

        $this->actingAs($this->regularUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_blocked_user_cannot_browse_as_authenticated(): void
    {
        $this->regularUser->forceFill(['is_blocked' => true])->save();

        $this->actingAs($this->regularUser)
            ->get(route('home'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_active_user_is_not_affected_by_blocked_middleware(): void
    {
        $this->actingAs($this->regularUser)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertAuthenticatedAs($this->regularUser);
    }

    // --- 3. Ochrona tras panelu admina na poziomie routingu ---

    public function test_admin_routes_are_guarded_for_regular_user(): void
    {
        foreach (['admin.videos', 'admin.users', 'admin.categories'] as $routeName) {
            $this->actingAs($this->regularUser)
                ->get(route($routeName))
                ->assertForbidden();
        }
    }

    public function test_guest_is_redirected_from_admin_routes(): void
    {
        foreach (['admin.videos', 'admin.users', 'admin.categories'] as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }
    }

    public function test_admin_can_open_all_admin_routes(): void
    {
        foreach (['admin.videos', 'admin.users', 'admin.categories'] as $routeName) {
            $this->actingAs($this->admin)
                ->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_blocked_admin_loses_access_to_admin_panel(): void
    {
        $this->admin->forceFill(['is_blocked' => true])->save();

        $this->actingAs($this->admin)
            ->get(route('admin.users'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    // --- 4. Path traversal w lang_code napisow ---

    public function test_upload_rejects_traversal_in_subtitle_lang_code(): void
    {
        Queue::fake();
        Storage::fake('local');

        Livewire::actingAs($this->regularUser)
            ->test(Upload::class)
            ->set('title', 'Film z napisami')
            ->set('category_id', $this->category->id)
            ->set('visibility', 'public')
            ->set('videoFile', UploadedFile::fake()->create('movie.mp4', 512, 'video/mp4'))
            ->call('addSubtitle')
            ->set('subtitles.0.file', UploadedFile::fake()->create('napisy.vtt', 4, 'text/vtt'))
            ->set('subtitles.0.lang_code', '../../../../etc/passwd')
            ->set('subtitles.0.lang_name', 'Zlosliwe')
            ->call('save')
            ->assertHasErrors(['subtitles.0.lang_code']);

        $this->assertDatabaseMissing('videos', ['title' => 'Film z napisami']);
        Queue::assertNotPushed(ProcessVideoJob::class);
    }

    public function test_upload_accepts_plain_lang_code(): void
    {
        Queue::fake();
        Storage::fake('local');

        Livewire::actingAs($this->regularUser)
            ->test(Upload::class)
            ->set('title', 'Film z poprawnymi napisami')
            ->set('category_id', $this->category->id)
            ->set('visibility', 'public')
            ->set('videoFile', UploadedFile::fake()->create('movie.mp4', 512, 'video/mp4'))
            ->call('addSubtitle')
            ->set('subtitles.0.file', UploadedFile::fake()->create('napisy.vtt', 4, 'text/vtt'))
            ->set('subtitles.0.lang_code', 'pl-PL')
            ->set('subtitles.0.lang_name', 'Polski')
            ->call('save')
            ->assertHasNoErrors();

        Queue::assertPushed(ProcessVideoJob::class, function (ProcessVideoJob $job) {
            return $job->pendingSubtitles[0]['lang_code'] === 'pl-PL';
        });
    }

    public function test_video_edit_rejects_traversal_in_subtitle_lang_code(): void
    {
        Storage::fake('local');

        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
        ]);

        Livewire::actingAs($this->regularUser)
            ->test(VideoEdit::class, ['video' => $video])
            ->call('addSubtitleRow')
            ->set('newSubtitles.0.file', UploadedFile::fake()->create('napisy.vtt', 4, 'text/vtt'))
            ->set('newSubtitles.0.lang_code', '..\\..\\windows\\system32')
            ->set('newSubtitles.0.lang_name', 'Zlosliwe')
            ->call('save')
            ->assertHasErrors(['newSubtitles.0.lang_code']);

        $this->assertDatabaseCount('video_subtitles', 0);
    }

    public function test_lang_code_sanitizer_strips_path_characters(): void
    {
        $this->assertSame('etcpasswd', Upload::sanitizeLangCode('../../etc/passwd'));
        $this->assertSame('', Upload::sanitizeLangCode('../'));
        $this->assertSame('pl', Upload::sanitizeLangCode('pl'));
        $this->assertSame('0123456789', Upload::sanitizeLangCode('01234567890123'));
    }

    // --- 5. Metadane filmow niepublicznych na playlistach ---

    public function test_public_playlist_hides_metadata_of_private_videos(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->regularUser->id,
            'title' => 'Publiczna lista z pulapka',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $publicVideo = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'title' => 'Jawny material',
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $privateVideo = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'title' => 'Tajny material roboczy',
            'visibility' => VideoVisibility::PRIVATE,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $playlist->items()->create(['video_id' => $publicVideo->id, 'position' => 0]);
        $playlist->items()->create(['video_id' => $privateVideo->id, 'position' => 1]);

        // Gosc widzi wylacznie material publiczny.
        $this->get(route('playlists.show', $playlist))
            ->assertOk()
            ->assertSee('Jawny material')
            ->assertDontSee('Tajny material roboczy');

        // Wlasciciel widzi komplet.
        $this->actingAs($this->regularUser)
            ->get(route('playlists.show', $playlist))
            ->assertOk()
            ->assertSee('Tajny material roboczy');
    }

    public function test_public_playlist_hides_blocked_videos_from_strangers(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->regularUser->id,
            'title' => 'Lista z zablokowanym filmem',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $blockedVideo = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'title' => 'Material zablokowany przez admina',
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'is_blocked' => true,
        ]);

        $playlist->items()->create(['video_id' => $blockedVideo->id, 'position' => 0]);

        $stranger = User::factory()->create();

        Livewire::actingAs($stranger)
            ->test(PlaylistShow::class, ['playlist' => $playlist])
            ->assertDontSee('Material zablokowany przez admina');
    }

    public function test_playlist_create_ignores_videos_the_user_cannot_see(): void
    {
        $author = User::factory()->create();

        $foreignPendingVideo = Video::factory()->create([
            'user_id' => $author->id,
            'category_id' => $this->category->id,
            'title' => 'Cudzy material w przetwarzaniu',
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::PENDING,
        ]);

        $ownVideo = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        Livewire::actingAs($this->regularUser)
            ->test(PlaylistCreate::class)
            ->set('title', 'Proba podpiecia cudzego filmu')
            ->set('visibility', 'public')
            ->set('selectedVideos', [$ownVideo->id, $foreignPendingVideo->id])
            ->call('save')
            ->assertHasNoErrors();

        $playlist = Playlist::where('title', 'Proba podpiecia cudzego filmu')->firstOrFail();

        $this->assertTrue($playlist->videos->contains('id', $ownVideo->id));
        $this->assertFalse($playlist->videos->contains('id', $foreignPendingVideo->id));
    }

    public function test_playlist_edit_rejects_adding_invisible_video(): void
    {
        $playlist = Playlist::create([
            'user_id' => $this->regularUser->id,
            'title' => 'Moja lista',
            'visibility' => PlaylistVisibility::PUBLIC,
        ]);

        $author = User::factory()->create();

        $pendingVideo = Video::factory()->create([
            'user_id' => $author->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::PENDING,
        ]);

        try {
            Livewire::actingAs($this->regularUser)
                ->test(PlaylistEdit::class, ['playlist' => $playlist])
                ->call('addVideo', $pendingVideo->id);
            $this->fail('Nieprzetworzony cudzy film nie powinien trafic na playliste.');
        } catch (ModelNotFoundException) {
            // Oczekiwane - zapytanie z visibleTo() nie zwraca tego filmu.
        }

        $this->assertCount(0, $playlist->fresh()->videos);
    }

    // --- 6. Wlasciwosci oznaczone atrybutem Locked ---

    public function test_video_model_is_locked_on_show_component(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $privateVideo = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PRIVATE,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(VideoShow::class, ['video' => $video])
            ->set('video', $privateVideo);
    }

    public function test_comment_editing_id_is_locked(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->regularUser)
            ->test(Comments::class, ['video' => $video])
            ->set('editingId', 999);
    }

    public function test_vote_counters_are_locked(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
        ]);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->regularUser)
            ->test(Votes::class, ['video' => $video])
            ->set('likes', 999999);
    }
}
