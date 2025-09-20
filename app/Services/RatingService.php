<?php

namespace App\Services;

use App\Models\Rating;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Product rating service
 */
class RatingService
{
    /**
     * Add or update product rating
     */
    public function rateProduct(User $user, Product $product, int $score, ?string $review = null): Rating
    {
        if ($score < 1 || $score > 5) {
            throw new \InvalidArgumentException('Rating score must be between 1 and 5');
        }

        return Rating::updateOrCreate(
            [
                'user_id' => $user->id,
                'product_id' => $product->id,
            ],
            [
                'score' => $score,
                'review' => $review,
                'user_name' => $user->name,
                'user_email' => $user->email,
            ]
        );
    }

    /**
     * Get product ratings with pagination
     */
    public function getProductRatings(Product $product, int $perPage = 10)
    {
        return $product->ratings()
                      ->orderBy('created_at', 'desc')
                      ->paginate($perPage);
    }

    /**
     * Get rating statistics for product
     */
    public function getRatingStats(Product $product): array
    {
        $ratings = $product->ratings;
        $totalRatings = $ratings->count();

        if ($totalRatings === 0) {
            return [
                'average' => 0,
                'total' => 0,
                'distribution' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
            ];
        }

        $distribution = [];
        for ($i = 1; $i <= 5; $i++) {
            $distribution[$i] = $ratings->where('score', $i)->count();
        }

        return [
            'average' => round($ratings->avg('score'), 1),
            'total' => $totalRatings,
            'distribution' => $distribution,
        ];
    }

    /**
     * Check if user can rate product
     */
    public function canUserRateProduct(User $user, Product $product): bool
    {
        // User must have purchased the product to rate it
        return $user->orders()
                   ->whereHas('items', function ($query) use ($product) {
                       $query->where('product_id', $product->id);
                   })
                   ->where('status', '!=', 'canceled')
                   ->exists();
    }

    /**
     * Get user's rating for product
     */
    public function getUserRating(User $user, Product $product): ?Rating
    {
        return Rating::where('user_id', $user->id)
                    ->where('product_id', $product->id)
                    ->first();
    }
}