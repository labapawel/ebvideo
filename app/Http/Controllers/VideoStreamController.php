<?php

namespace App\Http\Controllers;

use App\Enums\VideoVisibility;
use App\Models\Video;
use App\Models\VideoSubtitle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serwuje pliki multimedialne wyłącznie po sprawdzeniu VideoPolicy.
 *
 * Nic nie leży w public/ – playlisty, segmenty, miniatury i napisy przechodzą
 * przez ten kontroler, więc reguły widoczności obowiązują też dla bezpośrednich
 * linków do plików.
 */
class VideoStreamController extends Controller
{
    /**
     * Główna playlista HLS (master.m3u8).
     */
    public function playlist(Request $request, Video $video, string $playlist = 'master.m3u8'): Response
    {
        $this->authorizeStream($video);

        $path = $this->safeJoin($video->mediaDirectory(), $playlist, ['m3u8']);

        abort_unless($this->disk()->exists($path), 404);

        return response($this->disk()->get($path), 200, [
            'Content-Type' => 'application/vnd.apple.mpegurl',
            'Cache-Control' => 'private, max-age=0, no-cache',
        ]);
    }

    /**
     * Bezposredni plik MP4 - zrodlo dla odtwarzacza Discorda, OpenGraph
     * i natywnych odtwarzaczy mobilnych.
     *
     * Discord (podobnie jak Safari) nie odtworzy materialu, ktory nie obsluguje
     * zadan zakresowych, dlatego serwujemy plik przez BinaryFileResponse -
     * Symfony sam wystawia 206 Partial Content dla naglowka Range.
     */
    public function direct(Request $request, Video $video): Response|StreamedResponse|BinaryFileResponse
    {
        $this->authorizeStream($video);

        $mp4Path = $this->resolveMp4Path($video);

        abort_if($mp4Path === null, 404);

        // Tylko material publiczny moze trafic do cache posrednikow - dla
        // wewnetrznych i prywatnych filmow buforowanie wspoldzielone byloby
        // obejsciem VideoPolicy.
        $isPublic = $video->visibility === VideoVisibility::PUBLIC;

        $headers = [
            'Content-Type' => 'video/mp4',
            'Cache-Control' => $isPublic ? 'public, max-age=3600' : 'private, max-age=0, no-store',
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
        ];

        $localPath = $this->localPath($mp4Path);

        if ($localPath !== null) {
            $response = new BinaryFileResponse($localPath, 200, $headers, false, 'inline', true);
            // Wymusza 206 + Content-Range, gdy klient przysyla Range.
            $response->prepare($request);

            return $response;
        }

        // Dysk zdalny - odtwarzamy zachowanie zakresowe recznie na strumieniu.
        return $this->rangedStream($request, $mp4Path, $headers);
    }

    /**
     * Wskazuje plik MP4 do serwowania: wygenerowany przez job, a gdy go jeszcze
     * nie ma - material zrodlowy, o ile sam jest MP4.
     */
    private function resolveMp4Path(Video $video): ?string
    {
        if ($video->mp4_path !== null && $this->disk()->exists($video->mp4_path)) {
            return $video->mp4_path;
        }

        $source = $video->source_path;

        if ($source !== null && str_ends_with(strtolower($source), '.mp4') && $this->disk()->exists($source)) {
            return $source;
        }

        return null;
    }

    /**
     * Sciezka na lokalnym systemie plikow albo null dla dyskow zdalnych.
     */
    private function localPath(string $path): ?string
    {
        $disk = $this->disk();

        if (! method_exists($disk, 'path')) {
            return null;
        }

        try {
            $absolute = $disk->path($path);
        } catch (\Throwable) {
            return null;
        }

        return is_file($absolute) ? $absolute : null;
    }

    /**
     * Obsluga naglowka Range na dowolnym dysku Flysystem.
     *
     * @param  array<string, string>  $headers
     */
    private function rangedStream(Request $request, string $path, array $headers): StreamedResponse
    {
        $disk = $this->disk();
        $size = (int) $disk->size($path);
        $range = $request->headers->get('Range');

        $start = 0;
        $end = $size - 1;
        $status = 200;

        if ($range !== null && preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $m) === 1) {
            $rawStart = $m[1];
            $rawEnd = $m[2];

            if ($rawStart === '' && $rawEnd === '') {
                // "bytes=-" nie niesie zadnej informacji - traktujemy jak brak Range.
            } elseif ($rawStart === '') {
                // Sufiks: ostatnie N bajtow.
                $length = min((int) $rawEnd, $size);
                $start = $size - $length;
                $status = 206;
            } else {
                $start = (int) $rawStart;
                $end = $rawEnd === '' ? $size - 1 : min((int) $rawEnd, $size - 1);
                $status = 206;
            }

            if ($start > $end || $start >= $size) {
                return new StreamedResponse(fn () => null, 416, [
                    'Content-Range' => 'bytes */'.$size,
                    'Accept-Ranges' => 'bytes',
                ]);
            }
        }

