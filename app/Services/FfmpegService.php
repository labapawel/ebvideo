<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Opakowanie nad ffprobe/ffmpeg - probe, miniatura, transkodowanie HLS, konwersja SRT do VTT.
 *
 * FFmpeg pracuje na sciezkach systemu plikow. Zrodlo i wyniki przechodza przez
 * dysk mediow (config media.disk), ale transkodowanie odbywa sie w katalogu
 * tymczasowym, po czym pliki sa uploadowane na dysk.
 */
class FfmpegService
{
    private string $ffmpeg;

    private string $ffprobe;

    private int $probeTimeout;

    private int $transcodeTimeout;

    private string $diskName;

    public function __construct()
    {
        $this->ffmpeg = config('media.ffmpeg', 'ffmpeg');
        $this->ffprobe = config('media.ffprobe', 'ffprobe');
        $this->probeTimeout = (int) config('media.probe_timeout', 60);
        $this->transcodeTimeout = (int) config('media.transcode_timeout', 7200);
        $this->diskName = config('media.disk', 'local');
    }

    /**
     * Zwraca czas trwania (s), szerokosc, wysokosc i informacje o sciezce audio.
     *
     * @return array{duration:float, width:int, height:int, has_audio:bool}
     */
    public function probe(string $localPath): array
    {
        $result = Process::timeout($this->probeTimeout)->run([
            $this->ffprobe,
            '-v', 'error',
            '-print_format', 'json',
            '-show_format',
            '-show_streams',
            $localPath,
        ]);

        if (! $result->successful()) {
            throw new \RuntimeException('ffprobe nie powiodl sie: '.$result->errorOutput());
        }

        $data = json_decode($result->output(), true);
        if (! isset($data['streams'])) {
            throw new \RuntimeException('ffprobe: brak strumieni w pliku wideo');
        }

        $videoStream = null;
        $hasAudio = false;

        foreach ($data['streams'] as $stream) {
            if (($stream['codec_type'] ?? null) === 'video' && $videoStream === null) {
                $videoStream = $stream;
            }
            if (($stream['codec_type'] ?? null) === 'audio') {
                $hasAudio = true;
            }
        }

        if ($videoStream === null) {
            throw new \RuntimeException('Plik nie zawiera strumienia wideo');
        }

        $duration = (float) ($data['format']['duration'] ?? $videoStream['duration'] ?? 0);

        return [
            'duration' => $duration,
            'width' => (int) ($videoStream['width'] ?? 0),
            'height' => (int) ($videoStream['height'] ?? 0),
            'has_audio' => $hasAudio,
        ];
    }

    /**
     * Generuje miniature (jpg) z ok. 10% dlugosci filmu (max 3 s).
     *
     * @param  string  $localPath  Lokalna sciezka pliku zrodlowego.
     * @param  string  $relativePath  Wzgledna sciezka na dysku mediow (np. videos/{uuid}/thumbnail.jpg).
     * @param  float  $duration  Czas trwania filmu w sekundach (z probe).
     */
    public function generateThumbnail(string $localPath, string $relativePath, float $duration): void
    {
        $tempFile = $this->tempPath('thumb_', '.jpg');

        try {
            $seekTime = $duration > 0 ? min($duration * 0.1, 3) : 0;

            $result = Process::timeout($this->probeTimeout)->run([
                $this->ffmpeg,
                '-y',
                '-ss', (string) round($seekTime, 2),
                '-i', $localPath,
                '-frames:v', '1',
                '-q:v', '3',
                $tempFile,
            ]);

            if (! $result->successful() || ! file_exists($tempFile)) {
                throw new \RuntimeException('Generowanie miniatury nie powiodlo sie: '.$result->errorOutput());
            }

            $this->disk()->put($relativePath, file_get_contents($tempFile));
        } finally {
            $this->cleanup($tempFile);
        }
    }

