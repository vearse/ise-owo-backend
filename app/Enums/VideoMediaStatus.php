<?php

declare(strict_types=1);

namespace App\Enums;

enum VideoMediaStatus: string
{
    case PendingUpload = 'pending_upload';
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';
}
