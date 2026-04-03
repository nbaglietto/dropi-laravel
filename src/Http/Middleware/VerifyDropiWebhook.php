<?php

namespace Dropi\Laravel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VerifyDropiWebhook
{
    public function handle(Request $request, Closure $next)
    {
        if (!config('dropi.webhook.verify_signature')) {
            return $next($request);
        }
        
        $signature = $request->header('X-Dropi-Signature');
        $secret = config('dropi.webhook_secret');
        
        if (!$signature || !$secret) {
            Log::warning('Dropi webhook missing signature or secret');
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $computed = hash_hmac('sha256', $request->getContent(), $secret);
        
        if (!hash_equals($computed, $signature)) {
            Log::warning('Dropi webhook invalid signature');
            return response()->json(['error' => 'Invalid signature'], 401);
        }
        
        return $next($request);
    }
}