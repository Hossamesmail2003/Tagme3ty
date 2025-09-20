<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->words(3, true);
        
        return [
            'category_id' => Category::inRandomOrder()->first()?->id ?? 1,
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(3),
            'price' => fake()->randomFloat(2, 10, 1000),
            'cost_price' => fake()->randomFloat(2, 5, 500),
            'quantity' => fake()->numberBetween(0, 100),
            'images' => [
                'https://via.placeholder.com/400x400/0066cc/ffffff?text=Product+1',
                'https://via.placeholder.com/400x400/cc6600/ffffff?text=Product+2'
            ],
            'attributes' => [
                'color' => fake()->colorName(),
                'weight' => fake()->randomFloat(2, 0.1, 10) . 'kg',
                'brand' => fake()->company(),
            ],
        ];
    }
}
