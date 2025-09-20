<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'message' => [
                'required',
                'string',
                'min:1',
                'max:' . config('chat.max_message_length', 1000)
            ],
            'subject' => 'nullable|string|max:255',
            'priority' => 'nullable|in:low,normal,high,urgent',
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Initial message is required to start a conversation.',
            'message.max' => 'Message cannot exceed :max characters.',
            'priority.in' => 'Priority must be one of: low, normal, high, urgent.',
        ];
    }
}
