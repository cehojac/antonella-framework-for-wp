<?php

namespace CH\Services;

/**
 * Example service — rename and replace with real business logic.
 * Reference it from config callbacks, e.g.:
 *   [CH\Services\ExampleService::class, 'greet']
 */
class ExampleService extends Service
{
    public function greet(string $name): string
    {
        return sprintf('Hello, %s!', $name);
    }
}
