<?php

namespace Dropi\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DropiOrderItem extends Model
{
    protected $table = 'dropi_order_items';
    
    protected $fillable = [
        'order_id',
        'product_id',
        'dropi_product_id',
        'dropi_supplier_id',
        'name',
        'sku',
        'quantity',
        'price',
        'total',
        'variation_data',
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'total' => 'decimal:2',
        'variation_data' => 'array',
    ];
    
    public function order(): BelongsTo
    {
        return $this->belongsTo(DropiOrder::class, 'order_id');
    }
    
    public function product(): BelongsTo
    {
        return $this->belongsTo(DropiProduct::class, 'product_id');
    }
}