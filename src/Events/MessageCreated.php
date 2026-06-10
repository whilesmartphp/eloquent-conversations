<?php

namespace Whilesmart\Conversations\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Whilesmart\Conversations\Models\Message;

class MessageCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Message $message) {}
}
