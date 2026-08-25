<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Models\WatchHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Zapis postępu oglądania – endpoint pingowany przez odtwarzacz co kilkanaście
 * sekund oraz przy pauzie, zakończeniu i zamknięciu karty.
 *
 * Odpowiedź jest pusta (204), bo ping ma być tani: wołamy go często, a przy
 * sendBeacon i tak nikt nie czyta treści odpowiedzi.
 */
class WatchProgressController extends Controller
{
    public function store(Request $request, Video $video): Response
    {
        // Postępu nie zapisujemy dla filmu, którego user nie ma prawa oglądać.
        abort_unless(Gate::allows('view', $video), 403);

        $duration = (int) $video->duration_seconds;

        $validated = $request->validate([
            'progress_seconds' => [
                'required',
                'integer',
                'min:0',
                // Górny limit z czasu trwania (z zapasem na zaokrąglenia),
                // a przy nieznanej długości – rozsądne 24 h.
                'max:'.($duration > 0 ? $duration + 5 : 86400),
            ],
        ]);

        $progress = (int) $validated['progress_seconds'];

        $history = WatchHistory::query()->firstOrNew([
            'user_id' => $request->user()->id,
            'video_id' => $video->id,
        ]);

        $history->progress_seconds = $progress;
        $history->last_watched_at = now();

        // Flagi "obejrzane" nie cofamy: po ponownym odtworzeniu od zera film
        // dalej jest ukończony. Ustawiamy ją tylko przy pierwszym przekroczeniu progu.
        if (! $history->completed) {
            $history->completed = $this->isCompleted($progress, $duration);
        }

        $history->save();

        return response()->noContent();
    }

    /**
     * Film uznajemy za obejrzany po przekroczeniu ustalonej części długości.
     */
    private function isCompleted(int $progress, int $duration): bool
    {
        if ($duration <= 0) {
            return false;
        }

        return $progress >= $duration * (float) config('media.watch.completed_ratio');
    }
}
