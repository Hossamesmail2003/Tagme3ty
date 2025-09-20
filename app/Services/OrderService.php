<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Order management service
 */
class OrderService
{
    public function __construct(
        private CartService $cartService
    ) {}

    /**
     * Create order from cart
     */
    public function createOrderFromCart(User $user): Order
    {
        $cart = $user->cart;
        
        if (!$cart || $cart->items->isEmpty()) {
            throw new \Exception('Cart is empty');
        }

        return DB::transaction(function () use ($user, $cart) {
            $totals = $this->cartService->calculateTotals($cart);
            
            $order = $user->orders()->create([
                'status' => Order::STATUS_PENDING,
                'subtotal' => $totals['subtotal'],
                'shipping_fee' => $totals['shipping_fee'],
                'discount_total' => 0,
                'total_price' => $totals['total'],
                'placed_at' => now(),
            ]);

            // Create order items from cart items
            foreach ($cart->items as $cartItem) {
                $order->items()->create([
                    'product_id' => $cartItem->product_id,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $cartItem->unit_price,
                    'total_price' => $cartItem->total_price,
                ]);

                // Update product quantity
                $cartItem->product->decrement('quantity', $cartItem->quantity);
            }

            // Clear cart after order creation
            $this->cartService->clearCart($cart);

            return $order;
        });
    }

    /**
     * Update order status
     */
    public function updateOrderStatus(Order $order, string $status): Order
    {
        if (!in_array($status, Order::STATUSES)) {
            throw new \InvalidArgumentException("Invalid order status: {$status}");
        }

        $order->update(['status' => $status]);
        return $order;
    }

    /**
     * Cancel order
     */
    public function cancelOrder(Order $order): Order
    {
        if (!$order->canBeCanceled()) {
            throw new \Exception('Order cannot be canceled');
        }

        return DB::transaction(function () use ($order) {
            // Restore product quantities
            foreach ($order->items as $item) {
                $item->product->increment('quantity', $item->quantity);
            }

            return $this->updateOrderStatus($order, Order::STATUS_CANCELED);
        });
    }

    /**
     * Get order statistics
     */
    public function getOrderStats(): array
    {
        return [
            'total_orders' => Order::count(),
            'pending_orders' => Order::where('status', Order::STATUS_PENDING)->count(),
            'completed_orders' => Order::where('status', Order::STATUS_DELIVERED)->count(),
            'total_revenue' => Order::where('status', '!=', Order::STATUS_CANCELED)->sum('total_price'),
            'total_profit' => Order::where('status', '!=', Order::STATUS_CANCELED)->get()->sum('profit'),
        ];
    }
}