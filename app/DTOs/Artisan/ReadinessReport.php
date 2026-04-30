<?php

namespace App\DTOs\Artisan;

final readonly class ReadinessReport
{
    /**
     * @param  array<string, bool>  $steps
     */
    public function __construct(
        public array $steps,
        public bool $isReady,
        public bool $canSubmitForReview,
        public int $completion,
        public string $profileStatus,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'steps' => $this->steps,
            'is_ready' => $this->isReady,
            'can_submit_for_review' => $this->canSubmitForReview,
            'completion' => $this->completion,
            'status' => $this->profileStatus,
        ];
    }
}
