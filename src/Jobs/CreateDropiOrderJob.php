<?php

namespace Dropi\Laravel\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Dropi\Laravel\Services\DropiOrderService;
use Dropi\Laravel\Models\DropiOrder;

class CreateDropiOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    public $timeout = 120;
    public $tries = 3;
    
    protected int $orderId;
    protected array $orderData;
    
    public function __construct(int $orderId, array $orderData)
    {
        $this->orderId = $orderId;
        $this->orderData = $orderData;
    }
    
    public function handle(DropiOrderService $service): void
    {
        try {
            $order = DropiOrder::find($this->orderId);
            
            if (!$order) {
                throw new \Exception("Order not found: {$this->orderId}");
            }
            
            // Reintentar envío a Dropi si falló anteriormente
            if ($order->status === 'failed') {
                $service->resendToDropi($order);
            }
            
        } catch (\Exception $e) {
            \Log::error('CreateDropiOrderJob failed', [
                'order_id' => $this->orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}