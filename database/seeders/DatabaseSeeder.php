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

        // forceCreate: `role` is intentionally not mass-assignable, and the users table has no
        // remember_token column, so the default UserFactory cannot be used here.
        \App\Models\User::forceCreate([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        // 20 categories x 50 products = 1000 products (data set used for the benchmarks).
        \App\Models\Category::factory(20)->create()->each(
            fn ($category) => \App\Models\Product::factory(50)->create(['category_id' => $category->id])
        );
    }
}
