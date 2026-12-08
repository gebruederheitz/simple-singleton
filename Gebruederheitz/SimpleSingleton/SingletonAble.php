<?php

declare(strict_types=1);

namespace Gebruederheitz\SimpleSingleton;

use InvalidArgumentException;

/**
 * Makes the using class a singleton. Use it where extending Singleton is not
 * possible because the class already extends another one.
 */
trait SingletonAble
{
    /**
     * Each subclass stores its own instance in here, keyed by its class name.
     *
     * @var array<class-string, object>
     */
    private static array $instances = [];

    /**
     * The constructor needs to be protected to allow subclassing.
     */
    protected function __construct() {}

    /**
     * Cloning and unserialization are not permitted for singletons.
     */
    protected function __clone(): void {}

    public function __wakeup(): void
    {
        throw new \Exception('Cannot unserialize singleton');
    }

    /**
     * The method you use to get the singleton's instance.
     */
    public static function getInstance(): static
    {
        /** @phpstan-ignore new.static */
        $instance = self::$instances[static::class] ??= new static();

        /** @var static $instance */
        return $instance;
    }

    /**
     * Makes getInstance() return $instance instead, e.g. a test double.
     *
     * Only affects the class it is called on: Foo::replaceInstance() changes
     * what Foo::getInstance() returns, not the instances of Foo's parent or
     * subclasses.
     *
     * @throws InvalidArgumentException if $instance is not an instance of the
     *                                  class (or of a subclass)
     */
    public static function replaceInstance(object $instance): void
    {
        if (!($instance instanceof static)) {
            throw new InvalidArgumentException(
                sprintf(
                    '%s::replaceInstance() expects an instance of %s, %s given.',
                    static::class,
                    static::class,
                    get_debug_type($instance),
                ),
            );
        }

        self::$instances[static::class] = $instance;
    }

    /**
     * Drops the cached (or replaced) instance, so the next getInstance()
     * creates a fresh one. Only affects the class it is called on.
     */
    public static function resetInstance(): void
    {
        unset(self::$instances[static::class]);
    }
}
