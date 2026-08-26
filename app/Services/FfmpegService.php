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
     * Generuje zoptymalizowany plik MP4 z flaga faststart (m.in. dla Discorda
     * i odtwarzaczy natywnych).
     *
     * Skaluje material do maksymalnie 720p, zeby kafelek w Discordzie buforowal
     * sie natychmiast. Wysokosc domykamy do parzystej - libx264 z yuv420p nie
     * przyjmuje nieparzystych wymiarow.
     *
     * @param  string  $localPath  Lokalna sciezka pliku zrodlowego.
     * @param  string  $relativePath  Wzgledna sciezka na dysku mediow (np. videos/{uuid}/video.mp4).
     * @param  array{duration:float, width:int, height:int, has_audio:bool}  $probe
     * @return array{width: int, height: int} Rzeczywiste wymiary wygenerowanego pliku.
     */
    public function generateDirectMp4(string $localPath, string $relativePath, array $probe): array
    {
        $tempFile = $this->tempPath('direct_', '.mp4');
        $preset = config('media.hls.preset', 'veryfast');
        $crf = (string) config('media.hls.crf', 23);
        $sourceHeight = (int) $probe['height'];
        $sourceWidth = (int) $probe['width'];
        $targetHeight = $sourceHeight > 0 ? min($sourceHeight, 720) : 720;
        $targetHeight -= $targetHeight % 2;
        $targetHeight = max(2, $targetHeight);
        $hasAudio = $probe['has_audio'];

        try {
            $args = [
                $this->ffmpeg,
                '-y',
                '-i', $localPath,
                '-vf', 'scale=-2:'.$targetHeight,
                '-c:v', 'libx264',
                '-preset', $preset,
                '-crf', $crf,
                '-pix_fmt', 'yuv420p',
                '-movflags', '+faststart',
            ];

            if ($hasAudio) {
                array_push($args, '-c:a', 'aac', '-b:a', '128k', '-ac', '2');
            } else {
                $args[] = '-an';
            }

            $args[] = $tempFile;

            $result = Process::timeout($this->transcodeTimeout)->run($args);

            if (! $result->successful() || ! file_exists($tempFile)) {
                throw new \RuntimeException('Generowanie pliku MP4 nie powiodlo sie: '.$result->errorOutput());
            }

            // Strumieniowy zapis - plik MP4 potrafi wazyc kilka GB, wiec nie
            // wciagamy go w calosci do pamieci procesu kolejki.
            $stream = fopen($tempFile, 'rb');

            if ($stream === false) {
                throw new \RuntimeException('Nie udalo sie otworzyc wygenerowanego pliku MP4.');
            }

            try {
                $this->disk()->writeStream($relativePath, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            // Wymiary mierzymy na gotowym pliku zamiast je przewidywac -
            // scale=-2 zaokragla szerokosc do najblizszej parzystej, wiec
            // wyliczenie z proporcji potrafi rozminac sie o jeden piksel
            // (np. zrodlo 608x1080 daje 406x720, a nie 404x720).
            $outProbe = $this->probe($tempFile);

            $width = (int) $outProbe['width'];
            $height = (int) $outProbe['height'];

            if ($width > 0 && $height > 0) {
                return ['width' => $width, 'height' => $height];
            }

            // Gdyby ffprobe nie zwrocil wymiarow - proporcje zrodla jako zapas.
            $fallbackWidth = $sourceWidth > 0 && $sourceHeight > 0
                ? (int) round($targetHeight * $sourceWidth / $sourceHeight / 2) * 2
                : (int) round($targetHeight * 16 / 9 / 2) * 2;

            return ['width' => max(2, $fallbackWidth), 'height' => $targetHeight];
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
