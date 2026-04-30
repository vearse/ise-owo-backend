<?php

namespace App\Enums;

enum CancellationParty: string
{
    case Customer = 'customer';
    case Artisan = 'artisan';
    case System = 'system';
    case Admin = 'admin';
}
