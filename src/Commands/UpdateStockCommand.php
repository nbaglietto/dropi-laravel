<?php

namespace Dropi\Laravel\Commands;

use Illuminate\Console\Command;
use Dropi\Laravel\Services\DropiProductService;

class UpdateStockCommand extends Command
{
    protected $signature = 'dropi:update-stock {--product-id= : ID específico de producto}';
    protected $description = 'Actualizar stock de productos desde Dropi';

    public function handle(DropiProductService $service): int
    {
        $this->info('🔄 Actualizando stock...');
        
        try {
            $productId = $this->option('product-id');
            
            if ($productId) {
                $service->updateStock([$productId]);
                $this->info("✅ Stock actualizado para producto #{$productId}");
            } else {
                $updates = $service->updateStock();
                $this->info("✅ Stock actualizado para " . count($updates) . " productos");
            }
            
            return self::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}