<?php

namespace Dropi\Laravel\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Dropi\Laravel\Services\DropiProductService;
use Dropi\Laravel\Services\DropiOrderService;

class AdminController
{
    protected DropiProductService $productService;
    protected DropiOrderService $orderService;
    
    public function __construct(DropiProductService $productService, DropiOrderService $orderService)
    {
        $this->productService = $productService;
        $this->orderService = $orderService;
    }
    
    public function dashboard(): JsonResponse
    {
        $stats = [
            'products' => \Dropi\Laravel\Models\DropiProduct::count(),
            'orders' => \Dropi\Laravel\Models\DropiOrder::count(),
            'pending_orders' => \Dropi\Laravel\Models\DropiOrder::where('status', 'pending')->count(),
            'last_sync' => \Dropi\Laravel\Models\DropiProduct::max('last_synced_at'),
        ];
        
        return response()->json($stats);
    }
    
    public function syncProducts(Request $request): JsonResponse
    {
        try {
            $result = $this->productService->syncAll();
            return response()->json([
                'success' => true,
                'imported' => $result['imported'],
                'updated' => $result['updated'],
                'errors' => count($result['errors']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    
    public function getOrders(Request $request): JsonResponse
    {
        $orders = \Dropi\Laravel\Models\DropiOrder::latest()
            ->paginate($request->get('per_page', 20));
            
        return response()->json($orders);
    }
}