<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

/**
 * Shopping cart API controller
 */
class CartController extends Controller
{
    public function __construct(
        private CartService $cartService
    ) {
        $this->middleware('auth:api');
    }

    /**
     * Get user's cart items
     */
    public function index(): JsonResponse
    {
        $user = auth()->user();
        $items = $this->cartService->getCartItems($user);
        $totals = $user->cart ? $this->cartService->calculateTotals($user->cart) : [
            'subtotal' => 0,
            'shipping_fee' => 0,
            'total' => 0,
            'items_count' => 0,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $items,
                'totals' => $totals,
            ],
        ]);
    }

    /**
     * Add product to cart
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $product = Product::findOrFail($request->product_id);
        
        if (!$product->isInStock()) {
            return response()->json([
                'success' => false,
                'message' => 'Product is out of stock'
            ], 400);
        }

        if ($product->quantity < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient stock available'
            ], 400);
        }

        $cartItem = $this->cartService->addToCart(
            auth()->user(),
            $product,
            $request->quantity
        );

        return response()->json([
            'success' => true,
            'data' => $cartItem->load('product'),
            'message' => 'Product added to cart'
        ], 201);
    }

    /**
     * Update cart item quantity
     */
    public function update(Request $request, CartItem $cartItem): JsonResponse
    {
        // Ensure user owns this cart item
        if ($cartItem->cart->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        if ($cartItem->product->quantity < $request->quantity) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient stock available'
            ], 400);
        }

        $cartItem = $this->cartService->updateQuantity($cartItem, $request->quantity);

        return response()->json([
            'success' => true,
            'data' => $cartItem->load('product'),
            'message' => 'Cart updated'
        ]);
    }

    /**
     * Remove item from cart
     */
    public function destroy(CartItem $cartItem): JsonResponse
    {
        // Ensure user owns this cart item
        if ($cartItem->cart->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $this->cartService->removeFromCart($cartItem);

        return response()->json([
            'success' => true,
            'message' => 'Item removed from cart'
        ]);
    }

    /**
     * Clear entire cart
     */
    public function clear(): JsonResponse
    {
        $user = auth()->user();
        
        if ($user->cart) {
            $this->cartService->clearCart($user->cart);
        }

        return response()->json([
            'success' => true,
            'message' => 'Cart cleared'
        ]);
    }
}