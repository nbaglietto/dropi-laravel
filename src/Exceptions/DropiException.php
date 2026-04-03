<?php

namespace Dropi\Laravel\Exceptions;

use Exception;

class DropiException extends Exception
{
    protected ?array $context;
    
    public function __construct(
        string $message = '', 
        int $code = 0, 
        ?\Throwable $previous = null, 
        ?array $context = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }
    
    public function getContext(): ?array
    {
        return $this->context;
    }
    
    public function toArray(): array
    {
        return [
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'context' => $this->context,
        ];
    }
}