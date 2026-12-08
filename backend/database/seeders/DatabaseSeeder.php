<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        User::factory()->create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);
        // 2. Create 10 parent categories + 20 subcategories
        $parents = Category::factory(10)->create();

        $children = Category::factory()
            ->count(20)
            ->state(fn () => ['parent_id' => $parents->random()->id])
            ->create();

        $allCategoryIds = $parents->merge($children)->pluck('id');

        // 3. Bulk-insert 5,000 products in chunks of 500 (10 SQL queries instead of 5,000)
        $now = now();

        for ($i = 0; $i < 10; $i++) {
            $products = Product::factory()
                ->count(500)
                ->make([
                    'category_id' => $allCategoryIds->random(),

                ])
                ->map(fn ($product) => array_merge($product->getAttributes(), [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]))
                ->toArray();

            Product::insert($products);
        }

    }
}
