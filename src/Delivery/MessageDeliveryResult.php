<?php

namespace Whilesmart\Conversations\Delivery;

final readonly class MessageDeliveryResult
{
    public function __construct(public ?string $externalId = null) {}
}
