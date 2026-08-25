<?php

namespace App\Livewire\Playlist;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Video;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    /** Model rozstrzygany przez routing – klient nie może go podmienić. */
    #[Locked]
    public Playlist $playlist;

    public function mount(Playlist $playlist): void
    {
        abort_unless(Gate::allows('view', $playlist), 403);

        $this->playlist = $playlist->load('user');
    }

    public function removeItem(int $itemId): void
    {
        Gate::authorize('update', $this->playlist);

        $item = PlaylistItem::where('playlist_id', $this->playlist->id)
            ->where('id', $itemId)
            ->firstOrFail();

        $item->delete();

        // Re-index remaining positions
        $this->playlist->items()
            ->orderBy('position')
            ->get()
            ->each(function ($item, $index) {
                $item->update(['position' => $index]);
            });

        $this->playlist->load('user');
        session()->flash('status', 'Film został usunięty z playlisty.');
    }

    /**
     * Filmy playlisty przefiltrowane regułami widoczności.
     *
     * Publiczna playlista może zawierać materiały prywatne lub wewnętrzne –
     * bez tego filtra ich tytuły, opisy i miniatury wyciekłyby każdemu,
     * kto zna link do listy.
     */
    private function visibleVideos(): Collection
    {
        return $this->playlist->videos()
            ->visibleTo(auth()->user())
            ->with(['user', 'category'])
            ->orderByPivot('position')
            ->get();
    }

    public function render()
    {
        $videos = $this->visibleVideos();

        $totalDurationSeconds = $videos->sum('duration_seconds');
        $hours = intdiv($totalDurationSeconds, 3600);
        $minutes = intdiv($totalDurationSeconds % 3600, 60);

        // Widok korzysta też z $playlist->videos (okładka) – podstawiamy
        // tę samą, już przefiltrowaną kolekcję.
        $this->playlist->setRelation('videos', $videos);

        return view('livewire.playlist.show', [
            'videos' => $videos,
            'totalDuration' => $hours > 0 ? "{$hours} godz. {$minutes} min" : "{$minutes} min",
        ])->title($this->playlist->title . ' — Playlista');
    }
}
