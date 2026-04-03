<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Dropi API Configuration
    |--------------------------------------------------------------------------
    */
    
    'base_url' => env('DROPI_BASE_URL', 'https://api.dropi.ar/v1'),
    
    'access_token' => env('DROPI_ACCESS_TOKEN'),
    
    'webhook_secret' => env('DROPI_WEBHOOK_SECRET'),
    
    'country' => env('DROPI_COUNTRY', 'AR'),
    
    /*
    |--------------------------------------------------------------------------
    | Synchronization Settings
    |--------------------------------------------------------------------------
    */
    
    'sync' => [
        'enabled' => true,
        'schedule' => '0 */6 * * *', // Cada 6 horas
        'per_page' => 50,
        'retry_attempts' => 3,
        'retry_delay' => 5, // segundos
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Product Settings
    |--------------------------------------------------------------------------
    */
    
    'products' => [
        'download_images' => true,
        'image_disk' => 'public',
        'image_path' => 'dropi/products',
        'default_stock' => 0,
        'markup_percentage' => 0, // 0 = usar precio de Dropi directo
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Order Settings
    |--------------------------------------------------------------------------
    */
    
    'orders' => [
        'auto_send_to_dropi' => true,
        'default_payment_method' => 'mercadopago',
        'status_mapping' => [
            'pending' => 'processing',
            'confirmed' => 'processing',
            'shipped' => 'shipped',
            'in_transit' => 'shipped',
            'delivered' => 'delivered',
            'cancelled' => 'cancelled',
        ],
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Webhook Settings
    |--------------------------------------------------------------------------
    */
    
    'webhook' => [
        'route' => 'webhooks/dropi',
        'verify_signature' => true,
        'log_all_requests' => true,
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Cache Settings
    |--------------------------------------------------------------------------
    */
    
    'cache' => [
        'enabled' => true,
        'ttl' => 300, // 5 minutos
        'prefix' => 'dropi_',
    ],
];