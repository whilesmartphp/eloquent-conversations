<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $uuids = (bool) config('conversations.uuids', false);

        Schema::create(config('conversations.table', 'conversations'), function (Blueprint $table) use ($uuids) {
            if ($uuids) {
                $table->uuid('id')->primary();
                $table->uuidMorphs('owner');
                $table->nullableUuidMorphs('conversable');
            } else {
                $table->id();
                $table->morphs('owner');
                $table->nullableMorphs('conversable');
            }

            $table->string('channel')->nullable();
            $table->string('status')->default('open');
            $table->string('subject')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_type', 'owner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('conversations.table', 'conversations'));
    }
};
