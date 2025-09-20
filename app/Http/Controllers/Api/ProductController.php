<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use App\Services\RatingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Product API controller
 */
class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private RatingService $ratingService
    ) {}

    /**
     * Get paginated products with filters
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'search', 'category_id', 'min_price', 'max_price', 
            'sort_by', 'sort_order'
        ]);

        $products = $this->productService->getProducts($filters, $request->get('per_page', 12));

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    /**
     * Get single product with details
     */
    public function show(Product $product): JsonResponse
    {
        $product->load(['category', 'ratings']);
        
        $ratingStats = $this->ratingService->getRatingStats($product);
        $recommendations = $this->productService->getRecommendations($product);

        return response()->json([
            'success' => true,
            'data' => [
                'product' => $product,
                'rating_stats' => $ratingStats,
                'recommendations' => $recommendations,
            ],
        ]);
    }

    /**
     * Get featured products
     */
    public function featured(): JsonResponse
    {
        $products = $this->productService->getFeaturedProducts();

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    /**
     * Search products
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        
        if (empty($query)) {
            return response()->json([
                'success' => false,
                'message' => 'Search query is required'
            ], 400);
        }

        $products = Product::where('name', 'LIKE', "%{$query}%")
            ->orWhere('description', 'LIKE', "%{$query}%")
            ->with(['category'])
            ->paginate(12);

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }
}
