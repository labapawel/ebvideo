<?php

namespace App\Models;

use App\Services\NoteService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Zestaw opisów/notatek filmu w jednym języku. Treść leży
 * w pliku JSON na dysku mediów – w bazie trzymamy wyłącznie metadane.
 */
class VideoNoteTrack extends Model
{
    use HasFactory;

    protected $fillable = [
        'video_id',
        'lang_code',
        'lang_name',
        'json_path',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /**
     * Notatki odczytane z pliku JSON, posortowane rosnąco po czasie startu i endu.
     * W razie braku wyrenderowanego HTML (lub nieaktualnego schematu) renderuje w locie.
     *
     * @return list<array{start: int, end: int, title: ?string, md: string, html: string}>
     */
    public function notes(): array
    {
        $disk = Storage::disk(config('media.disk', 'local'));

        if (! $disk->exists($this->json_path)) {
            return [];
        }

        $decoded = json_decode((string) $disk->get($this->json_path), true);

        if (! is_array($decoded) || ! isset($decoded['notes']) || ! is_array($decoded['notes'])) {
            return [];
        }

        $notes = [];
        $noteService = null;

        foreach ($decoded['notes'] as $note) {
            if (! is_array($note) || ! isset($note['start']) || ! isset($note['end'])) {
                continue;
            }

            $md = (string) ($note['md'] ?? '');
            $title = trim((string) ($note['title'] ?? ''));
            $html = (string) ($note['html'] ?? '');

            if ($html === '' && $md !== '') {
                $noteService ??= app(NoteService::class);
                $html = $noteService->renderMarkdown($md);
            }

            $notes[] = [
                'start' => max(0, (int) $note['start']),
                'end' => max(0, (int) $note['end']),
                'title' => $title !== '' ? $title : null,
                'md' => $md,
                'html' => $html,
            ];
        }

        usort($notes, function (array $a, array $b) {
            if ($a['start'] === $b['start']) {
                return $a['end'] <=> $b['end'];
            }

            return $a['start'] <=> $b['start'];
        });

        return $notes;
    }

    public function deleteFile(): void
    {
        $disk = Storage::disk(config('media.disk', 'local'));

        if ($disk->exists($this->json_path)) {
            $disk->delete($this->json_path);
        }
    }
}
