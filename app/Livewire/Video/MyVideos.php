<?php

namespace App\Livewire\Video;

use App\Models\Video;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class MyVideos extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $user = auth()->user();

        $query = Video::query()
            ->where('user_id', $user->id)
            ->with(['category'])
            ->latest();

        if (trim($this->search) !== '') {
            $query->search(trim($this->search));
        }

        $videos = $query->paginate(12);

        return view('livewire.video.my-videos', [
            'videos' => $videos,
        ]);
    }
}
