<?php

namespace Whilesmart\Conversations\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Whilesmart\Conversations\Enums\ParticipantRole;
use Whilesmart\Conversations\Models\Conversation;
use Whilesmart\Conversations\Models\ConversationParticipant;

class ConversationParticipantFactory extends Factory
{
    protected $model = ConversationParticipant::class;

    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'role' => ParticipantRole::Member,
        ];
    }

    public function role(ParticipantRole $role): static
    {
        return $this->state(fn () => ['role' => $role]);
    }
}
