<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Zestaw rozdziałów filmu w jednym języku. Treść (tytuły i opisy) leży
 * w pliku JSON na dysku mediów – w bazie trzymamy wyłącznie metadane,
 * dokładnie tak jak przy napisach (@see VideoSubtitle).
 */
class VideoChapterTrack extends Model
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
     * Rozdziały odczytane z pliku JSON, posortowane rosnąco po czasie startu.
     *
     * @return list<array{start: int, title: string, description: ?string}>
     */
    public function chapters(): array
    {
        $disk = Storage::disk(config('media.disk', 'local'));

        if (! $disk->exists($this->json_path)) {
            return [];
        }

        $decoded = json_decode((string) $disk->get($this->json_path), true);

        if (! is_array($decoded) || ! isset($decoded['chapters']) || ! is_array($decoded['chapters'])) {
            return [];
        }

        $chapters = [];

        foreach ($decoded['chapters'] as $chapter) {
            if (! is_array($chapter) || ! isset($chapter['start'])) {
                continue;
            }

            $title = trim((string) ($chapter['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $description = trim((string) ($chapter['description'] ?? ''));

            $chapters[] = [
                'start' => max(0, (int) $chapter['start']),
                'title' => $title,
                'description' => $description !== '' ? $description : null,
            ];
        }

        usort($chapters, fn (array $a, array $b) => $a['start'] <=> $b['start']);

        return $chapters;
    }

    public function deleteFile(): void
    {
        $disk = Storage::disk(config('media.disk', 'local'));

        if ($disk->exists($this->json_path)) {
            $disk->delete($this->json_path);
        }
    }
}