    /**
     * Generuje zoptymalizowany plik MP4 z flagą faststart (m.in. dla Discorda i odtwarzaczy natywnych).
     *
     * Skaluje wideo do maksymalnie 720p w zależności od źródła, aby zachować lekki rozmiar i natychmiastowe buforowanie.
     *
     * @param  string  $localPath  Lokalna ścieżka pliku źródłowego.
     * @param  string  $relativePath  Względna ścieżka na dysku mediów (np. videos/{uuid}/video.mp4).
     * @param  array{duration:float, width:int, height:int, has_audio:bool}  $probe
     */
    public function generateDirectMp4(string $localPath, string $relativePath, array $probe): void
    {
        $tempFile = $this->tempPath('direct_', '.mp4');
        $preset = config('media.hls.preset', 'veryfast');
        $targetHeight = $probe['height'] > 0 ? min($probe['height'], 720) : 720;
        $hasAudio = $probe['has_audio'];

        try {
            $args = [
                $this->ffmpeg,
                '-y',
                '-i', $localPath,
                '-vf', 'scale=-2:'.$targetHeight,
                '-preset', $preset,
                '-crf', '23',
                '-movflags', '+faststart',
                '-c:v', 'libx264',
                '-pix_fmt', 'yuv420p',
            ];

            if ($hasAudio) {
                $args[] = '-c:a';
                $args[] = 'aac';
                $args[] = '-b:a';
                $args[] = '128k';
                $args[] = '-ac';
                $args[] = '2';
            } else {
                $args[] = '-an';
            }

            $args[] = $tempFile;

            $result = Process::timeout($this->transcodeTimeout)->run($args);

            if (! $result->successful() || ! file_exists($tempFile)) {
                throw new \RuntimeException('Generowanie pliku MP4 nie powiodło się: '.$result->errorOutput());
            }

            $this->disk()->put($relativePath, file_get_contents($tempFile));
        } finally {
            $this->cleanup($tempFile);
        }
    }

