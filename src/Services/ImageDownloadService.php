<?php

namespace Dropi\Laravel\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

class ImageDownloadService
{
    public function download(string $url, string $disk, string $path): ?string
    {
        try {
            $response = Http::timeout(30)->get($url);
            
            if ($response->failed()) {
                return null;
            }
            
            $extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
            $filename = uniqid() . '.' . $extension;
            $fullPath = $path . '/' . $filename;
            
            Storage::disk($disk)->put($fullPath, $response->body());
            
            return Storage::disk($disk)->url($fullPath);
            
        } catch (\Exception $e) {
            \Log::error('Image download failed', ['url' => $url, 'error' => $e->getMessage()]);
            return null;
        }
    }
    
    public function validateImage(string $url): bool
    {
        try {
            $response = Http::timeout(10)->head($url);
            
            if ($response->failed()) {
                return false;
            }
            
            $contentLength = $response->header('Content-Length');
            $contentType = $response->header('Content-Type');
            
            // Verificar que no sea 0KB y sea imagen
            if ($contentLength === '0' || $contentLength === 0) {
                return false;
            }
            
            if (!str_starts_with($contentType, 'image/')) {
                return false;
            }
            
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
}