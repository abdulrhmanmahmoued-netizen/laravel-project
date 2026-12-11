<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        fake()->seed(42);

        \App\Models\User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        // 20 categories x 50 products = 1000 products (data set used for the benchmarks).
        \App\Models\Category::factory(20)->create()->each(
            fn ($category) => \App\Models\Product::factory(50)->create(['category_id' => $category->id])
        );
    }
}
