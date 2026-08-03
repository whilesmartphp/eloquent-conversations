<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\Conversations\Enums\MessageDeliveryStatus;
use Whilesmart\Conversations\Models\Conversation;
use Whilesmart\Conversations\Models\Message;
use Whilesmart\Conversations\Models\MessageDelivery;

class DeliveryPersistenceCustomizationTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('conversations.deliveries_table', 'custom_message_deliveries');
        $app['config']->set('conversations.delivery_model', CustomMessageDelivery::class);
    }

    #[Test]
    public function delivery_storage_uses_the_configured_model_and_table(): void
    {
        $this->assertTrue(Schema::hasTable('custom_message_deliveries'));

        $message = Message::factory()->outbound()->for(Conversation::create([
            'owner_type' => 'App\\Models\\Workspace',
            'owner_id' => 1,
            'channel' => 'email',
        ]))->create();

        $delivery = $message->deliveries()->create([
            'provider' => 'default',
            'status' => MessageDeliveryStatus::Queued,
        ]);

        $this->assertInstanceOf(CustomMessageDelivery::class, $delivery);
        $this->assertSame('custom_message_deliveries', $delivery->getTable());
    }
}

class CustomMessageDelivery extends MessageDelivery {}
