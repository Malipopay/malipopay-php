<?php

declare(strict_types=1);

namespace Malipopay\Exceptions;

class PermissionException extends MalipopayException
{
    public function __construct(string $message = 'Insufficient permissions')
    {
        parent::__construct($message, 403);
    }
}
