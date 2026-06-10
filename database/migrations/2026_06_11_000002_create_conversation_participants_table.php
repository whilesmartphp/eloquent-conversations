<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $uuids = (bool) config('conversations.uuids', false);
        $conversationsTable = config('conversations.table', 'conversations');

        Schema::create(config('conversations.participants_table', 'conversation_participants'), function (Blueprint $table) use ($uuids, $conversationsTable) {
            if ($uuids) {
                $table->uuid('id')->primary();
                $table->foreignUuid('conversation_id')->constrained($conversationsTable)->cascadeOnDelete();
                $table->uuidMorphs('participant');
            } else {
                $table->id();
                $table->foreignId('conversation_id')->constrained($conversationsTable)->cascadeOnDelete();
                $table->morphs('participant');
            }

            $table->string('role')->default('member');
            $table->timestamp('last_read_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'participant_type', 'participant_id'], 'conversation_participant_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('conversations.participants_table', 'conversation_participants'));
    }
};
