<?php

namespace Whilesmart\Conversations\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Whilesmart\Conversations\Contracts\ConversationHook;
use Whilesmart\Conversations\Enums\ConversationAction;

trait RunsConversationHooks
{
    protected function runBeforeHooks(Request $request, ConversationAction $action): Request
    {
        foreach ($this->conversationHooks() as $hook) {
            $hook->before($request, $action);
        }

        return $request;
    }

    protected function runAfterHooks(
        Request $request,
        JsonResponse $response,
        ConversationAction $action,
    ): JsonResponse {
        foreach ($this->conversationHooks() as $hook) {
            $response = $hook->after($request, $response, $action);
        }

        return $response;
    }

    private function conversationHooks(): array
    {
        return array_map(function (string $hookClass): ConversationHook {
            $hook = app()->make($hookClass);

            if (! $hook instanceof ConversationHook) {
                throw new InvalidArgumentException(
                    'Configured conversation hooks must implement '.ConversationHook::class.'.',
                );
            }

            return $hook;
        }, config('conversations.hooks', []));
    }
}
