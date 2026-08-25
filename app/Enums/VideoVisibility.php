<?php

namespace App\Enums;

enum VideoVisibility: string
{
    case PUBLIC = 'public';
    case INTERNAL = 'internal';
    case PRIVATE = 'private';

    public function label(): string
    {
        return match ($this) {
            self::PUBLIC => __('Publiczny'),
            self::INTERNAL => __('Wewnętrzny'),
            self::PRIVATE => __('Prywatny'),
        };
    }
}
