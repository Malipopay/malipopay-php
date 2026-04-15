<?php

declare(strict_types=1);

namespace Malipopay\Exceptions;

use Exception;

class MalipopayException extends Exception
{
    protected ?int $statusCode;
    protected ?int $errorCode;
    protected ?string $details;

    public function __construct(
        string $message = '',
        ?int $statusCode = null,
        ?int $errorCode = null,
        ?string $details = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $errorCode ?? 0, $previous);
        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
        $this->details = $details;
    }

    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    public function getErrorCode(): ?int
    {
        return $this->errorCode;
    }

    public function getDetails(): ?string
    {
        return $this->details;
    }
}
