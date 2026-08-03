<?php

namespace Whilesmart\Conversations\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray($request): array
    {
        $delivery = $this->latestDelivery;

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
            'external_id' => $delivery?->external_id ?? $this->external_id,
            'delivery_provider' => $delivery?->provider,
            'delivery_status' => $delivery?->status,
            'delivery_attempts' => $delivery?->attempts ?? 0,
            'delivery_error' => $delivery?->error,
            'accepted_at' => $delivery?->accepted_at?->toIso8601String(),
            'failed_at' => $delivery?->failed_at?->toIso8601String(),
            'delivered_at' => $delivery?->delivered_at?->toIso8601String() ?? $this->delivered_at?->toIso8601String(),
            'read_at' => $delivery?->read_at?->toIso8601String() ?? $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
