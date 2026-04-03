<?php

namespace Dropi\Laravel\Services;

use Dropi\Laravel\Models\DropiOrder;
use Dropi\Laravel\Models\DropiProduct;
use Dropi\Laravel\Events\OrderCreatedInDropi;
use Dropi\Laravel\Exceptions\OrderCreationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DropiOrderService
{
    protected DropiClient $client;
    protected array $config;
    
    public function __construct(DropiClient $client)
    {
        $this->client = $client;
        $this->config = config('dropi');
    }
    
    /**
     * Crear una nueva orden
     */
    public function create(array $orderData): DropiOrder
    {
        return DB::transaction(function () use ($orderData) {
            // Validar y preparar items
            $items = $this->prepareItems($orderData['items'] ?? []);
            
            if (empty($items)) {
                throw new OrderCreationException('No valid items in order');
            }
            
            // Calcular totales
            $total = collect($items)->sum('total');
            
            // Crear orden local
            $order = DropiOrder::create([
                'customer' => $orderData['customer'],
                'shipping' => $orderData['shipping'],
                'items' => $items,
                'total' => $total,
                'payment_method' => $orderData['payment_method'] ?? $this->config['orders']['default_payment_method'],
                'status' => 'pending',
                'dropi_status' => null,
            ]);
            
            // Enviar a Dropi si está configurado
            if ($this->config['orders']['auto_send_to_dropi']) {
                $this->sendToDropi($order);
            }
            
            return $order;
        });
    }
    
    /**
     * Preparar y validar items de la orden
     */
    protected function prepareItems(array $items): array
    {
        $preparedItems = [];
        
        foreach ($items as $item) {
            $product = DropiProduct::find($item['product_id'] ?? null);
            
            if (!$product) {
                Log::warning('Product not found in order', ['product_id' => $item['product_id']]);
                continue;
            }
            
            if (!$product->isInStock()) {
                throw new OrderCreationException(
                    "Product out of stock: {$product->name}",
                    ['product_id' => $product->id]
                );
            }
            
            $quantity = $item['quantity'] ?? 1;
            
            if ($product->stock_quantity < $quantity) {
                throw new OrderCreationException(
                    "Insufficient stock for: {$product->name}. Available: {$product->stock_quantity}",
                    ['product_id' => $product->id, 'requested' => $quantity, 'available' => $product->stock_quantity]
                );
            }
            
            $preparedItems[] = [
                'product_id' => $product->id,
                'dropi_product_id' => $product->dropi_product_id,
                'dropi_supplier_id' => $product->supplier_id,
                'name' => $product->name,
                'sku' => $product->sku,
                'quantity' => $quantity,
                'price' => $product->price,
                'total' => $product->price * $quantity,
                'variation' => $item['variation'] ?? null,
            ];
        }
        
        return $preparedItems;
    }
    
    /**
     * Enviar orden a Dropi
     */
    public function sendToDropi(DropiOrder $order): void
    {
        try {
            $order->markAsProcessing();
            
            $payload = [
                'external_order_id' => (string) $order->id,
                'customer' => [
                    'first_name' => $order->customer['first_name'] ?? '',
                    'last_name' => $order->customer['last_name'] ?? '',
                    'email' => $order->customer['email'] ?? '',
                    'phone' => $order->customer['phone'] ?? '',
                ],
                'shipping_address' => [
                    'address_1' => $order->shipping['address_1'] ?? '',
                    'address_2' => $order->shipping['address_2'] ?? '',
                    'city' => $order->shipping['city'] ?? '',
                    'state' => $order->shipping['state'] ?? '',
                    'postcode' => $order->shipping['postcode'] ?? '',
                    'country' => $order->shipping['country'] ?? 'AR',
                ],
                'items' => collect($order->items)->map(function ($item) {
                    return [
                        'dropi_product_id' => $item['dropi_product_id'],
                        'dropi_supplier_id' => $item['dropi_supplier_id'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['price'],
                        'variation_data' => $item['variation'] ?? null,
                    ];
                })->toArray(),
                'payment_method' => $order->payment_method,
                'total_amount' => $order->total,
                'currency' => 'ARS',
                'notes' => $order->customer['notes'] ?? '',
            ];
            
            $response = $this->client->post('/orders', $payload);
            
            // Actualizar orden con respuesta de Dropi
            $order->update([
                'dropi_order_id' => $response['dropi_order_id'] ?? null,
                'dropi_status' => $response['status'] ?? 'pending',
                'status' => 'processing',
                'error_message' => null,
            ]);
            
            // Descontar stock
            foreach ($order->items as $item) {
                $product = DropiProduct::find($item['product_id']);
                if ($product) {
                    $product->decrement('stock_quantity', $item['quantity']);
                }
            }
            
            // Disparar evento
            event(new OrderCreatedInDropi($order, $response));
            
            Log::info('Order sent to Dropi successfully', [
                'order_id' => $order->id,
                'dropi_order_id' => $order->dropi_order_id,
            ]);
            
        } catch (\Exception $e) {
            $order->markAsFailed($e->getMessage());
            
            Log::error('Failed to send order to Dropi', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            
            throw new OrderCreationException(
                'Failed to create order in Dropi: ' . $e->getMessage(),
                ['order_id' => $order->id]
            );
        }
    }
    
    /**
     * Reintentar enviar orden fallida
     */
    public function resendToDropi(DropiOrder $order): void
    {
        if (!$order->canBeRetried()) {
            throw new \Exception("Order cannot be retried. Current status: {$order->status}");
        }
        
        $this->sendToDropi($order);
    }
    
    /**
     * Actualizar estado de orden desde webhook
     */
    public function updateStatusFromWebhook(DropiOrder $order, array $payload): void
    {
        $oldStatus = $order->status;
        
        $statusMap = $this->config['orders']['status_mapping'] ?? [];
        $newStatus = $statusMap[$payload['status']] ?? $order->status;
        
        $updateData = [
            'dropi_status' => $payload['status'],
            'status' => $newStatus,
        ];
        
        if (isset($payload['tracking_number'])) {
            $updateData['tracking_number'] = $payload['tracking_number'];
        }
        
        if (isset($payload['carrier'])) {
            $updateData['shipping_carrier'] = $payload['carrier'];
        }
        
        if ($payload['status'] === 'shipped') {
            $updateData['shipped_at'] = $payload['shipped_at'] ?? now();
        }
        
        $order->update($updateData);
        
        Log::info('Order status updated from webhook', [
            'order_id' => $order->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'dropi_status' => $payload['status'],
        ]);
    }
    
    /**
     * Obtener tracking info
     */
    public function getTrackingInfo(DropiOrder $order): ?array
    {
        if (!$order->tracking_number) {
            return null;
        }
        
        return [
            'number' => $order->tracking_number,
            'carrier' => $order->shipping_carrier,
            'url' => $this->generateTrackingUrl($order),
            'shipped_at' => $order->shipped_at,
        ];
    }
    
    /**
     * Generar URL de tracking
     */
    protected function generateTrackingUrl(DropiOrder $order): ?string
    {
        $carrier = strtolower($order->shipping_carrier ?? '');
        $number = $order->tracking_number;
        
        return match($carrier) {
            'correo_argentino' => "https://www.correoargentino.com.ar/formularios/e-commerce?id={$number}",
            'andreani' => "https://www.andreani.com/envio/{$number}",
            'oca' => "https://www.oca.com.ar/BusquedaEnvios?id={$number}",
            default => null,
        };
    }
    
    /**
     * Cancelar orden
     */
    public function cancelOrder(DropiOrder $order, ?string $reason = null): void
    {
        if ($order->isShipped() || $order->isDelivered()) {
            throw new \Exception('Cannot cancel order that has already been shipped');
        }
        
        try {
            // Notificar a Dropi si ya fue enviada
            if ($order->dropi_order_id) {
                $this->client->post("/orders/{$order->dropi_order_id}/cancel", [
                    'reason' => $reason,
                ]);
            }
            
            // Restaurar stock
            foreach ($order->items as $item) {
                $product = DropiProduct::find($item['product_id']);
                if ($product) {
                    $product->increment('stock_quantity', $item['quantity']);
                }
            }
            
            $order->update([
                'status' => 'cancelled',
                'dropi_status' => 'cancelled',
            ]);
            
            Log::info('Order cancelled', ['order_id' => $order->id, 'reason' => $reason]);
            
        } catch (\Exception $e) {
            Log::error('Failed to cancel order', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}