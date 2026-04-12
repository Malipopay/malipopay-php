<?php

declare(strict_types=1);

namespace MaliPoPay\Exceptions;

class AuthenticationException extends MaliPoPayException
{
    public function __construct(string $message = 'Invalid API key')
    {
        parent::__construct($message, 401);
    }
}
