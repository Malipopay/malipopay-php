<?php

declare(strict_types=1);

namespace Malipopay\Exceptions;

class ConnectionException extends MalipopayException
{
    public function __construct(string $message = 'Connection failed')
    {
        parent::__construct($message);
    }
}
