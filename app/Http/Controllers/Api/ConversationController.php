<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateConversationRequest;
use App\Http\Requests\SendMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ConversationController extends Controller
{
    public function __construct(
        private ConversationService $conversationService
    ) {}

    /**
     * Get user's conversations
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        $conversations = $user->conversations()
            ->with(['latestMessage.sender', 'sales'])
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->priority, fn($q, $priority) => $q->where('priority', $priority))
            ->orderBy('last_message_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $conversations,
            'meta' => [
                'total_conversations' => $user->conversations()->count(),
                'open_conversations' => $user->conversations()->open()->count(),
                'unread_messages' => $this->conversationService->getUnreadCount($user),
            ]
        ]);
    }

    /**
     * Create new conversation
     */
    public function store(CreateConversationRequest $request): JsonResponse
    {
        try {
            $conversation = $this->conversationService->startConversation(
                auth()->user(),
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'data' => $conversation->load(['messages.sender', 'sales']),
                'message' => 'Conversation started successfully'
            ], 201);
        } catch (\Exception $e) {
            return $this->handleException($e, 'Failed to create conversation');
        }
    }

    /**
     * Get conversation with messages
     */
    public function show(Conversation $conversation): JsonResponse
    {
        $user = auth()->user();
        
        // Check authorization
        if (!$this->conversationService->canAccess($conversation, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to conversation'
            ], 403);
        }

        // Mark messages as read
        $conversation->markMessagesAsRead($user);

        $conversation->load([
            'messages.sender',
            'user',
            'sales'
        ]);

        return response()->json([
            'success' => true,
            'data' => $conversation
        ]);
    }

    /**
     * Send message to conversation
     */
    public function addMessage(SendMessageRequest $request, Conversation $conversation): JsonResponse
    {
        $user = auth()->user();
        
        // Check authorization
        if (!$this->conversationService->canAccess($conversation, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to conversation'
            ], 403);
        }

        $message = $this->conversationService->addMessage(
            $conversation,
            $user,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'data' => $message->load('sender'),
            'message' => 'Message sent successfully'
        ], 201);
    }

    /**
     * Sales: Get all conversations
     */
    public function salesIndex(Request $request): JsonResponse
    {
        $conversations = Conversation::query()
            ->with(['user', 'sales', 'latestMessage.sender'])
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->priority, fn($q, $priority) => $q->where('priority', $priority))
            ->when($request->assigned_to_me, fn($q) => $q->where('sales_id', auth()->id()))
            ->when($request->unassigned, fn($q) => $q->whereNull('sales_id'))
            ->orderBy('priority', 'desc')
            ->orderBy('last_message_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $conversations,
            'meta' => $this->conversationService->getConversationStats()
        ]);
    }

    /**
     * Assign conversation to sales rep
     */
    public function assign(Request $request, Conversation $conversation): JsonResponse
    {
        $request->validate([
            'sales_id' => 'nullable|exists:users,id'
        ]);

        $salesId = $request->sales_id ?? auth()->id();
        $salesRep = \App\Models\User::find($salesId);

        if (!$salesRep || $salesRep->role !== 'sales') {
            return response()->json([
                'success' => false,
                'message' => 'Invalid sales representative'
            ], 422);
        }

        $conversation->assign($salesRep);

        return response()->json([
            'success' => true,
            'data' => $conversation->load(['user', 'sales']),
            'message' => 'Conversation assigned successfully'
        ]);
    }

    /**
     * Close conversation
     */
    public function close(Conversation $conversation): JsonResponse
    {
        $conversation->close();

        return response()->json([
            'success' => true,
            'data' => $conversation,
            'message' => 'Conversation closed successfully'
        ]);
    }

    /**
     * Reopen conversation
     */
    public function reopen(Conversation $conversation): JsonResponse
    {
        $conversation->reopen();

        return response()->json([
            'success' => true,
            'data' => $conversation,
            'message' => 'Conversation reopened successfully'
        ]);
    }

    /**
     * Get conversation messages
     */
    public function getMessages(Conversation $conversation): JsonResponse
    {
        $user = auth()->user();
        
        if (!$this->conversationService->canAccess($conversation, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to conversation'
            ], 403);
        }

        $messages = $conversation->messages()
            ->with('sender')
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $messages
        ]);
    }

    /**
     * Update conversation
     */
    public function update(Request $request, Conversation $conversation): JsonResponse
    {
        $user = auth()->user();
        
        if (!$this->conversationService->canAccess($conversation, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to conversation'
            ], 403);
        }

        $request->validate([
            'subject' => 'nullable|string|max:255',
            'priority' => 'nullable|in:low,normal,high,urgent'
        ]);

        $conversation->update($request->only(['subject', 'priority']));

        return response()->json([
            'success' => true,
            'data' => $conversation->fresh(),
            'message' => 'Conversation updated successfully'
        ]);
    }

    /**
     * Delete conversation
     */
    public function destroy(Conversation $conversation): JsonResponse
    {
        $user = auth()->user();
        
        if ($conversation->user_id !== $user->id && $user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete conversation'
            ], 403);
        }

        $conversation->delete();

        return response()->json([
            'success' => true,
            'message' => 'Conversation deleted successfully'
        ]);
    }

    /**
     * Get assigned conversations for sales
     */
    public function getAssignedConversations(Request $request): JsonResponse
    {
        $conversations = auth()->user()->assignedConversations()
            ->with(['user', 'latestMessage.sender'])
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->priority, fn($q, $priority) => $q->where('priority', $priority))
            ->orderBy('last_message_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $conversations
        ]);
    }

    /**
     * Get unassigned conversations
     */
    public function getUnassignedConversations(Request $request): JsonResponse
    {
        $conversations = Conversation::whereNull('sales_id')
            ->open()
            ->with(['user', 'latestMessage.sender'])
            ->when($request->priority, fn($q, $priority) => $q->where('priority', $priority))
            ->orderBy('created_at', 'asc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $conversations
        ]);
    }

    /**
     * Get overdue conversations
     */
    public function getOverdueConversations(Request $request): JsonResponse
    {
        $conversations = Conversation::overdue()
            ->with(['user', 'sales', 'latestMessage.sender'])
            ->when($request->assigned_to_me, fn($q) => $q->where('sales_id', auth()->id()))
            ->orderBy('last_message_at', 'asc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $conversations
        ]);
    }

    /**
     * Search conversations
     */
    public function searchConversations(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:2',
            'status' => 'nullable|in:open,assigned,closed',
            'priority' => 'nullable|in:low,normal,high,urgent'
        ]);

        $user = auth()->user();
        $query = $request->query;

        $conversations = Conversation::query()
            ->when($user->role === 'user', fn($q) => $q->where('user_id', $user->id))
            ->when($user->role === 'sales', fn($q) => $q->where('sales_id', $user->id))
            ->where(function($q) use ($query) {
                $q->where('subject', 'like', "%{$query}%")
                  ->orWhereHas('messages', fn($mq) => $mq->where('content', 'like', "%{$query}%"));
            })
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->priority, fn($q, $priority) => $q->where('priority', $priority))
            ->with(['user', 'sales', 'latestMessage.sender'])
            ->orderBy('last_message_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $conversations
        ]);
    }

    /**
     * Search messages
     */
    public function searchMessages(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:2',
            'conversation_id' => 'nullable|exists:conversations,id'
        ]);

        $user = auth()->user();
        $query = $request->query;

        $messages = Message::whereHas('conversation', function($q) use ($user) {
                $q->when($user->role === 'user', fn($cq) => $cq->where('user_id', $user->id))
                  ->when($user->role === 'sales', fn($cq) => $cq->where('sales_id', $user->id));
            })
            ->where('content', 'like', "%{$query}%")
            ->when($request->conversation_id, fn($q, $convId) => $q->where('conversation_id', $convId))
            ->with(['sender', 'conversation'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $messages
        ]);
    }

    /**
     * Handle exceptions and return JSON response
     */
    private function handleException(\Exception $e, string $message = 'An error occurred'): JsonResponse
    {
        Log::error($message, [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        return response()->json([
            'success' => false,
            'message' => $message,
            'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
        ], 500);
    }
}

