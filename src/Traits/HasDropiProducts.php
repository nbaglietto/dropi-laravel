<?php

namespace Dropi\Laravel\Traits;

use Dropi\Laravel\Models\DropiProduct;

trait HasDropiProducts
{
    public function dropiProducts()
    {
        return $this->hasMany(DropiProduct::class, 'supplier_id', 'id');
    }
    
    public function syncWithDropi(): void
    {
        // Lógica para sincronizar modelo con Dropi
    }
}