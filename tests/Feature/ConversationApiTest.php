<?php

namespace Tests\Feature;

use Illuminate\Foundation\Auth\User as Authenticatable;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\Conversations\Models\Conversation;

class TestAgent extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];

    public $timestamps = false;
}

class ConversationApiTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    private const CONTACT = 'App\\Models\\Contact';

    private const USER = 'App\\Models\\User';

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'channel' => 'whatsapp',
            'subject' => 'Rocket skates malfunction',
        ], $overrides);
    }

    #[Test]
    public function it_creates_a_conversation(): void
    {
        $this->postJson('/api/conversations', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.channel', 'whatsapp')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.subject', 'Rocket skates malfunction');

        $this->assertDatabaseHas('conversations', [
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'channel' => 'whatsapp',
            'status' => 'open',
        ]);
    }

    #[Test]
    public function any_party_can_post_a_message_and_the_thread_lists_them_in_order(): void
    {
        $conversation = $this->postJson('/api/conversations', $this->payload())->json('data');

        // Inbound from a Contact (the customer).
        $this->postJson("/api/conversations/{$conversation['id']}/messages", [
            'author_type' => self::CONTACT,
            'author_id' => 1,
            'direction' => 'inbound',
            'body' => 'My order never arrived.',
        ])->assertCreated()->assertJsonPath('data.direction', 'inbound');

        // Outbound from a User (the agent).
        $this->postJson("/api/conversations/{$conversation['id']}/messages", [
            'author_type' => self::USER,
            'author_id' => 2,
            'direction' => 'outbound',
            'body' => 'Sorry about that, let me check.',
        ])->assertCreated()->assertJsonPath('data.direction', 'outbound');

        $thread = $this->getJson("/api/conversations/{$conversation['id']}/messages")
            ->assertOk()
            ->assertJsonCount(2, 'data.data');

        $this->assertSame(self::CONTACT, $thread->json('data.data.0.author_type'));
        $this->assertSame(self::USER, $thread->json('data.data.1.author_type'));

        // Posting a message stamps the conversation's last_message_at.
        $this->getJson("/api/conversations/{$conversation['id']}")
            ->assertOk()
            ->assertJsonPath('data.status', 'open');
        $this->assertNotNull(Conversation::find($conversation['id'])->last_message_at);
    }

    #[Test]
    public function it_adds_participants_idempotently(): void
    {
        $conversation = $this->postJson('/api/conversations', $this->payload())->json('data');

        $first = $this->postJson("/api/conversations/{$conversation['id']}/participants", [
            'participant_type' => self::CONTACT,
            'participant_id' => 1,
            'role' => 'customer',
        ])->assertCreated()->json('data.id');

        // Same participant again -> no duplicate row, 200 not 201.
        $this->postJson("/api/conversations/{$conversation['id']}/participants", [
            'participant_type' => self::CONTACT,
            'participant_id' => 1,
            'role' => 'customer',
        ])->assertOk()->assertJsonPath('data.id', $first);

        $this->assertDatabaseCount('conversation_participants', 1);

        $this->getJson("/api/conversations/{$conversation['id']}/participants")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    #[Test]
    public function a_user_can_mark_a_conversation_read(): void
    {
        $conversation = $this->postJson('/api/conversations', $this->payload())->json('data');

        $agent = new TestAgent(['id' => 7]);

        $this->actingAs($agent)
            ->postJson("/api/conversations/{$conversation['id']}/read")
            ->assertOk();

        $participant = Conversation::find($conversation['id'])->participants()->first();
        $this->assertSame((string) 7, (string) $participant->participant_id);
        $this->assertNotNull($participant->last_read_at);
    }

    #[Test]
    public function it_updates_conversation_status_and_lists_scoped(): void
    {
        $conversation = $this->postJson('/api/conversations', $this->payload())->json('data');

        $this->putJson("/api/conversations/{$conversation['id']}", ['status' => 'resolved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->getJson('/api/conversations?status=resolved')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $conversation['id']);
    }
}
