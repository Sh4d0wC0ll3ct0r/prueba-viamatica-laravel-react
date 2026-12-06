<?php

namespace App\Exceptions;

class AccountLockedException extends DomainException
{
    public function __construct(string $message = 'La cuenta está bloqueada por intentos fallidos. Contacte a un administrador.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 423;
    }

    public function errorCode(): string
    {
        return 'ACCOUNT_LOCKED';
    }
}
