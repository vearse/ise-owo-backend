<?php

namespace App\Enums;

enum StrikeReasonCode: string
{
    case ArtisanCancel = 'artisan_cancel';
    case ArtisanNoShow = 'artisan_no_show';
    case AdminManual = 'admin_manual';
}
