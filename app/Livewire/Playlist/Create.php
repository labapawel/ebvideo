<?php

namespace App\Livewire\Playlist;

use App\Enums\PlaylistVisibility;
use App\Enums\VideoProcessingStatus;
use App\Models\Playlist;
use App\Models\Video;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Create extends Component
{
    public string $title = '';
    public string $description = '';
    public string $visibility = 'public';
    public array $selectedVideos = [];

    public function mount(): void
    {
        Gate::authorize('create', Playlist::class);
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', Rule::enum(PlaylistVisibility::class)],
            'selectedVideos' => ['array', 'max:200'],
            'selectedVideos.*' => ['integer', 'distinct', 'exists:videos,id'],
        ];
    }

    public function save(): mixed
    {
        Gate::authorize('create', Playlist::class);

        $validated = $this->validate();

        // `exists` mówi tylko, że film istnieje. Do playlisty wpuszczamy
        // wyłącznie te, które użytkownik faktycznie może oglądać – inaczej
        // dowolne ID pozwoliłoby zaciągnąć metadane cudzego prywatnego filmu.
        $allowedIds = Video::query()
            ->visibleTo(auth()->user())
            ->whereIn('id', $validated['selectedVideos'] ?? [])
            ->pluck('id')
            ->all();

        $orderedIds = array_values(array_filter(
            $this->selectedVideos,
            fn ($id) => in_array((int) $id, $allowedIds, true),
        ));

        $playlist = Playlist::create([
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
            'visibility' => $validated['visibility'],
        ]);

        foreach ($orderedIds as $index => $videoId) {
            $playlist->items()->create([
                'video_id' => (int) $videoId,
                'position' => $index,
            ]);
        }

        session()->flash('status', 'Playlista została pomyślnie utworzona.');

        return redirect()->route('playlists.show', $playlist);
    }

    public function render()
    {
        $availableVideos = Video::query()
            ->visibleTo(auth()->user())
            ->where('processing_status', VideoProcessingStatus::COMPLETED)
            ->where('is_blocked', false)
            ->latest()
            ->take(50)
            ->get();

        return view('livewire.playlist.create', [
            'availableVideos' => $availableVideos,
        ])->title('Nowa playlista — ' . config('app.name', 'myTube'));
    }
}
