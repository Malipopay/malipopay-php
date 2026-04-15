<?php

declare(strict_types=1);

namespace Malipopay\Exceptions;

class ApiException extends MalipopayException
{
    public function __construct(string $message, int $statusCode, ?int $errorCode = null)
    {
        parent::__construct($message, $statusCode, $errorCode);
    }
}
