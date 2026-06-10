<?php

namespace Whilesmart\Conversations\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Whilesmart\Conversations\Database\Factories\MessageFactory;
use Whilesmart\Conversations\Enums\MessageDirection;
use Whilesmart\Conversations\Enums\MessageType;
use Whilesmart\Conversations\Events\MessageCreated;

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

    protected static function newFactory(): MessageFactory
    {
        return MessageFactory::new();
    }
}
