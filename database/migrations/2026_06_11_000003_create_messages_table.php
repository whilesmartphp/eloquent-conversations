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

        Schema::create(config('conversations.messages_table', 'messages'), function (Blueprint $table) use ($uuids, $conversationsTable) {
            if ($uuids) {
                $table->uuid('id')->primary();
                $table->foreignUuid('conversation_id')->constrained($conversationsTable)->cascadeOnDelete();
                $table->nullableUuidMorphs('author');
            } else {
                $table->id();
                $table->foreignId('conversation_id')->constrained($conversationsTable)->cascadeOnDelete();
                $table->nullableMorphs('author');
            }

            $table->string('type')->default('text');
            $table->string('direction')->nullable();
            $table->text('body')->nullable();
            $table->json('attachments')->nullable();
            $table->json('metadata')->nullable();
            $table->string('external_id')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['conversation_id', 'created_at']);
            $table->index('external_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('conversations.messages_table', 'messages'));
    }
};
