<?php

namespace Whilesmart\Conversations\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Whilesmart\Conversations\Events\ParticipantJoined;
use Whilesmart\Conversations\Http\Requests\StoreParticipantRequest;
use Whilesmart\Conversations\Http\Resources\ParticipantResource;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;

class ParticipantController extends Controller
{
    use AuthorizesOwnerController;

    public function index(Request $request, $conversation): JsonResponse
    {
        $this->authorizeAccessTo($conversation, $request->user());

        $participants = $conversation->participants()->orderBy('id')->get();

        return response()->json([
            'success' => true,
            'data' => ParticipantResource::collection($participants),
        ]);
    }

    public function store(StoreParticipantRequest $request, $conversation): JsonResponse
    {
        $this->authorizeAccessTo($conversation, $request->user());

        $data = $request->validated();

        $participant = $conversation->participants()->firstOrCreate(
            [
                'participant_type' => $data['participant_type'],
                'participant_id' => $data['participant_id'],
            ],
            ['role' => $data['role'] ?? 'member'],
        );

        if ($participant->wasRecentlyCreated) {
            ParticipantJoined::dispatch($participant);
        }

        return response()->json([
            'success' => true,
            'data' => new ParticipantResource($participant),
        ], $participant->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Mark the calling user's participant row as read up to now.
     */
    public function read(Request $request, $conversation): JsonResponse
    {
        $this->authorizeAccessTo($conversation, $request->user());

        $user = $request->user();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $participant = $conversation->participants()->updateOrCreate(
            [
                'participant_type' => $user->getMorphClass(),
                'participant_id' => $user->getKey(),
            ],
            ['last_read_at' => now()],
        );

        return response()->json([
            'success' => true,
            'data' => new ParticipantResource($participant),
        ]);
    }
}
