<?php

namespace Whilesmart\Conversations\Delivery;

use RuntimeException;
use Throwable;

class MessageDeliveryException extends RuntimeException
{
    public function __construct(
        public readonly string $failureCode,
        public readonly string $safeMessage,
        ?Throwable $previous = null,
    ) {
        parent::__construct($safeMessage, 0, $previous);
    }
}
