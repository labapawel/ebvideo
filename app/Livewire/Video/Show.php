<?php

namespace App\Livewire\Video;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Video;
use App\Models\WatchHistory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Strona filmu: odtwarzacz HLS, metadane oraz zagnieżdżone komponenty
 * głosowania, komentarzy i wsparcia dla playlist (w tym odtwarzanie w pętli i losowo).
 */
#[Layout('layouts.app')]
class Show extends Component
{
    /** Model rozstrzygany przez routing – klient nie może go podmienić. */
    #[Locked]
    public Video $video;

    #[Url(as: 'list')]
    public ?string $listUuid = null;

    #[Url(as: 'loop')]
    public ?string $loopMode = null; // 'off', 'all', 'one'

    #[Url(as: 'shuffle')]
    public bool $shuffle = false;

    #[Url(as: 'autoplay')]
    public bool $autoplay = true;

    // Kontekst playlisty wyliczamy po stronie serwera; klient nie ma prawa go nadpisać.
    #[Locked]
    public ?Playlist $playlist = null;
    #[Locked]
    public ?Video $prevVideo = null;
    #[Locked]
    public ?Video $nextVideo = null;
    #[Locked]
    public int $playlistIndex = 0;
    #[Locked]
    public int $playlistTotal = 0;

    /** Sekunda, od której wznawiamy odtwarzanie (0 = od początku). */
    #[Locked]
    public int $resumeAt = 0;

    /** Wybrany język rozdziałów (null = ścieżka domyślna filmu). */
    #[Url(as: 'rozdzialy', except: '')]
    public ?string $chapterLang = null;

    /** Wybrany język notatek (null = ścieżka domyślna filmu). */
    #[Url(as: 'opisy', except: '')]
    public ?string $noteLang = null;

    // Modal dodawania do playlisty
    public bool $showPlaylistModal = false;
    public string $newPlaylistTitle = '';
    public string $newPlaylistVisibility = 'public';

    public function mount(
        Video $video,
        ?string $list = null,
        ?string $loop = null,
        ?bool $shuffle = null,
        ?bool $autoplay = null
    ): void {
        abort_unless(Gate::allows('view', $video), 403);

        $this->video = $video->load(['user', 'category', 'subtitles']);
        $this->listUuid = $list ?: (request()->query('list') ?: $this->listUuid);
        $this->loopMode = $loop ?: (request()->query('loop') ?: ($this->loopMode ?: 'off'));
        $this->shuffle = $shuffle ?? (request()->has('shuffle') ? request()->boolean('shuffle') : $this->shuffle);
        $this->autoplay = $autoplay ?? (request()->has('autoplay') ? request()->boolean('autoplay') : (bool) $this->listUuid);

        $this->resolvePlaylist();
        $this->registerView();
        $this->resolveResumePoint();
    }

    public function resolvePlaylist(): void
    {
        if (! $this->listUuid) {
            return;
        }

        $playlist = Playlist::where('uuid', $this->listUuid)->first();

        if (! $playlist || ! Gate::allows('view', $playlist)) {
            $this->playlist = null;
            return;
        }

        $this->playlist = $playlist->load(['videos' => function ($q) {
            $q->orderBy('playlist_items.position');
        }]);

        $videos = $this->playlist->videos;
        $this->playlistTotal = $videos->count();

        $currentIndex = $videos->search(fn ($v) => $v->id === $this->video->id);

        if ($currentIndex !== false) {
            $this->playlistIndex = $currentIndex + 1;

            // Wyznaczanie poprzedniego i następnego wideo
            if ($this->shuffle && $this->playlistTotal > 1) {
                // W trybie losowym losujemy następny z pozostałych
                $otherVideos = $videos->filter(fn ($v) => $v->id !== $this->video->id)->values();
                $this->nextVideo = $otherVideos->isNotEmpty() ? $otherVideos->random() : null;
                $this->prevVideo = $currentIndex > 0 ? $videos[$currentIndex - 1] : ($this->loopMode === 'all' ? $videos[$this->playlistTotal - 1] : null);
            } else {
                // Standardowa sekwencja
                $this->prevVideo = $currentIndex > 0
                    ? $videos[$currentIndex - 1]
                    : ($this->loopMode === 'all' && $this->playlistTotal > 1 ? $videos[$this->playlistTotal - 1] : null);

                $this->nextVideo = $currentIndex < $this->playlistTotal - 1
                    ? $videos[$currentIndex + 1]
                    : ($this->loopMode === 'all' && $this->playlistTotal > 1 ? $videos[0] : null);
            }
        }
    }

