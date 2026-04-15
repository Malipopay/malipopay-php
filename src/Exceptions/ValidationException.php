<?php

declare(strict_types=1);

namespace Malipopay\Exceptions;

class ValidationException extends MalipopayException
{
    /** @var array<string, string>|null */
    protected ?array $fields;

    /**
     * @param array<string, string>|null $fields
     */
    public function __construct(string $message, ?array $fields = null)
    {
        parent::__construct($message, 422);
        $this->fields = $fields;
    }

    /**
     * @return array<string, string>|null
     */
    public function getFields(): ?array
    {
        return $this->fields;
    }
}
