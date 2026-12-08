<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(3, true);

        return [
            'category_id' => Category::factory(),
            'name' => ucwords($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('#####'),
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 10, 5000), // Price between 10 and 5000
            'stock_quantity' => fake()->numberBetween(0, 100), // Stock between 0 and 100
            'is_active' => fake()->boolean(90), // 90% chance of being active
        ];
    }
}
