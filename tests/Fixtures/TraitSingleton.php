<?php

declare(strict_types=1);

namespace Gebruederheitz\SimpleSingleton\Tests\Fixtures;

use Gebruederheitz\SimpleSingleton\SingletonAble;
use Gebruederheitz\SimpleSingleton\SingletonInterface;

class TraitSingleton implements SingletonInterface
{
    use SingletonAble;

    public function name(): string
    {
        return 'real';
    }
}