    public function toggleLoop(): void
    {
        $this->loopMode = match ($this->loopMode) {
            'all' => 'one',
            'one' => 'off',
            default => 'all',
        };
        $this->resolvePlaylist();
    }

    public function toggleShuffle(): void
    {
        $this->shuffle = ! $this->shuffle;
        $this->resolvePlaylist();
    }

    public function toggleAutoplay(): void
    {
        $this->autoplay = ! $this->autoplay;
        $this->resolvePlaylist();
    }

    public function playlistUrlForVideo(Video $targetVideo): string
    {
        $params = [
            'video' => $targetVideo,
            'list' => $this->playlist?->uuid,
        ];

        if ($this->loopMode && $this->loopMode !== 'off') {
            $params['loop'] = $this->loopMode;
        }

        if ($this->shuffle) {
            $params['shuffle'] = 1;
        }

        if ($this->autoplay) {
            $params['autoplay'] = 1;
        }

        return route('videos.show', $params);
    }

    public function openPlaylistModal(): void
    {
        if (! auth()->check()) {
            redirect()->route('login');
            return;
        }

        $this->showPlaylistModal = true;
    }

    public function toggleVideoInPlaylist(int $playlistId): void
    {
        if (! auth()->check()) {
            return;
        }

        $playlist = auth()->user()->playlists()->findOrFail($playlistId);

        $existing = PlaylistItem::where('playlist_id', $playlist->id)
            ->where('video_id', $this->video->id)
            ->first();

        if ($existing) {
            $existing->delete();
            // Reindex
            $playlist->items()->orderBy('position')->get()->each(function ($item, $index) {
                $item->update(['position' => $index]);
            });
            session()->flash('playlist_status', 'Usunięto film z playlisty "'.$playlist->title.'".');
        } else {
            $maxPos = (int) $playlist->items()->max('position');
            $playlist->items()->create([
                'video_id' => $this->video->id,
                'position' => $playlist->items()->exists() ? $maxPos + 1 : 0,
            ]);
            session()->flash('playlist_status', 'Dodano film do playlisty "'.$playlist->title.'".');
        }
    }

    public function createPlaylistAndAdd(): void
    {
        if (! auth()->check()) {
            return;
        }

        $this->validate([
            'newPlaylistTitle' => ['required', 'string', 'max:255'],
            'newPlaylistVisibility' => ['required', 'in:public,unlisted,private'],
        ]);

        $playlist = auth()->user()->playlists()->create([
            'title' => $this->newPlaylistTitle,
            'visibility' => $this->newPlaylistVisibility,
        ]);

        $playlist->items()->create([
            'video_id' => $this->video->id,
            'position' => 0,
        ]);

        $this->newPlaylistTitle = '';
        $this->newPlaylistVisibility = 'public';
        session()->flash('playlist_status', 'Utworzono playlistę "'.$playlist->title.'" i dodano film.');
    }

    public function toggleBlock(): void
    {
        Gate::authorize('block', $this->video);

        $this->video->is_blocked = ! $this->video->is_blocked;
        if (! $this->video->is_blocked) {
            $this->video->blocked_reason = null;
        }
        $this->video->save();

        session()->flash('status', $this->video->is_blocked ? 'Film został zablokowany.' : 'Film został odblokowany.');
    }

