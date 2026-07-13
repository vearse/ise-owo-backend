<?php

namespace App\Enums;

enum JobPaymentMethod: string
{
    case Wallet = 'wallet';
    case Cash = 'cash';
}
