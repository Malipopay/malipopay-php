<?php

declare(strict_types=1);

namespace Malipopay\Exceptions;

class AuthenticationException extends MalipopayException
{
    public function __construct(string $message = 'Invalid API key')
    {
        parent::__construct($message, 401);
    }
}
