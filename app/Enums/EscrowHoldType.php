<?php

namespace App\Enums;

enum EscrowHoldType: string
{
    case Deposit = 'deposit';
    case BookingFee = 'booking_fee';
    case Service = 'service';
}
