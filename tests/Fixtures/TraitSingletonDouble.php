<?php

declare(strict_types=1);

namespace Gebruederheitz\SimpleSingleton\Tests\Fixtures;

/**
 * A hand-written test double: a subclass whose constructor is public, so a
 * test can create it directly.
 */
class TraitSingletonDouble extends TraitSingleton
{
    public function __construct(private string $name = 'double') {}

    public function name(): string
    {
        return $this->name;
    }
}