    public function deleteVideo(): mixed
    {
        Gate::authorize('delete', $this->video);

        $disk = Storage::disk(config('media.disk', 'local'));
        $mediaDir = $this->video->mediaDirectory();

        if ($disk->exists($mediaDir)) {
            $disk->deleteDirectory($mediaDir);
        }

        $this->video->delete();

        session()->flash('status', 'Film został trwale usunięty.');

        return redirect()->route('home');
    }

    /**
     * Licznik wyświetleń – jeden na sesję i film, bez naliczania autorowi.
     */
    private function registerView(): void
    {
        if (auth()->id() === $this->video->user_id) {
            return;
        }

        $seen = session()->get('seen_videos', []);

        if (in_array($this->video->uuid, $seen, true)) {
            return;
        }

        Video::query()->whereKey($this->video->id)->increment('views_count');
        $this->video->views_count++;

        // Trzymamy ogon listy, żeby sesja nie rosła w nieskończoność.
        $seen[] = $this->video->uuid;
        session()->put('seen_videos', array_slice($seen, -200));
    }

    /**
     * Wznawiamy tylko nieukończone seanse – po obejrzeniu do końca
     * startujemy od zera.
     */
    private function resolveResumePoint(): void
    {
        if (! auth()->check()) {
            return;
        }

        $history = WatchHistory::query()
            ->where('user_id', auth()->id())
            ->where('video_id', $this->video->id)
            ->first();

        if ($history === null || $history->completed) {
            return;
        }

        $this->resumeAt = max(0, $history->progress_seconds);
    }

    /**
     * Napisy w formie gotowej dla znaczników <track>.
     *
     * @return list<array{src: string, srclang: string, label: string}>
     */
    public function subtitleTracks(): array
    {
        return $this->video->subtitles
            ->map(fn ($subtitle) => [
                'src' => route('videos.stream.subtitle', [
                    'video' => $this->video,
                    'subtitle' => $subtitle,
                ]),
                'srclang' => $subtitle->lang_code,
                'label' => $subtitle->lang_name ?: $subtitle->lang_code,
            ])
            ->all();
    }

    /**
     * Rozdziały w języku wybranym przez użytkownika (query `chapters`),
     * z degradacją do ścieżki domyślnej – patrz Video::resolveChapterTrack().
     *
     * @return array{track: ?\App\Models\VideoChapterTrack, chapters: list<array{start: int, title: string, description: ?string}>}
     */
    public function resolveChapters(): array
    {
        return $this->video->resolveChapterTrack($this->chapterLang);
    }

    /**
     * Notatki w języku wybranym przez użytkownika (query `opisy`),
     * z degradacją do ścieżki domyślnej – patrz Video::resolveNoteTrack().
     *
     * @return array{track: ?\App\Models\VideoNoteTrack, notes: list<array{start: int, end: int, title: ?string, md: string, html: string}>}
     */
    public function resolveNotes(): array
    {
        return $this->video->resolveNoteTrack($this->noteLang);
    }

    public function render()
    {
        $userPlaylists = auth()->check()
            ? auth()->user()->playlists()->with('items')->get()
            : collect();

        $playlistVideosJson = $this->playlist ? $this->playlist->videos->map(fn ($v) => [
            'id' => $v->id,
            'title' => $v->title,
            'url' => $this->playlistUrlForVideo($v),
        ])->values()->all() : [];

        $resolvedChapters = $this->resolveChapters();
        $resolvedNotes = $this->resolveNotes();

        return view('livewire.video.show', [
            'tracks' => $this->subtitleTracks(),
            'chapters' => $resolvedChapters['chapters'],
            'chapterTrack' => $resolvedChapters['track'],
            'chapterTracks' => $this->video->chapterTracks()->orderBy('id')->get(),
            'notes' => $resolvedNotes['notes'],
            'noteTrack' => $resolvedNotes['track'],
            'noteTracks' => $this->video->noteTracks()->orderBy('id')->get(),
            'pingInterval' => (int) config('media.watch.ping_interval_seconds'),
            'userPlaylists' => $userPlaylists,
            'playlistVideosJson' => $playlistVideosJson,
        ])->title($this->video->title);
    }
}
