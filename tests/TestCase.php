<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $connection = getenv('DB_CONNECTION');
        $database = getenv('DB_DATABASE');
        $url = getenv('DB_URL');

        if ($connection !== 'sqlite' || $database !== ':memory:' || ($url !== false && $url !== '')) {
            throw new RuntimeException('Tests stopped: PHPUnit must use the isolated SQLite :memory: database.');
        }

        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }
}
