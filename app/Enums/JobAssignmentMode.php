<?php

namespace App\Enums;

enum JobAssignmentMode: string
{
    case Broadcast = 'broadcast';
    case Direct = 'direct';
}
