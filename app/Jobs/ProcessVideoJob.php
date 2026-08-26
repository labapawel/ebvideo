<?php

namespace App\Jobs;

use App\Enums\VideoProcessingStatus;
use App\Models\Video;
use App\Models\VideoSubtitle;
use App\Services\FfmpegService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessVideoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Liczba prób wykonania zadania.
     */
    public int $tries = 1;

    /**
     * Timeout dla całego joba (w sekundach).
     */
    public int $timeout = 7200;

    /**
     * Lista tymczasowych plików napisów do konwersji:
     * [['temp_path' => string, 'lang_code' => string, 'lang_name' => string, 'extension' => string]]
     *
     * @var array<int, array{temp_path: string, lang_code: string, lang_name: string, extension: string}>
     */
    public array $pendingSubtitles = [];

    public function __construct(
        public Video $video,
        array $pendingSubtitles = []
    ) {
        $this->pendingSubtitles = $pendingSubtitles;
    }

    public function handle(FfmpegService $ffmpegService): void
    {
        $video = $this->video->fresh();

        if (! $video) {
            Log::error("ProcessVideoJob: Film #{$this->video->id} nie istnieje.");

            return;
        }

        $video->update([
            'processing_status' => VideoProcessingStatus::PROCESSING,
        ]);

        $disk = Storage::disk(config('media.disk', 'local'));
        $sourcePath = $video->source_path;

        if (! $disk->exists($sourcePath)) {
            Log::error("ProcessVideoJob: Plik źródłowy nie istnieje: {$sourcePath}");
            $video->update(['processing_status' => VideoProcessingStatus::FAILED]);

            return;
        }

        $localSourcePath = $disk->path($sourcePath);
        $mediaDir = $video->mediaDirectory();

        try {
            // 1. Probe wideo
            $probe = $ffmpegService->probe($localSourcePath);
            $durationSeconds = (int) round($probe['duration']);

            // 2. Generowanie miniatury jeśli nie została wgrana ręcznie
            $thumbnailPath = $video->thumbnail_path;
            if (empty($thumbnailPath) || ! $disk->exists($thumbnailPath)) {
                $relativeThumbPath = $mediaDir.'/thumbnail.jpg';
                $ffmpegService->generateThumbnail($localSourcePath, $relativeThumbPath, $probe['duration']);
                $thumbnailPath = $relativeThumbPath;
            }

            // 3. Transkodowanie HLS
            $masterPath = $ffmpegService->transcodeToHls($localSourcePath, $mediaDir, $probe);

            // 3b. Dodatkowy plik MP4 z faststart - zrodlo dla Discorda, OpenGraph
            // i odtwarzaczy natywnych. Awaria tego kroku nie moze przekreslic
            // poprawnie zbudowanego HLS, wiec tylko logujemy i idziemy dalej.
            $relativeMp4Path = null;
            $mp4Width = null;
            $mp4Height = null;

            try {
                $candidatePath = $mediaDir.'/video.mp4';
                $dimensions = $ffmpegService->generateDirectMp4($localSourcePath, $candidatePath, $probe);
                $relativeMp4Path = $candidatePath;
                $mp4Width = $dimensions['width'];
                $mp4Height = $dimensions['height'];
            } catch (Throwable $e) {
                Log::warning("ProcessVideoJob: Nie udalo sie wygenerowac MP4 dla filmu #{$video->id}: ".$e->getMessage());
            }

            // 4. Przetworzenie napisów (jeśli przekazano)
            foreach ($this->pendingSubtitles as $sub) {
                $tempLocalPath = $sub['temp_path'];
                // Kod języka buduje nazwę pliku – ostatnia bariera przed path traversal.
                $langCode = substr((string) preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $sub['lang_code']), 0, 10);
                $langName = $sub['lang_name'];
                $ext = strtolower($sub['extension']);

                if ($langCode === '') {
                    Log::warning("ProcessVideoJob: Pominięto napisy o niepoprawnym kodzie języka dla filmu #{$video->id}.");
                    @unlink($tempLocalPath);

                    continue;
                }

                if (file_exists($tempLocalPath)) {
                    $vttRelativePath = $mediaDir.'/subtitles/'.$langCode.'_'.uniqid().'.vtt';

                    if ($ext === 'srt') {
                        $ffmpegService->convertSrtToVtt($tempLocalPath, $vttRelativePath);
                    } else {
                        // Plik VTT - bezpośredni upload na dysk
                        $disk->put($vttRelativePath, file_get_contents($tempLocalPath));
                    }

                    VideoSubtitle::create([
                        'video_id' => $video->id,
                        'lang_code' => $langCode,
                        'lang_name' => $langName,
                        'vtt_path' => $vttRelativePath,
                    ]);

                    @unlink($tempLocalPath);
                }
            }

            // 5. Aktualizacja statusu filmu na ukończony
            $video->update([
                'hls_path' => $masterPath,
                'mp4_path' => $relativeMp4Path,
                'mp4_width' => $mp4Width,
                'mp4_height' => $mp4Height,
                'thumbnail_path' => $thumbnailPath,
                'duration_seconds' => $durationSeconds,
                'processing_status' => VideoProcessingStatus::COMPLETED,
            ]);

            Log::info("ProcessVideoJob: Film #{$video->id} ({$video->uuid}) przetworzony pomyślnie.");
        } catch (Throwable $e) {
            Log::error("ProcessVideoJob: Błąd podczas przetwarzania filmu #{$video->id}: ".$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            $video->update([
                'processing_status' => VideoProcessingStatus::FAILED,
            ]);

            throw $e;
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::error("ProcessVideoJob: Zadanie przetwarzania filmu #{$this->video->id} nie powiodło się trwale.", [
            'error' => $exception?->getMessage(),
        ]);

        $this->video->fresh()?->update([
            'processing_status' => VideoProcessingStatus::FAILED,
        ]);
    }
}
