<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Cart management service
 */
class CartService
{
    /**
     * Add product to cart
     */
    public function addToCart(User $user, Product $product, int $quantity = 1): CartItem
    {
        $cart = $user->getOrCreateCart();
        
        $existingItem = $cart->items()
            ->where('product_id', $product->id)
            ->first();

        if ($existingItem) {
            $existingItem->quantity += $quantity;
            $existingItem->updateTotalPrice();
            return $existingItem;
        }

        return $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $product->price,
            'total_price' => $product->price * $quantity,
        ]);
    }

    /**
     * Update cart item quantity
     */
    public function updateQuantity(CartItem $cartItem, int $quantity): CartItem
    {
        $cartItem->quantity = $quantity;
        $cartItem->updateTotalPrice();
        return $cartItem;
    }

    /**
     * Remove item from cart
     */
    public function removeFromCart(CartItem $cartItem): bool
    {
        return $cartItem->delete();
    }

    /**
     * Clear entire cart
     */
    public function clearCart(Cart $cart): bool
    {
        return $cart->items()->delete();
    }

    /**
     * Get cart items with products
     */
    public function getCartItems(User $user): Collection
    {
        $cart = $user->cart;
        
        if (!$cart) {
            return collect();
        }

        return $cart->items()->with('product')->get();
    }

    /**
     * Calculate cart totals
     */
    public function calculateTotals(Cart $cart): array
    {
        $items = $cart->items()->with('product')->get();
        
        $subtotal = $items->sum('total_price');
        $shippingFee = $this->calculateShipping($subtotal);
        $total = $subtotal + $shippingFee;

        return [
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'total' => $total,
            'items_count' => $items->sum('quantity'),
        ];
    }

    /**
     * Calculate shipping fee
     */
    private function calculateShipping(float $subtotal): float
    {
        // Free shipping over $100
        return $subtotal >= 100 ? 0 : 10;
    }
}