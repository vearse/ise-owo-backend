<?php

namespace App\Exceptions;

use Exception;

class CashLimitBlockedException extends Exception
{
    /**
     * @param  array<string, mixed>  $cashLimit
     */
    public function __construct(public readonly array $cashLimit)
    {
        parent::__construct('Pay outstanding service fees to accept new jobs.');
    }
}
