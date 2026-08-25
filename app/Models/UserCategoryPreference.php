<?php

namespace App\Models;

use Database\Factories\UserCategoryPreferenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCategoryPreference extends Model
{
    /** @use HasFactory<UserCategoryPreferenceFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'order',
        'is_hidden',
    ];

    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'is_hidden' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
