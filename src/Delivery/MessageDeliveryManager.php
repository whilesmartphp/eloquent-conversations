<?php

namespace Whilesmart\Conversations\Delivery;

use InvalidArgumentException;
use Whilesmart\Conversations\Delivery\Contracts\MessageDeliveryProvider;

class MessageDeliveryManager
{
    public function provider(string $name): MessageDeliveryProvider
    {
        $providerClass = config("conversations.delivery.providers.{$name}");

        if (! is_string($providerClass) || ! is_a($providerClass, MessageDeliveryProvider::class, true)) {
            throw new InvalidArgumentException(
                "The configured {$name} message delivery provider must implement ".MessageDeliveryProvider::class.'.',
            );
        }

        return app()->make($providerClass);
    }
}
