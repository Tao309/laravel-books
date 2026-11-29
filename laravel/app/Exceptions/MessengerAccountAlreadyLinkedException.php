<?php

namespace App\Exceptions;

use RuntimeException;

class MessengerAccountAlreadyLinkedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Messenger account is already linked.');
    }
}
