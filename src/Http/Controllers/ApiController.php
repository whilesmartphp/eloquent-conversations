<?php

namespace Whilesmart\Conversations\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller;
use InvalidArgumentException;
use Whilesmart\Conversations\Contracts\ResponseFormatter;

class ApiController extends Controller
{
    protected function success(mixed $data = null, int $statusCode = 200, ?string $message = null): JsonResponse
    {
        return app(ResponseFormatter::class)->success($data, $statusCode, $message);
    }

    protected function failure(string $message, int $statusCode = 400, array $errors = []): JsonResponse
    {
        return app(ResponseFormatter::class)->failure($message, $statusCode, $errors);
    }

    protected function resource(string $key, mixed $value): JsonResource
    {
        $resourceClass = config("conversations.resources.{$key}");

        if (! is_a($resourceClass, JsonResource::class, true)) {
            throw new InvalidArgumentException(
                "The configured conversations {$key} resource must extend ".JsonResource::class.'.',
            );
        }

        return app()->make($resourceClass, ['resource' => $value]);
    }

    protected function resourceCollection(string $key, mixed $value): mixed
    {
        $resourceClass = config("conversations.resources.{$key}");

        if (! is_a($resourceClass, JsonResource::class, true)) {
            throw new InvalidArgumentException(
                "The configured conversations {$key} resource must extend ".JsonResource::class.'.',
            );
        }

        return $resourceClass::collection($value);
    }
}
