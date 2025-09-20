<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\RatingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

/**
 * Product rating API controller
 */
class RatingController extends Controller
{
    public function __construct(
        private RatingService $ratingService
    ) {
        $this->middleware('auth:api')->except(['index']);
    }

    /**
     * Get product ratings
     */
    public function index(Product $product): JsonResponse
    {
        $ratings = $this->ratingService->getProductRatings($product);
        $stats = $this->ratingService->getRatingStats($product);

        return response()->json([
            'success' => true,
            'data' => [
                'ratings' => $ratings,
                'stats' => $stats,
            ],
        ]);
    }

    /**
     * Create or update product rating
     */
    public function store(Request $request, Product $product): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'score' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = auth()->user();

        if (!$this->ratingService->canUserRateProduct($user, $product)) {
            return response()->json([
                'success' => false,
                'message' => 'You must purchase this product before rating it'
            ], 403);
        }

        $rating = $this->ratingService->rateProduct(
            $user,
            $product,
            $request->score,
            $request->review
        );

        return response()->json([
            'success' => true,
            'data' => $rating,
            'message' => 'Rating submitted successfully'
        ], 201);
    }

    /**
     * Get user's rating for product
     */
    public function show(Product $product): JsonResponse
    {
        $rating = $this->ratingService->getUserRating(auth()->user(), $product);

        return response()->json([
            'success' => true,
            'data' => $rating,
        ]);
    }
}