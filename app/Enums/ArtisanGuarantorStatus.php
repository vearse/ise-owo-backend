<?php

declare(strict_types=1);

namespace App\Enums;

enum ArtisanGuarantorStatus: string
{
    case AwaitingGuarantor = 'awaiting_guarantor';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case CorrectionRequested = 'correction_requested';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingGuarantor => 'Awaiting Guarantor',
            self::PendingReview => 'Pending Review',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::CorrectionRequested => 'Correction Requested',
        };
    }

    public function isEditableByArtisan(): bool
    {
        return match ($this) {
            self::AwaitingGuarantor, self::PendingReview, self::CorrectionRequested => true,
            self::Approved, self::Rejected => false,
        };
    }

    public function isReplaceable(): bool
    {
        return $this === self::Rejected || $this === self::CorrectionRequested;
    }
}
