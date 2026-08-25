<?php

namespace App\Livewire\Playlist;

use App\Enums\PlaylistVisibility;
use App\Models\Playlist;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $playlists = Playlist::query()
            ->where('visibility', PlaylistVisibility::PUBLIC)
            // Okładka listy nie może pokazać miniatury filmu, którego
            // oglądający nie ma prawa zobaczyć.
            ->with(['user', 'videos' => function ($query) {
                $query->visibleTo(auth()->user())->orderBy('playlist_items.position');
            }])
            ->withCount('videos')
            // Nawias jest tu obowiązkowy: bez niego OR wychodziłoby poza
            // filtr widoczności i wypuszczało prywatne listy pasujące opisem.
            ->when(trim($this->search) !== '', function ($query) {
                $term = trim($this->search);

                $query->where(function ($q) use ($term) {
                    $q->where('title', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%');
                });
            })
            ->latest()
            ->paginate(12);

        return view('livewire.playlist.index', [
            'playlists' => $playlists,
        ])->title('Playlisty — ' . config('app.name', 'myTube'));
    }
}
