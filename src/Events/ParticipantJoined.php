<?php

namespace Whilesmart\Conversations\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Whilesmart\Conversations\Models\ConversationParticipant;

class ParticipantJoined
{
    use Dispatchable, SerializesModels;

    public function __construct(public ConversationParticipant $participant) {}
}
