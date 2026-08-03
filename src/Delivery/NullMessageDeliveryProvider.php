<?php

namespace Whilesmart\Conversations\Delivery;

use Whilesmart\Conversations\Delivery\Contracts\MessageDeliveryProvider;
use Whilesmart\Conversations\Models\Message;

class NullMessageDeliveryProvider implements MessageDeliveryProvider
{
    public function deliver(Message $message): MessageDeliveryResult
    {
        throw new MessageDeliveryException('provider_not_configured', 'Message delivery is not configured.');
    }
}
