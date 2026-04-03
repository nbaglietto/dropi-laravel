<?php

namespace Dropi\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DropiSupplier extends Model
{
    protected $table = 'dropi_suppliers';
    
    protected $fillable = [
        'dropi_supplier_id',
        'name',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'is_active',
        'rating',
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'rating' => 'decimal:2',
    ];
    
    public function products(): HasMany
    {
        return $this->hasMany(DropiProduct::class, 'supplier_id', 'dropi_supplier_id');
    }
}