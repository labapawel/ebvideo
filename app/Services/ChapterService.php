<?php

namespace App\Services;

use App\Models\Video;
use App\Models\VideoChapterTrack;
use App\Support\Timecode;
use Illuminate\Support\Facades\Storage;

/**
 * Zapis, odczyt i import rozdziałów wideo.
 *
 * Format źródłowy to JSON na dysku mediów:
 *   {"lang":"pl","chapters":[{"start":0,"title":"Wstęp","description":"..."}]}
 *
 * Czasy startu są zawsze pełnymi sekundami – Plyr dopasowuje znacznik do
 * podpowiedzi przez porównanie `time === Math.round(seekTime)`, więc wartość
 * ułamkowa oznaczałaby marker bez tooltipa.
 */
class ChapterService
{
    /**
     * Normalizuje surowe rozdziały: przycina tytuły/opisy, odrzuca puste,
     * zaokrągla i przycina czasy do długości filmu, usuwa duplikaty startu
     * i sortuje rosnąco.
     *
     * @param  array<int, array<string, mixed>>  $chapters
     * @return list<array{start: int, title: string, description: ?string}>
     */
    public function normalize(array $chapters, int $durationSeconds = 0): array
    {
        $normalized = [];

        foreach ($chapters as $chapter) {
            if (! is_array($chapter)) {
                continue;
            }

            $title = trim((string) ($chapter['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $start = max(0, (int) round((float) ($chapter['start'] ?? 0)));

            if ($durationSeconds > 0 && $start > $durationSeconds) {
                continue;
            }

            $description = trim((string) ($chapter['description'] ?? ''));

            $normalized[$start] = [
                'start' => $start,
                'title' => mb_substr($title, 0, 120),
                'description' => $description !== '' ? mb_substr($description, 0, 2000) : null,
            ];
        }

        ksort($normalized);

        return array_values($normalized);
    }

    /**
     * Zapisuje zestaw rozdziałów w danym języku i zwraca (utworzony lub
     * zaktualizowany) rekord ścieżki. Pusta lista usuwa ścieżkę w całości.
     *
     * @param  array<int, array<string, mixed>>  $chapters
     */
    public function store(Video $video, string $langCode, string $langName, array $chapters, bool $isDefault = false): ?VideoChapterTrack
    {
        $normalized = $this->normalize($chapters, (int) $video->duration_seconds);

        $existing = $video->chapterTracks()->where('lang_code', $langCode)->first();

        if ($normalized === []) {
            if ($existing !== null) {
                $existing->deleteFile();
                $existing->delete();
                $this->ensureDefault($video);
            }

            return null;
        }

        $disk = Storage::disk(config('media.disk', 'local'));
        $path = $existing?->json_path ?? $video->mediaDirectory().'/chapters/'.$this->safeLangSegment($langCode).'.json';

        $disk->put($path, json_encode([
            'lang' => $langCode,
            'chapters' => $normalized,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

        $track = $video->chapterTracks()->updateOrCreate(
            ['lang_code' => $langCode],
            [
                'lang_name' => $langName !== '' ? $langName : $langCode,
                'json_path' => $path,
                'is_default' => $isDefault,
            ],
        );

        if ($isDefault) {
            $video->chapterTracks()->whereKeyNot($track->getKey())->update(['is_default' => false]);
        }

        $this->ensureDefault($video->refresh());

        return $track;
    }

    /**
     * Import ze spisu w stylu YouTube – jedna linia na rozdział:
     *   0:00 Wstęp
     *   4:31 Instalacja — opis po myślniku
     * Akceptuje też format WebVTT `kind="chapters"`.
     *
     * @return list<array{start: int, title: string, description: ?string}>
     */
    public function parseText(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));

        if ($text === '') {
            return [];
        }

        if (str_starts_with(ltrim($text, "\u{FEFF} \t"), 'WEBVTT')) {
            return $this->parseVtt($text);
        }

        $chapters = [];

        foreach (explode("\n", $text) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (! preg_match('/^\(?((?:\d{1,2}:)?\d{1,2}:\d{1,2})\)?\s*[-–—:.\)\]]?\s*(.+)$/u', $line, $matches)) {
                continue;
            }

            $rest = trim($matches[2]);

            if ($rest === '') {
                continue;
            }

            // Opis oddzielony myślnikiem: "Instalacja — jak skonfigurować środowisko"
            $title = $rest;
            $description = null;

            if (preg_match('/^(.+?)\s+[–—]\s+(.+)$/u', $rest, $split)) {
                $title = trim($split[1]);
                $description = trim($split[2]);
            }

            $chapters[] = [
                'start' => $this->timeToSeconds($matches[1]),
                'title' => $title,
                'description' => $description,
            ];
        }

        return $this->normalize($chapters);
    }

    /**
     * @return list<array{start: int, title: string, description: ?string}>
     */
    private function parseVtt(string $text): array
    {
        $chapters = [];
        $lines = explode("\n", $text);
        $count = count($lines);

        for ($i = 0; $i < $count; $i++) {
            if (! preg_match('/^((?:\d{1,2}:)?\d{1,2}:\d{1,2})(?:\.\d{1,3})?\s*-->/', trim($lines[$i]), $matches)) {
                continue;
            }

            $title = isset($lines[$i + 1]) ? trim($lines[$i + 1]) : '';

            if ($title === '') {
                continue;
            }

            $chapters[] = [
                'start' => $this->timeToSeconds($matches[1]),
                'title' => $title,
                'description' => null,
            ];
        }

        return $this->normalize($chapters);
    }

    /**
     * "1:02:03" / "4:31" / "45" → sekundy.
     */
    public function timeToSeconds(string $time): int
    {
        return Timecode::toSeconds($time);
    }

    /**
     * Sekundy → "1:02:03" lub "4:31".
     */
    public function secondsToTime(int $seconds): string
    {
        return Timecode::toLabel($seconds);
    }

    /**
     * Gwarantuje, że dokładnie jedna ścieżka jest domyślna (o ile jakaś istnieje).
     */
    private function ensureDefault(Video $video): void
    {
        $tracks = $video->chapterTracks()->orderBy('id')->get();

        if ($tracks->isEmpty() || $tracks->contains(fn (VideoChapterTrack $track) => $track->is_default)) {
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
