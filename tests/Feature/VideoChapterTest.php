<?php

namespace Tests\Feature;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Livewire\Video\Chapters;
use App\Livewire\Video\Show;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use App\Services\ChapterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VideoChapterTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Video $video;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->user = User::factory()->create();
        $category = Category::factory()->create();

        $this->video = Video::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'hls_path' => 'videos/test/master.m3u8',
            'duration_seconds' => 900,
        ]);
    }

    public function test_owner_can_save_chapters_with_descriptions(): void
    {
        Livewire::actingAs($this->user)
            ->test(Chapters::class, ['video' => $this->video])
            ->set('langCode', 'pl')
            ->set('langName', 'Polski')
            ->set('rows', [
                ['start' => '0:00', 'title' => 'Wstęp', 'description' => 'Krótkie wprowadzenie.'],
                ['start' => '4:31', 'title' => 'Instalacja', 'description' => ''],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $track = $this->video->fresh()->chapterTracks()->firstOrFail();

        $this->assertSame('pl', $track->lang_code);
        $this->assertTrue($track->is_default);
        Storage::disk('local')->assertExists($track->json_path);

        $chapters = $track->chapters();

        $this->assertCount(2, $chapters);
        $this->assertSame(0, $chapters[0]['start']);
        $this->assertSame('Wstęp', $chapters[0]['title']);
        $this->assertSame('Krótkie wprowadzenie.', $chapters[0]['description']);
        $this->assertSame(271, $chapters[1]['start']);
        $this->assertNull($chapters[1]['description']);
    }

    public function test_chapters_are_sorted_and_empty_titles_dropped(): void
    {
        Livewire::actingAs($this->user)
            ->test(Chapters::class, ['video' => $this->video])
            ->set('rows', [
                ['start' => '5:00', 'title' => 'Drugi', 'description' => ''],
                ['start' => '1:00', 'title' => 'Pierwszy', 'description' => ''],
                ['start' => '7:00', 'title' => '', 'description' => 'bez tytułu'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $chapters = $this->video->fresh()->chapterTracks()->firstOrFail()->chapters();

        $this->assertCount(2, $chapters);
        $this->assertSame('Pierwszy', $chapters[0]['title']);
        $this->assertSame('Drugi', $chapters[1]['title']);
    }

    public function test_owner_can_open_chapter_editor(): void
    {
        $this->actingAs($this->user)
            ->get(route('videos.chapters', $this->video))
            ->assertOk()
            ->assertSee('Rozdziały materiału')
            ->assertSee('Dodaj kolejny rozdział');
    }

    public function test_stranger_cannot_open_chapter_editor(): void
    {
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get(route('videos.chapters', $this->video))
            ->assertForbidden();
    }

    public function test_import_parses_youtube_style_list(): void
    {
        Livewire::actingAs($this->user)
            ->test(Chapters::class, ['video' => $this->video])
            ->set('rows', [['start' => '0:00', 'title' => '', 'description' => '']])
            ->set('importText', "0:00 Wstęp\n4:31 Instalacja — konfiguracja środowiska\n12:05 Podsumowanie")
            ->call('importChapters')
            ->assertHasNoErrors()
            ->assertSet('rows.1.title', 'Instalacja')
            ->assertSet('rows.1.start', '4:31')
            ->assertSet('rows.1.description', 'konfiguracja środowiska')
            ->assertSet('rows.2.start', '12:05');
    }

    public function test_import_parses_webvtt_chapters(): void
    {
        $vtt = "WEBVTT\n\n00:00:00.000 --> 00:04:31.000\nWstęp\n\n00:04:31.000 --> 00:12:05.000\nInstalacja\n";

        Livewire::actingAs($this->user)
            ->test(Chapters::class, ['video' => $this->video])
            ->set('rows', [['start' => '0:00', 'title' => '', 'description' => '']])
            ->set('importText', $vtt)
            ->call('importChapters')
            ->assertHasNoErrors()
            ->assertSet('rows.0.title', 'Wstęp')
            ->assertSet('rows.1.title', 'Instalacja')
            ->assertSet('rows.1.start', '4:31');
    }

    public function test_chapters_are_passed_to_player_view(): void
    {
        app(ChapterService::class)->store($this->video, 'pl', 'Polski', [
            ['start' => 0, 'title' => 'Wstęp', 'description' => 'Opis wstępu'],
            ['start' => 271, 'title' => 'Instalacja', 'description' => null],
        ], true);

        Livewire::test(Show::class, ['video' => $this->video])
            ->assertViewHas('chapters', fn (array $chapters) => count($chapters) === 2
                && $chapters[0]['title'] === 'Wstęp'
                && $chapters[1]['start'] === 271)
            ->assertSee('Instalacja');
    }

    public function test_missing_language_falls_back_to_default_track(): void
    {
        $service = app(ChapterService::class);

        $service->store($this->video, 'pl', 'Polski', [
            ['start' => 0, 'title' => 'Wstęp'],
        ], true);

        $this->video->load('chapterTracks');

        // Język, którego nie ma – powinniśmy dostać ścieżkę domyślną, nie pustkę.
        $resolved = $this->video->resolveChapterTrack('de');

        $this->assertNotNull($resolved['track']);
        $this->assertSame('pl', $resolved['track']->lang_code);
        $this->assertSame('Wstęp', $resolved['chapters'][0]['title']);
    }

    public function test_second_language_track_is_stored_separately(): void
    {
        $service = app(ChapterService::class);

        $service->store($this->video, 'pl', 'Polski', [['start' => 0, 'title' => 'Wstęp']], true);
        $service->store($this->video, 'en', 'English', [['start' => 0, 'title' => 'Intro']], false);

        $video = $this->video->fresh()->load('chapterTracks');

        $this->assertCount(2, $video->chapterTracks);
        $this->assertSame('Intro', $video->resolveChapterTrack('en')['chapters'][0]['title']);
        $this->assertSame('Wstęp', $video->resolveChapterTrack('pl')['chapters'][0]['title']);

        // Domyślna pozostaje dokładnie jedna.
        $this->assertSame(1, $video->chapterTracks->where('is_default', true)->count());
    }

    public function test_chapter_starts_are_whole_seconds(): void
    {
        // Plyr dopasowuje tooltip przez time === Math.round(seekTime),
        // więc ułamkowy start dałby marker bez podpowiedzi.
        $chapters = app(ChapterService::class)->normalize([
            ['start' => 12.7, 'title' => 'Rozdział'],
        ]);

        $this->assertSame(13, $chapters[0]['start']);
    }

    public function test_chapters_beyond_duration_are_rejected(): void
    {
        $chapters = app(ChapterService::class)->normalize([
            ['start' => 10, 'title' => 'W zakresie'],
            ['start' => 5000, 'title' => 'Poza filmem'],
        ], 900);

        $this->assertCount(1, $chapters);
        $this->assertSame('W zakresie', $chapters[0]['title']);
    }

    public function test_deleting_track_removes_file_and_row(): void
    {
        $track = app(ChapterService::class)->store($this->video, 'pl', 'Polski', [
            ['start' => 0, 'title' => 'Wstęp'],
        ], true);

        $path = $track->json_path;
        Storage::disk('local')->assertExists($path);

        Livewire::actingAs($this->user)
            ->test(Chapters::class, ['video' => $this->video])
            ->call('deleteTrack', 'pl');

        Storage::disk('local')->assertMissing($path);
        $this->assertSame(0, $this->video->fresh()->chapterTracks()->count());
    }
}
