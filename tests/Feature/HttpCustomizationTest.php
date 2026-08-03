<?php

namespace Tests\Feature;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\Conversations\Contracts\ConversationHook;
use Whilesmart\Conversations\Contracts\ResponseFormatter;
use Whilesmart\Conversations\Enums\ConversationAction;
use Whilesmart\Conversations\Http\Controllers\ConversationController;
use Whilesmart\Conversations\Http\Requests\StoreConversationRequest;

class CustomStoreConversationRequest extends StoreConversationRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'custom_reference' => ['required', 'string'],
        ]);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['metadata' => ['reference' => $this->string('custom_reference')->toString()]]);
    }
}

class CustomConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getKey(),
            'subject' => $this->resource->subject,
            'reference' => $this->resource->metadata['reference'] ?? null,
        ];
    }
}

class CustomResponseFormatter implements ResponseFormatter
{
    public function success(mixed $data = null, int $statusCode = 200, ?string $message = null): JsonResponse
    {
        return response()->json([
            'result' => $data,
            'message' => $message,
        ], $statusCode);
    }

    public function failure(string $message, int $statusCode = 400, array $errors = []): JsonResponse
    {
        return response()->json(['error' => $message, 'details' => $errors], $statusCode);
    }
}

class CustomConversationHook implements ConversationHook
{
    public function before(Request $request, ConversationAction $action): void
    {
        if ($action === ConversationAction::STORE) {
            $request->attributes->set('hook_action', $action->value);
        }

    }

    public function after(Request $request, JsonResponse $response, ConversationAction $action): JsonResponse
    {
        $response->header('X-Conversation-Action', $request->attributes->get('hook_action', $action->value));

        return $response;
    }
}

class CommonRouteMiddleware
{
    public function handle(Request $request, \Closure $next): mixed
    {
        $response = $next($request);
        $response->headers->set('X-Common-Middleware', 'yes');

        return $response;
    }
}

class WriteRouteMiddleware
{
    public function handle(Request $request, \Closure $next): mixed
    {
        $response = $next($request);
        $response->headers->set('X-Write-Middleware', 'yes');

        return $response;
    }
}

class HttpCustomizationTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('conversations.route_prefix', 'custom-api');
        $app['config']->set('conversations.route_middleware', ['api', CommonRouteMiddleware::class]);
        $app['config']->set('conversations.route_write_middleware', [WriteRouteMiddleware::class]);
        $app['config']->set('conversations.route_actions', ['index', 'store']);
        $app['config']->set('conversations.register_message_routes', false);
        $app['config']->set('conversations.register_participant_routes', false);
        $app['config']->set('conversations.requests.store_conversation', CustomStoreConversationRequest::class);
        $app['config']->set('conversations.resources.conversation', CustomConversationResource::class);
        $app['config']->set('conversations.response_formatter', CustomResponseFormatter::class);
        $app['config']->set('conversations.hooks', [CustomConversationHook::class]);
    }

    #[Test]
    public function it_applies_http_customizations_through_package_routes(): void
    {
        $this->postJson('/custom-api/conversations', [
            'owner_type' => 'App\\Models\\Workspace',
            'owner_id' => 1,
            'channel' => 'email',
        ])->assertUnprocessable();

        $this->postJson('/custom-api/conversations', [
            'owner_type' => 'App\\Models\\Workspace',
            'owner_id' => 1,
            'channel' => 'email',
            'custom_reference' => 'CASE-42',
        ])->assertCreated()
            ->assertHeader('X-Common-Middleware', 'yes')
            ->assertHeader('X-Write-Middleware', 'yes')
            ->assertHeader('X-Conversation-Action', ConversationAction::STORE->value)
            ->assertJsonPath('result.reference', 'CASE-42');

        $this->getJson('/custom-api/conversations')
            ->assertOk()
            ->assertHeader('X-Common-Middleware', 'yes')
            ->assertHeaderMissing('X-Write-Middleware');

        $this->getJson('/api/conversations')->assertNotFound();
        $this->getJson('/custom-api/conversations/1')->assertNotFound();
        $this->getJson('/custom-api/conversations/1/messages')->assertNotFound();
        $this->getJson('/custom-api/conversations/1/participants')->assertNotFound();
    }
}

class CustomConversationController extends ConversationController
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['controller' => 'custom']);
    }
}

class ControllerCustomizationTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('conversations.conversation_controller', CustomConversationController::class);
    }

    #[Test]
    public function it_uses_the_configured_controller_through_the_package_route(): void
    {
        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('controller', 'custom');
    }
}
