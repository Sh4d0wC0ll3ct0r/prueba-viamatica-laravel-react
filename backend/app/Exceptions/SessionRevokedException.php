<?php

namespace App\Exceptions;

class SessionRevokedException extends DomainException
{
    public function __construct(string $message = 'Su sesión fue cerrada. Inicie sesión nuevamente.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 401;
    }

    public function errorCode(): string
    {
        return 'SESSION_REVOKED';
    }
}
