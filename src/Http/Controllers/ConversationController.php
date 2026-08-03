<?php

namespace Whilesmart\Conversations\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Whilesmart\Conversations\Concerns\RunsConversationHooks;
use Whilesmart\Conversations\Enums\ConversationAction;
use Whilesmart\Conversations\Http\Requests\StoreConversationRequest;
use Whilesmart\Conversations\Http\Requests\UpdateConversationRequest;
use Whilesmart\Conversations\Models\Conversation;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;

class ConversationController extends ApiController
{
    use AuthorizesOwnerController, RunsConversationHooks;

    public function index(Request $request): JsonResponse
    {
        $request = $this->runBeforeHooks($request, ConversationAction::INDEX);
        $model = $this->model();
        $query = $this->scopeAccessibleOwners($model::query(), $request->user());

        if ($request->filled('owner_type') && $request->filled('owner_id')) {
            $query->where('owner_type', $request->input('owner_type'))
                ->where('owner_id', $request->input('owner_id'));
        }

        if ($request->filled('conversable_type') && $request->filled('conversable_id')) {
            $query->where('conversable_type', $request->input('conversable_type'))
                ->where('conversable_id', $request->input('conversable_id'));
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->input('channel'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $conversations = $query->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 25));

        return $this->runAfterHooks(
            $request,
            $this->success($this->resourceCollection('conversation', $conversations)->response()->getData(true)),
            ConversationAction::INDEX,
        );
    }

    public function store(StoreConversationRequest $request): JsonResponse
    {
        /** @var StoreConversationRequest $request */
        $request = $this->runBeforeHooks($request, ConversationAction::STORE);
        $model = $this->model();
        $conversation = $model::create($request->validated());

        return $this->runAfterHooks(
            $request,
            $this->success($this->resource('conversation', $conversation), 201),
            ConversationAction::STORE,
        );
    }

    public function show(Request $request, $conversation): JsonResponse
    {
        $request = $this->runBeforeHooks($request, ConversationAction::SHOW);
        $this->authorizeAccessTo($conversation, $request->user());

        return $this->runAfterHooks(
            $request,
            $this->success($this->resource('conversation', $conversation->load(['messages', 'participants']))),
            ConversationAction::SHOW,
        );
    }

    public function update(UpdateConversationRequest $request, $conversation): JsonResponse
    {
        /** @var UpdateConversationRequest $request */
        $request = $this->runBeforeHooks($request, ConversationAction::UPDATE);
        $this->authorizeAccessTo($conversation, $request->user());
        $conversation->update($request->validated());

        return $this->runAfterHooks(
            $request,
            $this->success($this->resource('conversation', $conversation->fresh())),
            ConversationAction::UPDATE,
        );
    }

    public function destroy(Request $request, $conversation): JsonResponse
    {
        $request = $this->runBeforeHooks($request, ConversationAction::DESTROY);
        $this->authorizeAccessTo($conversation, $request->user());
        $conversation->delete();

        return $this->runAfterHooks(
            $request,
            $this->success(statusCode: 200, message: 'Conversation deleted.'),
            ConversationAction::DESTROY,
        );
    }

    private function model(): string
    {
        return config('conversations.model', Conversation::class);
    }
}
