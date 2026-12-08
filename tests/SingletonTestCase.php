<?php

declare(strict_types=1);

namespace Gebruederheitz\SimpleSingleton\Tests;

use Gebruederheitz\SimpleSingleton\Tests\Fixtures\BaseSingleton;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\BaseSingletonChild;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\BaseSingletonDouble;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\TraitSingleton;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\TraitSingletonChild;
use Gebruederheitz\SimpleSingleton\Tests\Fixtures\TraitSingletonDouble;
use Gebruederheitz\SimpleSingleton\Singleton;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * The behaviour both flavours share. TraitSingletonTest runs these cases
 * against a class using SingletonAble, BaseClassSingletonTest against a
 * subclass of Singleton.
 */
abstract class SingletonTestCase extends TestCase
{
    /**
     * @return class-string<BaseSingleton|TraitSingleton>
     */
    abstract protected function singletonClass(): string;

    /**
     * @return class-string<BaseSingletonChild|TraitSingletonChild>
     */
    abstract protected function childClass(): string;

    abstract protected function double(
        string $name = 'double',
    ): BaseSingletonDouble|TraitSingletonDouble;

    /**
     * An instance of the other flavour, which the singleton must reject.
     */
    abstract protected function foreignSingleton(): object;

    protected function tearDown(): void
    {
        // The cache is static, so it would leak into the next test.
        foreach (
            [
                BaseSingleton::class,
                BaseSingletonChild::class,
                BaseSingletonDouble::class,
                TraitSingleton::class,
                TraitSingletonChild::class,
                TraitSingletonDouble::class,
                Singleton::class,
            ]
            as $class
        ) {
            $class::resetInstance();
        }
    }

    public function testGetInstanceCreatesAnInstanceOfTheCalledClass(): void
    {
        $instance = $this->singletonClass()::getInstance();

        $this->assertSame($this->singletonClass(), $instance::class);
        $this->assertSame('real', $instance->name());
    }

    public function testGetInstanceReturnsTheSameInstanceEveryTime(): void
    {
        $class = $this->singletonClass();

        $this->assertSame($class::getInstance(), $class::getInstance());
    }

    public function testEachSubclassGetsItsOwnInstance(): void
    {
        $parent = $this->singletonClass()::getInstance();
        $child = $this->childClass()::getInstance();

        $this->assertSame($this->singletonClass(), $parent::class);
        $this->assertSame($this->childClass(), $child::class);
        $this->assertSame($child, $this->childClass()::getInstance());
        $this->assertSame($parent, $this->singletonClass()::getInstance());
    }

    public function testConstructorAndCloneAreNotPublic(): void
    {
        $class = $this->singletonClass();

        $this->assertTrue(
            (new ReflectionMethod($class, '__construct'))->isProtected(),
        );
        $this->assertTrue(
            (new ReflectionMethod($class, '__clone'))->isProtected(),
        );

        $this->expectException(\Error::class);
        $this->expectExceptionMessage('__clone');
        $copy = clone $class::getInstance();
    }

    public function testUnserializingThrows(): void
    {
        $serialized = serialize($this->singletonClass()::getInstance());

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot unserialize singleton');
        unserialize($serialized);
    }

    public function testReplaceInstanceWithASubclassDouble(): void
    {
        $double = $this->double();

        $this->singletonClass()::replaceInstance($double);

        $this->assertSame($double, $this->singletonClass()::getInstance());
        $this->assertSame(
            'double',
            $this->singletonClass()::getInstance()->name(),
        );
    }

    public function testReplaceInstanceWithAPhpunitStub(): void
    {
        $stub = $this->createStub($this->singletonClass());
        $stub->method('name')->willReturn('stub');

        $this->singletonClass()::replaceInstance($stub);

        $this->assertSame($stub, $this->singletonClass()::getInstance());
        $this->assertSame(
            'stub',
            $this->singletonClass()::getInstance()->name(),
        );
    }

    public function testReplaceInstanceDiscardsAnAlreadyCachedInstance(): void
    {
        $original = $this->singletonClass()::getInstance();
        $double = $this->double();

        $this->singletonClass()::replaceInstance($double);

        $this->assertNotSame($original, $this->singletonClass()::getInstance());
        $this->assertSame($double, $this->singletonClass()::getInstance());
    }

    public function testReplaceInstanceCanBeCalledAgain(): void
    {
        $first = $this->double('first');
        $second = $this->double('second');

        $this->singletonClass()::replaceInstance($first);
        $this->singletonClass()::replaceInstance($second);

        $this->assertSame($second, $this->singletonClass()::getInstance());
    }

    public function testReplaceInstanceOnlyAffectsTheCalledClass(): void
    {
        $this->singletonClass()::replaceInstance($this->double());

        $this->assertSame(
            $this->childClass(),
            $this->childClass()::getInstance()::class,
        );
    }

    public function testReplacingThroughTheDoubleClassDoesNotAffectTheParent(): void
    {
        // A common mistake: calling replaceInstance() on the double's class
        // only changes what the double class's getInstance() returns.
        $double = $this->double();
        $double::replaceInstance($double);

        $this->assertSame($double, $double::getInstance());
        $this->assertSame(
            $this->singletonClass(),
            $this->singletonClass()::getInstance()::class,
        );
    }

    public function testReplaceInstanceRejectsAnUnrelatedObject(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            $this->singletonClass() .
                '::replaceInstance() expects an instance of ' .
                $this->singletonClass() .
                ', stdClass given.',
        );

        $this->singletonClass()::replaceInstance(new \stdClass());
    }

    public function testReplaceInstanceRejectsTheOtherFlavour(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->singletonClass()::replaceInstance($this->foreignSingleton());
    }

    public function testReplaceInstanceRejectsAnInstanceOfTheParentClass(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->childClass()::replaceInstance(
            $this->singletonClass()::getInstance(),
        );
    }

    public function testRejectedReplacementKeepsTheCachedInstance(): void
    {
        $original = $this->singletonClass()::getInstance();

        try {
            $this->singletonClass()::replaceInstance(new \stdClass());
            $this->fail('replaceInstance() accepted an unrelated object.');
        } catch (InvalidArgumentException) {
        }

        $this->assertSame($original, $this->singletonClass()::getInstance());
    }

    public function testResetInstanceMakesTheNextCallCreateAFreshInstance(): void
    {
        $first = $this->singletonClass()::getInstance();

        $this->singletonClass()::resetInstance();
        $second = $this->singletonClass()::getInstance();

        $this->assertNotSame($first, $second);
        $this->assertSame($this->singletonClass(), $second::class);
    }

    public function testResetInstanceDropsAReplacement(): void
    {
        $this->singletonClass()::replaceInstance($this->double());

        $this->singletonClass()::resetInstance();

        $instance = $this->singletonClass()::getInstance();
        $this->assertSame($this->singletonClass(), $instance::class);
        $this->assertSame('real', $instance->name());
    }

    public function testResetInstanceOnlyAffectsTheCalledClass(): void
    {
        $child = $this->childClass()::getInstance();
        $this->singletonClass()::getInstance();

        $this->singletonClass()::resetInstance();

        $this->assertSame($child, $this->childClass()::getInstance());
    }

    public function testResetInstanceWithoutAnInstanceDoesNothing(): void
    {
        $this->singletonClass()::resetInstance();

        $this->assertSame(
            $this->singletonClass(),
            $this->singletonClass()::getInstance()::class,
        );
    }
}
