<?php

namespace Dropi\Laravel\Events;

use Dropi\Laravel\Models\DropiOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderCreatedInDropi
{
    use Dispatchable, SerializesModels;
    
    public DropiOrder $order;
    public array $dropiResponse;
    
    public function __construct(DropiOrder $order, array $dropiResponse)
    {
        $this->order = $order;
        $this->dropiResponse = $dropiResponse;
    }
}