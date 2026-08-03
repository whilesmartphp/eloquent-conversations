<?php

namespace Whilesmart\Conversations\Enums;

enum ConversationAction: string
{
    case INDEX = 'index';
    case STORE = 'store';
    case SHOW = 'show';
    case UPDATE = 'update';
    case DESTROY = 'destroy';
    case INDEX_MESSAGES = 'indexMessages';
    case STORE_MESSAGE = 'storeMessage';
    case INDEX_PARTICIPANTS = 'indexParticipants';
    case STORE_PARTICIPANT = 'storeParticipant';
    case MARK_READ = 'markRead';
}
