<?php

namespace App\DTOs\Identity;

final readonly class AddressVerificationFetchDTO
{
    public function __construct(
        public string $status,
        public bool $verified,
        /** @var array<string, mixed>|null */
        public ?array $rawResponse,
    ) {}
}
