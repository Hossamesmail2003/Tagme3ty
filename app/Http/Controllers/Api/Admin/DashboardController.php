<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Services\ConversationService;
use App\Models\User;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

/**
 * Admin dashboard API controller
 */
class DashboardController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private ConversationService $conversationService
    ) {
        $this->middleware(['auth:api', 'role:admin']);
    }

    /**
     * Get dashboard overview
     */
    public function index(): JsonResponse
    {
        $stats = [
            'total_users' => User::count(),
            'total_products' => Product::count(),
            'total_orders' => \App\Models\Order::count(),
            'total_categories' => \App\Models\Category::count(),
            'pending_orders' => \App\Models\Order::where('status', 'pending')->count(),
            'total_revenue' => \App\Models\Order::where('status', 'completed')->sum('total_price'),
        ];

        $recent_orders = \App\Models\Order::with(['user', 'items.product'])
            ->latest()
            ->take(5)
            ->get();

        $low_stock_products = Product::where('quantity', '<', 10)
            ->orderBy('quantity')
            ->take(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'recent_orders' => $recent_orders,
                'low_stock_products' => $low_stock_products,
            ]
        ]);
    }

    /**
     * Get recent activities
     */
    public function recentActivities(): JsonResponse
    {
        $recentOrders = \App\Models\Order::with('user')
            ->latest()
            ->limit(5)
            ->get();

        $recentConversations = \App\Models\Conversation::with('user')
            ->latest()
            ->limit(5)
            ->get();

        $recentUsers = User::where('role', User::ROLE_USER)
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'recent_orders' => $recentOrders,
                'recent_conversations' => $recentConversations,
                'recent_users' => $recentUsers,
            ],
        ]);
    }
}


