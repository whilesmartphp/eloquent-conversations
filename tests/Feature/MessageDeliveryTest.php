<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;
use Whilesmart\Conversations\Delivery\Contracts\MessageDeliveryProvider;
use Whilesmart\Conversations\Delivery\MessageDeliveryException;
use Whilesmart\Conversations\Delivery\MessageDeliveryManager;
use Whilesmart\Conversations\Delivery\MessageDeliveryResult;
use Whilesmart\Conversations\Enums\MessageDeliveryStatus;
use Whilesmart\Conversations\Events\MessageDeliveryAccepted;
use Whilesmart\Conversations\Events\MessageDeliveryFailed;
use Whilesmart\Conversations\Events\MessageDeliveryQueued;
use Whilesmart\Conversations\Events\MessageDeliveryStarted;
use Whilesmart\Conversations\Jobs\DeliverMessage;
use Whilesmart\Conversations\Models\Conversation;
use Whilesmart\Conversations\Models\Message;
use Whilesmart\Conversations\Models\MessageDelivery;

class MessageDeliveryTest extends TestCase
{
    public const OWNER = 'App\\Models\\Workspace';

    private function conversation(): Conversation
    {
        return Conversation::create([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'channel' => 'email',
        ]);
    }

    private function outboundMessage(): Message
    {
        return Message::factory()->outbound()->for($this->conversation())->create();
    }

    private function delivery(Message $message, array $attributes = []): MessageDelivery
    {
        return $message->deliveries()->create(array_merge([
            'provider' => 'default',
            'status' => MessageDeliveryStatus::Queued,
        ], $attributes));
    }

    private function useProvider(MessageDeliveryProvider $provider): void
    {
        config()->set('conversations.delivery.providers.default', $provider::class);
        $this->app->instance($provider::class, $provider);
    }

