<?php

namespace App\Livewire\Video;

use App\Enums\VoteType;
use App\Models\Video;
use App\Models\VideoVote;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Łapki w górę/w dół pod filmem.
 *
 * Głos jest przełącznikiem: ten sam przycisk drugi raz wycofuje głos,
 * przeciwny – zmienia go.
 */
class Votes extends Component
{
    /** Przekazywany przez komponent nadrzędny – klient nie może go podmienić. */
    #[Locked]
    public Video $video;

    #[Locked]
    public int $likes = 0;

    #[Locked]
    public int $dislikes = 0;

    /** Głos zalogowanego użytkownika: 'like', 'dislike' albo null. */
    #[Locked]
    public ?string $myVote = null;

    public function mount(Video $video): void
    {
        $this->video = $video;

        $this->refreshCounts();
    }

    /**
     * Czy wolno głosować: wymaga zalogowania, prawa do filmu oraz włączonej
     * funkcji ocen (FEATURE_VOTES).
     */
    #[Computed]
    public function canInteract(): bool
    {
        return Gate::allows('vote', $this->video);
    }

    /**
     * Wyłączenie ocen w .env chowa także same liczniki łapek.
     */
    #[Computed]
    public function votesEnabled(): bool
    {
        return (bool) config('features.votes');
    }

    public function vote(string $type): void
    {
        abort_unless($this->canInteract(), 403);

        $voteType = VoteType::tryFrom($type);

        abort_if($voteType === null, 422);

        $userId = auth()->id();

        $existing = VideoVote::query()
            ->where('user_id', $userId)
            ->where('video_id', $this->video->id)
            ->first();

        if ($existing !== null && $existing->type === $voteType) {
            // Kliknięcie w aktywny głos = wycofanie.
            $existing->delete();
        } elseif ($existing !== null) {
            $existing->update(['type' => $voteType]);
        } else {
            try {
                VideoVote::query()->create([
                    'user_id' => $userId,
                    'video_id' => $this->video->id,
                    'type' => $voteType,
                ]);
            } catch (UniqueConstraintViolationException) {
                // Równoległe kliknięcie zdążyło wcześniej – unikalny indeks
                // jest źródłem prawdy, więc tylko aktualizujemy typ.
                VideoVote::query()
                    ->where('user_id', $userId)
                    ->where('video_id', $this->video->id)
                    ->update(['type' => $voteType->value]);
            }
        }

        $this->refreshCounts();
    }

    /**
     * Przelicza liczniki jednym zapytaniem i odświeża głos użytkownika.
     */
    private function refreshCounts(): void
    {
        $counts = VideoVote::query()
            ->where('video_id', $this->video->id)
            ->selectRaw('type, count(*) as aggregate')
            ->groupBy('type')
            ->pluck('aggregate', 'type');

        $this->likes = (int) $counts->get(VoteType::LIKE->value, 0);
        $this->dislikes = (int) $counts->get(VoteType::DISLIKE->value, 0);

        // Trzymamy sam string – enum nie przeszedłby przez publiczną właściwość komponentu.
        $vote = auth()->check()
            ? VideoVote::query()
                ->where('user_id', auth()->id())
                ->where('video_id', $this->video->id)
                ->value('type')
            : null;

        $this->myVote = $vote instanceof VoteType ? $vote->value : $vote;
    }

    public function render()
    {
        return view('livewire.video.votes');
    }
}