    /**
     * Transkoduje plik zrodlowy do HLS (master.m3u8 + warianty z podkatalogami).
     *
     * Pomija warianty wyzsze niz wysokosc zrodla (bez upscalingu). Jesli zrodlo
     * jest nizsze niz najnizszy szczebel - generuje przynajmniej jeden wariant.
     *
     * Struktura na dysku mediow:
     *   videos/{uuid}/master.m3u8          - playlista glowna
     *   videos/{uuid}/{variant}/           - podkatalog wariantu
     *     {variant}.m3u8                   - playlista wariantu
     *     seg_00000.ts ... seg_0000N.ts    - segmenty
     *
     * Sciezki w playlistach sa wzgledne i zgodne z trasami VideoStreamController:
     *   - master wskazuje na {name}/{name}.m3u8 (trasa videos.stream.variant
     *     przyjmuje {playlist}, wiec sciezka relatywna z master.m3u8 to po prostu
     *     katalog/nazwa.m3u8)
     *   - playlista wariantu wskazuje na segmenty w tym samym podkatalogu
     *     (trasa videos.stream.segment przyjmuje {variant}/{segment})
     *
     * @param  string  $localPath  Lokalna sciezka pliku zrodlowego.
     * @param  string  $mediaDir  Wzgledny katalog filmu na dysku (np. videos/{uuid}).
     * @param  array{duration:float, width:int, height:int, has_audio:bool}  $probe
     * @return string Wzgledna sciezka master.m3u8 na dysku mediow.
     */
    public function transcodeToHls(string $localPath, string $mediaDir, array $probe): string
    {
        $ladder = config('media.hls.ladder', []);
        $segmentSeconds = (int) config('media.hls.segment_seconds', 6);
        $preset = config('media.hls.preset', 'veryfast');
        $crf = (int) config('media.hls.crf', 23);

        $sourceHeight = $probe['height'] > 0 ? $probe['height'] : 0;
        $hasAudio = $probe['has_audio'];

        // Wybierz warianty do wygenerowania (pomijaj wyzsze niz zrodlo).
        $variants = array_values(array_filter($ladder, function (array $rung) use ($sourceHeight) {
            return $sourceHeight === 0 || $rung['height'] <= $sourceHeight;
        }));

        // Zawsze co najmniej jeden wariant.
        if (empty($variants)) {
            $variants = [$ladder[0]];
        }

        $tempDir = $this->tempDir('hls_');

        try {
            $masterLines = ['#EXTM3U', '#EXT-X-VERSION:3'];

            foreach ($variants as $variant) {
                $name = $variant['name'];
                $variantDir = $tempDir.'/'.$name;
                @mkdir($variantDir, 0775, true);

                $args = [
                    $this->ffmpeg,
                    '-y',
                    '-i', $localPath,
                    '-vf', 'scale=-2:'.$variant['height'],
                    '-preset', $preset,
                    '-crf', (string) $crf,
                    '-maxrate', $variant['maxrate'],
                    '-bufsize', $variant['bufsize'],
                ];

                if ($hasAudio) {
                    $args[] = '-c:a';
                    $args[] = 'aac';
                    $args[] = '-b:a';
                    $args[] = $variant['a_bitrate'];
                    $args[] = '-ac';
                    $args[] = '2';
                } else {
                    $args[] = '-an';
                }

                $args[] = '-c:v';
                $args[] = 'libx264';
                $args[] = '-pix_fmt';
                $args[] = 'yuv420p';
                $args[] = '-f';
                $args[] = 'hls';
                $args[] = '-hls_time';
                $args[] = (string) $segmentSeconds;
                $args[] = '-hls_list_size';
                $args[] = '0';
                $args[] = '-hls_segment_filename';
                $args[] = $variantDir.'/seg_%05d.ts';
                $args[] = '-hls_playlist_type';
                $args[] = 'vod';
                $args[] = $variantDir.'/'.$name.'.m3u8';

                $result = Process::timeout($this->transcodeTimeout)->run($args);

                if (! $result->successful()) {
                    throw new \RuntimeException(
                        'Transkodowanie wariantu '.$name.' nie powiodlo sie: '.$result->errorOutput()
                    );
                }

                $this->uploadVariantToDisk($variantDir, $mediaDir, $name);

                $bandwidth = $this->estimateBandwidth(
                    $variant['v_bitrate'],
                    $hasAudio ? $variant['a_bitrate'] : '0k'
                );
                $resolution = $this->resolutionString($probe['width'], $variant['height'], $probe['height']);

                $masterLines[] = sprintf(
                    '#EXT-X-STREAM-INF:BANDWIDTH=%d,RESOLUTION=%s',
                    $bandwidth,
                    $resolution
                );
                $masterLines[] = $name.'/'.$name.'.m3u8';
            }

            $masterPath = $mediaDir.'/master.m3u8';
            $this->disk()->put($masterPath, implode("\n", $masterLines)."\n");

            return $masterPath;
        } finally {
            $this->cleanupDir($tempDir);
        }
    }

    /**
     * Konwertuje napisy SRT do formatu WebVTT i zapisuje na dysku mediow.
     *
     * @param  string  $localPath  Lokalna sciezka pliku .srt.
     * @param  string  $relativePath  Wzgledna sciezka docelowa .vtt na dysku mediow.
     */
    public function convertSrtToVtt(string $localPath, string $relativePath): void
    {
        $tempFile = $this->tempPath('sub_', '.vtt');

        try {
            $result = Process::timeout($this->probeTimeout)->run([
                $this->ffmpeg,
                '-y',
                '-i', $localPath,
                '-c:s', 'webvtt',
                $tempFile,
            ]);

            if (! $result->successful() || ! file_exists($tempFile)) {
                // Fallback - wlasny parser, gdy ffmpeg nie poradzil sobie.
                $this->disk()->put($relativePath, $this->parseSrtToVtt($localPath));

                return;
            }

            $this->disk()->put($relativePath, file_get_contents($tempFile));
        } finally {
            $this->cleanup($tempFile);
        }
    }

