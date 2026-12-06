<?php

namespace App\Exceptions;

class AccountInactiveException extends DomainException
{
    public function __construct(string $message = 'La cuenta está inactiva. Contacte a un administrador.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): string
    {
        return 'ACCOUNT_INACTIVE';
    }
}
