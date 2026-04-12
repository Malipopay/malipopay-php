<?php

declare(strict_types=1);

namespace MaliPoPay\Exceptions;

class PermissionException extends MaliPoPayException
{
    public function __construct(string $message = 'Insufficient permissions')
    {
        parent::__construct($message, 403);
    }
}
