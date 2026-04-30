<?php

namespace App\Enums;

enum JobPublicationStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
