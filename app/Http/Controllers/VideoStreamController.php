<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Models\VideoSubtitle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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
     * Bezpośredni plik MP4 (dla Discord Embed, OpenGraph oraz urządzeń natywnych).
     *
     * Obsługuje strumieniowanie z nagłówkami Accept-Ranges i Range (HTTP 206 / 200).
     */
    public function direct(Request $request, Video $video): Response|StreamedResponse
    {
        $this->authorizeStream($video);

        $mp4Path = $video->mp4_path;

        // Jeśli dedykowany plik MP4 nie został jeszcze wygenerowany, sprawdź czy plik źródłowy to MP4
        if ($mp4Path === null || ! $this->disk()->exists($mp4Path)) {
            if ($video->source_path && str_ends_with(strtolower($video->source_path), '.mp4') && $this->disk()->exists($video->source_path)) {
                $mp4Path = $video->source_path;
            }
        }

        abort_if($mp4Path === null || ! $this->disk()->exists($mp4Path), 404);

        return $this->disk()->response($mp4Path, null, [
            'Content-Type' => 'video/mp4',
            'Cache-Control' => 'public, max-age=3600',
            'Accept-Ranges' => 'bytes',
        ]);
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
