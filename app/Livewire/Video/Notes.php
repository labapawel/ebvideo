<?php

namespace App\Livewire\Video;

use App\Models\Video;
use App\Services\NoteService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Edytor notatek/opisów (markdown) filmu zsynchronizowanych z osią czasu.
 */
#[Layout('layouts.app')]
class Notes extends Component
{
    #[Locked]
    public Video $video;

    public string $langCode = 'pl';

    public string $langName = 'Polski';

    public bool $isDefault = true;

    /**
     * Wiersze formularza.
     *
     * @var array<int, array{start: string, end: string, title: string, md: string, html_preview?: ?string}>
     */
    public array $rows = [];

    /**
     * Indeksy wierszy z włączonym podglądem markdown.
     *
     * @var array<int, bool>
     */
    public array $previewing = [];

    public function mount(Video $video): void
    {
        Gate::authorize('update', $video);

        $this->video = $video;

        $default = $video->noteTracks()->orderByDesc('is_default')->orderBy('id')->first();

        if ($default !== null) {
            $this->loadTrack($default->lang_code);
        } else {
            $this->rows = [$this->emptyRow('0:00', '0:20')];
        }
    }

    public function loadTrack(string $langCode): void
    {
        $track = $this->video->noteTracks()->where('lang_code', $langCode)->first();

        $this->langCode = $langCode;
        $this->previewing = [];
        $this->resetValidation();

        if ($track === null) {
            $this->langName = $langCode;
            $this->isDefault = $this->video->noteTracks()->count() === 0;
            $this->rows = [$this->emptyRow('0:00', '0:20')];

            return;
        }

        $service = app(NoteService::class);

        $this->langName = $track->lang_name;
        $this->isDefault = $track->is_default;
        $this->rows = array_map(fn (array $note) => [
            'start' => $service->secondsToTime($note['start']),
            'end' => $service->secondsToTime($note['end']),
            'title' => (string) ($note['title'] ?? ''),
            'md' => (string) ($note['md'] ?? ''),
        ], $track->notes());

        if ($this->rows === []) {
            $this->rows = [$this->emptyRow('0:00', '0:20')];
        }
    }

    public function startNewLanguage(string $langCode, string $langName): void
    {
        $langCode = trim($langCode) ?: 'en';

        $this->loadTrack($langCode);
        $this->langName = trim($langName) ?: $langCode;
    }

    public function addRow(?string $start = null, ?string $end = null): void
    {
        $startLabel = $start ?? '0:00';
        $endLabel = $end;

        if ($endLabel === null) {
            $service = app(NoteService::class);
            $defaultDuration = (int) config('media.notes.default_duration_seconds', 20);
            $startSec = $service->timeToSeconds($startLabel);
            $endLabel = $service->secondsToTime($startSec + $defaultDuration);
        }

        $this->rows[] = $this->emptyRow($startLabel, $endLabel);
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index], $this->previewing[$index]);
        $this->rows = array_values($this->rows);

        if ($this->rows === []) {
            $this->rows = [$this->emptyRow('0:00', '0:20')];
        }
    }

    public function sortRows(): void
    {
        $service = app(NoteService::class);

        usort(
            $this->rows,
            function (array $a, array $b) use ($service) {
                $startA = $service->timeToSeconds($a['start']);
                $startB = $service->timeToSeconds($b['start']);

                if ($startA === $startB) {
                    return $service->timeToSeconds($a['end']) <=> $service->timeToSeconds($b['end']);
                }

                return $startA <=> $startB;
            }
        );
    }

    public function togglePreview(int $index, NoteService $service): void
    {
        if (isset($this->previewing[$index])) {
            unset($this->previewing[$index]);
            unset($this->rows[$index]['html_preview']);
        } else {
            $this->previewing[$index] = true;
            $md = $this->rows[$index]['md'] ?? '';
            $this->rows[$index]['html_preview'] = $service->renderMarkdown($md);
        }
    }

    public function save(NoteService $service): void
    {
        Gate::authorize('update', $this->video);

        $this->validate([
            'langCode' => ['required', 'string', 'max:10', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'langName' => ['required', 'string', 'max:50'],
            'rows.*.start' => ['required', 'string', 'regex:/^\s*(?:\d{1,2}:)?\d{1,2}:\d{1,2}\s*$|^\s*\d+\s*$/'],
            'rows.*.end' => ['nullable', 'string', 'regex:/^\s*(?:\d{1,2}:)?\d{1,2}:\d{1,2}\s*$|^\s*\d+\s*$/'],
            'rows.*.title' => ['nullable', 'string', 'max:120'],
            'rows.*.md' => ['nullable', 'string', 'max:20000'],
        ], [
            'rows.*.start.regex' => 'Czas startu musi mieć format m:ss lub h:mm:ss.',
            'rows.*.end.regex' => 'Czas zakończenia musi mieć format m:ss lub h:mm:ss.',
            'langCode.regex' => 'Kod języka może zawierać wyłącznie litery, cyfry, myślnik i podkreślnik.',
        ]);

        $notes = array_map(fn (array $row) => [
            'start' => $service->timeToSeconds($row['start']),
            'end' => isset($row['end']) && trim($row['end']) !== '' ? $service->timeToSeconds($row['end']) : null,
            'title' => $row['title'] ?? null,
            'md' => $row['md'] ?? '',
        ], $this->rows);

        $track = $service->store(
            $this->video,
            strtolower(trim($this->langCode)),
            trim($this->langName),
            $notes,
            $this->isDefault,
        );

        $this->video->load('noteTracks');

        session()->flash('notes_status', $track === null
            ? 'Notatki w tym języku zostały usunięte (formularz nie zawierał żadnej treści ani tytułu).'
            : 'Zapisano '.count($track->notes()).' notatek w języku '.$track->lang_name.'.');

        if ($track === null) {
            $this->mount($this->video);
        }
    }

    public function deleteTrack(string $langCode): void
    {
        Gate::authorize('update', $this->video);

        $track = $this->video->noteTracks()->where('lang_code', $langCode)->first();

        if ($track === null) {
            return;
        }

        $track->deleteFile();
        $track->delete();

        $this->video->load('noteTracks');

        session()->flash('notes_status', 'Usunięto notatki w języku '.$track->lang_name.'.');

        $this->mount($this->video);
    }

    /**
     * @return array{start: string, end: string, title: string, md: string}
     */
    private function emptyRow(string $start, string $end): array
    {
        return ['start' => $start, 'end' => $end, 'title' => '', 'md' => ''];
    }

    public function render(): View
    {
        return view('livewire.video.notes', [
            'tracks' => $this->video->noteTracks()->orderBy('id')->get(),
        ])->title('Opisy – '.$this->video->title);
    }
}
