<?php

namespace Dropi\Laravel\Events;

use Dropi\Laravel\Models\DropiProduct;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ProductImported
{
    use Dispatchable, SerializesModels;
    
    public DropiProduct $product;
    public bool $wasRecentlyCreated;
    
    public function __construct(DropiProduct $product, bool $wasRecentlyCreated)
    {
        $this->product = $product;
        $this->wasRecentlyCreated = $wasRecentlyCreated;
    }
}