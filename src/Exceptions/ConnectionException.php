<?php

declare(strict_types=1);

namespace MaliPoPay\Exceptions;

class ConnectionException extends MaliPoPayException
{
    public function __construct(string $message = 'Connection failed')
    {
        parent::__construct($message);
    }
}
