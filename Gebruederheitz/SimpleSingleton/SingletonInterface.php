<?php

declare(strict_types=1);

namespace Gebruederheitz\SimpleSingleton;

interface SingletonInterface
{
    public static function getInstance(): static;
}
