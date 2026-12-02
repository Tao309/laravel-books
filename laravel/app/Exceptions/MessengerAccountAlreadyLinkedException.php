<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class MessengerAccountAlreadyLinkedException extends RuntimeException
{
    public function __construct(
        string $message = 'Messenger account is already linked.',
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
