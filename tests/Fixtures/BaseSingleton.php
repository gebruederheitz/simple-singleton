<?php

declare(strict_types=1);

namespace Gebruederheitz\SimpleSingleton\Tests\Fixtures;

use Gebruederheitz\SimpleSingleton\Singleton;

class BaseSingleton extends Singleton
{
    public function name(): string
    {
        return 'real';
    }
}
