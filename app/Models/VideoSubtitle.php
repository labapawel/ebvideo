<?php

namespace App\Models;

use Database\Factories\VideoSubtitleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoSubtitle extends Model
{
    /** @use HasFactory<VideoSubtitleFactory> */
    use HasFactory;

    protected $fillable = [
        'video_id',
        'lang_code',
        'lang_name',
        'vtt_path',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }
}
