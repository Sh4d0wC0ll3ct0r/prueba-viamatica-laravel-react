<?php

namespace App\Exceptions;

class BusinessRuleException extends DomainException
{
    public function __construct(string $message = 'La operación no está permitida.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'BUSINESS_RULE';
    }
}
