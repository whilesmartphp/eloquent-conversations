<?php

namespace Whilesmart\Conversations\Enums;

enum ParticipantRole: string
{
    case Member = 'member';
    case Agent = 'agent';
    case Customer = 'customer';
    case System = 'system';
}
