<?php

namespace Database\Factories;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Store>
 */
class StoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();
        $slug = Str::slug($name) ?: 'toko';

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => $slug.'-'.fake()->unique()->numerify('####'),
            'description' => fake()->sentence(12),
            'is_active' => true,
        ];
    }
}
