<?php

namespace App\Enums;

enum PlaylistVisibility: string
{
    case PUBLIC = 'public';
    case UNLISTED = 'unlisted';
    case PRIVATE = 'private';

    public function label(): string
    {
        return match ($this) {
            self::PUBLIC => __('Publiczna'),
            self::UNLISTED => __('Niepubliczna (tylko link)'),
            self::PRIVATE => __('Prywatna'),
        };
    }
}
