<?php

namespace App\Livewire\Home;

use App\Models\Category;
use App\Models\UserCategoryPreference;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CategoryPreferences extends Component
{
    /**
     * Komunikat z potwierdzeniem akcji.
     */
    public ?string $feedbackMessage = null;

    /**
     * Zmiana kolejności kategorii (przeciągnij i upuść).
     *
     * @param  array<int, int|string>  $orderedIds
     */
    public function reorder(array $orderedIds): void
    {
        $userId = auth()->id();
        if (! $userId) {
            return;
        }

        $preferences = UserCategoryPreference::query()
            ->where('user_id', $userId)
            ->get()
            ->keyBy('category_id');

        $now = now();
        $upsertData = [];

        foreach ($orderedIds as $index => $categoryId) {
            $catId = (int) $categoryId;
            $existing = $preferences->get($catId);

            $upsertData[] = [
                'user_id' => $userId,
                'category_id' => $catId,
                'order' => (int) $index,
                'is_hidden' => $existing ? (bool) $existing->is_hidden : false,
                'created_at' => $existing?->created_at ?? $now,
                'updated_at' => $now,
            ];
        }

        if (! empty($upsertData)) {
            UserCategoryPreference::upsert(
                $upsertData,
                ['user_id', 'category_id'],
                ['order', 'is_hidden', 'updated_at']
            );
        }

        $this->feedbackMessage = 'Zapisano nową kolejność kategorii.';
    }

    /**
     * Przełączanie widoczności kategorii (ukryj / pokaż).
     */
    public function toggleVisibility(int $categoryId): void
    {
        $userId = auth()->id();
        if (! $userId) {
            return;
        }

        $category = Category::find($categoryId);
        if (! $category) {
            return;
        }

        $pref = UserCategoryPreference::firstOrNew([
            'user_id' => $userId,
            'category_id' => $categoryId,
        ]);

        if (! $pref->exists) {
            $pref->order = $category->order;
        }

        $pref->is_hidden = ! $pref->is_hidden;
        $pref->save();

        $this->feedbackMessage = $pref->is_hidden
            ? "Ukryto kategorię „{$category->name}”."
            : "Przywrócono widoczność kategorii „{$category->name}”.";
    }

    /**
     * Przywrócenie domyślnej kolejności i widoczności kategorii.
     */
    public function resetDefaults(): void
    {
        $userId = auth()->id();
        if (! $userId) {
            return;
        }

        UserCategoryPreference::query()
            ->where('user_id', $userId)
            ->delete();

        $this->feedbackMessage = 'Przywrócono domyślne ustawienia kategorii.';
    }

    public function render(): View
    {
        $userId = auth()->id();

        $allCategories = Category::query()
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        $preferences = $userId
            ? UserCategoryPreference::query()->where('user_id', $userId)->get()->keyBy('category_id')
            : Collection::empty();

        $categories = $allCategories->map(function (Category $category) use ($preferences) {
            $pref = $preferences->get($category->id);
            $order = $pref ? (int) $pref->order : ((int) $category->order + 10000);
            $isHidden = $pref ? (bool) $pref->is_hidden : false;

            return (object) [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'order' => $order,
                'is_hidden' => $isHidden,
            ];
        })->sortBy('order')->values();

        return view('livewire.home.category-preferences', [
            'categories' => $categories,
        ]);
    }
}
