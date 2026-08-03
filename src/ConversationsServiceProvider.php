<?php

namespace Whilesmart\Conversations;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Whilesmart\Conversations\Console\DispatchPendingDeliveries;
use Whilesmart\Conversations\Contracts\ResponseFormatter;
use Whilesmart\Conversations\Http\Requests\StoreConversationRequest;
use Whilesmart\Conversations\Http\Requests\StoreMessageRequest;
use Whilesmart\Conversations\Http\Requests\StoreParticipantRequest;
use Whilesmart\Conversations\Http\Requests\UpdateConversationRequest;
use Whilesmart\Conversations\Models\Conversation;

class ConversationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/conversations.php', 'conversations');

        $this->app->bind(ResponseFormatter::class, function ($app): ResponseFormatter {
            $formatter = $app->make(config('conversations.response_formatter'));

            if (! $formatter instanceof ResponseFormatter) {
                throw new InvalidArgumentException(
                    'The configured conversations response formatter must implement '.ResponseFormatter::class.'.',
                );
            }

            return $formatter;
        });

        foreach ([
            StoreConversationRequest::class => 'store_conversation',
            UpdateConversationRequest::class => 'update_conversation',
            StoreMessageRequest::class => 'store_message',
            StoreParticipantRequest::class => 'store_participant',
        ] as $request => $key) {
            $this->app->bind($request, function ($app) use ($key, $request) {
                $configured = config("conversations.requests.{$key}");

                if (! is_string($configured) || ! is_a($configured, $request, true)) {
                    throw new InvalidArgumentException(
                        "The configured conversations {$key} request must extend {$request}.",
                    );
                }

                return $app->build($configured);
            });
        }

        foreach (['conversation', 'message', 'participant'] as $key) {
            $resource = config("conversations.resources.{$key}");

            if (! is_a($resource, JsonResource::class, true)) {
                throw new InvalidArgumentException(
                    "The configured conversations {$key} resource must extend ".JsonResource::class.'.',
                );
            }
        }

        foreach (['conversation_controller', 'message_controller', 'participant_controller'] as $key) {
            $controller = config("conversations.{$key}");

            if (! is_a($controller, Controller::class, true)) {
                throw new InvalidArgumentException(
                    "The configured conversations {$key} must extend ".Controller::class.'.',
                );
            }
        }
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

        if ($this->app->runningInConsole()) {
            $this->commands([DispatchPendingDeliveries::class]);

            if (config('conversations.delivery.enabled', false)
                && config('conversations.delivery.recover_pending', true)) {
                $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
                    $schedule->command('conversations:dispatch-pending-deliveries')
                        ->everyMinute()
                        ->withoutOverlapping();
                });
            }
        }

        if (config('conversations.register_routes', true)) {
            Route::middleware(config('conversations.route_middleware', ['api', 'auth:sanctum']))
                ->prefix(config('conversations.route_prefix', 'api'))
                ->group(__DIR__.'/../routes/api.php');
        }
    }
}
