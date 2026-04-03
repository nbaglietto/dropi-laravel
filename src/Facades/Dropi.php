<?php

namespace Dropi\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

class Dropi extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'dropi';
    }
}