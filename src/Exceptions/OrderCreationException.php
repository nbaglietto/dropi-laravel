<?php

namespace Dropi\Laravel\Exceptions;

class OrderCreationException extends DropiException
{
    protected array $orderData;
    
    public function __construct(string $message, array $orderData = [], int $code = 500)
    {
        parent::__construct($message, $code);
        $this->orderData = $orderData;
    }
    
    public function getOrderData(): array
    {
        return $this->orderData;
    }
}