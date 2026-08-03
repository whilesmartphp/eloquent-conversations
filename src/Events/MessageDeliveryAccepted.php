<?php

namespace Whilesmart\Conversations\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Whilesmart\Conversations\Models\MessageDelivery;

class MessageDeliveryAccepted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public int|string $messageId;

    public int|string $deliveryId;

    public function __construct(public MessageDelivery $delivery)
    {
        $this->deliveryId = $delivery->getKey();
        $this->messageId = $delivery->message_id;
    }
}
