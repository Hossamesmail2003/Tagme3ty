<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class ConversationService
{
    public function startConversation(User $user, array $data): Conversation
    {
        return DB::transaction(function () use ($user, $data) {
            $conversation = $user->conversations()->create([
                'status' => Conversation::STATUS_OPEN,
                'priority' => $data['priority'] ?? Conversation::PRIORITY_NORMAL,
                'subject' => $data['subject'] ?? null,
                'last_message_at' => now(),
            ]);

            $this->addMessage($conversation, $user, [
                'message' => $data['message']
            ]);

            if (config('chat.auto_assignment.enabled')) {
                $this->autoAssignConversation($conversation);
            }

            return $conversation;
        });
    }

    public function addMessage(Conversation $conversation, User $sender, array $data): Message
    {
        $message = $conversation->messages()->create([
            'sender_id' => $sender->id,
            'content' => $data['message'],
            'type' => $data['type'] ?? 'text',
        ]);

        $conversation->update([
            'last_message_at' => now(),
            'status' => $conversation->status === Conversation::STATUS_CLOSED 
                ? Conversation::STATUS_OPEN 
                : $conversation->status
        ]);

        return $message->load('sender');
    }

    public function assignConversation(Conversation $conversation, User $salesRep): bool
    {
        if ($salesRep->role !== 'sales') {
            return false;
        }

        $conversation->update([
            'sales_id' => $salesRep->id,
            'status' => Conversation::STATUS_ASSIGNED,
            'assigned_at' => now()
        ]);

        return true;
    }

    public function closeConversation(Conversation $conversation, User $user): bool
    {
        if (!$this->canAccess($conversation, $user)) {
            return false;
        }

        $conversation->update([
            'status' => Conversation::STATUS_CLOSED,
            'closed_at' => now(),
        ]);

        return true;
    }

    public function canAccess(Conversation $conversation, User $user): bool
    {
        return $conversation->user_id === $user->id 
            || $conversation->sales_id === $user->id
            || $user->role === 'admin';
    }

    public function getUnreadCount(User $user): int
    {
        return Message::whereHas('conversation', function ($query) use ($user) {
            $query->where('user_id', $user->id)
                  ->orWhere('sales_id', $user->id);
        })
        ->where('sender_id', '!=', $user->id)
        ->whereNull('read_at')
        ->count();
    }

    public function markMessagesAsRead(Conversation $conversation, User $reader): void
    {
        $conversation->messages()
                    ->where('sender_id', '!=', $reader->id)
                    ->whereNull('read_at')
                    ->update(['read_at' => now()]);
    }

    public function getConversationStats(): array
    {
        return [
            'total_conversations' => Conversation::count(),
            'open_conversations' => Conversation::where('status', 'open')->count(),
            'assigned_conversations' => Conversation::where('status', 'assigned')->count(),
            'closed_conversations' => Conversation::where('status', 'closed')->count(),
        ];
    }

    private function autoAssignConversation(Conversation $conversation): void
    {
        $salesRep = User::where('role', 'sales')
            ->where('is_active', true)
            ->orderBy('last_assigned_at')
            ->first();

        if ($salesRep) {
            $this->assignConversation($conversation, $salesRep);
        }
    }
}

