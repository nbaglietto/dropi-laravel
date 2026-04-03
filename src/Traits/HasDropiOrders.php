<?php

namespace Dropi\Laravel\Traits;

use Dropi\Laravel\Models\DropiOrder;

trait HasDropiOrders
{
    public function dropiOrders()
    {
        return $this->hasMany(DropiOrder::class, 'customer_id', 'id');
    }
    
    public function createDropiOrder(array $data): DropiOrder
    {
        // Lógica para crear orden en Dropi
        return app(\Dropi\Laravel\Services\DropiOrderService::class)->create($data);
    }
}