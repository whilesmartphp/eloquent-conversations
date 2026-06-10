<?php

namespace Whilesmart\Conversations\Enums;

enum ConversationStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case PendingAi = 'pending_ai';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function isActive(): bool
    {
        return ! in_array($this, [self::Resolved, self::Closed], true);
    }
}
