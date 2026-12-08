<?php

declare(strict_types=1);

namespace Gebruederheitz\SimpleSingleton\Tests;

use Gebruederheitz\SimpleSingleton\Singleton;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\BaseSingleton;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\BaseSingletonChild;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\BaseSingletonDouble;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\TraitSingleton;

/**
 * The shared cases against a subclass of the Singleton base class.
 */
class BaseClassSingletonTest extends SingletonTestCase
{
    protected function singletonClass(): string
    {
        return BaseSingleton::class;
    }

    protected function childClass(): string
    {
        return BaseSingletonChild::class;
    }

    protected function double(string $name = 'double'): BaseSingletonDouble
    {
        return new BaseSingletonDouble($name);
    }

    protected function foreignSingleton(): object
    {
        return TraitSingleton::getInstance();
    }

    public function testSubclassesOfSingletonDoNotShareAnInstance(): void
    {
        $this->assertNotSame(
            Singleton::getInstance(),
            BaseSingleton::getInstance(),
        );
    }
}
