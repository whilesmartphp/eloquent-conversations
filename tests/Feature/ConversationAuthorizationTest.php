<?php

namespace Tests\Feature;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\Conversations\Models\Conversation;
use Whilesmart\OwnerAccess\Contracts\OwnerAuthorizer;

class ConversationAuthorizationTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(OwnerAuthorizer::class, new class implements OwnerAuthorizer
        {
            public function authorize(?Authenticatable $user, string $ownerType, mixed $ownerId): bool
            {
                return false;
            }

            public function scope(Builder $query, ?Authenticatable $user, string $ownerTypeColumn = 'owner_type', string $ownerIdColumn = 'owner_id'): Builder
            {
                return $query->whereRaw('0 = 1');
            }
        });
    }

    #[Test]
    public function store_is_forbidden_when_authorizer_denies(): void
    {
        $this->postJson('/api/conversations', [
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'channel' => 'whatsapp',
        ])->assertForbidden();

        $this->assertDatabaseCount('conversations', 0);
    }

    #[Test]
    public function show_update_destroy_are_forbidden_when_authorizer_denies(): void
    {
        $conversation = Conversation::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'channel' => 'whatsapp',
            'subject' => 'Private',
        ]);

        $this->getJson("/api/conversations/{$conversation->id}")->assertForbidden();
        $this->putJson("/api/conversations/{$conversation->id}", ['status' => 'closed'])->assertForbidden();
        $this->deleteJson("/api/conversations/{$conversation->id}")->assertForbidden();

        $this->assertSame('Private', $conversation->fresh()->subject);
    }

    #[Test]
    public function posting_a_message_is_forbidden_when_authorizer_denies(): void
    {
        $conversation = Conversation::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'channel' => 'whatsapp',
        ]);

        $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'body' => 'Hijacked',
        ])->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    #[Test]
    public function index_returns_nothing_when_scope_denies(): void
    {
        Conversation::create(['owner_type' => self::OWNER, 'owner_id' => 1, 'channel' => 'whatsapp']);

        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 0);
    }
}
