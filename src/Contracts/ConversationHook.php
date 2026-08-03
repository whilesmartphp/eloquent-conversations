<?php

namespace Whilesmart\Conversations\Contracts;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Whilesmart\Conversations\Enums\ConversationAction;

interface ConversationHook
{
    public function before(Request $request, ConversationAction $action): void;

    public function after(Request $request, JsonResponse $response, ConversationAction $action): JsonResponse;
}
