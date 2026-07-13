<?php

namespace App\Enums;

enum JobEscrowStatus: string
{
    case Unpaid = 'unpaid';
    case DepositHeld = 'deposit_held';
    case Captured = 'captured';
    case Released = 'released';
    case Refunded = 'refunded';
    case Disputed = 'disputed';
}
