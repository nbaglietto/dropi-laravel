<?php

namespace Dropi\Laravel\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Dropi\Laravel\Models\DropiOrder;
use Dropi\Laravel\Events\OrderStatusUpdated;

class WebhookController
{
    public function handle(Request $request): JsonResponse
    {
        // Verificar firma si está configurado
        if (config('dropi.webhook.verify_signature')) {
            if (!$this->verifySignature($request)) {
                return response()->json(['error' => 'Invalid signature'], 401);
            }
        }
        
        // Loggear si está habilitado
        if (config('dropi.webhook.log_all_requests')) {
            \Log::info('Dropi webhook received', $request->all());
        }
        
        $payload = $request->all();
        
        // Validar estructura mínima
        if (!isset($payload['event_type'])) {
            return response()->json(['error' => 'Missing event_type'], 400);
        }
        
        // Manejar diferentes tipos de eventos
        return match($payload['event_type']) {
            'order.status_updated' => $this->handleOrderStatusUpdate($payload),
            'order.shipped' => $this->handleOrderShipped($payload),
            'product.stock_updated' => $this->handleStockUpdate($payload),
            default => response()->json(['message' => 'Event ignored']),
        };
    }
    
    protected function handleOrderStatusUpdate(array $payload): JsonResponse
    {
        $order = DropiOrder::where('dropi_order_id', $payload['dropi_order_id'])->first();
        
        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }
        
        $oldStatus = $order->status;
        
        $order->update([
            'dropi_status' => $payload['status'],
            'status' => $this->mapStatus($payload['status']),
            'tracking_number' => $payload['tracking_number'] ?? $order->tracking_number,
            'metadata' => array_merge($order->metadata ?? [], $payload['metadata'] ?? []),
        ]);
        
        event(new OrderStatusUpdated($order, $oldStatus));
        
        return response()->json(['status' => 'processed']);
    }
    
    protected function handleOrderShipped(array $payload): JsonResponse
    {
        $order = DropiOrder::where('dropi_order_id', $payload['dropi_order_id'])->first();
        
        if ($order) {
            $order->update([
                'status' => 'shipped',
                'dropi_status' => 'shipped',
                'tracking_number' => $payload['tracking_number'],
                'shipped_at' => $payload['shipped_at'] ?? now(),
            ]);
            
            // Notificar al cliente final
            // Notification::send($order->customer, new OrderShippedNotification($order));
        }
        
        return response()->json(['status' => 'processed']);
    }
    
    protected function handleStockUpdate(array $payload): JsonResponse
    {
        $product = \Dropi\Laravel\Models\DropiProduct::where('dropi_product_id', $payload['product_id'])->first();
        
        if ($product) {
            $product->update([
                'stock_quantity' => $payload['stock'],
                'stock_status' => $payload['stock'] > 0 ? 'instock' : 'outofstock',
                'last_synced_at' => now(),
            ]);
        }
        
        return response()->json(['status' => 'processed']);
    }
    
    protected function verifySignature(Request $request): bool
    {
        $signature = $request->header('X-Dropi-Signature');
        $secret = config('dropi.webhook_secret');
        
        if (!$signature || !$secret) {
            return false;
        }
        
        $computed = hash_hmac('sha256', $request->getContent(), $secret);
        return hash_equals($computed, $signature);
    }
    
    protected function mapStatus(string $dropiStatus): string
    {
        return config('dropi.orders.status_mapping')[$dropiStatus] ?? 'processing';
    }
}