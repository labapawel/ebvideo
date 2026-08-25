<?php

namespace App\Enums;

enum VideoProcessingStatus: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case COMPLETED = 'completed';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => __('Oczekuje'),
            self::PROCESSING => __('Przetwarzanie'),
            self::COMPLETED => __('Ukończono'),
            self::FAILED => __('Błąd'),
        };
    }
}
