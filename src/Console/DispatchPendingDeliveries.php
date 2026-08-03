<?php

namespace Whilesmart\Conversations\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Whilesmart\Conversations\Enums\MessageDeliveryStatus;
use Whilesmart\Conversations\Jobs\DeliverMessage;
use Whilesmart\Conversations\Models\MessageDelivery;

class DispatchPendingDeliveries extends Command
{
    protected $signature = 'conversations:dispatch-pending-deliveries';

    protected $description = 'Dispatch queued and abandoned message deliveries';

    public function handle(): int
    {
        $deliveryClass = config('conversations.delivery_model', MessageDelivery::class);
        $now = now();
        $count = 0;

        $deliveryClass::query()
            ->where(function (Builder $query) use ($now) {
                $query->where('status', MessageDeliveryStatus::Queued->value)
                    ->orWhere(function (Builder $query) use ($now) {
                        $query->where('status', MessageDeliveryStatus::Sending->value)
                            ->where('lease_expires_at', '<=', $now);
                    });
            })
            ->eachById(function ($delivery) use (&$count) {
                DeliverMessage::dispatch($delivery->getKey())
                    ->onConnection(config('conversations.delivery.connection'))
                    ->onQueue(config('conversations.delivery.queue'));
                $count++;
            });

        $this->components->info("Dispatched {$count} pending deliveries.");

        return self::SUCCESS;
    }
}
