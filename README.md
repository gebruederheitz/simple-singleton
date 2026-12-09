# Simple Singleton

_A simple implementation of a singleton class in two flavours, ideal (and written for) Wordpress projects._

---

The contained class is a near copy of the example used at https://refactoring.guru/design-patterns/singleton/php/example#example-1,
kudos to the author(s).

## Installation

```shell
> composer require gebruederheitz/simple-singleton
```

The minimum PHP version is `require.php` in [`composer.json`](composer.json).

## Usage

Extend the `Singleton` class or use the `SingletonAble` trait (for classes that
already extend another class). Your class' constructor needs to be protected.

```php
use Gebruederheitz\SimpleSingleton\Singleton;
use Gebruederheitz\SimpleSingleton\SingletonAble;
use Gebruederheitz\SimpleSingleton\SingletonInterface;

class Settings extends Singleton
{
    protected function __construct()
    {
        // runs once, on the first getInstance()
    }
}

class Repository extends SomeBaseClass implements SingletonInterface
{
    use SingletonAble;
}

$settings = Settings::getInstance(); // the same object on every call
```

Every class gets its own instance: a subclass of `Settings` has an instance
separate from `Settings`'s.

### Replacing the instance in tests

Code that reaches a dependency through `Foo::getInstance()` can be unit-tested
with a test double in its place:

- `Foo::replaceInstance($double)` makes `Foo::getInstance()` return `$double`.
  It accepts instances of `Foo` and its subclasses only (such as a PHPUnit
  `createStub(Foo::class)` or a hand-written subclass) and throws an
  `InvalidArgumentException` for anything else.
- `Foo::resetInstance()` drops the cached or replaced instance, so the next
  `Foo::getInstance()` creates a fresh one.

```php
use PHPUnit\Framework\TestCase;

class Wp extends Singleton
{
    public function getOption(string $name): mixed
    {
        return get_option($name);
    }
}

class SiteTitleTest extends TestCase
{
    protected function setUp(): void
    {
        $wp = $this->createStub(Wp::class);
        $wp->method('getOption')->willReturn('Test blog');

        Wp::replaceInstance($wp);
    }

    protected function tearDown(): void
    {
        // The instance is static and would leak into the next test.
        Wp::resetInstance();
    }

    // … tests of code that calls Wp::getInstance()->getOption()
}
```

Both methods act on the class they are called on, and nothing else:

- Call them on the class your code uses (`Wp::replaceInstance($double)`), not
  on the double's class: `WpDouble::replaceInstance()` only changes what
  `WpDouble::getInstance()` returns.
- Replacing or resetting `Wp` does not touch the instances of `Wp`'s parent
  or subclasses.

These methods are meant for tests. Production code that needs a different
implementation should get it some other way, e.g. a factory or a filter.

## Upgrading

### From 1.x to 2.0

Version 2.0 is a major release because the PHP requirement and the method
signatures changed. What to do, in order:

1. **PHP 8.3 or newer** is required (see `require.php` in
   [`composer.json`](composer.json)). Projects on older PHP can't install 2.x
   and stay on 1.x.
2. **Allow 2.x.** In a project, run
   `composer require gebruederheitz/simple-singleton:^2.0`. Every library in
   the project that requires simple-singleton has to allow `^2.0` first, or
   Composer reports a conflict. A library changes its own constraint to `^2.0`
   (or `^1.0 || ^2.0`, see below).
3. **Add the new return types** wherever your own code declares one of the
   methods below:

   | Method                                         | Declared in                                        |
   | ---------------------------------------------- | -------------------------------------------------- |
   | `public static function getInstance(): static` | `Singleton`, `SingletonAble`, `SingletonInterface` |
   | `protected function __clone(): void`           | `Singleton`, `SingletonAble`                       |
   | `public function __wakeup(): void`             | `Singleton`, `SingletonAble`                       |

   Without them, PHP fails with a fatal error ("must be compatible with …") in:
   - subclasses of `Singleton`,
   - classes that implement `SingletonInterface` (for `getInstance()`),
   - subclasses of a class that uses `SingletonAble`.

   A class that uses `SingletonAble` itself and declares one of these methods
   replaces the trait's method without any check, unless it also implements
   `SingletonInterface`. Add the types anyway, so its subclasses stay
   compatible.

   ```php
   // 1.x
   class Settings extends Singleton
   {
       public static function getInstance()
       {
           return parent::getInstance();
       }
   }

   class Registry implements SingletonInterface
   {
       public static function getInstance() { /* … */ }
   }

   // 2.0
   class Settings extends Singleton
   {
       public static function getInstance(): static
       {
           return parent::getInstance();
       }
   }

   class Registry implements SingletonInterface
   {
       public static function getInstance(): static { /* … */ }
   }
   ```

   `static` is the only return type that works: `: self` or `: Settings` is
   rejected. Classes that only inherit these methods need no change.
4. **Check for name clashes** with what 2.0 adds: the static methods
   `replaceInstance()` and `resetInstance()` (see above) and, in classes using
   `SingletonAble`, the property `$instances`.
   - A subclass declaring `replaceInstance()` or `resetInstance()` must match
     `replaceInstance(object $instance): void` / `resetInstance(): void`, or
     rename the method. A class that uses the trait and declares one of them
     itself overrides the trait's method silently, so tests calling it get its
     behaviour instead of the trait's.
   - A class that uses `SingletonAble` and declares its own
     `private static $instances = [];` fatals, because the trait's property
     is now typed (`private static array $instances`). Remove it or rename it.

Otherwise behaviour is unchanged: `Singleton` now uses the `SingletonAble`
trait, so both flavours behave identically, `getInstance()` still returns one
instance per class and the constructor is still `protected`.

#### Supporting 1.x and 2.x

A library can require `"gebruederheitz/simple-singleton": "^1.0 || ^2.0"` if
it doesn't call `replaceInstance()` / `resetInstance()` at runtime. Its tests
may call them, but then run against 2.x only, e.g. in a separate CI job. The
return types from step 3 are valid against both majors (the 1.x declarations
have none, and a child class may add them), so add them and keep the wide
constraint. A library that declares one of these methods without the types
fatals on 2.x. Adding `: static` needs PHP 8.0 or newer, so a library that
still supports PHP 7 can't do this and has to stay on `^1.0`.

## Development

### Dependencies

- PHP and Node.js in the versions pinned in [`.tool-versions`](.tool-versions)
  (e.g. via [asdf](https://asdf-vm.com))
- [Composer 2.x](https://getcomposer.org)
- [go-task](https://taskfile.dev)

### Tasks

```shell
> task install    # composer install, npm install in util/
> task test       # php -l, then the PHPUnit suite
> task lint       # prettier check, phpstan
> task prettier   # prettier --write
```

CI runs the tests on every supported PHP line and the linting on the versions
in `.tool-versions` (see [`.github/workflows/test.yml`](.github/workflows/test.yml)).
