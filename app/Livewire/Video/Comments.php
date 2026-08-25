<?php

namespace App\Livewire\Video;

use App\Models\Comment;
use App\Models\Video;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Komentarze pod filmem: dodawanie, jeden poziom odpowiedzi, edycja i kasowanie.
 *
 * Paginowane są wyłącznie komentarze główne – odpowiedzi dociągamy do nich
 * relacją, żeby wątek nie rozjeżdżał się między stronami.
 */
class Comments extends Component
{
    use WithPagination;

    /** Przekazywany przez komponent nadrzędny – klient nie może go podmienić. */
    #[Locked]
    public Video $video;

    /** Treść nowego komentarza głównego. */
    #[Validate('required|string|min:2|max:2000')]
    public string $body = '';

    /** Id komentarza, na który odpowiadamy – ustawiany tylko przez startReply(). */
    #[Locked]
    public ?int $replyingTo = null;

    public string $replyBody = '';

    /** Id komentarza w trybie edycji – ustawiany tylko przez startEdit(). */
    #[Locked]
    public ?int $editingId = null;

    public string $editBody = '';

    public function mount(Video $video): void
    {
        $this->video = $video;
    }

    /**
     * Czy wolno pisać: wymaga zalogowania, prawa do filmu oraz włączonej
     * funkcji komentarzy (FEATURE_COMMENTS).
     */
    #[Computed]
    public function canInteract(): bool
    {
        return Gate::allows('comment', $this->video);
    }

    /**
     * Wyłączenie komentarzy w .env chowa całą sekcję – istniejące wątki też.
     */
    #[Computed]
    public function commentsEnabled(): bool
    {
        return (bool) config('features.comments');
    }

    public function addComment(): void
    {
        abort_unless($this->canInteract(), 403);

        $this->validateOnly('body');

        Comment::query()->create([
            'user_id' => auth()->id(),
            'video_id' => $this->video->id,
            'parent_id' => null,
            'body' => $this->body,
        ]);

        $this->body = '';
        $this->resetPage();
    }

    public function startReply(int $commentId): void
    {
        abort_unless($this->canInteract(), 403);

        $this->replyingTo = $commentId;
        $this->replyBody = '';
        $this->resetValidation();
    }

    public function cancelReply(): void
    {
        $this->replyingTo = null;
        $this->replyBody = '';
        $this->resetValidation();
    }

    public function addReply(): void
    {
        abort_unless($this->canInteract(), 403);
        abort_if($this->replyingTo === null, 422);

        $this->validate([
            'replyBody' => 'required|string|min:2|max:2000',
        ]);

        // Odpowiadamy tylko na komentarz główny tego filmu – jeden poziom zagnieżdżenia.
        $parent = Comment::query()
            ->where('video_id', $this->video->id)
            ->whereNull('parent_id')
            ->findOrFail($this->replyingTo);

        Comment::query()->create([
            'user_id' => auth()->id(),
            'video_id' => $this->video->id,
            'parent_id' => $parent->id,
            'body' => $this->replyBody,
        ]);

        $this->cancelReply();
    }

    public function startEdit(int $commentId): void
    {
        abort_unless($this->commentsEnabled(), 403);

        $comment = $this->findComment($commentId);

        abort_unless(Gate::allows('update', $comment), 403);

        $this->editingId = $comment->id;
        $this->editBody = $comment->body;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->editBody = '';
        $this->resetValidation();
    }

    public function updateComment(): void
    {
        abort_unless($this->commentsEnabled(), 403);
        abort_if($this->editingId === null, 422);

        $comment = $this->findComment($this->editingId);

        abort_unless(Gate::allows('update', $comment), 403);

        $this->validate([
            'editBody' => 'required|string|min:2|max:2000',
        ]);

        $comment->update(['body' => $this->editBody]);

        $this->cancelEdit();
    }

    public function deleteComment(int $commentId): void
    {
        $comment = $this->findComment($commentId);

        abort_unless(Gate::allows('delete', $comment), 403);

        // Odpowiedzi znikają razem z rodzicem – kaskada jest w kluczu obcym.
        $comment->delete();

        if ($this->editingId === $commentId) {
            $this->cancelEdit();
        }

        if ($this->replyingTo === $commentId) {
            $this->cancelReply();
        }
    }

    /**
     * Komentarz musi należeć do tego filmu – inaczej 404 zamiast cudzych danych.
     */
    private function findComment(int $commentId): Comment
    {
        return Comment::query()
            ->with('video:id,user_id')
            ->where('video_id', $this->video->id)
            ->findOrFail($commentId);
    }

    public function render()
    {
        // Sekcja wyłączona – nie ma po co odpytywać bazy o wątki, których
        // widok i tak nie wyrenderuje.
        if (! $this->commentsEnabled()) {
            return view('livewire.video.comments', [
                'comments' => new LengthAwarePaginator([], 0, 10),
                'commentsCount' => 0,
            ]);
        }

        $comments = Comment::query()
            ->where('video_id', $this->video->id)
            ->whereNull('parent_id')
            ->with(['user:id,name', 'replies' => fn ($query) => $query->with('user:id,name')->oldest()])
            ->latest()
            ->paginate(10);

        // CommentPolicy::delete sięga po właściciela filmu – wstrzykujemy
        // znany już model zamiast dokładać zapytanie na każdy komentarz.
        $comments->getCollection()->each(function (Comment $comment) {
            $comment->setRelation('video', $this->video);
            $comment->replies->each(fn (Comment $reply) => $reply->setRelation('video', $this->video));
        });

        return view('livewire.video.comments', [
            'comments' => $comments,
            'commentsCount' => Comment::query()->where('video_id', $this->video->id)->count(),
        ]);
    }
}
