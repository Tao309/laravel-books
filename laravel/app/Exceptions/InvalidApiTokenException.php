<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidApiTokenException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Invalid API token.');
    }
}