    /**
     * Wlasny parser SRT do VTT - fallback. Obsluguje BOM, CRLF i przecinki.
     */
    private function parseSrtToVtt(string $localPath): string
    {
        $content = file_get_contents($localPath);

        // Usun BOM.
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // Zamien CRLF na LF.
        $content = str_replace("\r\n", "\n", $content);
        $content = str_replace("\r", "\n", $content);

        // Zamien przecinki w znacznikach czasu na kropki.
        $content = preg_replace(
            '/(\d{2}:\d{2}:\d{2}),(\d{3})\s*-->\s*(\d{2}:\d{2}:\d{2}),(\d{3})/',
            '$1.$2 --> $3.$4',
            $content
        );

        $output = "WEBVTT\n\n";
        $blocks = preg_split('/\n\s*\n/', trim($content));

        foreach ($blocks as $block) {
            $lines = explode("\n", $block);
            // Pomin numer bloku (jesli to liczba).
            if (isset($lines[0]) && ctype_digit(trim($lines[0]))) {
                array_shift($lines);
            }

            if (empty($lines)) {
                continue;
            }

            $output .= implode("\n", $lines)."\n\n";
        }

        return $output;
    }

    /* -----------------------------------------------------------------
     |  Pomocnicze
     *----------------------------------------------------------------- */

    private function disk()
    {
        return Storage::disk($this->diskName);
    }

    private function tempPath(string $prefix, string $suffix): string
    {
        $dir = storage_path('app/tmp');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir.'/'.$prefix.Str::random(16).$suffix;
    }

    private function tempDir(string $prefix): string
    {
        $dir = $this->tempPath($prefix, '');
        @mkdir($dir, 0775, true);

        return $dir;
    }

    private function cleanup(string $path): void
    {
        if (file_exists($path)) {
            @unlink($path);
        }
    }

    private function cleanupDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item);
            } else {
                @unlink($item);
            }
        }

        @rmdir($dir);
    }

    /**
     * Uploaduje playliste wariantu i segmenty z katalogu tymczasowego na dysk mediow.
     */
    private function uploadVariantToDisk(string $tempVariantDir, string $mediaDir, string $variantName): void
    {
        $diskRelativeDir = $mediaDir.'/'.$variantName;
        $files = glob($tempVariantDir.'/*');

        foreach ($files as $file) {
            $basename = basename($file);
            $this->disk()->put($diskRelativeDir.'/'.$basename, file_get_contents($file));
        }
    }

    /**
     * Szacuje calkowita przepustowosc wariantu (wideo + audio) w bitach/s.
     */
    private function estimateBandwidth(string $vBitrate, string $aBitrate): int
    {
        $v = $this->bitrateToInt($vBitrate);
        $a = $this->bitrateToInt($aBitrate);

        return (int) (($v + $a) * 1.1);
    }

    private function bitrateToInt(string $bitrate): int
    {
        $bitrate = trim($bitrate);

        if (str_ends_with($bitrate, 'k')) {
            return (int) rtrim($bitrate, 'k') * 1000;
        }
        if (str_ends_with($bitrate, 'M')) {
            return (int) rtrim($bitrate, 'M') * 1000000;
        }

        return (int) $bitrate;
    }

    /**
     * Zwraca napis "SxH". Jesli nie znamy szerokosci zrodla, wylicz ja z 16:9.
     */
    private function resolutionString(int $sourceWidth, int $targetHeight, int $sourceHeight = 0): string
    {
        if ($sourceWidth > 0 && $sourceHeight > 0) {
            $width = (int) round($sourceWidth * $targetHeight / $sourceHeight);
        } else {
            $width = (int) round($targetHeight * 16 / 9);
        }

        // Zaokraglij do parzystej (wymog x264).
        if ($width % 2 !== 0) {
            $width++;
        }

        return $width.'x'.$targetHeight;
    }
}
