<?php

namespace Whilesmart\Conversations\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Whilesmart\Conversations\Enums\MessageDirection;
use Whilesmart\Conversations\Enums\MessageType;
use Whilesmart\Conversations\Models\Conversation;
use Whilesmart\Conversations\Models\Message;

class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'type' => MessageType::Text,
            'direction' => MessageDirection::Inbound,
            'body' => $this->faker->sentence(),
        ];
    }

    public function outbound(): static
    {
        return $this->state(fn () => ['direction' => MessageDirection::Outbound]);
    }
}
