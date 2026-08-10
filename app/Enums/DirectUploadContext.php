<?php

declare(strict_types=1);

namespace App\Enums;

enum DirectUploadContext: string
{
    case ProfileAvatar = 'profile_avatar';
    case ArtisanBrandPhoto = 'artisan_brand_photo';
    case ArtisanPortfolio = 'artisan_portfolio';
    case ArtisanCertification = 'artisan_certification';
    case ArtisanServiceImage = 'artisan_service_image';
    case KycAltId = 'kyc_alt_id';
    case KycFacePhoto = 'kyc_face_photo';
    case SupportTicketAttachment = 'support_ticket_attachment';
    case JobMedia = 'job_media';
    case ChatAttachment = 'chat_attachment';

    /**
     * @return array<int, non-falsy-string>
     */
    public static function strings(): array
    {
        return array_map(static fn (self $c) => $c->value, self::cases());
    }
}
