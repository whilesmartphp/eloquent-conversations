<?php

namespace Whilesmart\Conversations\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray($request): array
    {
        $messageResource = config('conversations.resources.message', MessageResource::class);
        $participantResource = config('conversations.resources.participant', ParticipantResource::class);

        return [
            'id' => $this->id,
            'owner_type' => $this->owner_type,
            'owner_id' => $this->owner_id,
            'conversable_type' => $this->conversable_type,
            'conversable_id' => $this->conversable_id,
            'channel' => $this->channel,
            'status' => $this->status,
            'subject' => $this->subject,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'metadata' => $this->metadata,
            'messages' => $messageResource::collection($this->whenLoaded('messages')),
            'participants' => $participantResource::collection($this->whenLoaded('participants')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
