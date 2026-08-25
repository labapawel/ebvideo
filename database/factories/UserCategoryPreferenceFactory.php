<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use App\Models\UserCategoryPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserCategoryPreference>
 */
class UserCategoryPreferenceFactory extends Factory
{
    protected $model = UserCategoryPreference::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'order' => fake()->numberBetween(1, 20),
            'is_hidden' => fake()->boolean(20),
        ];
    }
}
