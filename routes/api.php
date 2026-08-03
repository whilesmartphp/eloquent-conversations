<?php

use Illuminate\Support\Facades\Route;

$conversationController = config('conversations.conversation_controller');
$messageController = config('conversations.message_controller');
$participantController = config('conversations.participant_controller');
$writeMiddleware = config('conversations.route_write_middleware', []);

$actions = config('conversations.route_actions', ['index', 'store', 'show', 'update', 'destroy']);

if (in_array('index', $actions, true)) {
    Route::get('conversations', [$conversationController, 'index']);
}
if (in_array('store', $actions, true)) {
    Route::post('conversations', [$conversationController, 'store'])->middleware($writeMiddleware);
}
if (in_array('show', $actions, true)) {
    Route::get('conversations/{conversation}', [$conversationController, 'show']);
}
if (in_array('update', $actions, true)) {
    Route::match(['put', 'patch'], 'conversations/{conversation}', [$conversationController, 'update'])
        ->middleware($writeMiddleware);
}
if (in_array('destroy', $actions, true)) {
    Route::delete('conversations/{conversation}', [$conversationController, 'destroy'])
        ->middleware($writeMiddleware);
}

if (config('conversations.register_message_routes', true)) {
    Route::get('conversations/{conversation}/messages', [$messageController, 'index']);
    Route::post('conversations/{conversation}/messages', [$messageController, 'store'])
        ->middleware($writeMiddleware);
}

if (config('conversations.register_participant_routes', true)) {
    Route::get('conversations/{conversation}/participants', [$participantController, 'index']);
    Route::post('conversations/{conversation}/participants', [$participantController, 'store'])
        ->middleware($writeMiddleware);
    Route::post('conversations/{conversation}/read', [$participantController, 'read'])
        ->middleware($writeMiddleware);
}
