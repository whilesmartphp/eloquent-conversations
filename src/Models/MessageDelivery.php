<?php

namespace Whilesmart\Conversations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Whilesmart\Conversations\Enums\MessageDeliveryStatus;

class MessageDelivery extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status' => MessageDeliveryStatus::class,
        'attempts' => 'integer',
        'accepted_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
        'failed_at' => 'datetime',
        'lease_expires_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return config('conversations.deliveries_table', 'message_deliveries');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(config('conversations.message_model', Message::class));
    }
}
