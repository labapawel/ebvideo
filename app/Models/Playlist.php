<?php

namespace App\Models;

use App\Enums\PlaylistVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Playlist extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'title',
        'description',
        'visibility',
    ];

    protected function casts(): array
    {
        return [
            'visibility' => PlaylistVisibility::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Playlist $playlist) {
            if (empty($playlist->uuid)) {
                $playlist->uuid = (string) Str::uuid();
            }
            if (empty($playlist->visibility)) {
                $playlist->visibility = PlaylistVisibility::PUBLIC;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlaylistItem::class)->orderBy('position');
    }

    public function videos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'playlist_items')
            ->withPivot('id', 'position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function firstVideo(): ?Video
    {
        return $this->videos()->first();
    }

    public function coverThumbnailUrl(): ?string
    {
        $video = $this->videos()
            ->whereNotNull('thumbnail_path')
            ->first();

        return $video?->thumbnailUrl();
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            if ($user !== null && $user->is_admin) {
                return;
            }

            $q->where('visibility', PlaylistVisibility::PUBLIC);

            if ($user !== null) {
                $q->orWhere('user_id', $user->id);
            }
        });
    }

    public function scopePublicOnly(Builder $query): Builder
    {
        return $query->where('visibility', PlaylistVisibility::PUBLIC);
    }
}
