<?php

namespace Dropi\Laravel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DropiOrder extends Model
{
    protected $table = 'dropi_orders';
    
    protected $fillable = [
        'dropi_order_id',
        'customer',
        'shipping',
        'items',
        'total',
        'payment_method',
        'status',
        'dropi_status',
        'tracking_number',
        'shipping_carrier',
        'error_message',
        'shipped_at',
    ];
    
    protected $casts = [
        'customer' => 'array',
        'shipping' => 'array',
        'items' => 'array',
        'total' => 'decimal:2',
        'shipped_at' => 'datetime',
    ];
    
    public function items(): HasMany
    {
        return $this->hasMany(DropiOrderItem::class, 'order_id');
    }
    
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
    
    public function isShipped(): bool
    {
        return $this->status === 'shipped';
    }
    
    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }
    
    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }
    
    public function canBeRetried(): bool
    {
        return $this->status === 'failed' || $this->status === 'pending';
    }
    
    public function markAsFailed(string $error): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $error,
        ]);
    }
    
    public function markAsProcessing(): void
    {
        $this->update(['status' => 'processing']);
    }
    
    public function markAsShipped(string $trackingNumber, ?string $carrier = null): void
    {
        $this->update([
            'status' => 'shipped',
            'dropi_status' => 'shipped',
            'tracking_number' => $trackingNumber,
            'shipping_carrier' => $carrier,
            'shipped_at' => now(),
        ]);
    }
    
    public function getCustomerEmail(): ?string
    {
        return $this->customer['email'] ?? null;
    }
    
    public function getCustomerFullName(): string
    {
        $firstName = $this->customer['first_name'] ?? '';
        $lastName = $this->customer['last_name'] ?? '';
        return trim("{$firstName} {$lastName}");
    }
    
    public function getShippingAddress(): array
    {
        return $this->shipping ?? [];
    }
    
    public function getItemsCount(): int
    {
        return count($this->items ?? []);
    }
    
    public function getTotalItemsQuantity(): int
    {
        return collect($this->items)->sum('quantity');
    }
}