<?php

namespace Tests\Feature;

use App\Livewire\Admin\CategoryManager;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'labapawel@gmail.com',
            'is_admin' => true,
        ]);

        $this->regularUser = User::factory()->create([
            'is_admin' => false,
        ]);
    }

    public function test_admin_can_access_category_manager(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.categories'))
            ->assertStatus(200)
            ->assertSee('Zarządzanie kategoriami');
    }

    public function test_regular_user_is_forbidden_from_accessing_category_manager(): void
    {
        $this->actingAs($this->regularUser)
            ->get(route('admin.categories'))
            ->assertStatus(403);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.categories'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_create_category(): void
    {
        Livewire::actingAs($this->admin)
            ->test(CategoryManager::class)
            ->set('name', 'Edukacja i Nauka')
            ->set('slug', 'edukacja-i-nauka')
            ->set('description', 'Wszystko o nauce')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'name' => 'Edukacja i Nauka',
            'slug' => 'edukacja-i-nauka',
            'description' => 'Wszystko o nauce',
        ]);
    }

    public function test_admin_can_update_and_delete_category(): void
    {
        $category = Category::factory()->create([
            'name' => 'Stara nazwa',
            'slug' => 'stara-nazwa',
        ]);

        Livewire::actingAs($this->admin)
            ->test(CategoryManager::class)
            ->call('editCategory', $category->id)
            ->set('name', 'Nowa nazwa')
            ->set('slug', 'nowa-nazwa')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Nowa nazwa',
            'slug' => 'nowa-nazwa',
        ]);

        Livewire::actingAs($this->admin)
            ->test(CategoryManager::class)
            ->call('deleteCategory', $category->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }
}
