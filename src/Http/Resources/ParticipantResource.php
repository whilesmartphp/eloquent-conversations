<?php

namespace Whilesmart\Conversations\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ParticipantResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'participant_type' => $this->participant_type,
            'participant_id' => $this->participant_id,
            'role' => $this->role,
            'last_read_at' => $this->last_read_at?->toIso8601String(),
            'joined_at' => $this->joined_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
