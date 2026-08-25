<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class CategoryManager extends Component
{
    /** Ustawiane wylacznie po stronie serwera przez editCategory(). */
    #[Locked]
    public ?int $editingCategoryId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public ?string $feedbackMessage = null;

    /**
     * Bramka wolana przy montowaniu ORAZ przy kazdej hydratacji komponentu –
     * zaden publiczny endpoint komponentu nie dziala bez praw administratora.
     */
    public function boot(): void
    {
        $this->authorizeAdmin();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Gate::allows('access-admin'), 403);
    }

    public function updatedName(string $value): void
    {
        if (! $this->editingCategoryId) {
            $this->slug = Str::slug($value);
        }
    }

    public function resetForm(): void
    {
        $this->editingCategoryId = null;
        $this->name = '';
        $this->slug = '';
        $this->description = '';
        $this->resetValidation();
    }

    public function editCategory(int $categoryId): void
    {
        $this->authorizeAdmin();

        $category = Category::findOrFail($categoryId);
        Gate::authorize('update', $category);

        $this->editingCategoryId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->description = (string) $category->description;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeAdmin();

        if ($this->editingCategoryId) {
            $category = Category::findOrFail($this->editingCategoryId);
            Gate::authorize('update', $category);
        } else {
            Gate::authorize('create', Category::class);
            $category = new Category();
        }

        $this->slug = Str::slug($this->slug ?: $this->name);

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'slug' => ['required', 'string', 'min:2', 'max:120', Rule::unique('categories', 'slug')->ignore($this->editingCategoryId)],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $category->exists) {
            $maxOrder = Category::max('order') ?? 0;
            $category->order = $maxOrder + 1;
        }

        $category->name = $this->name;
        $category->slug = $this->slug;
        $category->description = $this->description ?: null;
        $category->save();

        $action = $this->editingCategoryId ? 'zaktualizowana' : 'dodana';
        $this->feedbackMessage = "Kategoria „{$category->name}” została pomyślnie {$action}.";

        $this->resetForm();
    }

    public function deleteCategory(int $categoryId): void
    {
        $this->authorizeAdmin();

        $category = Category::findOrFail($categoryId);
        Gate::authorize('delete', $category);

        $name = $category->name;

        // Jeśli kategoria ma przypisane filmy, można ustawić category_id = null lub zablokować
        if ($category->videos()->exists()) {
            $this->feedbackMessage = "Nie można usunąć kategorii „{$name}”, ponieważ są do niej przypisane filmy.";

            return;
        }

        $category->userPreferences()->delete();
        $category->delete();

        $this->feedbackMessage = "Kategoria „{$name}” została usunięta.";
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        $categories = Category::query()
            ->withCount('videos')
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        return view('livewire.admin.category-manager', [
            'categories' => $categories,
        ]);
    }
}