    #[Test]
    public function delivery_is_disabled_by_default(): void
    {
        Queue::fake();

        $conversation = $this->conversation();

        $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'direction' => 'outbound',
            'body' => 'Hello there',
        ])->assertCreated()
            ->assertJsonPath('data.delivery_status', null)
            ->assertJsonPath('data.delivery_attempts', 0);

        Queue::assertNothingPushed();
    }

    #[Test]
    public function outbound_messages_are_queued_through_the_http_boundary_when_enabled(): void
    {
        config()->set('conversations.delivery.enabled', true);
        config()->set('conversations.delivery.connection', 'redis');
        config()->set('conversations.delivery.queue', 'outbound');
        Queue::fake();
        Event::fake([MessageDeliveryQueued::class]);

        $conversation = $this->conversation();

        $response = $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'direction' => 'outbound',
            'body' => 'Hello there',
        ])->assertCreated()
            ->assertJsonPath('data.delivery_status', MessageDeliveryStatus::Queued->value);

        $messageId = $response->json('data.id');
        $delivery = Message::query()->findOrFail($messageId)->latestDelivery;

        Queue::assertPushed(DeliverMessage::class, function (DeliverMessage $job) use ($delivery) {
            return $job->deliveryId === $delivery->getKey()
                && $job->connection === 'redis'
                && $job->queue === 'outbound';
        });
        Event::assertDispatched(MessageDeliveryQueued::class, fn ($event) => $event->messageId === $messageId);
    }

    #[Test]
    public function internal_notes_are_not_queued_for_provider_delivery(): void
    {
        config()->set('conversations.delivery.enabled', true);
        Queue::fake();

        $conversation = $this->conversation();

        $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'type' => 'note',
            'direction' => 'outbound',
            'body' => 'Internal context',
        ])->assertCreated()
            ->assertJsonPath('data.delivery_status', null);

        Queue::assertNothingPushed();
    }

    #[Test]
    public function the_delivery_job_persists_acceptance_before_dispatching_events(): void
    {
        Event::fake([
            MessageDeliveryStarted::class,
            MessageDeliveryAccepted::class,
        ]);
        $this->useProvider(new SuccessfulDeliveryProvider);
        $message = $this->outboundMessage();
        $delivery = $this->delivery($message);

        $job = new DeliverMessage($delivery->getKey());
        $this->app->call([$job, 'handle']);

        $delivery->refresh();

        $this->assertSame(MessageDeliveryStatus::Accepted, $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame('provider-message-123', $delivery->external_id);
        $this->assertNotNull($delivery->accepted_at);
        $this->assertNull($delivery->lease_expires_at);
        Event::assertDispatched(MessageDeliveryAccepted::class, function ($event) {
            return $event->delivery->status === MessageDeliveryStatus::Accepted;
        });
    }

    #[Test]
    public function the_delivery_job_records_only_safe_provider_failures(): void
    {
        Event::fake([MessageDeliveryFailed::class]);
        $this->useProvider(new FailingDeliveryProvider);
        $message = $this->outboundMessage();
        $delivery = $this->delivery($message);

        $job = new DeliverMessage($delivery->getKey());

        try {
            $this->app->call([$job, 'handle']);
            $this->fail('The delivery job did not throw the provider exception.');
        } catch (MessageDeliveryException $exception) {
            $this->assertSame('private provider detail', $exception->getPrevious()?->getMessage());

            $job->failed($exception);
        }

        $delivery->refresh();

        $this->assertSame(MessageDeliveryStatus::Failed, $delivery->status);
        $this->assertSame('The delivery provider is unavailable.', $delivery->error);
        $this->assertNotSame('private provider detail', $delivery->error);
        $this->assertNotNull($delivery->failed_at);
        $this->assertNull($delivery->lease_expires_at);
        Event::assertDispatched(MessageDeliveryFailed::class, function ($event) {
            return $event->delivery->status === MessageDeliveryStatus::Failed;
        });
    }

    #[Test]
    public function an_expired_delivery_lease_can_be_reclaimed(): void
    {
        $this->useProvider(new SuccessfulDeliveryProvider);
        $delivery = $this->delivery($this->outboundMessage(), [
            'status' => MessageDeliveryStatus::Sending,
            'attempts' => 1,
            'lease_expires_at' => now()->subSecond(),
        ]);

        $job = new DeliverMessage($delivery->getKey());
        $this->app->call([$job, 'handle']);

        $delivery->refresh();

        $this->assertSame(MessageDeliveryStatus::Accepted, $delivery->status);
        $this->assertSame(2, $delivery->attempts);
    }

    #[Test]
    public function an_active_delivery_lease_prevents_duplicate_delivery(): void
    {
        $provider = new CountingDeliveryProvider;
        $this->useProvider($provider);
        $delivery = $this->delivery($this->outboundMessage(), [
            'status' => MessageDeliveryStatus::Sending,
            'attempts' => 1,
            'lease_expires_at' => now()->addMinute(),
        ]);

        $job = new DeliverMessage($delivery->getKey());
        $this->app->call([$job, 'handle']);

        $this->assertSame(0, $provider->deliveries);
        $this->assertSame(1, $delivery->fresh()->attempts);
    }

    #[Test]
    public function pending_delivery_recovery_republishes_queued_and_abandoned_messages(): void
    {
        Queue::fake();
        $queued = $this->delivery($this->outboundMessage());
        $abandoned = $this->delivery($this->outboundMessage(), [
            'status' => MessageDeliveryStatus::Sending,
            'lease_expires_at' => now()->subSecond(),
        ]);
        $active = $this->delivery($this->outboundMessage(), [
            'status' => MessageDeliveryStatus::Sending,
            'lease_expires_at' => now()->addMinute(),
        ]);

        $this->artisan('conversations:dispatch-pending-deliveries')->assertSuccessful();

        Queue::assertPushed(DeliverMessage::class, 2);
        Queue::assertPushed(fn (DeliverMessage $job) => $job->deliveryId === $queued->getKey());
        Queue::assertPushed(fn (DeliverMessage $job) => $job->deliveryId === $abandoned->getKey());
        Queue::assertNotPushed(fn (DeliverMessage $job) => $job->deliveryId === $active->getKey());
    }

    #[Test]
    public function each_delivery_resolves_its_recorded_provider(): void
    {
        $firstProvider = new SuccessfulDeliveryProvider;
        $secondProvider = new CountingDeliveryProvider;
        config()->set('conversations.delivery.providers', [
            'first' => $firstProvider::class,
            'second' => $secondProvider::class,
        ]);
        $this->app->instance($firstProvider::class, $firstProvider);
        $this->app->instance($secondProvider::class, $secondProvider);
        $message = $this->outboundMessage();
        $first = $this->delivery($message, ['provider' => 'first']);
        $second = $this->delivery($message, ['provider' => 'second']);

        $this->app->call([(new DeliverMessage($first->getKey())), 'handle']);
        $this->app->call([(new DeliverMessage($second->getKey())), 'handle']);

        $this->assertSame('provider-message-123', $first->fresh()->external_id);
        $this->assertSame(1, $secondProvider->deliveries);
        $this->assertCount(2, $message->deliveries);
    }

    #[Test]
    public function an_invalid_provider_configuration_fails_clearly(): void
    {
        config()->set('conversations.delivery.providers.default', \stdClass::class);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must implement');

        $this->app->make(MessageDeliveryManager::class)->provider('default');
    }
}

class SuccessfulDeliveryProvider implements MessageDeliveryProvider
{
    public function deliver(Message $message): MessageDeliveryResult
    {
        return new MessageDeliveryResult('provider-message-123');
    }
}

class FailingDeliveryProvider implements MessageDeliveryProvider
{
    public function deliver(Message $message): MessageDeliveryResult
    {
        throw new MessageDeliveryException(
            'provider_unavailable',
            'The delivery provider is unavailable.',
            new RuntimeException('private provider detail'),
        );
    }
}

class CountingDeliveryProvider implements MessageDeliveryProvider
{
    public int $deliveries = 0;

    public function deliver(Message $message): MessageDeliveryResult
    {
        $this->deliveries++;

        return new MessageDeliveryResult;
    }
}
