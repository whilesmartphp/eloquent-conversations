<?php

namespace Whilesmart\Conversations\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Whilesmart\Conversations\Database\Factories\ConversationFactory;
use Whilesmart\Conversations\Enums\ConversationStatus;
use Whilesmart\Conversations\Events\ConversationCreated;

class Conversation extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'status' => ConversationStatus::class,
        'metadata' => 'array',
        'last_message_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Conversation $conversation) {
            if (config('conversations.uuids', false) && empty($conversation->{$conversation->getKeyName()})) {
                $conversation->{$conversation->getKeyName()} = (string) Str::orderedUuid();
            }

            if (empty($conversation->status)) {
                $conversation->status = ConversationStatus::Open;
            }
        });

        static::created(function (Conversation $conversation) {
            ConversationCreated::dispatch($conversation);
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
        return config('conversations.table', 'conversations');
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function conversable(): MorphTo
    {
        return $this->morphTo();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(config('conversations.message_model', Message::class));
    }

    public function participants(): HasMany
    {
        return $this->hasMany(config('conversations.participant_model', ConversationParticipant::class));
    }

    protected static function newFactory(): ConversationFactory
    {
        return ConversationFactory::new();
    }
}
