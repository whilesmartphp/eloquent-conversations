<?php

namespace Whilesmart\Conversations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerRequest;

class StoreParticipantRequest extends FormRequest
{
    use AuthorizesOwnerRequest;

    public function authorize(): bool
    {
        return $this->authorizeOwnerOfBoundModel('conversation');
    }

    public function rules(): array
    {
        return [
            'participant_type' => ['required', 'string'],
            'participant_id' => ['required'],
            'role' => ['nullable', 'string', 'max:40'],
        ];
    }
}
