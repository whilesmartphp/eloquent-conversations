<?php

namespace Whilesmart\Conversations\Enums;

enum MessageType: string
{
    // A normal message posted by a participant.
    case Text = 'text';

    // An internal note, visible to agents but not delivered to the customer.
    case Note = 'note';

    // A system event (status change, participant joined, etc.).
    case Event = 'event';
}
