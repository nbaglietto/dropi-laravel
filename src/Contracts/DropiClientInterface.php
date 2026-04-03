<?php

namespace Dropi\Laravel\Contracts;

interface DropiClientInterface
{
    public function get(string $endpoint, array $params = [], bool $useCache = true): array;
    public function post(string $endpoint, array $data = []): array;
    public function put(string $endpoint, array $data = []): array;
}