<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Chat Configuration
    |--------------------------------------------------------------------------
    */

    'max_message_length' => env('CHAT_MAX_MESSAGE_LENGTH', 1000),
    'max_conversations_per_user' => env('CHAT_MAX_CONVERSATIONS_PER_USER', 50),
    'auto_close_days' => env('CHAT_AUTO_CLOSE_DAYS', 30),
    
    'priorities' => [
        'low' => 1,
        'normal' => 2,
        'high' => 3,
        'urgent' => 4,
    ],

    'statuses' => [
        'open' => 'open',
        'assigned' => 'assigned',
        'closed' => 'closed',
        'archived' => 'archived',
    ],

    'auto_assignment' => [
        'enabled' => env('CHAT_AUTO_ASSIGNMENT', true),
        'strategy' => env('CHAT_AUTO_ASSIGNMENT_STRATEGY', 'round_robin'), // round_robin, least_busy
    ],

    'notifications' => [
        'new_message' => true,
        'conversation_assigned' => true,
        'conversation_closed' => true,
    ],
];