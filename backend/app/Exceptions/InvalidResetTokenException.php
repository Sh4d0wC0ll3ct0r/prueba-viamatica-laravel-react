<?php

namespace App\Exceptions;

class InvalidResetTokenException extends DomainException
{
    public function __construct(string $message = 'El enlace de recuperación es inválido o ha expirado.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'INVALID_RESET_TOKEN';
    }
}
