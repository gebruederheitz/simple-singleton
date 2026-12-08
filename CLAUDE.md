# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

`gebruederheitz/simple-singleton` is a tiny Composer library: a singleton as a base class (`Singleton`) or a trait (`SingletonAble`), plus `SingletonInterface`. Root namespace `Gebruederheitz\SimpleSingleton\` → `Gebruederheitz/SimpleSingleton/` (not `src/`). The sibling `gebruederheitz/wp-*` libraries depend on it. `replaceInstance()` / `resetInstance()` exist so their unit tests can swap a shared instance (e.g. a thin WordPress wrapper) for a test double. The README is the user-facing documentation and holds the upgrade notes between versions.

## Commands

Tooling runs through [go-task](https://taskfile.dev) (`Taskfile.yaml`). Node and PHP versions are pinned in `.tool-versions` (asdf; it is resolved from `util/` too).

```bash
task install    # composer install + npm install in util/
task test       # php -l on Gebruederheitz/ and tests/, then the PHPUnit suite
task lint       # prettier check on Gebruederheitz/ and tests/ + phpstan
task prettier   # prettier --write on Gebruederheitz/ and tests/
task release    # lint, then release-it (see Releases)
composer lint   # phpstan only (level max, config in .phpstan.neon)
vendor/bin/phpunit --filter testResetInstanceDropsAReplacement   # one test
```

CI (`.github/workflows/test.yml`) runs `task test` on every supported PHP line and `task lint` on the versions in `.tool-versions`.

Prettier with `@prettier/plugin-php` uses the root `.prettierrc`; the Node tooling (prettier, release-it) lives in `util/`.

## PHP versions

- **Minimum supported** (what consumers may run): `require.php` in `composer.json`, the single source; prettier reads it via `phpVersion: composer`. Library code must not use language features newer than this minimum.
- **Development**: `.tool-versions`. It may be newer than the minimum, so code that runs locally is not proof that it runs on the minimum.
- **Lockfile platform**: `config.platform.php` in `composer.json` matches `require.php`, so the locked dependencies install on every line in the CI matrix. Raising the minimum means changing `require.php`, `config.platform.php` and the CI `php` matrix together, then re-locking.

Don't copy version numbers into docs or configs; point to these files.

## Architecture

- All behaviour lives in the `SingletonAble` trait; `Singleton` only uses it and implements `SingletonInterface`. Change the trait, not the class.
- The cache is a private static array in the trait, keyed by `static::class`. A static property declared in a trait is copied into each class that uses it, so every using class has its own array, shared with its subclasses through `self::`. Each subclass still gets its own entry because of the `static::class` key.
- `replaceInstance()` and `resetInstance()` only touch the entry of the class they are called on. `replaceInstance()` checks `instanceof static` at runtime (PHP has no `static` parameter type) and throws `InvalidArgumentException` otherwise.
- `SingletonInterface` only declares `getInstance()`. Keep the test-swap methods out of it: adding methods to the interface breaks classes that implement it without the trait or base class.

Method names and signatures (including the typed `__clone()` / `__wakeup()`, which subclasses may override) are public API: changing them affects every subclass in the consuming libraries and needs a README upgrade note.

## Tests

PHPUnit (config `phpunit.xml.dist`). Deprecations, notices, warnings and risky tests fail the run.

- `tests/SingletonTestCase.php` holds every case once. `TraitSingletonTest` runs it against a class using the trait, `BaseClassSingletonTest` against a subclass of `Singleton`, so both flavours are held to the same behaviour. Add new cases to the abstract test case.
- `tests/Fixtures/` has, per flavour, the singleton, a child class and a hand-written double (a subclass with a public constructor).
- The cache is static: `tearDown()` resets every fixture class. A new fixture class must be added to that list.

## Releases and commits

- New commits follow Conventional Commits (`feat:`, `fix:`, `chore:`, `docs:`, `test:`); older history uses `[chore] …`.
- `task release` runs release-it from `util/` (config `util/.release-it.yaml`): it must run on `main`, asks interactively for the version, bumps `util/package.json`, commits `[chore] Release v<version>`, tags, **pushes**, and opens a prefilled GitHub release in the browser. Only run it when the user asks for a release. Nothing is published to npm. Composer versions come from the git tags; `composer.json` holds no version.
