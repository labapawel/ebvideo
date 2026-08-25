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
}
