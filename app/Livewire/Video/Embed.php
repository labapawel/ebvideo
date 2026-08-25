<?php

namespace App\Livewire\Video;

use App\Models\Video;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.embed')]
class Embed extends Component
{
    /** Model rozstrzygany przez routing – klient nie może go podmienić. */
    #[Locked]
    public Video $video;

    public int $start = 0;

    public bool $autoplay = false;

    public function mount(Video $video, Request $request): void
    {
        abort_unless(Gate::allows('embed', $video), 403);

        $this->video = $video;
        $this->start = max(0, (int) $request->query('t', $request->query('start', 0)));
        $this->autoplay = filter_var($request->query('autoplay', false), FILTER_VALIDATE_BOOLEAN);
    }

    public function render(): View
    {
        return view('livewire.video.embed', [
            'subtitles' => $this->video->subtitles()->get(),
        ]);
    }
}
