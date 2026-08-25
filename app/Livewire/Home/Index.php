<?php

namespace App\Livewire\Home;

use App\Models\Category;
use App\Models\User;
use App\Models\UserCategoryPreference;
use App\Models\Video;
use App\Models\WatchHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    /**
     * Fraza wyszukiwania przekazywana z górnej belki lub wpisana bezpośrednio.
     */
    #[Url(as: 'q')]
    public string $search = '';

    public function clearSearch(): void
    {
        $this->search = '';
    }

    public function render(): View
    {
        /** @var User|null $user */
        $user = auth()->user();
        $searchTerm = trim($this->search);

        // Tryb wyszukiwania globalnego
        if ($searchTerm !== '') {
            $searchResults = Video::query()
                ->visibleTo($user)
                ->search($searchTerm)
                ->with(['user', 'category'])
                ->latest()
                ->get();

            return view('livewire.home.index', [
                'isSearching' => true,
                'searchResults' => $searchResults,
                'continueWatching' => Collection::empty(),
                'categorySections' => Collection::empty(),
            ]);
        }

        // 1. Sekcja "Kontynuuj oglądanie" dla zalogowanego użytkownika
        $continueWatching = Collection::empty();
        if ($user !== null) {
            $continueWatching = WatchHistory::query()
                ->where('user_id', $user->id)
                ->where('completed', false)
                ->where('progress_seconds', '>', 0)
                ->whereHas('video', function (Builder $query) use ($user) {
                    $query->visibleTo($user);
                })
                ->with(['video.user', 'video.category'])
                ->orderByDesc('last_watched_at')
                ->take(8)
                ->get();
        }

        // 2. Pobranie uporządkowanych kategorii zgodnie z preferencjami
        $categories = $this->resolveOrderedCategories($user);

        // 3. Eager loading najnowszych filmów per kategoria bez N+1
        $categorySections = $this->loadCategorySections($categories, $user);

        return view('livewire.home.index', [
            'isSearching' => false,
            'searchResults' => Collection::empty(),
            'continueWatching' => $continueWatching,
            'categorySections' => $categorySections,
        ]);
    }

    /**
     * Ustala kolejność oraz widoczność kategorii:
     * - Tylko kategorie posiadające widoczne filmy dla bieżącego użytkownika (niepuste).
     * - Dla zalogowanego: uwzględnia UserCategoryPreference (is_hidden, order).
     * - Nowe kategorie bez preferencji są dołączane na końcu według Category.order.
     * - Dla gości: Category.order.
     */
    protected function resolveOrderedCategories(?User $user): Collection
    {
        $allCategories = Category::query()
            ->whereHas('videos', function (Builder $query) use ($user) {
                $query->visibleTo($user);
            })
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        if ($user === null) {
            return $allCategories;
        }

        $preferences = UserCategoryPreference::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('category_id');

        return $allCategories
            ->filter(function (Category $category) use ($preferences) {
                $pref = $preferences->get($category->id);

                // Jeśli ukryta przez użytkownika, odfiltruj
                return ! ($pref && $pref->is_hidden);
            })
            ->sortBy(function (Category $category) use ($preferences) {
                $pref = $preferences->get($category->id);

                // Preferowana kolejność użytkownika lub domyślna z dużym offsetem
                return $pref ? $pref->order : ($category->order + 10000);
            })
            ->values();
    }

    /**
     * Pobiera do 4-6 najnowszych filmów dla każdej widocznej kategorii.
     * Używa zapytania z oknem ROW_NUMBER() w MySQL 8+ lub efektywnego batchingu.
     */
    protected function loadCategorySections(Collection $categories, ?User $user): Collection
    {
        if ($categories->isEmpty()) {
            return Collection::empty();
        }

        $categoryIds = $categories->pluck('id');

        // Pobieramy widoczne filmy dla tych kategorii
        $videos = Video::query()
            ->visibleTo($user)
            ->whereIn('category_id', $categoryIds)
            ->with(['user', 'category'])
            ->latest()
            ->get()
            ->groupBy('category_id');

        return $categories
            ->map(function (Category $category) use ($videos) {
                $categoryVideos = $videos->get($category->id, collect())->take(6);

                return [
                    'category' => $category,
                    'videos' => $categoryVideos,
                ];
            })
            ->filter(function (array $section) {
                return $section['videos']->isNotEmpty();
            })
            ->values();
    }
}
