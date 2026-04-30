<?php

namespace App\Enums;

enum UserType: string
{
    case Admin = 'admin';
    case SubAdmin = 'sub_admin';
    case User = 'user';
    case Artisan = 'artisan';
}
