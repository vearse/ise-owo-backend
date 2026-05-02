<?php

namespace App\DTOs\Identity;

final readonly class AddressVerificationSubmitDTO
{
    public function __construct(
        public string $referenceId,
        public string $status,
        /** @var array<string, mixed>|null */
        public ?array $rawResponse,
    ) {}
}
