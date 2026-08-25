<?php

namespace App\Models;

use Database\Factories\IpWhitelistFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IpWhitelist extends Model
{
    /** @use HasFactory<IpWhitelistFactory> */
    use HasFactory;

    protected $fillable = [
        'label',
        'ip_or_cidr',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
