<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    /**
     * Get user profile
     */
    public function profile(): JsonResponse
    {
        $user = auth()->user();
        $user->load(['orders' => function($query) {
            $query->latest()->take(5);
        }]);

        return response()->json([
            'success' => true,
            'data' => $user
        ]);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . auth()->id(),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = auth()->user();
        $user->update($request->only(['name', 'email']));

        return response()->json([
            'success' => true,
            'data' => $user,
            'message' => 'Profile updated successfully'
        ]);
    }

    /**
     * Change password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect'
            ], 400);
        }

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
    }

    /**
     * Get user notifications
     */
    public function getNotifications(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        $notifications = $user->notifications()
            ->when($request->unread_only, fn($q) => $q->whereNull('read_at'))
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $notifications
        ]);
    }

    /**
     * Mark notification as read
     */
    public function markNotificationAsRead($notificationId): JsonResponse
    {
        $user = auth()->user();
        
        $notification = $user->notifications()->find($notificationId);
        
        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found'
            ], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllNotificationsAsRead(): JsonResponse
    {
        $user = auth()->user();
        
        $user->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
    }

    /**
     * Get user activity
     */
    public function getActivity(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        // This would typically come from an activity log table
        $activities = collect([
            [
                'type' => 'conversation_created',
                'description' => 'Started a new conversation',
                'created_at' => now()->subHours(2)
            ],
            [
                'type' => 'message_sent',
                'description' => 'Sent a message',
                'created_at' => now()->subHours(1)
            ]
        ]);

        return response()->json([
            'success' => true,
            'data' => $activities
        ]);
    }

    /**
     * Get user statistics
     */
    public function getUserStats(): JsonResponse
    {
        $user = auth()->user();
        
        $stats = [
            'total_conversations' => $user->conversations()->count(),
            'open_conversations' => $user->conversations()->open()->count(),
            'closed_conversations' => $user->conversations()->closed()->count(),
            'total_messages' => $user->messages()->count(),
            'avg_response_time_hours' => 2.5, // Calculate from actual data
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Update user preferences
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $request->validate([
            'email_notifications' => 'boolean',
            'push_notifications' => 'boolean',
            'language' => 'string|in:en,es,fr',
            'timezone' => 'string'
        ]);

        $user = auth()->user();
        
        // Store preferences in user settings or separate table
        $user->update([
            'preferences' => array_merge($user->preferences ?? [], $request->validated())
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Preferences updated successfully'
        ]);
    }

    /**
     * Sales dashboard
     */
    public function salesDashboard(): JsonResponse
    {
        $user = auth()->user();
        
        $stats = [
            'assigned_conversations' => $user->assignedConversations()->count(),
            'open_conversations' => $user->assignedConversations()->open()->count(),
            'overdue_conversations' => $user->assignedConversations()->overdue()->count(),
            'messages_today' => $user->messages()->whereDate('created_at', today())->count(),
            'avg_response_time' => 1.5, // Calculate from actual data
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Sales statistics
     */
    public function salesStats(Request $request): JsonResponse
    {
        $user = auth()->user();
        $period = $request->get('period', '30'); // days
        
        $stats = [
            'conversations_handled' => $user->assignedConversations()
                ->where('created_at', '>=', now()->subDays($period))
                ->count(),
            'messages_sent' => $user->messages()
                ->where('created_at', '>=', now()->subDays($period))
                ->count(),
            'avg_resolution_time' => 4.2, // hours
            'customer_satisfaction' => 4.5, // out of 5
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Sales performance metrics
     */
    public function salesPerformance(): JsonResponse
    {
        $user = auth()->user();
        
        $performance = [
            'response_time' => [
                'average' => 1.2, // hours
                'target' => 2.0,
                'trend' => 'improving'
            ],
            'resolution_rate' => [
                'percentage' => 85,
                'target' => 80,
                'trend' => 'stable'
            ],
            'customer_satisfaction' => [
                'score' => 4.3,
                'target' => 4.0,
                'trend' => 'improving'
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $performance
        ]);
    }

    /**
     * Sales workload
     */
    public function salesWorkload(): JsonResponse
    {
        $user = auth()->user();
        
        $workload = [
            'active_conversations' => $user->assignedConversations()->open()->count(),
            'pending_responses' => $user->assignedConversations()
                ->whereHas('messages', function($q) use ($user) {
                    $q->where('sender_id', '!=', $user->id)
                      ->whereNull('read_at');
                })->count(),
            'overdue_conversations' => $user->assignedConversations()->overdue()->count(),
            'capacity_percentage' => 75, // Based on max conversations per sales rep
        ];

        return response()->json([
            'success' => true,
            'data' => $workload
        ]);
    }

    /**
     * Search users (admin/sales only)
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:2',
            'role' => 'nullable|in:user,sales,admin'
        ]);

        $query = $request->query;
        
        $users = User::where(function($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%");
            })
            ->when($request->role, fn($q, $role) => $q->where('role', $role))
            ->select(['id', 'name', 'email', 'role', 'created_at'])
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }
}

