<?php

declare(strict_types=1);

namespace Gebruederheitz\SimpleSingleton;

/**
 * Extend this class to make a singleton. Its behaviour comes from the
 * SingletonAble trait, so both flavours work the same.
 */
class Singleton implements SingletonInterface
{
    use SingletonAble;
}
