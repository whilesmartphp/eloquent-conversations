<?php

use Illuminate\Support\Facades\Route;
use Whilesmart\Conversations\Http\Controllers\ConversationController;
use Whilesmart\Conversations\Http\Controllers\MessageController;
use Whilesmart\Conversations\Http\Controllers\ParticipantController;

Route::apiResource('conversations', ConversationController::class);

Route::get('conversations/{conversation}/messages', [MessageController::class, 'index']);
Route::post('conversations/{conversation}/messages', [MessageController::class, 'store']);

Route::get('conversations/{conversation}/participants', [ParticipantController::class, 'index']);
Route::post('conversations/{conversation}/participants', [ParticipantController::class, 'store']);

Route::post('conversations/{conversation}/read', [ParticipantController::class, 'read']);
