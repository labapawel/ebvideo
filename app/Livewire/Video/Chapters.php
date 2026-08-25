<?php

namespace App\Livewire\Video;

use App\Models\Video;
use App\Services\ChapterService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Edytor rozdziałów filmu – osobna ścieżka na każdy język.
 * Zawiera podgląd odtwarzacza, żeby znaczniki dało się ustawiać
 * przechwytując bieżący czas zamiast przepisywać go ręcznie.
 */
#[Layout('layouts.app')]
class Chapters extends Component
{
    /** Model rozstrzygany przez routing – klient nie może go podmienić. */
    #[Locked]
    public Video $video;

    /** Język aktualnie edytowanej ścieżki. */
    public string $langCode = 'pl';

    public string $langName = 'Polski';

    public bool $isDefault = true;

    /**
     * Wiersze formularza. `start` trzymamy jako tekst "m:ss" – wygodniej
     * się go wpisuje i wkleja niż surowe sekundy.
     *
     * @var array<int, array{start: string, title: string, description: string}>
     */
    public array $rows = [];

    /** Wklejony spis do zaimportowania (styl YouTube lub WebVTT). */
    public string $importText = '';

    public bool $showImport = false;

    public function mount(Video $video): void
    {
        Gate::authorize('update', $video);

        $this->video = $video;

        $default = $video->chapterTracks()->orderByDesc('is_default')->orderBy('id')->first();

        if ($default !== null) {
            $this->loadTrack($default->lang_code);
        } else {
            $this->rows = [$this->emptyRow('0:00')];
        }
    }

    /**
     * Przełączenie na inny język – wczytuje istniejącą ścieżkę
     * albo przygotowuje pustą.
     */
    public function loadTrack(string $langCode): void
    {
        $track = $this->video->chapterTracks()->where('lang_code', $langCode)->first();

        $this->langCode = $langCode;
        $this->resetValidation();

        if ($track === null) {
            $this->langName = $langCode;
            $this->isDefault = $this->video->chapterTracks()->count() === 0;
            $this->rows = [$this->emptyRow('0:00')];

            return;
        }

        $service = app(ChapterService::class);

        $this->langName = $track->lang_name;
        $this->isDefault = $track->is_default;
        $this->rows = array_map(fn (array $chapter) => [
            'start' => $service->secondsToTime($chapter['start']),
            'title' => $chapter['title'],
            'description' => (string) $chapter['description'],
        ], $track->chapters());

        if ($this->rows === []) {
            $this->rows = [$this->emptyRow('0:00')];
        }
    }

    /**
     * Nowy język rozdziałów – pusty formularz gotowy do wypełnienia.
     */
    public function startNewLanguage(string $langCode, string $langName): void
    {
        $langCode = trim($langCode) ?: 'en';

        $this->loadTrack($langCode);
        $this->langName = trim($langName) ?: $langCode;
    }

    public function addRow(?string $start = null): void
    {
        $this->rows[] = $this->emptyRow($start ?? '0:00');
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);

        if ($this->rows === []) {
            $this->rows = [$this->emptyRow('0:00')];
        }
    }

    /**
     * Porządkuje wiersze po czasie startu bez zapisu do bazy.
     */
    public function sortRows(): void
    {
        $service = app(ChapterService::class);

        usort(
            $this->rows,
            fn (array $a, array $b) => $service->timeToSeconds($a['start']) <=> $service->timeToSeconds($b['start']),
        );
    }

    public function toggleImport(): void
    {
        $this->showImport = ! $this->showImport;
    }

    /**
     * Import wklejonego spisu – scala wynik z bieżącymi wierszami formularza.
     */
    public function importChapters(ChapterService $service): void
    {
        $parsed = $service->parseText($this->importText);

        if ($parsed === []) {
            $this->addError('importText', 'Nie rozpoznano żadnego rozdziału. Każda linia powinna zaczynać się od czasu, np. "4:31 Instalacja".');

            return;
        }

        $existing = array_filter(
            $this->rows,
            fn (array $row) => trim($row['title']) !== '',
        );

        $merged = array_map(fn (array $row) => [
            'start' => $service->timeToSeconds($row['start']),
            'title' => $row['title'],
            'description' => $row['description'],
        ], $existing);

        foreach ($parsed as $chapter) {
            $merged[] = $chapter;
        }

        $normalized = $service->normalize($merged, (int) $this->video->duration_seconds);

        $this->rows = array_map(fn (array $chapter) => [
            'start' => $service->secondsToTime($chapter['start']),
            'title' => $chapter['title'],
            'description' => (string) $chapter['description'],
        ], $normalized);

        $this->importText = '';
        $this->showImport = false;
        $this->resetValidation();

        session()->flash('chapters_status', 'Zaimportowano '.count($parsed).' rozdz. – sprawdź wynik i zapisz zmiany.');
    }

    public function save(ChapterService $service): void
    {
        Gate::authorize('update', $this->video);

        $this->validate([
            'langCode' => ['required', 'string', 'max:10', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'langName' => ['required', 'string', 'max:50'],
            'rows.*.start' => ['required', 'string', 'regex:/^\s*(?:\d{1,2}:)?\d{1,2}:\d{1,2}\s*$|^\s*\d+\s*$/'],
            'rows.*.title' => ['nullable', 'string', 'max:120'],
            'rows.*.description' => ['nullable', 'string', 'max:2000'],
        ], [
            'rows.*.start.regex' => 'Czas musi mieć format m:ss lub h:mm:ss.',
            'langCode.regex' => 'Kod języka może zawierać wyłącznie litery, cyfry, myślnik i podkreślnik.',
        ]);

        $chapters = array_map(fn (array $row) => [
            'start' => $service->timeToSeconds($row['start']),
            'title' => $row['title'],
            'description' => $row['description'],
        ], $this->rows);

        $track = $service->store(
            $this->video,
            strtolower(trim($this->langCode)),
            trim($this->langName),
            $chapters,
            $this->isDefault,
        );

        $this->video->load('chapterTracks');

        session()->flash('chapters_status', $track === null
            ? 'Rozdziały w tym języku zostały usunięte (formularz nie zawierał żadnego tytułu).'
            : 'Zapisano '.count($track->chapters()).' rozdz. w języku '.$track->lang_name.'.');

        if ($track === null) {
            $this->mount($this->video);
        }
    }

    public function deleteTrack(string $langCode): void
    {
        Gate::authorize('update', $this->video);

        $track = $this->video->chapterTracks()->where('lang_code', $langCode)->first();

        if ($track === null) {
            return;
        }

        $track->deleteFile();
        $track->delete();

        $this->video->load('chapterTracks');

        session()->flash('chapters_status', 'Usunięto rozdziały w języku '.$track->lang_name.'.');

        $this->mount($this->video);
    }

    /**
     * @return array{start: string, title: string, description: string}
     */
    private function emptyRow(string $start): array
    {
        return ['start' => $start, 'title' => '', 'description' => ''];
    }

    public function render(): View
    {
        return view('livewire.video.chapters', [
            'tracks' => $this->video->chapterTracks()->orderBy('id')->get(),
        ])->title('Rozdziały – '.$this->video->title);
    }
}
