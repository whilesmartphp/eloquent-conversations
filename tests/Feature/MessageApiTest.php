<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\Conversations\Events\MessageCreated;
use Whilesmart\Conversations\Models\Conversation;
use Whilesmart\Conversations\Models\Message;

class MessageApiTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    private function conversation(): Conversation
    {
        return Conversation::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'channel' => 'email',
        ]);
    }

    #[Test]
    public function creating_a_message_dispatches_an_event_and_stamps_the_conversation(): void
    {
        Event::fake([MessageCreated::class]);

        $conversation = $this->conversation();

        $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'direction' => 'inbound',
            'body' => 'Hello there',
            'external_id' => 'wamid.ABC123',
        ])->assertCreated()
            ->assertJsonPath('data.external_id', 'wamid.ABC123');

        Event::assertDispatched(MessageCreated::class);
        $this->assertNotNull($conversation->fresh()->last_message_at);
    }

    #[Test]
    public function messages_carry_attachments_and_metadata(): void
    {
        $conversation = $this->conversation();

        $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'body' => 'See attached',
            'attachments' => [['url' => 'https://files.test/a.pdf', 'name' => 'a.pdf']],
            'metadata' => ['provider' => 'meta'],
        ])->assertCreated();

        $message = Message::first();
        $this->assertSame('a.pdf', $message->attachments[0]['name']);
        $this->assertSame('meta', $message->metadata['provider']);
    }
}
