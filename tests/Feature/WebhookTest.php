<?php

namespace Dropi\Laravel\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Dropi\Laravel\Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_webhook_requires_signature_when_configured()
    {
        config(['dropi.webhook.verify_signature' => true]);
        config(['dropi.webhook_secret' => 'secret']);
        
        $response = $this->postJson('/webhooks/dropi', []);
        
        $response->assertStatus(401);
    }
}