<?php

namespace App\Models;

use App\Enums\VoteType;
use Database\Factories\VideoVoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoVote extends Model
{
    /** @use HasFactory<VideoVoteFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'video_id',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'type' => VoteType::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }
}
