<?php

namespace Whilesmart\Conversations\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'author_type' => $this->author_type,
            'author_id' => $this->author_id,
            'type' => $this->type,
            'direction' => $this->direction,
            'body' => $this->body,
            'attachments' => $this->attachments,
            'metadata' => $this->metadata,
            'external_id' => $this->external_id,
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
