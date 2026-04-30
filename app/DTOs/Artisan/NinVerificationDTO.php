<?php

namespace App\DTOs\Artisan;

final readonly class NinVerificationDTO
{
    public function __construct(
        public bool $success,
        public string $ninVerificationStatus,
        public ?string $message,
        /** @var array<string, mixed>|null */
        public ?array $rawResponse,
    ) {}
}
