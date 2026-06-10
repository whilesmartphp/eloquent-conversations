<?php

namespace Whilesmart\Conversations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerRequest;

class StoreMessageRequest extends FormRequest
{
    use AuthorizesOwnerRequest;

    public function authorize(): bool
    {
        return $this->authorizeOwnerOfBoundModel('conversation');
    }

    public function rules(): array
    {
        return [
            'author_type' => ['nullable', 'string'],
            'author_id' => ['nullable'],
            'type' => ['nullable', 'string', 'max:40'],
            'direction' => ['nullable', 'string', 'in:inbound,outbound'],
            'body' => ['nullable', 'string'],
            'attachments' => ['nullable', 'array'],
            'metadata' => ['nullable', 'array'],
            'external_id' => ['nullable', 'string', 'max:255'],
        ];
    }
}
