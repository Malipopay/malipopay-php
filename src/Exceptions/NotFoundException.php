<?php

declare(strict_types=1);

namespace Malipopay\Exceptions;

class NotFoundException extends MalipopayException
{
    public function __construct(string $message = 'Resource not found')
    {
        parent::__construct($message, 404);
    }
}
