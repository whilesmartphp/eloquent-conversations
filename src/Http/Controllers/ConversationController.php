<?php

namespace Whilesmart\Conversations\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Whilesmart\Conversations\Http\Requests\StoreConversationRequest;
use Whilesmart\Conversations\Http\Requests\UpdateConversationRequest;
use Whilesmart\Conversations\Http\Resources\ConversationResource;
use Whilesmart\Conversations\Models\Conversation;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;

class ConversationController extends Controller
{
    use AuthorizesOwnerController;

    public function index(Request $request): JsonResponse
    {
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

        return response()->json([
            'success' => true,
            'data' => ConversationResource::collection($conversations)->response()->getData(true),
        ]);
    }

    public function store(StoreConversationRequest $request): JsonResponse
    {
        $model = $this->model();
        $conversation = $model::create($request->validated());

        return response()->json([
            'success' => true,
            'data' => new ConversationResource($conversation),
        ], 201);
    }

    public function show(Request $request, $conversation): JsonResponse
    {
        $this->authorizeAccessTo($conversation, $request->user());

        return response()->json([
            'success' => true,
            'data' => new ConversationResource($conversation->load(['messages', 'participants'])),
        ]);
    }

    public function update(UpdateConversationRequest $request, $conversation): JsonResponse
    {
        $this->authorizeAccessTo($conversation, $request->user());
        $conversation->update($request->validated());

        return response()->json([
            'success' => true,
            'data' => new ConversationResource($conversation->fresh()),
        ]);
    }

    public function destroy(Request $request, $conversation): JsonResponse
    {
        $this->authorizeAccessTo($conversation, $request->user());
        $conversation->delete();

        return response()->json([
            'success' => true,
            'message' => 'Conversation deleted.',
        ]);
    }

    private function model(): string
    {
        return config('conversations.model', Conversation::class);
    }
}
