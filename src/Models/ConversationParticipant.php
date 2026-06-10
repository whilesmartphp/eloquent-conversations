<?php

namespace Whilesmart\Conversations\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use Whilesmart\Conversations\Enums\ParticipantRole;

class ConversationParticipant extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'role' => ParticipantRole::class,
        'last_read_at' => 'datetime',
        'joined_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ConversationParticipant $participant) {
            if (config('conversations.uuids', false) && empty($participant->{$participant->getKeyName()})) {
                $participant->{$participant->getKeyName()} = (string) Str::orderedUuid();
            }

            if (empty($participant->joined_at)) {
                $participant->joined_at = now();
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
        return config('conversations.participants_table', 'conversation_participants');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(config('conversations.model', Conversation::class));
    }

    public function participant(): MorphTo
    {
        return $this->morphTo();
    }
}
