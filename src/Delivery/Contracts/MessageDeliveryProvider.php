<?php

namespace Whilesmart\Conversations\Delivery\Contracts;

use Whilesmart\Conversations\Delivery\MessageDeliveryResult;
use Whilesmart\Conversations\Models\Message;

interface MessageDeliveryProvider
{
    public function deliver(Message $message): MessageDeliveryResult;
}
