<?php

namespace Whilesmart\Conversations\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Whilesmart\Conversations\Concerns\RunsConversationHooks;
use Whilesmart\Conversations\Enums\ConversationAction;
use Whilesmart\Conversations\Http\Requests\StoreMessageRequest;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;

class MessageController extends ApiController
{
    use AuthorizesOwnerController, RunsConversationHooks;

    public function index(Request $request, $conversation): JsonResponse
    {
        $request = $this->runBeforeHooks($request, ConversationAction::INDEX_MESSAGES);
        $this->authorizeAccessTo($conversation, $request->user());

        $messages = $conversation->messages()
            ->with('latestDelivery')
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate((int) $request->input('per_page', 50));

        return $this->runAfterHooks(
            $request,
            $this->success($this->resourceCollection('message', $messages)->response()->getData(true)),
            ConversationAction::INDEX_MESSAGES,
        );
    }

    public function store(StoreMessageRequest $request, $conversation): JsonResponse
    {
        /** @var StoreMessageRequest $request */
        $request = $this->runBeforeHooks($request, ConversationAction::STORE_MESSAGE);
        $this->authorizeAccessTo($conversation, $request->user());

        $message = $conversation->messages()->create($request->validated());
        $message->load('latestDelivery');

        return $this->runAfterHooks(
            $request,
            $this->success($this->resource('message', $message), 201),
            ConversationAction::STORE_MESSAGE,
        );
    }
}
