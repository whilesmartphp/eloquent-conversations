<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $uuids = (bool) config('conversations.uuids', false);
        $messagesTable = config('conversations.messages_table', 'messages');

        Schema::create(config('conversations.deliveries_table', 'message_deliveries'), function (Blueprint $table) use ($uuids, $messagesTable) {
            $table->id();

            if ($uuids) {
                $table->foreignUuid('message_id')->constrained($messagesTable)->cascadeOnDelete();
            } else {
                $table->foreignId('message_id')->constrained($messagesTable)->cascadeOnDelete();
            }

            $table->string('provider');
            $table->string('status')->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->string('external_id')->nullable()->index();
            $table->string('error')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('lease_expires_at')->nullable()->index();
            $table->timestamps();

            $table->index(['message_id', 'created_at']);
            $table->index(['provider', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('conversations.deliveries_table', 'message_deliveries'));
    }
};
