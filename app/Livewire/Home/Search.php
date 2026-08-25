<?php

namespace App\Livewire\Home;

use App\Models\Video;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

class Search extends Component
{
    /**
     * Wpisywana fraza wyszukiwania.
     */
    public string $query = '';

    /**
     * Przejście do pełnych wyników wyszukiwania na stronie głównej.
     */
    public function submit(): mixed
    {
        $term = trim($this->query);

        if ($term === '') {
            return null;
        }

        return redirect()->route('home', ['q' => $term]);
    }

    public function clear(): void
    {
        $this->query = '';
    }

    public function render(): View
    {
        $term = trim($this->query);
        $results = Collection::empty();

        if ($term !== '') {
            $results = Video::query()
                ->visibleTo(auth()->user())
                ->search($term)
                ->with(['user', 'category'])
                ->latest()
                ->take(6)
                ->get();
        }

        return view('livewire.home.search', [
            'results' => $results,
        ]);
    }
}
