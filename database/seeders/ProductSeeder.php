<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::all();
        
        if ($categories->isEmpty()) {
            $this->command->error('No categories found. Please run CategorySeeder first.');
            return;
        }

        // Create specific products for testing
        $products = [
            [
                'category_id' => $categories->where('slug', 'electronics')->first()->id,
                'name' => 'iPhone 15 Pro',
                'description' => 'Latest iPhone with advanced features',
                'price' => 999.99,
                'cost_price' => 600.00,
                'quantity' => 50,
            ],
            [
                'category_id' => $categories->where('slug', 'electronics')->first()->id,
                'name' => 'Samsung Galaxy S24',
                'description' => 'Premium Android smartphone',
                'price' => 899.99,
                'cost_price' => 550.00,
                'quantity' => 30,
            ],
            [
                'category_id' => $categories->where('slug', 'clothing')->first()->id,
                'name' => 'Nike Air Max',
                'description' => 'Comfortable running shoes',
                'price' => 129.99,
                'cost_price' => 70.00,
                'quantity' => 100,
            ],
            [
                'category_id' => $categories->where('slug', 'books')->first()->id,
                'name' => 'Laravel Guide',
                'description' => 'Complete guide to Laravel development',
                'price' => 49.99,
                'cost_price' => 20.00,
                'quantity' => 200,
            ],
        ];

        foreach ($products as $productData) {
            Product::create([
                ...$productData,
                'slug' => \Str::slug($productData['name']),
                'images' => [
                    'https://via.placeholder.com/400x400/0066cc/ffffff?text=' . urlencode($productData['name']),
                ],
                'attributes' => [
                    'brand' => fake()->company(),
                    'color' => fake()->colorName(),
                ],
            ]);
        }

        // Create random products for each category
        foreach ($categories as $category) {
            Product::factory()
                ->count(10)
                ->create(['category_id' => $category->id]);
        }
    }
}