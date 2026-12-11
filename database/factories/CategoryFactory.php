<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_name' => ucfirst($this->faker->unique()->words(2, true)),
            'category_image' => 'Default_image.jpg',
        ];
    }
}
