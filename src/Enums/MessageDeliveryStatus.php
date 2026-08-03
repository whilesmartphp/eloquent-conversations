<?php

namespace Whilesmart\Conversations\Enums;

enum MessageDeliveryStatus: string
{
    case Queued = 'queued';
    case Sending = 'sending';
    case Accepted = 'accepted';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
}
