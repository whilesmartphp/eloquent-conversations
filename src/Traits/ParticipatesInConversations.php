<?php

namespace Whilesmart\Conversations\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Whilesmart\Conversations\Models\ConversationParticipant;

/**
 * Attach to any party that can join conversations (a User/agent, a Contact,
 * a bot). Exposes the participant rows linking this model into conversations.
 */
trait ParticipatesInConversations
{
    public function conversationParticipations(): MorphMany
    {
        return $this->morphMany(config('conversations.participant_model', ConversationParticipant::class), 'participant');
    }
}
