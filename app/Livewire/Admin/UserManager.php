<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class UserManager extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'blocked')]
    public string $blockedFilter = '';

    #[Url(as: 'admin')]
    public string $adminFilter = '';

    public ?string $feedbackMessage = null;

    /**
     * Bramka wołana przy montowaniu ORAZ przy każdym kolejnym żądaniu
     * (hydratacji) komponentu – utrata praw admina w trakcie sesji
     * natychmiast odcina dostęp do akcji.
     */
    public function boot(): void
    {
        $this->authorizeAdmin();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Gate::allows('access-admin'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingBlockedFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAdminFilter(): void
    {
        $this->resetPage();
    }

    public function toggleBlock(int $userId): void
    {
        $this->authorizeAdmin();

        $user = User::findOrFail($userId);

        if ($user->id === auth()->id()) {
            $this->feedbackMessage = 'Nie możesz zablokować własnego konta.';

            return;
        }

        $user->is_blocked = ! $user->is_blocked;
        if (! $user->is_blocked) {
            $user->blocked_reason = null;
        }
        $user->save();

        $action = $user->is_blocked ? 'zablokowany' : 'odblokowany';
        $this->feedbackMessage = "Użytkownik „{$user->name}” został {$action}.";
    }

    public function deleteUser(int $userId): void
    {
        $this->authorizeAdmin();

        $user = User::findOrFail($userId);

        if ($user->id === auth()->id()) {
            $this->feedbackMessage = 'Nie możesz usunąć własnego konta z tego poziomu.';

            return;
        }

        $name = $user->name;
        $disk = Storage::disk(config('media.disk', 'local'));

        // Usunięcie plików wideo użytkownika
        foreach ($user->videos as $video) {
            $mediaDir = $video->mediaDirectory();
            if ($disk->exists($mediaDir)) {
                $disk->deleteDirectory($mediaDir);
            }
        }

        // Usunięcie użytkownika (kaskadowo usuwa powiązane rekordy w bazie)
        $user->delete();

        $this->feedbackMessage = "Konto użytkownika „{$name}” oraz wszystkie jego materiały zostały trwale usunięte.";
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        $query = User::query()
            ->withCount(['videos', 'comments'])
            ->latest();

        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        if ($this->blockedFilter === 'blocked') {
            $query->where('is_blocked', true);
        } elseif ($this->blockedFilter === 'active') {
            $query->where('is_blocked', false);
        }

        if ($this->adminFilter === 'admin') {
            $query->where('is_admin', true);
        } elseif ($this->adminFilter === 'user') {
            $query->where('is_admin', false);
        }

        $users = $query->paginate(15);

        return view('livewire.admin.user-manager', [
            'users' => $users,
        ]);
    }
}
