<?php

namespace Whilesmart\Conversations;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Whilesmart\Conversations\Models\Conversation;

class ConversationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/conversations.php', 'conversations');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/conversations.php' => config_path('conversations.php'),
        ], 'conversations-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'conversations-migrations');

        Route::model('conversation', config('conversations.model', Conversation::class));

        if (config('conversations.register_routes', true)) {
            Route::middleware(config('conversations.route_middleware', ['api', 'auth:sanctum']))
                ->prefix(config('conversations.route_prefix', 'api'))
                ->group(__DIR__.'/../routes/api.php');
        }
    }
}
