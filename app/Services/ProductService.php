<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Product management service
 */
class ProductService
{
    /**
     * Get filtered and paginated products
     */
    public function getProducts(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::with(['category', 'ratings']);

        // Apply filters
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        if (!empty($filters['category_id'])) {
            $query->byCategory($filters['category_id']);
        }

        if (!empty($filters['min_price']) || !empty($filters['max_price'])) {
            $query->priceRange($filters['min_price'] ?? null, $filters['max_price'] ?? null);
        }

        // Apply sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        
        switch ($sortBy) {
            case 'price':
                $query->orderBy('price', $sortOrder);
                break;
            case 'name':
                $query->orderBy('name', $sortOrder);
                break;
            case 'rating':
                $query->withAvg('ratings', 'score')
                      ->orderBy('ratings_avg_score', $sortOrder);
                break;
            default:
                $query->orderBy('created_at', $sortOrder);
        }

        return $query->paginate($perPage);
    }

    /**
     * Create new product
     */
    public function createProduct(array $data): Product
    {
        $data['slug'] = $this->generateUniqueSlug($data['name']);
        
        return Product::create($data);
    }

    /**
     * Update product
     */
    public function updateProduct(Product $product, array $data): Product
    {
        if (isset($data['name']) && $data['name'] !== $product->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name'], $product->id);
        }

        $product->update($data);
        return $product;
    }

    /**
     * Get product recommendations
     */
    public function getRecommendations(Product $product, int $limit = 4): Collection
    {
        return Product::where('category_id', $product->category_id)
                     ->where('id', '!=', $product->id)
                     ->withAvg('ratings', 'score')
                     ->orderBy('ratings_avg_score', 'desc')
                     ->limit($limit)
                     ->get();
    }

    /**
     * Get featured products
     */
    public function getFeaturedProducts(int $limit = 8): Collection
    {
        return Product::withAvg('ratings', 'score')
                     ->orderBy('ratings_avg_score', 'desc')
                     ->limit($limit)
                     ->get();
    }

    /**
     * Generate unique slug for product
     */
    private function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        while ($this->slugExists($slug, $excludeId)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Check if slug exists
     */
    private function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $query = Product::where('slug', $slug);
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}