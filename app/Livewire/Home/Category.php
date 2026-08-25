<?php

namespace App\Livewire\Home;

use App\Models\Category as CategoryModel;
use App\Models\Video;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Category extends Component
{
    use WithPagination;

    public CategoryModel $category;

    /**
     * Opcje sortowania: 'latest' (najnowsze) lub 'popular' (najpopularniejsze).
     */
    #[Url(as: 'sort')]
    public string $sort = 'latest';

    /**
     * Fraza wyszukiwania w ramach podstrony kategorii.
     */
    #[Url(as: 'q')]
    public string $search = '';

    /**
     * Zakres wyszukiwania: 'category' (w tej kategorii) lub 'global' (w całym serwisie).
     */
    public string $scope = 'category';

    public function mount(CategoryModel $category): void
    {
        $this->category = $category;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    public function setSort(string $sort): void
    {
        if (in_array($sort, ['latest', 'popular'], true)) {
            $this->sort = $sort;
            $this->resetPage();
        }
    }

    /**
     * Obsługa formularza wyszukiwania w kategorii.
     */
    public function handleSearch(): mixed
    {
        $term = trim($this->search);

        if ($this->scope === 'global' && $term !== '') {
            return redirect()->route('home', ['q' => $term]);
        }

        $this->resetPage();

        return null;
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function render(): View
    {
        $user = auth()->user();
        $searchTerm = trim($this->search);

        $query = Video::query()
            ->visibleTo($user)
            ->where('category_id', $this->category->id)
            ->with(['user', 'category']);

        if ($searchTerm !== '') {
            $query->search($searchTerm);
        }

        if ($this->sort === 'popular') {
            $query->orderByDesc('views_count')->latest('id');
        } else {
            $query->latest();
        }

        $videos = $query->paginate(12);

        return view('livewire.home.category', [
            'videos' => $videos,
        ]);
    }
}
