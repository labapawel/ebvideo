<?php

namespace Tests\Feature;

use App\Enums\VideoProcessingStatus;
use App\Enums\VideoVisibility;
use App\Livewire\Admin\UserManager;
use App\Livewire\Admin\VideoManager;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'is_admin' => true,
        ]);

        $this->regularUser = User::factory()->create([
            'is_admin' => false,
        ]);

        $this->category = Category::factory()->create();
    }

    public function test_admin_can_access_video_and_user_manager(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.videos'))
            ->assertStatus(200)
            ->assertSee('Zarządzanie filmami');

        $this->actingAs($this->admin)
            ->get(route('admin.users'))
            ->assertStatus(200)
            ->assertSee('Zarządzanie użytkownikami');
    }

    public function test_regular_user_cannot_access_admin_panels(): void
    {
        $this->actingAs($this->regularUser)
            ->get(route('admin.videos'))
            ->assertStatus(403);

        $this->actingAs($this->regularUser)
            ->get(route('admin.users'))
            ->assertStatus(403);
    }

    public function test_admin_can_block_and_unblock_video(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'is_blocked' => false,
        ]);

        Livewire::actingAs($this->admin)
            ->test(VideoManager::class)
            ->call('toggleBlock', $video->id);

        $this->assertTrue($video->fresh()->is_blocked);

        Livewire::actingAs($this->admin)
            ->test(VideoManager::class)
            ->call('toggleBlock', $video->id);

        $this->assertFalse($video->fresh()->is_blocked);
    }

    public function test_admin_can_permanently_delete_video(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
        ]);

        Comment::factory()->create([
            'user_id' => $this->regularUser->id,
            'video_id' => $video->id,
            'body' => 'Super film!',
        ]);

        Livewire::actingAs($this->admin)
            ->test(VideoManager::class)
            ->call('deleteVideo', $video->id);

        $this->assertDatabaseMissing('videos', [
            'id' => $video->id,
        ]);
        $this->assertDatabaseMissing('comments', [
            'video_id' => $video->id,
        ]);
    }

    public function test_admin_can_block_and_unblock_user(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(UserManager::class)
            ->call('toggleBlock', $this->regularUser->id);

        $this->assertTrue($this->regularUser->fresh()->is_blocked);

        // Wyloguj admina przed próbą logowania usera
        auth()->logout();

        // Zablokowany user nie może się zalogować
        $response = $this->post(route('login'), [
            'email' => $this->regularUser->email,
            'password' => 'password',
        ]);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin);

        Livewire::test(UserManager::class)
            ->call('toggleBlock', $this->regularUser->id);

        $this->assertFalse($this->regularUser->fresh()->is_blocked);
    }

    public function test_admin_can_permanently_delete_user_with_videos(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
        ]);

        Livewire::actingAs($this->admin)
            ->test(UserManager::class)
            ->call('deleteUser', $this->regularUser->id);

        $this->assertDatabaseMissing('users', [
            'id' => $this->regularUser->id,
        ]);
        $this->assertDatabaseMissing('videos', [
            'id' => $video->id,
        ]);
    }

    public function test_blocked_video_is_hidden_from_public_and_guests(): void
    {
        $video = Video::factory()->create([
            'user_id' => $this->regularUser->id,
            'category_id' => $this->category->id,
            'visibility' => VideoVisibility::PUBLIC,
            'processing_status' => VideoProcessingStatus::COMPLETED,
            'is_blocked' => true,
        ]);

        $anotherUser = User::factory()->create();

        // Inny zalogowany użytkownik
        $this->actingAs($anotherUser)
            ->get(route('videos.show', $video))
            ->assertStatus(403);

        // Gość
        $this->get(route('videos.show', $video))
            ->assertStatus(403);

        // Admin widzi i ma dostęp
        $this->actingAs($this->admin)
            ->get(route('videos.show', $video))
            ->assertStatus(200)
            ->assertSee('Ten materiał wideo został zablokowany przez administratora');
    }
}
