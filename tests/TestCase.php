<?php

namespace Dropi\Laravel\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Dropi\Laravel\DropiServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            DropiServiceProvider::class,
        ];
    }
}