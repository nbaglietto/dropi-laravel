<?php

namespace Dropi\Laravel\Exceptions;

class AuthenticationException extends DropiException
{
    public function __construct(
        string $message = 'Authentication failed', 
        int $code = 401,
        ?array $context = null
    ) {
        parent::__construct($message, $code, null, $context);
    }
}