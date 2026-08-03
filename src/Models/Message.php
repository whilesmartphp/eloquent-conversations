<?php

namespace Whilesmart\Conversations\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Whilesmart\Conversations\Database\Factories\MessageFactory;
use Whilesmart\Conversations\Enums\MessageDeliveryStatus;
use Whilesmart\Conversations\Enums\MessageDirection;
use Whilesmart\Conversations\Enums\MessageType;
use Whilesmart\Conversations\Events\MessageCreated;
use Whilesmart\Conversations\Events\MessageDeliveryQueued;
use Whilesmart\Conversations\Jobs\DeliverMessage;

class Message extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'type' => MessageType::class,
        'direction' => MessageDirection::class,
        'attachments' => 'array',
        'metadata' => 'array',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Message $message) {
            if (config('conversations.uuids', false) && empty($message->{$message->getKeyName()})) {
                $message->{$message->getKeyName()} = (string) Str::orderedUuid();
            }
        });

        static::created(function (Message $message) {
            $message->conversation?->forceFill(['last_message_at' => $message->created_at])->save();

            MessageCreated::dispatch($message);

            if (config('conversations.delivery.enabled', false)
                && $message->direction === MessageDirection::Outbound
                && in_array(($message->type ?? MessageType::Text)->value, config('conversations.delivery.types', []), true)) {
                $delivery = $message->deliveries()->create([
                    'provider' => config('conversations.delivery.provider', 'default'),
                    'status' => MessageDeliveryStatus::Queued,
                ]);

                MessageDeliveryQueued::dispatch($delivery);

                DeliverMessage::dispatch($delivery->getKey())
                    ->onConnection(config('conversations.delivery.connection'))
                    ->onQueue(config('conversations.delivery.queue'))
                    ->afterCommit();
            }
        });
    }

    public function getIncrementing(): bool
    {
        return ! (bool) config('conversations.uuids', false);
    }

    public function getKeyType(): string
    {
        return config('conversations.uuids', false) ? 'string' : 'int';
    }

    public function getTable(): string
    {
        return config('conversations.messages_table', 'messages');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(config('conversations.model', Conversation::class));
    }

    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(config('conversations.delivery_model', MessageDelivery::class));
    }

    public function latestDelivery(): HasOne
    {
        return $this->hasOne(config('conversations.delivery_model', MessageDelivery::class))->latestOfMany();
    }

    protected static function newFactory(): MessageFactory
    {
        return MessageFactory::new();
    }
}
