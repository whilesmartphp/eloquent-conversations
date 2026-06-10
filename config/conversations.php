<?php

use Whilesmart\Conversations\Models\Conversation;
use Whilesmart\Conversations\Models\ConversationParticipant;
use Whilesmart\Conversations\Models\Message;

return [
    // The models backing each table. Override with your own (extending the
    // package models) to add fields, casts, scopes, or tenant behaviour.
    'model' => Conversation::class,
    'message_model' => Message::class,
    'participant_model' => ConversationParticipant::class,

    // Use UUID primary keys (and uuid morph columns) instead of auto-incrementing
    // integers. Must be set before the migrations run. Assumes the owner /
    // conversable / participant / author models also use UUID keys.
    'uuids' => (bool) env('CONVERSATIONS_UUIDS', false),

    'register_routes' => env('CONVERSATIONS_REGISTER_ROUTES', true),
    'route_prefix' => env('CONVERSATIONS_ROUTE_PREFIX', 'api'),
    'route_middleware' => ['api', 'auth:sanctum'],

    'table' => env('CONVERSATIONS_TABLE', 'conversations'),
    'participants_table' => env('CONVERSATIONS_PARTICIPANTS_TABLE', 'conversation_participants'),
    'messages_table' => env('CONVERSATIONS_MESSAGES_TABLE', 'messages'),
];
