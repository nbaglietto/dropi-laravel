<?php

namespace Dropi\Laravel\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Dropi\Laravel\Services\DropiProductService;

class SyncProductJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    public $timeout = 60;
    public $tries = 3;
    
    protected int $dropiProductId;
    
    public function __construct(int $dropiProductId)
    {
        $this->dropiProductId = $dropiProductId;
    }
    
    public function handle(DropiProductService $service): void
    {
        try {
            $service->importProduct($this->dropiProductId);
        } catch (\Exception $e) {
            \Log::error('SyncProductJob failed', [
                'product_id' => $this->dropiProductId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}