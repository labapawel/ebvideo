<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Binaria FFmpeg
    |--------------------------------------------------------------------------
    |
    | Ścieżki do ffmpeg/ffprobe. Jeśli narzędzia są w PATH, wystarczy sama nazwa.
    |
    */

    'ffmpeg' => env('FFMPEG_PATH', 'ffmpeg'),
    'ffprobe' => env('FFPROBE_PATH', 'ffprobe'),

    /*
    |--------------------------------------------------------------------------
    | Dysk na pliki wideo
    |--------------------------------------------------------------------------
    |
    | Wszystkie źródła, segmenty HLS, miniatury i napisy trafiają na dysk
    | prywatny – serwowane są wyłącznie przez kontroler sprawdzający Policy.
    |
    */

    'disk' => env('MEDIA_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Upload
    |--------------------------------------------------------------------------
    */

    'max_upload_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 10_485_760), // 10 GB (dla wsparcia materiałów 2K/4K)
    'max_thumbnail_kb' => (int) env('MEDIA_MAX_THUMBNAIL_KB', 5120),
    'max_subtitle_kb' => (int) env('MEDIA_MAX_SUBTITLE_KB', 2048),

    'video_mimes' => ['mp4', 'mov', 'mkv', 'avi', 'webm', 'm4v', 'mpeg', 'mpg', 'wmv', 'flv'],
    'thumbnail_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    'subtitle_mimes' => ['vtt', 'srt'],

    /*
    |--------------------------------------------------------------------------
    | Transkodowanie HLS
    |--------------------------------------------------------------------------
    |
    | Drabinka jakości. Warianty o wysokości większej niż źródło są pomijane,
    | żeby nie upscalować materiału.
    |
    */

    'hls' => [
        'segment_seconds' => (int) env('HLS_SEGMENT_SECONDS', 6),
        'preset' => env('HLS_PRESET', 'veryfast'),
        'crf' => (int) env('HLS_CRF', 23),

        'ladder' => [
            ['name' => '360p', 'height' => 360, 'v_bitrate' => '800k', 'maxrate' => '856k', 'bufsize' => '1200k', 'a_bitrate' => '96k'],
            ['name' => '480p', 'height' => 480, 'v_bitrate' => '1400k', 'maxrate' => '1498k', 'bufsize' => '2100k', 'a_bitrate' => '128k'],
            ['name' => '720p', 'height' => 720, 'v_bitrate' => '2800k', 'maxrate' => '2996k', 'bufsize' => '4200k', 'a_bitrate' => '128k'],
            ['name' => '1080p', 'height' => 1080, 'v_bitrate' => '5000k', 'maxrate' => '5350k', 'bufsize' => '7500k', 'a_bitrate' => '192k'],
            ['name' => '1440p', 'height' => 1440, 'v_bitrate' => '9000k', 'maxrate' => '9630k', 'bufsize' => '13500k', 'a_bitrate' => '256k'],
            ['name' => '2160p', 'height' => 2160, 'v_bitrate' => '18000k', 'maxrate' => '19260k', 'bufsize' => '27000k', 'a_bitrate' => '320k'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Timeouty procesów FFmpeg (sekundy)
    |--------------------------------------------------------------------------
    */

    'probe_timeout' => (int) env('FFPROBE_TIMEOUT', 60),
    'transcode_timeout' => (int) env('FFMPEG_TIMEOUT', 14400), // 4 godziny dla dużych plików 4K

    /*
    |--------------------------------------------------------------------------
    | Historia oglądania
    |--------------------------------------------------------------------------
    */

    'watch' => [
        'ping_interval_seconds' => (int) env('WATCH_PING_INTERVAL', 15),
        'completed_ratio' => (float) env('WATCH_COMPLETED_RATIO', 0.92),
    ],

    /*
    |--------------------------------------------------------------------------
    | Opisy / Notatki wideo (Markdown)
    |--------------------------------------------------------------------------
    */

    'notes' => [
        'max_notes' => (int) env('MEDIA_MAX_NOTES', 300),
        'max_markdown_chars' => (int) env('MEDIA_MAX_MARKDOWN_CHARS', 20000),
        'default_duration_seconds' => (int) env('MEDIA_DEFAULT_NOTE_DURATION', 20),
    ],
];
