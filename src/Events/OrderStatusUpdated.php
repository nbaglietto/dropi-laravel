<?php

namespace Dropi\Laravel\Events;

use Dropi\Laravel\Models\DropiOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdated
{
    use Dispatchable, SerializesModels;
    
    public DropiOrder $order;
    public string $oldStatus;
    public string $newStatus;
    
    public function __construct(DropiOrder $order, string $oldStatus)
    {
        $this->order = $order;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $order->status;
    }
}