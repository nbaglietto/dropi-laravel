<?php

namespace Dropi\Laravel\Services;

use Dropi\Laravel\Models\DropiProduct;
use Dropi\Laravel\Jobs\DownloadProductImagesJob;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

class DropiProductService
{
    protected DropiClient $client;
    protected array $config;
    
    public function __construct(DropiClient $client)
    {
        $this->client = $client;
        $this->config = config('dropi');
    }
    
    /**
     * Obtener catálogo con paginación
     */
    public function getCatalog(array $filters = []): array
    {
        $defaults = [
            'page' => 1,
            'per_page' => $this->config['sync']['per_page'],
            'country' => $this->config['country'],
            'has_stock' => true,
        ];
        
        $filters = array_merge($defaults, $filters);
        
        return $this->client->get('/products', $filters);
    }
    
    /**
     * Importar producto específico
     */
    public function importProduct(int $dropiProductId): DropiProduct
    {
        $data = $this->client->get("/products/{$dropiProductId}", [], false);
        
        return $this->storeProduct($data);
    }
    
    /**
     * Sincronización masiva con batching
     */
    public function syncAll(?callable $progressCallback = null): array
    {
        $page = 1;
        $imported = 0;
        $updated = 0;
        $errors = [];
        
        do {
            try {
                $result = $this->getCatalog(['page' => $page]);
                $products = $result['products'] ?? [];
                
                foreach ($products as $productData) {
                    try {
                        $product = $this->storeProduct($productData);
                        
                        if ($product->wasRecentlyCreated) {
                            $imported++;
                        } else {
                            $updated++;
                        }
                        
                        // Descargar imágenes en background
                        if ($this->config['products']['download_images']) {
                            Bus::dispatch(new DownloadProductImagesJob($product));
                        }
                        
                    } catch (\Exception $e) {
                        $errors[] = [
                            'product_id' => $productData['id'],
                            'error' => $e->getMessage(),
                        ];
                        Log::error('Product import failed', [
                            'product' => $productData['id'],
                            'error' => $e->getMessage(),
                        ]);
                    }
                    
                    if ($progressCallback) {
                        $progressCallback($imported + $updated);
                    }
                }
                
                $hasMore = !empty($products) && count($products) >= $this->config['sync']['per_page'];
                $page++;
                
            } catch (\Exception $e) {
                Log::error('Sync page failed', ['page' => $page, 'error' => $e->getMessage()]);
                throw $e;
            }
        } while ($hasMore);
        
        return [
            'imported' => $imported,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }
    
    /**
     * Actualizar stock de productos específicos
     */
    public function updateStock(array $productIds = []): array
    {
        if (empty($productIds)) {
            $productIds = DropiProduct::pluck('dropi_product_id')->toArray();
        }
        
        // Batch en grupos de 50 para no sobrecargar la API
        $chunks = array_chunk($productIds, 50);
        $updates = [];
        
        foreach ($chunks as $chunk) {
            $response = $this->client->post('/products/sync-stock', [
                'product_ids' => $chunk,
            ]);
            
            foreach ($response['updates'] ?? [] as $update) {
                $product = DropiProduct::where('dropi_product_id', $update['id'])->first();
                
                if ($product) {
                    $oldStock = $product->stock_quantity;
                    $product->update([
                        'stock_quantity' => $update['stock'],
                        'stock_status' => $update['stock'] > 0 ? 'instock' : 'outofstock',
                        'price' => $this->applyMarkup($update['price']),
                        'last_synced_at' => now(),
                    ]);
                    
                    $updates[] = [
                        'id' => $product->id,
                        'old_stock' => $oldStock,
                        'new_stock' => $update['stock'],
                    ];
                }
            }
        }
        
        return $updates;
    }
    
    /**
     * Guardar producto en base de datos
     */
    protected function storeProduct(array $data): DropiProduct
    {
        $price = $this->applyMarkup($data['price']);
        
        return DropiProduct::updateOrCreate(
            ['dropi_product_id' => $data['id']],
            [
                'name' => $data['name'],
                'slug' => \Str::slug($data['name']),
                'description' => $this->cleanDescription($data['description'] ?? ''),
                'short_description' => $data['short_description'] ?? '',
                'sku' => $data['sku'],
                'price' => $price,
                'regular_price' => $data['compare_at_price'] ?? $price,
                'cost_price' => $data['price'], // Precio real de Dropi
                'stock_quantity' => $data['stock'] ?? 0,
                'stock_status' => ($data['stock'] ?? 0) > 0 ? 'instock' : 'outofstock',
                'category_id' => $this->mapCategory($data['category'] ?? 'General'),
                'supplier_id' => $data['supplier_id'] ?? null,
                'images' => $data['images'] ?? [],
                'attributes' => $data['attributes'] ?? [],
                'variations' => $data['variations'] ?? [],
                'weight' => $data['weight'] ?? 0,
                'dimensions' => [
                    'length' => $data['length'] ?? 0,
                    'width' => $data['width'] ?? 0,
                    'height' => $data['height'] ?? 0,
                ],
                'is_active' => true,
                'last_synced_at' => now(),
            ]
        );
    }
    
    /**
     * Aplicar margen de ganancia
     */
    protected function applyMarkup(float $basePrice): float
    {
        $markup = $this->config['products']['markup_percentage'] ?? 0;
        
        if ($markup <= 0) {
            return $basePrice;
        }
        
        return round($basePrice * (1 + ($markup / 100)), 2);
    }
    
    /**
     * Limpiar HTML de descripción
     */
    protected function cleanDescription(?string $html): string
    {
        if (empty($html)) {
            return '';
        }
        
        // Permitir solo ciertos tags
        $allowed = '<p><br><strong><em><ul><ol><li><h1><h2><h3><h4>';
        return strip_tags($html, $allowed);
    }
    
    /**
     * Mapear categorías de Dropi a tu sistema
     */
    protected function mapCategory(string $dropiCategory): int
    {
        $mapping = config('dropi.category_mapping', []);
        return $mapping[$dropiCategory] ?? 1;
    }
}