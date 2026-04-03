<?php

namespace Dropi\Laravel\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Dropi\Laravel\Models\DropiProduct;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

class DownloadProductImagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    
    public $timeout = 120;
    public $tries = 3;
    
    protected DropiProduct $product;
    
    public function __construct(DropiProduct $product)
    {
        $this->product = $product;
    }
    
    public function handle(): void
    {
        $disk = config('dropi.products.image_disk');
        $path = config('dropi.products.image_path');
        $localImages = [];
        
        foreach ($this->product->images as $index => $image) {
            $url = $image['url'] ?? null;
            
            if (!$url) continue;
            
            try {
                // Verificar que la imagen existe y no es 0KB
                $headResponse = Http::timeout(10)->head($url);
                
                if ($headResponse->failed()) {
                    \Log::warning("Image HEAD failed for product {$this->product->id}", ['url' => $url]);
                    continue;
                }
                
                $contentLength = $headResponse->header('Content-Length');
                if ($contentLength === '0' || $contentLength === 0) {
                    \Log::warning("Image is 0KB for product {$this->product->id}", ['url' => $url]);
                    continue;
                }
                
                // Descargar imagen
                $contents = file_get_contents($url);
                $extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                $filename = "{$this->product->dropi_product_id}_{$index}.{$extension}";
                $fullPath = "{$path}/{$filename}";
                
                Storage::disk($disk)->put($fullPath, $contents);
                
                $localImages[] = [
                    'original_url' => $url,
                    'local_path' => $fullPath,
                    'local_url' => Storage::disk($disk)->url($fullPath),
                    'downloaded_at' => now()->toIso8601String(),
                ];
                
            } catch (\Exception $e) {
                \Log::error("Failed to download image for product {$this->product->id}", [
                    'url' => $url,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        
        // Actualizar producto con referencias locales
        if (!empty($localImages)) {
            $images = $this->product->images;
            foreach ($localImages as $localImage) {
                // Encontrar índice correspondiente y actualizar
                foreach ($images as &$img) {
                    if ($img['url'] === $localImage['original_url']) {
                        $img['local_path'] = $localImage['local_path'];
                        $img['local_url'] = $localImage['local_url'];
                    }
                }
            }
            
            $this->product->update(['images' => $images]);
        }
    }
    
    public function failed(\Throwable $exception): void
    {
        \Log::error('DownloadProductImagesJob failed', [
            'product_id' => $this->product->id,
            'error' => $exception->getMessage(),
        ]);
    }
}