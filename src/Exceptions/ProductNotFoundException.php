<?php

namespace Dropi\Laravel\Exceptions;

class ProductNotFoundException extends DropiException
{
    public function __construct(string $productId, int $code = 404)
    {
        parent::__construct("Product not found: {$productId}", $code);
    }
}