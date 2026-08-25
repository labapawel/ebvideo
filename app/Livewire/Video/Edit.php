<?php

namespace App\Livewire\Video;

use App\Enums\VideoVisibility;
use App\Models\Category;
use App\Models\Video;
use App\Models\VideoSubtitle;
use App\Services\FfmpegService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Edit extends Component
{
    use WithFileUploads;

    /** Model rozstrzygany przez routing – klient nie może go podmienić. */
    #[Locked]
    public Video $video;

    public string $title = '';

    public string $description = '';

    public ?int $category_id = null;

    public string $visibility = 'public';

    public $thumbnailFile;

    /**
     * @var array<int, array{file: mixed, lang_code: string, lang_name: string}>
     */
    public array $newSubtitles = [];

    public function mount(Video $video): void
    {
        Gate::authorize('update', $video);

        $this->video = $video;
        $this->title = $video->title;
        $this->description = (string) $video->description;
        $this->category_id = $video->category_id;
        $this->visibility = $video->visibility->value;
    }

    public function addSubtitleRow(): void
    {
        $this->newSubtitles[] = [
            'file' => null,
            'lang_code' => 'en',
            'lang_name' => 'English',
        ];
    }

    public function removeSubtitleRow(int $index): void
    {
        unset($this->newSubtitles[$index]);
        $this->newSubtitles = array_values($this->newSubtitles);
    }

    public function deleteExistingSubtitle(int $subtitleId): void
    {
        Gate::authorize('update', $this->video);

        $subtitle = VideoSubtitle::where('video_id', $this->video->id)->where('id', $subtitleId)->first();
        if ($subtitle) {
            $disk = Storage::disk(config('media.disk', 'local'));
            if ($disk->exists($subtitle->vtt_path)) {
                $disk->delete($subtitle->vtt_path);
            }
            $subtitle->delete();
            $this->video->load('subtitles');
        }
    }

    public function save(FfmpegService $ffmpegService): mixed
    {
        Gate::authorize('update', $this->video);

        $maxThumbKb = config('media.max_thumbnail_kb', 5120);
        $maxSubKb = config('media.max_subtitle_kb', 2048);
        $thumbMimes = implode(',', config('media.thumbnail_mimes', ['jpg', 'jpeg', 'png', 'webp']));
        $subMimes = implode(',', config('media.subtitle_mimes', ['vtt', 'srt']));

        $this->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['required', 'exists:categories,id'],
            'visibility' => ['required', Rule::enum(VideoVisibility::class)],
            'thumbnailFile' => ['nullable', 'file', "max:{$maxThumbKb}", "mimes:{$thumbMimes}"],
            'newSubtitles.*.file' => ['nullable', 'file', "max:{$maxSubKb}", "mimes:{$subMimes}"],
            // Kod języka trafia do nazwy pliku .vtt – dopuszczamy wyłącznie
            // znaki bezpieczne dla ścieżki (bez kropek, ukośników i spacji).
            'newSubtitles.*.lang_code' => ['required', 'string', 'max:10', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'newSubtitles.*.lang_name' => ['required', 'string', 'max:50'],
        ], [
            'newSubtitles.*.lang_code.regex' => 'Kod języka może zawierać wyłącznie litery, cyfry, myślnik i podkreślnik.',
        ]);

        $disk = Storage::disk(config('media.disk', 'local'));
        $mediaDir = $this->video->mediaDirectory();

        // 1. Aktualizacja miniatury
        if ($this->thumbnailFile) {
            $thumbExt = $this->thumbnailFile->getClientOriginalExtension();
            $thumbPath = $this->thumbnailFile->storeAs($mediaDir, 'custom_thumbnail_'.time().".{$thumbExt}", config('media.disk', 'local'));
            $this->video->thumbnail_path = $thumbPath;
        }

        // 2. Dodawanie nowych napisów
        foreach ($this->newSubtitles as $sub) {
            if (isset($sub['file']) && $sub['file']) {
                $subFile = $sub['file'];
                $subExt = strtolower($subFile->getClientOriginalExtension());

                // Druga linia obrony przed path traversal: do ścieżki trafia
                // wyłącznie oczyszczony kod języka.
                $langCode = Upload::sanitizeLangCode($sub['lang_code']);
                $langName = $sub['lang_name'];

                if ($langCode === '') {
                    continue;
                }

                $vttRelativePath = $mediaDir.'/subtitles/'.$langCode.'_'.uniqid().'.vtt';

                if ($subExt === 'srt') {
                    $ffmpegService->convertSrtToVtt($subFile->getRealPath(), $vttRelativePath);
                } else {
                    $disk->put($vttRelativePath, file_get_contents($subFile->getRealPath()));
                }

                VideoSubtitle::create([
                    'video_id' => $this->video->id,
                    'lang_code' => $langCode,
                    'lang_name' => $langName,
                    'vtt_path' => $vttRelativePath,
                ]);
            }
        }

        // 3. Zapis zmian
        $this->video->title = $this->title;
        $this->video->description = $this->description ?: null;
        $this->video->category_id = $this->category_id;
        $this->video->visibility = VideoVisibility::from($this->visibility);
        $this->video->save();

        session()->flash('status', 'Dane filmu zostały zaktualizowane.');

        return redirect()->route('dashboard');
    }

    public function deleteVideo(): mixed
    {
        Gate::authorize('delete', $this->video);

        $disk = Storage::disk(config('media.disk', 'local'));
        $mediaDir = $this->video->mediaDirectory();

        if ($disk->exists($mediaDir)) {
            $disk->deleteDirectory($mediaDir);
        }

        $this->video->delete();

        session()->flash('status', 'Film został usunięty.');

        return redirect()->route('dashboard');
    }

    public function render(): View
    {
        return view('livewire.video.edit', [
            'categories' => Category::orderBy('order')->orderBy('name')->get(),
            'visibilities' => VideoVisibility::cases(),
            'existingSubtitles' => $this->video->subtitles()->get(),
        ]);
    }
}
