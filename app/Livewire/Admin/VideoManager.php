<?php

namespace App\Livewire\Admin;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Models\Category;
use App\Models\Video;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class VideoManager extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'category')]
    public string $categoryFilter = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    #[Url(as: 'blocked')]
    public string $blockedFilter = '';

    public ?string $feedbackMessage = null;

    /**
     * Bramka wolana przy montowaniu ORAZ przy kazdej hydratacji komponentu.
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

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingBlockedFilter(): void
    {
        $this->resetPage();
    }

    public function toggleBlock(int $videoId): void
    {
        $this->authorizeAdmin();

        $video = Video::findOrFail($videoId);
        Gate::authorize('block', $video);

        $video->is_blocked = ! $video->is_blocked;
        if (! $video->is_blocked) {
            $video->blocked_reason = null;
        }
        $video->save();

        $action = $video->is_blocked ? 'zablokowany' : 'odblokowany';
        $this->feedbackMessage = "Film „{$video->title}” został {$action}.";
    }

    public function deleteVideo(int $videoId): void
    {
        $this->authorizeAdmin();

        $video = Video::findOrFail($videoId);
        Gate::authorize('delete', $video);

        $title = $video->title;

        // Trwałe usunięcie plików z dysku
        $disk = Storage::disk(config('media.disk', 'local'));
        $mediaDir = $video->mediaDirectory();

        if ($disk->exists($mediaDir)) {
            $disk->deleteDirectory($mediaDir);
        }

        // Usunięcie rekordu (kaskadowo usuwa powiązane napisy, komentarze, oceny, historię)
        $video->delete();

        $this->feedbackMessage = "Film „{$title}” oraz wszystkie powiązane z nim pliki zostały trwale usunięte.";
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        $query = Video::query()
            ->with(['user', 'category'])
            ->latest();

        if (trim($this->search) !== '') {
            $query->search(trim($this->search));
        }

        if ($this->categoryFilter !== '') {
            $query->where('category_id', $this->categoryFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('processing_status', $this->statusFilter);
        }

        if ($this->blockedFilter === 'blocked') {
            $query->where('is_blocked', true);
        } elseif ($this->blockedFilter === 'active') {
            $query->where('is_blocked', false);
        }

        $videos = $query->paginate(15);
        $categories = Category::orderBy('order')->orderBy('name')->get();

        return view('livewire.admin.video-manager', [
            'videos' => $videos,
            'categories' => $categories,
            'statuses' => VideoProcessingStatus::cases(),
            'visibilities' => VideoVisibility::cases(),
        ]);
    }
}
