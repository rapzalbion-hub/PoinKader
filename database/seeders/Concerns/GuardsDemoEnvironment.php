<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

trait GuardsDemoEnvironment
{
    protected function ensureDemoEnvironment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo data may only be seeded in local or testing environments.');
        }
    }
}
