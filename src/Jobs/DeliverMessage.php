<?php

namespace Whilesmart\Conversations\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;
use Whilesmart\Conversations\Delivery\MessageDeliveryException;
use Whilesmart\Conversations\Delivery\MessageDeliveryManager;
use Whilesmart\Conversations\Enums\MessageDeliveryStatus;
use Whilesmart\Conversations\Events\MessageDeliveryAccepted;
use Whilesmart\Conversations\Events\MessageDeliveryFailed;
use Whilesmart\Conversations\Events\MessageDeliveryStarted;
use Whilesmart\Conversations\Models\MessageDelivery;

class DeliverMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout;

    public array $backoff;

    public function __construct(public int|string $deliveryId)
    {
        $this->tries = max(1, (int) config('conversations.delivery.tries', 3));
        $this->timeout = max(1, (int) config('conversations.delivery.timeout', 60));
        $this->backoff = array_map(
            static fn ($delay): int => max(0, (int) $delay),
            (array) config('conversations.delivery.backoff', [10, 60, 300]),
        );
    }

    public function handle(MessageDeliveryManager $manager): void
    {
        $deliveryClass = config('conversations.delivery_model', MessageDelivery::class);
        $now = now();
        $leaseExpiresAt = $now->copy()->addSeconds(
            max(1, (int) config('conversations.delivery.lease_seconds', 120))
        );

        $claimed = $deliveryClass::query()
            ->whereKey($this->deliveryId)
            ->where(function (Builder $query) use ($now) {
                $query->where('status', MessageDeliveryStatus::Queued->value)
                    ->orWhere(function (Builder $query) use ($now) {
                        $query->where('status', MessageDeliveryStatus::Sending->value)
                            ->where('lease_expires_at', '<=', $now);
                    });
            })
            ->update([
                'status' => MessageDeliveryStatus::Sending->value,
                'attempts' => DB::raw('attempts + 1'),
                'error' => null,
                'failed_at' => null,
                'lease_expires_at' => $leaseExpiresAt,
                'updated_at' => $now,
            ]);

        if ($claimed === 0) {
            return;
        }

        $delivery = $deliveryClass::query()->with('message')->findOrFail($this->deliveryId);
        MessageDeliveryStarted::dispatch($delivery);

        try {
            $result = $manager->provider($delivery->provider)->deliver($delivery->message);

            $delivery->forceFill([
                'status' => MessageDeliveryStatus::Accepted,
                'external_id' => $result->externalId ?? $delivery->external_id,
                'accepted_at' => now(),
                'lease_expires_at' => null,
            ])->save();

            MessageDeliveryAccepted::dispatch($delivery);
        } catch (Throwable $exception) {
            $failureMessage = $exception instanceof MessageDeliveryException
                ? $exception->safeMessage
                : 'Message delivery failed.';

            $delivery->forceFill([
                'status' => MessageDeliveryStatus::Queued,
                'error' => $failureMessage,
                'lease_expires_at' => null,
            ])->save();

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        $deliveryClass = config('conversations.delivery_model', MessageDelivery::class);
        $failureMessage = $exception instanceof MessageDeliveryException
            ? $exception->safeMessage
            : 'Message delivery failed after retries.';
        $delivery = $deliveryClass::query()->find($this->deliveryId);

        if (! $delivery) {
            return;
        }

        $delivery->forceFill([
            'status' => MessageDeliveryStatus::Failed,
            'error' => $failureMessage,
            'failed_at' => now(),
            'lease_expires_at' => null,
        ])->save();

        MessageDeliveryFailed::dispatch($delivery);
    }
}
