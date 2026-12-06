<?php

namespace App\Exceptions;

class SessionExpiredException extends DomainException
{
    public function __construct(string $message = 'Su sesión ha expirado. Inicie sesión nuevamente.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 401;
    }

    public function errorCode(): string
    {
        return 'SESSION_EXPIRED';
    }
}
