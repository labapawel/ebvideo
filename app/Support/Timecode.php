<?php

namespace App\Support;

class Timecode
{
    /**
     * Konwertuje ciąg znaków ("1:02:03", "4:31", "45") na liczbę sekund.
     */
    public static function toSeconds(string $time): int
    {
        $parts = array_map('intval', explode(':', trim($time)));

        return match (count($parts)) {
            3 => $parts[0] * 3600 + $parts[1] * 60 + $parts[2],
            2 => $parts[0] * 60 + $parts[1],
            1 => $parts[0],
            default => 0,
        };
    }

    /**
     * Konwertuje liczbę sekund na format czytelny ("1:02:03" lub "4:31").
     */
    public static function toLabel(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $secs)
            : sprintf('%d:%02d', $minutes, $secs);
    }
}
