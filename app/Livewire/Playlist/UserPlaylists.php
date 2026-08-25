<?php

namespace App\Livewire\Playlist;

use App\Models\Playlist;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class UserPlaylists extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function deletePlaylist(Playlist $playlist): void
    {
        Gate::authorize('delete', $playlist);

        $playlist->delete();

        session()->flash('status', 'Playlista została usunięta.');
    }

    public function render()
    {
        $playlists = auth()->user()->playlists()
            ->with(['videos' => function ($query) {
                $query->visibleTo(auth()->user())->orderBy('playlist_items.position');
            }])
            ->withCount('videos')
            // Nawias jest tu obowiązkowy: bez niego OR wychodziłoby poza
            // warunek user_id i pokazywało cudze playlisty.
            ->when(trim($this->search) !== '', function ($query) {
                $term = trim($this->search);

                $query->where(function ($q) use ($term) {
                    $q->where('title', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%');
                });
            })
            ->latest()
            ->paginate(12);

        return view('livewire.playlist.user-playlists', [
            'playlists' => $playlists,
        ])->title('Moje playlisty — ' . config('app.name', 'myTube'));
    }
}
