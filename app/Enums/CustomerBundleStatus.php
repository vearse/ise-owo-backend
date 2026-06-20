<?php

namespace App\Enums;

enum CustomerBundleStatus: string
{
    case JobsCreated = 'jobs_created';
    case Completed = 'completed';
}
