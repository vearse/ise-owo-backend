<?php

namespace App\Enums;

enum HandshakeStatus: string
{
    case AwaitingArtisan = 'awaiting_artisan';
    case AwaitingCustomer = 'awaiting_customer';
}
