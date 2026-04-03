<?php

namespace Dropi\Laravel\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Dropi\Laravel\Exceptions\AuthenticationException;
use Dropi\Laravel\Exceptions\DropiException;

class DropiClient
{
    protected array $config;
    protected $http;
    
    public function __construct(array $config)
    {
        $this->config = $config;
        $this->initializeHttpClient();
    }
    
    protected function initializeHttpClient(): void
    {
        $this->http = Http::withOptions([
            'base_uri' => $this->config['base_url'],
            'timeout' => 30,
            'connect_timeout' => 10,
        ])->withHeaders([
            'Authorization' => 'Bearer ' . $this->config['access_token'],
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Client-Version' => 'laravel-dropi/1.0',
        ])->retry(
            $this->config['sync']['retry_attempts'] ?? 3,
            $this->config['sync']['retry_delay'] * 1000 ?? 5000,
            function ($exception) {
                return $exception instanceof \Illuminate\Http\Client\ConnectionException
                    || ($exception->response && $exception->response->serverError());
            }
        );
    }
    
    /**
     * GET request con cache opcional
     */
    public function get(string $endpoint, array $params = [], bool $useCache = true): array
    {
        $cacheKey = $this->getCacheKey($endpoint, $params);
        
        if ($useCache && $this->config['cache']['enabled']) {
            return Cache::remember(
                $cacheKey,
                $this->config['cache']['ttl'],
                fn() => $this->request('get', $endpoint, $params)
            );
        }
        
        return $this->request('get', $endpoint, $params);
    }
    
    /**
     * POST request (nunca cachea)
     */
    public function post(string $endpoint, array $data = []): array
    {
        return $this->request('post', $endpoint, $data);
    }
    
    /**
     * PUT request
     */
    public function put(string $endpoint, array $data = []): array
    {
        return $this->request('put', $endpoint, $data);
    }
    
    /**
     * Request base
     */
    protected function request(string $method, string $endpoint, array $data = []): array
    {
        try {
            $response = $this->http->{$method}($endpoint, $data);
            
            if ($response->unauthorized()) {
                throw new AuthenticationException('Invalid Dropi access token');
            }
            
            if ($response->failed()) {
                throw new DropiException(
                    'Dropi API error: ' . $response->body(),
                    $response->status()
                );
            }
            
            return $response->json() ?? [];
            
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Dropi connection failed', ['error' => $e->getMessage()]);
            throw new DropiException('Connection failed: ' . $e->getMessage(), 0, $e);
        }
    }
    
    protected function getCacheKey(string $endpoint, array $params): string
    {
        return ($this->config['cache']['prefix'] ?? 'dropi_') 
            . md5($endpoint . serialize($params));
    }
    
    /**
     * Limpiar cache
     */
    public function clearCache(): void
    {
        // Implementar limpieza de cache con prefijo dropi_
    }
}