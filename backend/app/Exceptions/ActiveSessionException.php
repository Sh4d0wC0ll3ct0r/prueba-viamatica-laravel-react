<?php

namespace App\Exceptions;

class ActiveSessionException extends DomainException
{
    public function __construct(string $message = 'Ya existe una sesión activa para este usuario. Cierre la sesión anterior o espere a que expire.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'SESSION_ALREADY_ACTIVE';
    }
}
