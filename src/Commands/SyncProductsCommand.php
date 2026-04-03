<?php

namespace Dropi\Laravel\Commands;

use Illuminate\Console\Command;
use Dropi\Laravel\Services\DropiProductService;

class SyncProductsCommand extends Command
{
    protected $signature = 'dropi:sync-products 
                            {--force : Force sync even if recently synced}
                            {--only-stock : Sync only stock levels}';
    
    protected $description = 'Sync products from Dropi to local database';
    
    public function handle(DropiProductService $service): int
    {
        $this->info('Starting Dropi product sync...');
        
        $progressBar = $this->output->createProgressBar();
        $progressBar->start();
        
        try {
            if ($this->option('only-stock')) {
                $result = $service->updateStock();
                $this->newLine();
                $this->info("Stock updated for " . count($result) . " products");
            } else {
                $result = $service->syncAll(function ($count) use ($progressBar) {
                    $progressBar->setProgress($count);
                });
                
                $progressBar->finish();
                $this->newLine(2);
                
                $this->info("✓ Sync completed:");
                $this->info("  - Imported: {$result['imported']}");
                $this->info("  - Updated: {$result['updated']}");
                
                if (!empty($result['errors'])) {
                    $this->warn("  - Errors: " . count($result['errors']));
                    $this->table(['Product ID', 'Error'], $result['errors']);
                }
            }
            
            return self::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error("Sync failed: " . $e->getMessage());
            Log::error('Dropi sync command failed', ['error' => $e->getMessage()]);
            return self::FAILURE;
        }
    }
}