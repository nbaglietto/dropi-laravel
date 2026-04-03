<?php

namespace Dropi\Laravel\Listeners;

use Dropi\Laravel\Events\OrderStatusUpdated;

class NotifyCustomerOnShipment
{
    public function handle(OrderStatusUpdated $event): void
    {
        if ($event->newStatus === 'shipped' && $event->oldStatus !== 'shipped') {
            $order = $event->order;
            $customer = $order->customer;
            
            // Aquí implementar notificación por email/SMS
            // Mail::to($customer['email'])->send(new OrderShippedMail($order));
            
            \Log::info('Customer notified of shipment', [
                'order_id' => $order->id,
                'tracking' => $order->tracking_number,
            ]);
        }
    }
}