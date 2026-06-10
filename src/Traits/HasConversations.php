<?php

namespace Whilesmart\Conversations\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Whilesmart\Conversations\Models\Conversation;

/**
 * Attach to any model a conversation can be "about" (e.g. a support Request,
 * an order, a deal). Exposes the conversations linked via the `conversable`
 * polymorphic relation.
 */
trait HasConversations
{
    public function conversations(): MorphMany
    {
        return $this->morphMany(config('conversations.model', Conversation::class), 'conversable');
    }
}
