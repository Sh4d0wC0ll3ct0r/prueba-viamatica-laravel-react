<?php

namespace App\Exceptions;

class InvalidCredentialsException extends DomainException
{
    public function __construct(string $message = 'Credenciales inválidas.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 401;
    }

    public function errorCode(): string
    {
        return 'INVALID_CREDENTIALS';
    }
}
