<?php

namespace Whilesmart\Conversations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerRequest;

class UpdateConversationRequest extends FormRequest
{
    use AuthorizesOwnerRequest;

    public function authorize(): bool
    {
        return $this->authorizeOwnerOfBoundModel('conversation');
    }

    public function rules(): array
    {
        return [
            'channel' => ['sometimes', 'string', 'max:60'],
            'status' => ['sometimes', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
