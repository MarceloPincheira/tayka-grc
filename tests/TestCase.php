<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** @return array<string, string> */
    protected function setUpTraits(): array
    {
        if (! str_starts_with((string) config('database.connections.pgsql.database'), 'tayka_test') || config('database.default') !== 'pgsql') {
            throw new \RuntimeException('Las pruebas requieren una base tayka_test aislada.');
        }
        $this->withoutVite();

        return parent::setUpTraits();
    }
}
