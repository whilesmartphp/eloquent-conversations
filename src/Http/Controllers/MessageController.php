<?php

namespace Whilesmart\Conversations\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Whilesmart\Conversations\Http\Requests\StoreMessageRequest;
use Whilesmart\Conversations\Http\Resources\MessageResource;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;

class MessageController extends Controller
{
    use AuthorizesOwnerController;

    public function index(Request $request, $conversation): JsonResponse
    {
        $this->authorizeAccessTo($conversation, $request->user());

        $messages = $conversation->messages()
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate((int) $request->input('per_page', 50));

        return response()->json([
            'success' => true,
            'data' => MessageResource::collection($messages)->response()->getData(true),
        ]);
    }

    public function store(StoreMessageRequest $request, $conversation): JsonResponse
    {
        $this->authorizeAccessTo($conversation, $request->user());

        $message = $conversation->messages()->create($request->validated());

        return response()->json([
            'success' => true,
            'data' => new MessageResource($message),
        ], 201);
    }
}
