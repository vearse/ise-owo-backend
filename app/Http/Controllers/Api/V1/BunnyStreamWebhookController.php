<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\VideoCdn\ProcessBunnyStreamWebhookJob;
use App\Services\VideoCdn\BunnyStreamWebhookHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class BunnyStreamWebhookController extends Controller
{
    public function __construct(
        private BunnyStreamWebhookHandler $handler,
    ) {}

    public function __invoke(Request $request): Response
    {
        $secret = $request->header('X-IseOwo-Bunny-Webhook-Secret')
            ?? $request->query('secret');
        if (! $this->handler->verifySecret(is_string($secret) ? $secret : null)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        /** @var array<string, mixed> $payload */
        $payload = $request->all();
        if ($payload === []) {
            $decoded = json_decode($request->getContent(), true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        ProcessBunnyStreamWebhookJob::dispatch($payload);

        return response()->json(['status' => 'accepted']);
    }
}
