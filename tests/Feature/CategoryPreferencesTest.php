<?php

namespace Tests\Feature;

use App\Livewire\Home\CategoryPreferences;
use App\Models\Category;
use App\Models\User;
use App\Models\UserCategoryPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_preferences_page_can_be_rendered_for_auth_user(): void
    {
        $user = User::factory()->create();
        Category::factory()->create(['name' => 'Muzyka', 'slug' => 'muzyka', 'order' => 1]);

        $this->actingAs($user)
            ->get(route('categories.preferences'))
            ->assertOk()
            ->assertSee('Dostosuj kategorie')
            ->assertSee('Muzyka');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('categories.preferences'))
            ->assertRedirect(route('login'));
    }

    public function test_empty_categories_are_not_displayed_in_sidebar_and_home_page(): void
    {
        $emptyCategory = Category::factory()->create([
            'name' => 'Pusta Kategoria',
            'slug' => 'pusta-kategoria',
            'order' => 1,
        ]);

        $nonEmptyCategory = Category::factory()->create([
            'name' => 'Kategoria Z Filmami',
            'slug' => 'kategoria-z-filmami',
            'order' => 2,
        ]);

        $author = User::factory()->create();

        \App\Models\Video::factory()->create([
            'user_id' => $author->id,
            'category_id' => $nonEmptyCategory->id,
            'visibility' => \App\Enums\VideoVisibility::PUBLIC,
            'processing_status' => \App\Enums\VideoProcessingStatus::COMPLETED,
            'is_blocked' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Kategoria Z Filmami')
            ->assertDontSee('Pusta Kategoria');
    }

    public function test_user_can_toggle_category_visibility(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Technologia', 'slug' => 'technologia', 'order' => 1]);

        Livewire::actingAs($user)
            ->test(CategoryPreferences::class)
            ->call('toggleVisibility', $category->id)
            ->assertSet('feedbackMessage', 'Ukryto kategorię „Technologia”.');

        $this->assertDatabaseHas('user_category_preferences', [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'is_hidden' => 1,
        ]);
    }
}