        $length = $end - $start + 1;
        $headers['Content-Length'] = (string) $length;

        if ($status === 206) {
            $headers['Content-Range'] = 'bytes '.$start.'-'.$end.'/'.$size;
        }

        return new StreamedResponse(function () use ($disk, $path, $start, $length) {
            $stream = $disk->readStream($path);

            if ($stream === null || $stream === false) {
                return;
            }

            // Strumienie niektorych adapterow nie sa przewijalne - wtedy
            // dochodzimy do offsetu czytajac i odrzucajac poczatek, zeby tresc
            // zgadzala sie z zadeklarowanym Content-Range.
            if ($start > 0 && fseek($stream, $start) !== 0) {
                $toSkip = $start;

                while ($toSkip > 0 && ! feof($stream)) {
                    $skipped = fread($stream, (int) min(256 * 1024, $toSkip));

                    if ($skipped === false || $skipped === '') {
                        break;
                    }

                    $toSkip -= strlen($skipped);
                }
            }

            $remaining = $length;
            $chunkSize = 256 * 1024;

            while ($remaining > 0 && ! feof($stream)) {
                $chunk = fread($stream, (int) min($chunkSize, $remaining));

                if ($chunk === false || $chunk === '') {
                    break;
                }

                echo $chunk;
                flush();
                $remaining -= strlen($chunk);
            }

            fclose($stream);
        }, $status, $headers);
    }

    /**
     * Obsługa plików wariantu: playlisty wariantu ({variant}.m3u8) oraz segmentów (.ts, .m4s, .mp4).
     */
    public function streamFile(Request $request, Video $video, string $variant, string $file): Response|StreamedResponse
    {
        $this->authorizeStream($video);

        $path = $this->safeJoin(
            $video->mediaDirectory().'/'.$this->safeSegmentName($variant),
            $file,
            ['m3u8', 'ts', 'm4s', 'mp4'],
        );

        abort_unless($this->disk()->exists($path), 404);

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        if ($ext === 'm3u8') {
            return response($this->disk()->get($path), 200, [
                'Content-Type' => 'application/vnd.apple.mpegurl',
                'Cache-Control' => 'private, max-age=0, no-cache',
            ]);
        }

        return $this->disk()->response($path, null, [
            'Content-Type' => 'video/mp2t',
            'Cache-Control' => 'private, max-age=600',
        ]);
    }

    /**
     * Pojedynczy segment .ts (alias wsteczny dla streamFile).
     */
    public function segment(Request $request, Video $video, string $variant, string $segment): Response|StreamedResponse
    {
        return $this->streamFile($request, $video, $variant, $segment);
    }

    /**
     * Miniatura filmu.
     */
    public function thumbnail(Request $request, Video $video): Response
    {
        $this->authorizeStream($video);

        abort_if($video->thumbnail_path === null, 404);
        abort_unless($this->disk()->exists($video->thumbnail_path), 404);

        return $this->disk()->response($video->thumbnail_path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Plik napisów .vtt.
     */
    public function subtitle(Request $request, Video $video, VideoSubtitle $subtitle): Response
    {
        $this->authorizeStream($video);

        abort_unless($subtitle->video_id === $video->id, 404);
        abort_unless($this->disk()->exists($subtitle->vtt_path), 404);

        return response($this->disk()->get($subtitle->vtt_path), 200, [
            'Content-Type' => 'text/vtt; charset=UTF-8',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function authorizeStream(Video $video): void
    {
        // 403 zamiast redirectu do logowania – to zasób odtwarzacza, nie strona.
        abort_unless(Gate::allows('view', $video), 403);
    }

    private function disk()
    {
        return Storage::disk(config('media.disk'));
    }

    /**
     * Skleja ścieżkę odporną na path traversal i wymusza dozwolone rozszerzenie.
     *
     * @param  list<string>  $allowedExtensions
     */
    private function safeJoin(string $directory, string $filename, array $allowedExtensions): string
    {
        $filename = $this->safeSegmentName($filename);

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        abort_unless(in_array($extension, $allowedExtensions, true), 404);

        return $directory.'/'.$filename;
    }

    /**
     * Odrzuca wszystko, co nie jest prostą nazwą pliku/katalogu.
     */
    private function safeSegmentName(string $name): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9._-]+$/', $name) === 1, 404);
        abort_if(str_contains($name, '..'), 404);

        return $name;
    }
}
