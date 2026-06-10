<?php

namespace Whilesmart\Conversations\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Whilesmart\Conversations\Models\Conversation;

class ConversationCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Conversation $conversation) {}
}
