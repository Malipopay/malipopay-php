<?php

declare(strict_types=1);

namespace MaliPoPay\Exceptions;

class ApiException extends MaliPoPayException
{
    public function __construct(string $message, int $statusCode, ?int $errorCode = null)
    {
        parent::__construct($message, $statusCode, $errorCode);
    }
}
