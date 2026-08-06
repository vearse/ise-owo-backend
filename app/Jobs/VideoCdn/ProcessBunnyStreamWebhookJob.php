<?php

declare(strict_types=1);

namespace App\Jobs\VideoCdn;

use App\Services\VideoCdn\BunnyStreamWebhookHandler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class ProcessBunnyStreamWebhookJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public array $payload,
    ) {}

    public function handle(BunnyStreamWebhookHandler $handler): void
    {
        $handler->handle($this->payload);
    }
}
