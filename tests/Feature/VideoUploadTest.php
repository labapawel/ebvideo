<?php

namespace Tests\Feature;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Jobs\ProcessVideoJob;
use App\Livewire\Video\Upload;
use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VideoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::factory()->create(['name' => 'Technologia', 'slug' => 'technologia']);
    }

    public function test_upload_page_can_be_rendered_for_auth_user(): void
    {
        $this->actingAs($this->user)
            ->get(route('videos.upload'))
            ->assertStatus(200)
            ->assertSee('Wgraj nowy film');
    }

    public function test_guest_is_redirected_to_login_from_upload_page(): void
    {
        $this->get(route('videos.upload'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_upload_video(): void
    {
        Queue::fake();
        Storage::fake('local');

        $videoFile = UploadedFile::fake()->create('sample_video.mp4', 1024, 'video/mp4');
        $thumbnailFile = UploadedFile::fake()->image('custom_thumb.jpg', 640, 480);

        Livewire::actingAs($this->user)
            ->test(Upload::class)
            ->set('title', 'Mój pierwszy film')
            ->set('description', 'Opis testowego filmu')
            ->set('category_id', $this->category->id)
            ->set('visibility', 'public')
            ->set('videoFile', $videoFile)
            ->set('thumbnailFile', $thumbnailFile)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('videos', [
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'title' => 'Mój pierwszy film',
            'visibility' => VideoVisibility::PUBLIC->value,
            'processing_status' => VideoProcessingStatus::PENDING->value,
        ]);

        Queue::assertPushed(ProcessVideoJob::class);
    }

    public function test_uploaded_file_metadata_is_exposed_after_upload(): void
    {
        Queue::fake();
        Storage::fake('local');

        Livewire::actingAs($this->user)
            ->test(Upload::class)
            ->set('videoFile', UploadedFile::fake()->create('wakacje.mp4', 2048, 'video/mp4'))
            ->assertSet('videoFileName', 'wakacje.mp4')
            ->assertSee('Film został wgrany na serwer')
            ->assertSee('wakacje.mp4');
    }

    public function test_metadata_survives_video_upload(): void
    {
        Queue::fake();
        Storage::fake('local');

        // Regresja: wgranie pliku odswieza komponent - wpisany wczesniej tytul
        // i opis nie moga wtedy zniknac.
        Livewire::actingAs($this->user)
            ->test(Upload::class)
            ->set('title', 'Tytuł wpisany przed wysyłką')
            ->set('description', 'Opis wpisany przed wysyłką')
            ->set('videoFile', UploadedFile::fake()->create('film.mp4', 1024, 'video/mp4'))
            ->assertSet('title', 'Tytuł wpisany przed wysyłką')
            ->assertSet('description', 'Opis wpisany przed wysyłką');
    }

    public function test_user_can_replace_uploaded_video_keeping_metadata(): void
    {
        Queue::fake();
        Storage::fake('local');

        Livewire::actingAs($this->user)
            ->test(Upload::class)
            ->set('title', 'Mój film')
            ->set('videoFile', UploadedFile::fake()->create('pierwszy.mp4', 1024, 'video/mp4'))
            ->assertSet('videoFileName', 'pierwszy.mp4')
            ->set('videoFile', UploadedFile::fake()->create('drugi.mp4', 1024, 'video/mp4'))
            ->assertSet('videoFileName', 'drugi.mp4')
            ->assertSet('title', 'Mój film');
    }

    public function test_user_can_detach_uploaded_video(): void
    {
        Queue::fake();
        Storage::fake('local');

        Livewire::actingAs($this->user)
            ->test(Upload::class)
            ->set('title', 'Zostaje po odpięciu')
            ->set('videoFile', UploadedFile::fake()->create('do-usuniecia.mp4', 1024, 'video/mp4'))
            ->call('removeVideoFile')
            ->assertSet('videoFile', null)
            ->assertSet('videoFileName', null)
            ->assertSet('title', 'Zostaje po odpięciu')
            ->assertSee('Wybierz plik z dysku');
    }

    public function test_invalid_video_file_is_rejected_on_upload(): void
    {
        Queue::fake();
        Storage::fake('local');

        Livewire::actingAs($this->user)
            ->test(Upload::class)
            ->set('videoFile', UploadedFile::fake()->create('notatka.txt', 16, 'text/plain'))
            ->assertHasErrors('videoFile');
    }

    public function test_uploaded_video_receives_slug_from_title(): void
    {
        Queue::fake();
        Storage::fake('local');

        Livewire::actingAs($this->user)
            ->test(Upload::class)
            ->set('title', 'Relacja z wakacji')
            ->set('category_id', $this->category->id)
            ->set('visibility', 'public')
            ->set('videoFile', UploadedFile::fake()->create('wakacje.mp4', 1024, 'video/mp4'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('videos', [
            'title' => 'Relacja z wakacji',
            'slug' => 'relacja-z-wakacji',
        ]);
    }
}
