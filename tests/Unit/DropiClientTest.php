<?php

namespace Dropi\Laravel\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Dropi\Laravel\Services\DropiClient;

class DropiClientTest extends TestCase
{
    public function test_can_instantiate_client()
    {
        $config = [
            'base_url' => 'https://api.dropi.ar/v1',
            'access_token' => 'test_token',
            'cache' => ['enabled' => false],
            'sync' => ['retry_attempts' => 1, 'retry_delay' => 0],
        ];
        
        $client = new DropiClient($config);
        $this->assertInstanceOf(DropiClient::class, $client);
    }
}