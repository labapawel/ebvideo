<?php

namespace App\Livewire\Video;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Jobs\ProcessVideoJob;
use App\Models\Category;
use App\Models\Video;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Upload extends Component
{
    use WithFileUploads;

    public $videoFile;

    public $thumbnailFile;

    public string $title = '';

    public string $description = '';

    public ?int $category_id = null;

    public string $visibility = 'public';

    /**
     * @var array<int, array{file: mixed, lang_code: string, lang_name: string}>
     */
    public array $subtitles = [];

    /** Metadane wgranego pliku - trzymane osobno, bo po podmianie chcemy je odswiezyc. */
    public ?string $videoFileName = null;

    public ?int $videoFileSize = null;

    public function mount(): void
    {
        $firstCategory = Category::orderBy('order')->first();
        $this->category_id = $firstCategory?->id;
    }

    /**
     * Po zakonczeniu uploadu zapamietujemy nazwe i rozmiar, zeby widok mogl
     * pokazac potwierdzenie nawet wtedy, gdy tymczasowy plik zdazy wygasnac.
     */
    public function updatedVideoFile(): void
    {
        $maxVideoKb = config('media.max_upload_kb', 5242880);
        $videoMimes = implode(',', config('media.video_mimes', ['mp4', 'mov', 'mkv', 'avi', 'webm', 'm4v', 'mpeg', 'mpg', 'wmv', 'flv']));

        $this->validateOnly('videoFile', [
            'videoFile' => ['required', 'file', "max:{$maxVideoKb}", "mimes:{$videoMimes}"],
        ]);

        $this->videoFileName = $this->videoFile?->getClientOriginalName();
        $this->videoFileSize = $this->videoFile?->getSize();
    }

    /**
     * Odpiecie wgranego pliku - autor moze podmienic material bez utraty
     * wpisanego juz tytulu, opisu czy napisow.
     */
    public function removeVideoFile(): void
    {
        $this->videoFile = null;
        $this->videoFileName = null;
        $this->videoFileSize = null;
        $this->resetValidation('videoFile');
    }

    public function addSubtitle(): void
    {
        $this->subtitles[] = [
            'file' => null,
            'lang_code' => 'pl',
            'lang_name' => 'Polski',
        ];
    }

    public function removeSubtitle(int $index): void
    {
        unset($this->subtitles[$index]);
        $this->subtitles = array_values($this->subtitles);
    }

    public function save(): mixed
    {
        $maxVideoKb = config('media.max_upload_kb', 5242880);
        $maxThumbKb = config('media.max_thumbnail_kb', 5120);
        $maxSubKb = config('media.max_subtitle_kb', 2048);

        $videoMimes = implode(',', config('media.video_mimes', ['mp4', 'mov', 'mkv', 'avi', 'webm', 'm4v', 'mpeg', 'mpg', 'wmv', 'flv']));
        $thumbMimes = implode(',', config('media.thumbnail_mimes', ['jpg', 'jpeg', 'png', 'webp']));
        $subMimes = implode(',', config('media.subtitle_mimes', ['vtt', 'srt']));

        $this->validate([
            'videoFile' => ['required', 'file', "max:{$maxVideoKb}", "mimes:{$videoMimes}"],
            'thumbnailFile' => ['nullable', 'file', "max:{$maxThumbKb}", "mimes:{$thumbMimes}"],
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['required', 'exists:categories,id'],
            'visibility' => ['required', Rule::enum(VideoVisibility::class)],
            'subtitles.*.file' => ['nullable', 'file', "max:{$maxSubKb}", "mimes:{$subMimes}"],
            // Kod języka trafia do nazwy pliku .vtt – dopuszczamy wyłącznie
            // znaki bezpieczne dla ścieżki (bez kropek, ukośników i spacji).
            'subtitles.*.lang_code' => ['required', 'string', 'max:10', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'subtitles.*.lang_name' => ['required', 'string', 'max:50'],
        ], [
            'subtitles.*.lang_code.regex' => 'Kod języka może zawierać wyłącznie litery, cyfry, myślnik i podkreślnik.',
        ]);

        $user = auth()->user();
        $uuid = (string) Str::uuid();
        $disk = Storage::disk(config('media.disk', 'local'));
        $mediaDir = "videos/{$uuid}";

        // 1. Zapis pliku źródłowego
        $videoExt = $this->videoFile->getClientOriginalExtension();
        $sourcePath = $this->videoFile->storeAs($mediaDir, "source.{$videoExt}", config('media.disk', 'local'));

        // 2. Zapis miniatury (jeśli dostarczono)
        $thumbPath = null;
        if ($this->thumbnailFile) {
            $thumbExt = $this->thumbnailFile->getClientOriginalExtension();
            $thumbPath = $this->thumbnailFile->storeAs($mediaDir, "custom_thumbnail.{$thumbExt}", config('media.disk', 'local'));
        }

        // 3. Utworzenie rekordu Video
        $video = Video::create([
            'uuid' => $uuid,
            'user_id' => $user->id,
            'category_id' => $this->category_id,
            'title' => $this->title,
            'description' => $this->description ?: null,
            'source_path' => $sourcePath,
            'thumbnail_path' => $thumbPath,
            'visibility' => VideoVisibility::from($this->visibility),
            'processing_status' => VideoProcessingStatus::PENDING,
        ]);

        // 4. Zabezpieczenie plików napisów do przekazania do joba
        $pendingSubtitles = [];
        foreach ($this->subtitles as $sub) {
            if (isset($sub['file']) && $sub['file']) {
                $subFile = $sub['file'];
                $subExt = $subFile->getClientOriginalExtension();
                $tempFilename = 'sub_'.Str::random(16).'.'.$subExt;
                $tmpDir = storage_path('app/tmp');
                if (! is_dir($tmpDir)) {
                    @mkdir($tmpDir, 0775, true);
                }
                $tempPath = $tmpDir.'/'.$tempFilename;
                copy($subFile->getRealPath(), $tempPath);

                // Druga linia obrony: nawet gdyby walidację udało się obejść,
                // do joba trafia już oczyszczony kod języka.
                $langCode = self::sanitizeLangCode($sub['lang_code']);

                if ($langCode === '') {
                    @unlink($tempPath);

                    continue;
                }

                $pendingSubtitles[] = [
                    'temp_path' => $tempPath,
                    'lang_code' => $langCode,
                    'lang_name' => $sub['lang_name'],
                    'extension' => $subExt,
                ];
            }
        }

        // 5. Zakolejkowanie joba transkodowania
        ProcessVideoJob::dispatch($video, $pendingSubtitles);

        session()->flash('status', 'Film został pomyślnie przesłany i jest w trakcie przetwarzania.');

        return redirect()->route('dashboard');
    }

    /**
     * Kod języka używany w nazwie pliku – tylko [a-zA-Z0-9_-], maks. 10 znaków.
     */
    public static function sanitizeLangCode(?string $langCode): string
    {
        return substr((string) preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $langCode), 0, 10);
    }

    public function render(): View
    {
        return view('livewire.video.upload', [
            'categories' => Category::orderBy('order')->orderBy('name')->get(),
            'visibilities' => VideoVisibility::cases(),
        ]);
    }
}
