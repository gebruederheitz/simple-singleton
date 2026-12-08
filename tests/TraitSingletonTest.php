<?php

declare(strict_types=1);

namespace Gebruederheitz\SimpleSingleton\Tests;

use Gebruederheitz\SimpleSingleton\Tests\Fixtures\BaseSingleton;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\TraitSingleton;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\TraitSingletonChild;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\TraitSingletonDouble;

/**
 * The shared cases against a class using the SingletonAble trait.
 */
class TraitSingletonTest extends SingletonTestCase
{
    protected function singletonClass(): string
    {
        return TraitSingleton::class;
    }

    protected function childClass(): string
    {
        return TraitSingletonChild::class;
    }

    protected function double(string $name = 'double'): TraitSingletonDouble
    {
        return new TraitSingletonDouble($name);
    }

    protected function foreignSingleton(): object
    {
        return BaseSingleton::getInstance();
    }
}
