<?php

namespace Dropi\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DropiProduct extends Model
{
    protected $table = 'dropi_products';
    
    protected $fillable = [
        'dropi_product_id',
        'name',
        'slug',
        'description',
        'short_description',
        'sku',
        'price',
        'regular_price',
        'cost_price',
        'stock_quantity',
        'stock_status',
        'category_id',
        'supplier_id',
        'images',
        'attributes',
        'variations',
        'weight',
        'dimensions',
        'is_active',
        'last_synced_at',
    ];
    
    protected $casts = [
        'images' => 'array',
        'attributes' => 'array',
        'variations' => 'array',
        'dimensions' => 'array',
        'price' => 'decimal:2',
        'regular_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'is_active' => 'boolean',
        'last_synced_at' => 'datetime',
    ];
    
    public function orders(): HasMany
    {
        return $this->hasMany(DropiOrderItem::class, 'dropi_product_id');
    }
    
    public function isInStock(): bool
    {
        return $this->stock_status === 'instock' && $this->stock_quantity > 0;
    }
    
    public function getImageAttribute(): ?string
    {
        return $this->images[0]['url'] ?? null;
    }
}