<?php

namespace Whilesmart\Conversations\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Whilesmart\Conversations\Enums\ConversationStatus;
use Whilesmart\Conversations\Models\Conversation;

class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'channel' => $this->faker->randomElement(['whatsapp', 'email', 'web_chat']),
            'status' => ConversationStatus::Open,
            'subject' => $this->faker->sentence(4),
        ];
    }

    public function status(ConversationStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
