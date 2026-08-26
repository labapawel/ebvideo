<?php

namespace App\Models;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Support\IpAccess;
use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'category_id',
        'title',
        'slug',
        'description',
        'source_path',
        'hls_path',
        'mp4_path',
        'mp4_width',
        'mp4_height',
        'thumbnail_path',
        'duration_seconds',
        'visibility',
        'processing_status',
        'views_count',
        'is_blocked',
        'blocked_reason',
    ];

    protected function casts(): array
    {
        return [
            'visibility' => VideoVisibility::class,
            'processing_status' => VideoProcessingStatus::class,
            'duration_seconds' => 'integer',
            'mp4_width' => 'integer',
            'mp4_height' => 'integer',
            'views_count' => 'integer',
            'is_blocked' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Video $video) {
            if (empty($video->uuid)) {
                $video->uuid = (string) Str::uuid();
            }
            if (empty($video->processing_status)) {
                $video->processing_status = VideoProcessingStatus::PENDING;
            }
            if (empty($video->visibility)) {
                $video->visibility = VideoVisibility::PUBLIC;
            }
            if (! isset($video->is_blocked)) {
                $video->is_blocked = false;
            }
            if (empty($video->slug)) {
                $video->slug = static::uniqueSlug($video->title, $video->uuid);
            }
        });

        // Zmiana tytulu odswieza slug, ale stary adres nie powinien wygasac
        // przypadkiem - dlatego przepisujemy go tylko gdy autor faktycznie
        // zmienil tytul (a nie np. sam opis).
        static::updating(function (Video $video) {
            if ($video->isDirty('title') && ! $video->isDirty('slug')) {
                $video->slug = static::uniqueSlug($video->title, $video->uuid, $video->id);
            }
        });
    }

    /**
     * Buduje slug z tytulu i domyka go licznikiem, gdy nazwa jest juz zajeta.
     * Tytul zlozony wylacznie ze znakow nieslugowalnych (np. same emoji lub
     * cyrylica po transliteracji) spada na deterministyczny fallback z uuid.
     */
    public static function uniqueSlug(?string $title, ?string $uuid = null, ?int $ignoreId = null): string
    {
        $base = Str::slug((string) $title);

        if ($base === '') {
            $base = 'film-'.substr((string) ($uuid ?: Str::uuid()), 0, 8);
        }

        $base = Str::limit($base, 180, '');
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subtitles(): HasMany
    {
        return $this->hasMany(VideoSubtitle::class);
    }

    public function chapterTracks(): HasMany
    {
        return $this->hasMany(VideoChapterTrack::class);
    }

    public function noteTracks(): HasMany
    {
        return $this->hasMany(VideoNoteTrack::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(VideoVote::class);
    }

    public function watchHistories(): HasMany
    {
        return $this->hasMany(WatchHistory::class);
    }

    public function playlistItems(): HasMany
    {
        return $this->hasMany(PlaylistItem::class);
    }

    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class, 'playlist_items')
            ->withPivot('id', 'position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('visibility', VideoVisibility::PUBLIC);
    }

    /**
     * Klucz trasy - filmy adresujemy slugiem opartym o tytul. Nigdy id z bazy.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Rozstrzyganie modelu z adresu. Slug jest kanoniczny, ale stare linki
     * (i wszystko, co zdazylo trafic do Discorda czy zakladek) uzywaly uuid -
     * dlatego dopuszczamy tez jego dopasowanie.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $field ??= $this->getRouteKeyName();

        if ($field !== 'slug') {
            return parent::resolveRouteBinding($value, $field);
        }

        return $this->where('slug', $value)->first()
            ?? $this->where('uuid', $value)->first();
    }

    /**
     * Katalog na dysku mediów, w którym leżą źródło, playlisty i segmenty.
     */
    public function mediaDirectory(): string
    {
        return 'videos/'.$this->uuid;
    }

    /**
     * Adres playlisty master (przez kontroler pilnujący uprawnień).
     */
    public function streamUrl(): string
    {
        return route('videos.stream.playlist', ['video' => $this->getRouteKey()]);
    }

    /**
     * Bezpośredni adres do pliku MP4 (m.in. dla Discorda, OpenGraph i odtwarzaczy natywnych).
     */
    public function directMp4Url(): string
    {
        return route('videos.stream.direct', ['video' => $this->getRouteKey()]);
    }

    /**
     * Czy istnieje gotowy plik MP4 nadajacy sie do osadzenia u zewnetrznych
     * konsumentow (Discord, OpenGraph). Zrodlo w MP4 liczy sie tak samo -
     * kontroler potrafi je oddac, gdy transkodowanie jeszcze nie skonczylo.
     */
    public function hasDirectMp4(): bool
    {
        return $this->mp4_path !== null
            || ($this->source_path !== null && str_ends_with(strtolower($this->source_path), '.mp4'));
    }

    /**
     * Czy material moze byc odtwarzany bezposrednio przez zewnetrzne serwisy
     * (bez logowania i bez ograniczen IP).
     */
    public function isExternallyEmbeddable(): bool
    {
        return ! $this->is_blocked
            && $this->processing_status === VideoProcessingStatus::COMPLETED
            && $this->visibility === VideoVisibility::PUBLIC;
    }

    /**
     * Wymiary kafelka dla og:video / twitter:player. Bez zmierzonych wartosci
     * schodzimy do 1280x720 - lepsze niz brak deklaracji.
     *
     * @return array{width: int, height: int}
     */
    public function embedDimensions(): array
    {
        $width = (int) $this->mp4_width;
        $height = (int) $this->mp4_height;

        if ($width > 0 && $height > 0) {
            return ['width' => $width, 'height' => $height];
        }

        return ['width' => 1280, 'height' => 720];
    }

    public function thumbnailUrl(): ?string
    {
        return $this->thumbnail_path === null
            ? null
            : route('videos.stream.thumbnail', ['video' => $this->getRouteKey()]);
    }

    /**
     * Rozdziały w wybranym języku. Bez dopasowania schodzimy do ścieżki
     * domyślnej, a dopiero potem do pierwszej dostępnej – pasek znaczników
     * nigdy nie znika tylko dlatego, że brakuje tłumaczenia.
     *
     * @return array{track: ?VideoChapterTrack, chapters: list<array{start: int, title: string, description: ?string}>}
     */
    public function resolveChapterTrack(?string $preferredLang = null): array
    {
        $tracks = $this->relationLoaded('chapterTracks')
            ? $this->chapterTracks
            : $this->chapterTracks()->get();

        if ($tracks->isEmpty()) {
            return ['track' => null, 'chapters' => []];
        }

        $track = null;

        if ($preferredLang !== null) {
            $track = $tracks->firstWhere('lang_code', $preferredLang);
        }

        $track ??= $tracks->firstWhere('is_default', true) ?? $tracks->first();

        return ['track' => $track, 'chapters' => $track->chapters()];
    }

    /**
     * Notatki w wybranym języku. Bez dopasowania schodzimy do ścieżki
     * domyślnej, a dopiero potem do pierwszej dostępnej.
     *
     * @return array{track: ?VideoNoteTrack, notes: list<array{start: int, end: int, title: ?string, md: string, html: string}>}
     */
    public function resolveNoteTrack(?string $preferredLang = null): array
    {
        $tracks = $this->relationLoaded('noteTracks')
            ? $this->noteTracks
            : $this->noteTracks()->get();

        if ($tracks->isEmpty()) {
            return ['track' => null, 'notes' => []];
        }

        $track = null;

        if ($preferredLang !== null) {
            $track = $tracks->firstWhere('lang_code', $preferredLang);
        }

        $track ??= $tracks->firstWhere('is_default', true) ?? $tracks->first();

        return ['track' => $track, 'notes' => $track->notes()];
    }

    public function isPlayable(): bool
    {
        return ! $this->is_blocked
            && $this->processing_status === VideoProcessingStatus::COMPLETED
            && $this->hls_path !== null;
    }

    /**
     * Czas trwania w formacie h:mm:ss / m:ss.
     */
    public function durationForHumans(): string
    {
        $seconds = max(0, (int) $this->duration_seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $secs)
            : sprintf('%d:%02d', $minutes, $secs);
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        $allowedVisibilities = [VideoVisibility::PUBLIC->value];

        if (app(IpAccess::class)->allows(request()->ip())) {
            $allowedVisibilities[] = VideoVisibility::INTERNAL->value;
        }

        if ($user !== null) {
            $allowedVisibilities[] = VideoVisibility::PRIVATE->value;
        }

        return $query->where(function (Builder $q) use ($allowedVisibilities, $user) {
            // Administrator widzi wszystkie materiały (również zablokowane i w trakcie przetwarzania)
            if ($user !== null && $user->is_admin) {
                return;
            }

            $q->where(function (Builder $inner) use ($allowedVisibilities) {
                $inner->whereIn('visibility', $allowedVisibilities)
                    ->where('processing_status', VideoProcessingStatus::COMPLETED)
                    ->where('is_blocked', false);
            });

            // Autor widzi także własne filmy w trakcie przetwarzania lub zablokowane (z odpowiednim komunikatem)
            if ($user !== null) {
                $q->orWhere('user_id', $user->id);
            }
        });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', '%'.$term.'%')
                ->orWhere('description', 'like', '%'.$term.'%');
        });
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('processing_status', VideoProcessingStatus::COMPLETED);
    }
}
