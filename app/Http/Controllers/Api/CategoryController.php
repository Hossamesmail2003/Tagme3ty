<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * Get all categories
     */
    public function index(): JsonResponse
    {
        $categories = Category::withCount('products')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }

    /**
     * Get single category with products
     */
    public function show(Category $category): JsonResponse
    {
        $category->load(['products' => function($query) {
            $query->take(12)->orderBy('created_at', 'desc');
        }]);

        return response()->json([
            'success' => true,
            'data' => $category
        ]);
    }
}
