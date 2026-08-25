<?php

namespace App\Livewire\Playlist;

use App\Enums\PlaylistVisibility;
use App\Enums\VideoProcessingStatus;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Video;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Edit extends Component
{
    /** Model rozstrzygany przez routing – klient nie może go podmienić. */
    #[Locked]
    public Playlist $playlist;

    public string $title = '';
    public string $description = '';
    public string $visibility = 'public';

    public string $videoSearch = '';
    public ?int $selectedVideoToAdd = null;

    public function mount(Playlist $playlist): void
    {
        Gate::authorize('update', $playlist);

        $this->playlist = $playlist->load(['user', 'videos.user']);
        $this->title = $playlist->title;
        $this->description = (string) $playlist->description;
        $this->visibility = $playlist->visibility->value;
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::enum(PlaylistVisibility::class)],
        ];
    }

    public function saveDetails(): void
    {
        Gate::authorize('update', $this->playlist);

        $validated = $this->validate();

        $this->playlist->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
            'visibility' => $validated['visibility'],
        ]);

        session()->flash('status', 'Informacje o playliście zostały zaktualizowane.');
    }

    public function addVideo(int $videoId): void
    {
        Gate::authorize('update', $this->playlist);

        // Na playlistę trafiają tylko materiały widoczne dla dodającego,
        // gotowe do odtworzenia i niezablokowane.
        $video = Video::query()
            ->visibleTo(auth()->user())
            ->where('processing_status', VideoProcessingStatus::COMPLETED)
            ->where('is_blocked', false)
            ->findOrFail($videoId);

        if ($this->playlist->videos()->where('videos.id', $video->id)->exists()) {
            session()->flash('error', 'Ten film znajduje się już na playliście.');
            return;
        }

        $maxPosition = (int) $this->playlist->items()->max('position');
        $nextPosition = $this->playlist->items()->exists() ? $maxPosition + 1 : 0;

        $this->playlist->items()->create([
            'video_id' => $video->id,
            'position' => $nextPosition,
        ]);

        $this->playlist->load(['user', 'videos.user']);
        $this->videoSearch = '';
        session()->flash('status', 'Film został dodany do playlisty.');
    }

    public function removeVideo(int $itemId): void
    {
        Gate::authorize('update', $this->playlist);

        $item = PlaylistItem::where('playlist_id', $this->playlist->id)
            ->where('id', $itemId)
            ->firstOrFail();

        $item->delete();

        $this->reindexPositions();
        $this->playlist->load(['user', 'videos.user']);
        session()->flash('status', 'Film został usunięty z playlisty.');
    }

    public function moveUp(int $itemId): void
    {
        Gate::authorize('update', $this->playlist);

        $items = $this->playlist->items()->orderBy('position')->get();
        $currentIndex = $items->search(fn ($it) => $it->id === $itemId);

        if ($currentIndex !== false && $currentIndex > 0) {
            $prevItem = $items[$currentIndex - 1];
            $currentItem = $items[$currentIndex];

            $tempPos = $currentItem->position;
            $currentItem->position = $prevItem->position;
            $prevItem->position = $tempPos;

            $currentItem->save();
            $prevItem->save();

            $this->reindexPositions();
            $this->playlist->load(['user', 'videos.user']);
        }
    }

    public function moveDown(int $itemId): void
    {
        Gate::authorize('update', $this->playlist);

        $items = $this->playlist->items()->orderBy('position')->get();
        $currentIndex = $items->search(fn ($it) => $it->id === $itemId);

        if ($currentIndex !== false && $currentIndex < $items->count() - 1) {
            $nextItem = $items[$currentIndex + 1];
            $currentItem = $items[$currentIndex];

            $tempPos = $currentItem->position;
            $currentItem->position = $nextItem->position;
            $nextItem->position = $tempPos;

            $currentItem->save();
            $nextItem->save();

            $this->reindexPositions();
            $this->playlist->load(['user', 'videos.user']);
        }
    }

    private function reindexPositions(): void
    {
        $this->playlist->items()
            ->orderBy('position')
            ->get()
            ->each(function ($item, $index) {
                $item->update(['position' => $index]);
            });
    }

    public function deletePlaylist(): mixed
    {
        Gate::authorize('delete', $this->playlist);

        $this->playlist->delete();

        session()->flash('status', 'Playlista została usunięta.');

        return redirect()->route('playlists.user');
    }

    public function render()
    {
        $existingVideoIds = $this->playlist->videos->pluck('id')->all();

        $searchedVideos = collect();
        if (trim($this->videoSearch) !== '') {
            $searchedVideos = Video::query()
                ->visibleTo(auth()->user())
                ->where('processing_status', VideoProcessingStatus::COMPLETED)
                ->where('is_blocked', false)
                ->whereNotIn('id', $existingVideoIds)
                ->search($this->videoSearch)
                ->take(10)
                ->get();
        }

        $playlistVideos = $this->playlist->videos()
            ->with(['user', 'category'])
            ->orderByPivot('position')
            ->get();

        return view('livewire.playlist.edit', [
            'playlistVideos' => $playlistVideos,
            'searchedVideos' => $searchedVideos,
        ])->title('Edycja playlisty — ' . $this->playlist->title);
    }
}
