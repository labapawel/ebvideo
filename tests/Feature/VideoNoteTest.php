<?php

namespace Tests\Feature;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Livewire\Video\Notes;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use App\Services\NoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VideoNoteTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Video $video;

    protected NoteService $noteService;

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

        $this->noteService = app(NoteService::class);
    }

    public function test_owner_can_store_and_retrieve_notes(): void
    {
        $md = "Kod instalacyjny:\n\n```js\nconsole.log('hello');\n```";

        $track = $this->noteService->store($this->video, 'pl', 'Polski', [
            ['start' => 0, 'end' => 30, 'title' => 'Wstęp', 'md' => $md],
            ['start' => 45, 'end' => 90, 'title' => 'Krok 2', 'md' => 'Czysty tekst'],
        ], true);

        $this->assertNotNull($track);
        $this->assertSame('pl', $track->lang_code);
        $this->assertTrue($track->is_default);
        Storage::disk('local')->assertExists($track->json_path);

        $notes = $track->notes();

        $this->assertCount(2, $notes);
        $this->assertSame(0, $notes[0]['start']);
        $this->assertSame(30, $notes[0]['end']);
        $this->assertSame('Wstęp', $notes[0]['title']);
        $this->assertStringContainsString('<pre><code class="language-js">', $notes[0]['html']);
        $this->assertStringContainsString('console.log', $notes[0]['html']);

        $this->assertSame(45, $notes[1]['start']);
        $this->assertSame(90, $notes[1]['end']);
        $this->assertStringContainsString('<p>Czysty tekst</p>', $notes[1]['html']);
    }

    public function test_notes_are_sorted_and_empty_dropped(): void
    {
        $normalized = $this->noteService->normalize([
            ['start' => 50, 'end' => 80, 'title' => 'Późniejsza', 'md' => 'Treść 2'],
            ['start' => 10, 'end' => 30, 'title' => 'Wcześniejsza', 'md' => 'Treść 1'],
            ['start' => 20, 'end' => 40, 'title' => '', 'md' => ''], // pusta - powinna być odrzucona
        ], 900);

        $this->assertCount(2, $normalized);
        $this->assertSame('Wcześniejsza', $normalized[0]['title']);
        $this->assertSame('Późniejsza', $normalized[1]['title']);
    }

    public function test_overlapping_notes_are_preserved(): void
    {
        $normalized = $this->noteService->normalize([
            ['start' => 10, 'end' => 100, 'title' => 'Długi kontekst', 'md' => 'Opis kontekstu'],
            ['start' => 20, 'end' => 40, 'title' => 'Krótki snippet', 'md' => '```bash\nnpm run dev\n```'],
        ], 900);

        $this->assertCount(2, $normalized);
        $this->assertSame(10, $normalized[0]['start']);
        $this->assertSame(100, $normalized[0]['end']);
        $this->assertSame(20, $normalized[1]['start']);
        $this->assertSame(40, $normalized[1]['end']);
    }

    public function test_default_duration_is_applied_when_end_is_missing_or_invalid(): void
    {
        $defaultDuration = (int) config('media.notes.default_duration_seconds', 20);

        $normalized = $this->noteService->normalize([
            ['start' => 15, 'title' => 'Brak end', 'md' => 'Treść'],
            ['start' => 40, 'end' => 30, 'title' => 'End mniejszy niż start', 'md' => 'Treść 2'],
            ['start' => 70, 'end' => 70, 'title' => 'End równy start', 'md' => 'Treść 3'],
        ], 900);

        $this->assertCount(3, $normalized);
        $this->assertSame(15 + $defaultDuration, $normalized[0]['end']);
        $this->assertSame(40 + $defaultDuration, $normalized[1]['end']);
        $this->assertSame(70 + $defaultDuration, $normalized[2]['end']);
    }

    public function test_notes_beyond_duration_are_rejected(): void
    {
        $normalized = $this->noteService->normalize([
            ['start' => 10, 'end' => 50, 'title' => 'W zakresie', 'md' => 'Ok'],
            ['start' => 1200, 'end' => 1300, 'title' => 'Poza filmem', 'md' => 'Brak'],
        ], 900);

        $this->assertCount(1, $normalized);
        $this->assertSame('W zakresie', $normalized[0]['title']);
    }

    public function test_markdown_html_is_escaped(): void
    {
        $xss = "<script>alert('xss')</script>\n<img src=x onerror=\"alert(1)\">\n<div onclick=\"bad()\">Klik</div>";
        $html = $this->noteService->renderMarkdown($xss);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<div', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&lt;img', $html);
        $this->assertStringContainsString('&lt;div', $html);
    }

    public function test_unsafe_links_are_stripped(): void
    {
        $unsafe = "[Link](javascript:alert('xss'))\n![Obraz](javascript:alert('xss'))";
        $html = $this->noteService->renderMarkdown($unsafe);

        $this->assertStringNotContainsString('href="javascript:', $html);
        $this->assertStringNotContainsString('src="javascript:', $html);
    }

    public function test_missing_language_falls_back_to_default_track(): void
    {
        $this->noteService->store($this->video, 'pl', 'Polski', [
            ['start' => 0, 'end' => 20, 'title' => 'Wstęp', 'md' => 'Notatka PL'],
        ], true);

        $this->video->load('noteTracks');

        $resolved = $this->video->resolveNoteTrack('de');

        $this->assertNotNull($resolved['track']);
        $this->assertSame('pl', $resolved['track']->lang_code);
        $this->assertSame('Wstęp', $resolved['notes'][0]['title']);
    }

    public function test_second_language_track_is_stored_separately(): void
    {
        $this->noteService->store($this->video, 'pl', 'Polski', [
            ['start' => 0, 'end' => 20, 'title' => 'Wstęp', 'md' => 'Tekst PL'],
        ], true);

        $this->noteService->store($this->video, 'en', 'English', [
            ['start' => 0, 'end' => 20, 'title' => 'Intro', 'md' => 'Text EN'],
        ], false);

        $video = $this->video->fresh()->load('noteTracks');

        $this->assertCount(2, $video->noteTracks);
        $this->assertSame('Intro', $video->resolveNoteTrack('en')['notes'][0]['title']);
        $this->assertSame('Wstęp', $video->resolveNoteTrack('pl')['notes'][0]['title']);
        $this->assertSame(1, $video->noteTracks->where('is_default', true)->count());
    }

    public function test_deleting_track_removes_file_and_row(): void
    {
        $track = $this->noteService->store($this->video, 'pl', 'Polski', [
            ['start' => 0, 'end' => 20, 'title' => 'Wstęp', 'md' => 'Notatka'],
        ], true);

        $path = $track->json_path;
        Storage::disk('local')->assertExists($path);

        // Zapis pustych notatek usuwa ścieżkę i plik
        $result = $this->noteService->store($this->video, 'pl', 'Polski', []);

        $this->assertNull($result);
        Storage::disk('local')->assertMissing($path);
        $this->assertSame(0, $this->video->fresh()->noteTracks()->count());
    }

    public function test_notes_renders_on_the_fly_if_html_is_missing(): void
    {
        $track = $this->noteService->store($this->video, 'pl', 'Polski', [
            ['start' => 0, 'end' => 20, 'title' => 'Wstęp', 'md' => '**Pogrubienie**'],
        ], true);

        // Modyfikujemy plik JSON na dysku, usuwając pole 'html'
        $disk = Storage::disk('local');
        $data = json_decode((string) $disk->get($track->json_path), true);
        unset($data['notes'][0]['html']);
        $disk->put($track->json_path, json_encode($data));

        $notes = $track->notes();

        $this->assertCount(1, $notes);
        $this->assertStringContainsString('<strong>Pogrubienie</strong>', $notes[0]['html']);
    }

    public function test_owner_can_open_note_editor(): void
    {
        $this->actingAs($this->user)
            ->get(route('videos.notes', $this->video))
            ->assertOk()
            ->assertSee('Opisy i notatki zsynchronizowane')
            ->assertSee('Dodaj kolejną notatkę');
    }

    public function test_stranger_cannot_open_note_editor(): void
    {
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get(route('videos.notes', $this->video))
            ->assertForbidden();
    }

    public function test_owner_can_save_notes_via_livewire(): void
    {
        Livewire::actingAs($this->user)
            ->test(Notes::class, ['video' => $this->video])
            ->set('langCode', 'pl')
            ->set('langName', 'Polski')
            ->set('rows', [
                ['start' => '0:00', 'end' => '0:30', 'title' => 'Wstęp', 'md' => 'Notatka 1'],
                ['start' => '1:00', 'end' => '1:45', 'title' => 'Kod', 'md' => '```js\nconsole.log(1);\n```'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $track = $this->video->fresh()->noteTracks()->firstOrFail();
        $this->assertSame('pl', $track->lang_code);
        $this->assertTrue($track->is_default);

        $notes = $track->notes();
        $this->assertCount(2, $notes);
        $this->assertSame(0, $notes[0]['start']);
        $this->assertSame(30, $notes[0]['end']);
        $this->assertSame(60, $notes[1]['start']);
        $this->assertSame(105, $notes[1]['end']);
    }

    public function test_toggle_preview_renders_markdown(): void
    {
        Livewire::actingAs($this->user)
            ->test(Notes::class, ['video' => $this->video])
            ->set('rows.0.md', '**Ważny tekst**')
            ->call('togglePreview', 0)
            ->assertSet('previewing.0', true)
            ->assertSeeHtml('<strong>Ważny tekst</strong>');
    }

    public function test_notes_are_passed_to_show_player_view(): void
    {
        $service = app(NoteService::class);
        $service->store($this->video, 'pl', 'Polski', [
            ['start' => 10, 'end' => 25, 'title' => 'Część 1', 'md' => "Kod:\n```js\nconst a = 1;\n```"],
        ]);

        $this->actingAs($this->user)
            ->get(route('videos.show', $this->video))
            ->assertOk()
            ->assertSee('mytube-stage__notes', false)
            ->assertSee('language-js', false)
            ->assertSee('Opisy');
    }

    public function test_notes_panel_is_not_rendered_when_video_has_no_notes(): void
    {
        $this->actingAs($this->user)
            ->get(route('videos.show', $this->video))
            ->assertOk()
            ->assertDontSee('mytube-stage__notes', false);
    }
}
