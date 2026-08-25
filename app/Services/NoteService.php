<?php

namespace App\Services;

use App\Models\Video;
use App\Models\VideoNoteTrack;
use App\Support\Timecode;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Zapis, odczyt i renderowanie notatek/opisów (markdown) wideo.
 *
 * Format źródłowy to JSON na dysku mediów:
 * {
 *   "lang": "pl",
 *   "v": 1,
 *   "renderer": "gfm-escape-1",
 *   "notes": [
 *     {
 *       "start": 0,
 *       "end": 20,
 *       "title": "Wstęp",
 *       "md": "Treść markdown...",
 *       "html": "<p>Treść markdown...</p>"
 *     }
 *   ]
 * }
 */
class NoteService
{
    /**
     * Renderuje markdown do bezpiecznego HTML.
     * Używamy html_input => 'escape', allow_unsafe_links => false, max_nesting_level => 50.
     */
    public function renderMarkdown(string $markdown): string
    {
        $maxChars = (int) config('media.notes.max_markdown_chars', 20000);
        $trimmed = mb_substr(trim($markdown), 0, $maxChars);

        if ($trimmed === '') {
            return '';
        }

        return Str::markdown($trimmed, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 50,
        ]);
    }

    /**
     * Normalizuje surowe notatki:
     * - odrzuca wpisy bez treści md i bez tytułu,
     * - zaokrągla czasy start/end,
     * - uzupełnia brakujący end domyślnym czasem trwania (default_duration_seconds),
     * - koryguje end <= start na start + default_duration_seconds,
     * - przycina czasy do długości filmu (gdy durationSeconds > 0),
     * - odrzuca notatki ze startem poza długością filmu,
     * - sortuje po start, a przy równych startach po end (zachowując nakładające się notatki),
     * - renderuje serwerowy HTML z markdownu.
     *
     * @param  array<int, array<string, mixed>>  $notes
     * @return list<array{start: int, end: int, title: ?string, md: string, html: string}>
     */
    public function normalize(array $notes, int $durationSeconds = 0): array
    {
        $normalized = [];
        $defaultDuration = (int) config('media.notes.default_duration_seconds', 20);
        $maxNotes = (int) config('media.notes.max_notes', 300);
        $maxChars = (int) config('media.notes.max_markdown_chars', 20000);

        foreach ($notes as $note) {
            if (! is_array($note)) {
                continue;
            }

            $md = trim((string) ($note['md'] ?? ''));
            $title = trim((string) ($note['title'] ?? ''));

            if ($md === '' && $title === '') {
                continue;
            }

            $start = isset($note['start']) ? max(0, (int) round((float) $note['start'])) : 0;

            if ($durationSeconds > 0 && $start > $durationSeconds) {
                continue;
            }

            if (isset($note['end']) && (string) $note['end'] !== '') {
                $end = max(0, (int) round((float) $note['end']));
            } else {
                $end = $start + $defaultDuration;
            }

            if ($end <= $start) {
                $end = $start + $defaultDuration;
            }

            if ($durationSeconds > 0 && $end > $durationSeconds) {
                $end = $durationSeconds;
                if ($end <= $start) {
                    $end = $start + 1; // minimalny 1s zakres jeśli start == durationSeconds
                }
            }

            $limitedMd = mb_substr($md, 0, $maxChars);
            $html = isset($note['html']) && is_string($note['html']) && $note['html'] !== ''
                ? $note['html']
                : $this->renderMarkdown($limitedMd);

            $normalized[] = [
                'start' => $start,
                'end' => $end,
                'title' => $title !== '' ? mb_substr($title, 0, 120) : null,
                'md' => $limitedMd,
                'html' => $html,
            ];

            if (count($normalized) >= $maxNotes) {
                break;
            }
        }

        usort($normalized, function (array $a, array $b) {
            if ($a['start'] === $b['start']) {
                return $a['end'] <=> $b['end'];
            }

            return $a['start'] <=> $b['start'];
        });

        return array_values($normalized);
    }

    /**
     * Zapisuje zestaw notatek w danym języku i zwraca rekord ścieżki.
     * Pusta lista usuwa ścieżkę w całości.
     *
     * @param  array<int, array<string, mixed>>  $notes
     */
    public function store(Video $video, string $langCode, string $langName, array $notes, bool $isDefault = false): ?VideoNoteTrack
    {
        $normalized = $this->normalize($notes, (int) $video->duration_seconds);

        $existing = $video->noteTracks()->where('lang_code', $langCode)->first();

        if ($normalized === []) {
            if ($existing !== null) {
                $existing->deleteFile();
                $existing->delete();
                $this->ensureDefault($video);
            }

            return null;
        }

        $disk = Storage::disk(config('media.disk', 'local'));
        $path = $existing?->json_path ?? $video->mediaDirectory().'/notes/'.$this->safeLangSegment($langCode).'.json';

        $disk->put($path, json_encode([
            'lang' => $langCode,
            'v' => 1,
            'renderer' => 'gfm-escape-1',
            'notes' => $normalized,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

        $track = $video->noteTracks()->updateOrCreate(
            ['lang_code' => $langCode],
            [
                'lang_name' => $langName !== '' ? $langName : $langCode,
                'json_path' => $path,
                'is_default' => $isDefault,
            ],
        );

        if ($isDefault) {
            $video->noteTracks()->whereKeyNot($track->getKey())->update(['is_default' => false]);
        }

        $this->ensureDefault($video->refresh());

        return $track;
    }

    public function timeToSeconds(string $time): int
    {
        return Timecode::toSeconds($time);
    }

    public function secondsToTime(int $seconds): string
    {
        return Timecode::toLabel($seconds);
    }

    /**
     * Gwarantuje, że dokładnie jedna ścieżka jest domyślna (o ile jakakolwiek istnieje).
     */
    private function ensureDefault(Video $video): void
    {
        $tracks = $video->noteTracks()->orderBy('id')->get();

        if ($tracks->isEmpty() || $tracks->contains(fn (VideoNoteTrack $track) => $track->is_default)) {
            return;
        }

        $tracks->first()->update(['is_default' => true]);
    }

    private function safeLangSegment(string $langCode): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_-]/', '', $langCode);

        return $safe !== '' ? strtolower($safe) : 'xx';
    }
}
