<?php

namespace Whilesmart\Conversations\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Whilesmart\Conversations\Concerns\RunsConversationHooks;
use Whilesmart\Conversations\Enums\ConversationAction;
use Whilesmart\Conversations\Events\ParticipantJoined;
use Whilesmart\Conversations\Http\Requests\StoreParticipantRequest;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;

class ParticipantController extends ApiController
{
    use AuthorizesOwnerController, RunsConversationHooks;

    public function index(Request $request, $conversation): JsonResponse
    {
        $request = $this->runBeforeHooks($request, ConversationAction::INDEX_PARTICIPANTS);
        $this->authorizeAccessTo($conversation, $request->user());

        $participants = $conversation->participants()->orderBy('id')->get();

        return $this->runAfterHooks(
            $request,
            $this->success($this->resourceCollection('participant', $participants)),
            ConversationAction::INDEX_PARTICIPANTS,
        );
    }

    public function store(StoreParticipantRequest $request, $conversation): JsonResponse
    {
        /** @var StoreParticipantRequest $request */
        $request = $this->runBeforeHooks($request, ConversationAction::STORE_PARTICIPANT);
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

        return $this->runAfterHooks(
            $request,
            $this->success($this->resource('participant', $participant), $participant->wasRecentlyCreated ? 201 : 200),
            ConversationAction::STORE_PARTICIPANT,
        );
    }

    /**
     * Mark the calling user's participant row as read up to now.
     */
    public function read(Request $request, $conversation): JsonResponse
    {
        $request = $this->runBeforeHooks($request, ConversationAction::MARK_READ);
        $this->authorizeAccessTo($conversation, $request->user());

        $user = $request->user();

        if (! $user) {
            return $this->runAfterHooks(
                $request,
                $this->failure('Unauthenticated.', 401),
                ConversationAction::MARK_READ,
            );
        }

        $participant = $conversation->participants()->updateOrCreate(
            [
                'participant_type' => $user->getMorphClass(),
                'participant_id' => $user->getKey(),
            ],
            ['last_read_at' => now()],
        );

        return $this->runAfterHooks(
            $request,
            $this->success($this->resource('participant', $participant)),
            ConversationAction::MARK_READ,
        );
    }
}
