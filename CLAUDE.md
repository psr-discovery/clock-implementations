# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

`psr-discovery/clock-implementations` is the PSR-20 (Clock) candidate registry of the [PSR Discovery](https://github.com/psr-discovery) suite: an ordered list of known `psr/clock-implementation` packages, each with a version constraint and a closure that builds it. It holds no discovery logic. The engine (`PsrDiscovery\Discover`, `CandidatesCollection`, `CandidateEntity`, the abstract `Implementation`) lives in the separate `psr-discovery/discovery` repo, required here as `^1.6`, the release that added `Discover::clock()`, and read from `vendor/psr-discovery/discovery`.

The other seven `*-implementations` repos share this layout, tooling and config file for file, except for the platform flag in CI described below. `psr-discovery/all` is a metapackage that requires all eight.

## Commands

```bash
composer install
composer test            # pest, phpstan, psalm, rector (dry run), phpcs (dry run), in that order
composer pest            # tests only, random order
composer pest:coverage   # fails below 90% line coverage, writes coverage/clover.xml; needs pcov or xdebug
composer pest:mutate     # mutation testing, not part of composer test
vendor/bin/pest tests/Unit/Implementations/Psr20/ClocksTest.php
vendor/bin/pest --filter "keeps the default candidates"
composer phpstan         # level max + strict rules
composer psalm           # errorLevel 1
composer rector          # dry run; composer rector:fix applies
composer phpcs           # src and tests, dry run; composer phpcs:fix applies
```

- Tests are in `tests/Unit/Implementations/Psr20/ClocksTest.php`. The registry and `Discover` keep process-global static state and Pest runs in random order, so `beforeEach` resets both by reflection. Keep that when adding tests.
- The implementations the registry can build are dev dependencies, so the suite runs the real builders. For each package in the `installed implementations` dataset, a test builds the candidate, prefers it, and expects `Discover::clock()` to return the same class. That fails for a wrong class name, a wrong constructor call, and a version range that excludes the installed release. Not covered this way: `okvpn/clock-lts` and `symfony/symfony`, which cannot be installed next to `lcobucci/clock` and `symfony/clock` because each replaces that package (one test builds their candidates against the classes of the replaced packages, which are the classes they ship); `nexusphp/clock`, which needs PHP 8.3 and so cannot be a dev dependency of a suite that runs on 8.2 (the `clock-ranges` scenario of `integration-tests` builds it); `tempest/clock` and `tempest/framework`, which need PHP 8.4 (`tests/Fixtures/tempest.php` declares stand-ins for the two Tempest classes, so the builder runs and proves the class names and how they nest, not the real constructors; the `tempest-all` and `tempest-components` scenarios of `integration-tests` build the real ones); and the candidates that need configuration, which are never built.
- `composer.lock` is gitignored, so installs always resolve the newest versions the constraints allow.
- `mise.toml` pins PHP 8.2, the version CI lints and analyses on. Run `mise trust` once in this checkout.
- php-cs-fixer formats `src/` and `tests/`. Rector, PHPStan and Psalm only look at `src/`.
- `composer pest:coverage` fails below 90% line coverage and writes the Clover report CI reads, `coverage/clover.xml` (gitignored). The suite covers every line of `src/`; the minimum leaves a contribution some room and is not the target. `composer pest:mutate` runs Pest's mutation testing and is not part of `composer test` or CI.
- `phpunit.xml.dist` fails the run on a risky test and on a warning raised by this repo's own code. Pest 3 ignores PHPUnit's `failOnDeprecation`: a test that triggers a deprecation is counted as `deprecated` and the exit code stays 0. `vendor/bin/pest --display-deprecations` shows where each one comes from. On PHP 8.4 and newer, older releases of the implementations raise some.
- CI (`.github/workflows/ci.yml`) runs on pull requests and pushes to `1.x`: the tests on PHP 8.2, 8.3, 8.4, 8.5 and 8.6, each with the lowest and the highest versions the constraints allow; then on PHP 8.2 the coverage job, PHPStan, Psalm, Rector, php-cs-fixer, `composer validate --strict` and `composer-normalize --dry-run` (keep `composer.json` in normalized key order). That last command is the standalone `ergebnis/composer-normalize` tool, which `setup-php` installs in CI; it is not a dev dependency, so it is not in `vendor/bin`. A last job, `Required`, fails unless every other job succeeded. It is the only status check branch protection on `1.x` requires, so the job matrix can change without touching the protection rules. On pull requests one more job, `Integration`, calls the workflow of `psr-discovery/integration-tests` with the pull request's commit: it installs that commit into applications built on Laravel, Symfony, the Auth0 SDK and others, on each of those PHP versions, and checks what is discovered there. `Required` does not wait for it, so a failure there informs the review and does not block the merge.
- The `Coverage` job runs `composer pest:coverage` and passes the Clover report to `evansims/coverlint`, which writes the job summary and fails the job below 90%. Its weights count lines only, so its score is the line coverage Pest prints. The step also runs after a failed test run, as long as a report was written. The action is pinned to the commit of a release, which pins the binary it downloads too; Dependabot moves the pin. On a push to `1.x` the `Coverage badge` job commits the badge coverlint drew as `coverage.svg` to the orphan `coverlint` branch, and the README shows that file. `Required` does not wait for that job.
- On PHP 8.5 and newer the CI test jobs install with `--ignore-platform-req=php+`, and a local install needs the same flag: `orisai/clock` declares no PHP version above 8.4. The flag ignores only the upper bound of PHP requirements. It also lets Composer pick releases that predate the PHP version, so the lowest-versions jobs there run `lcobucci/clock` 2.3.0 and `lendable/clock` 2.2.0.
- The dev tools are the newest majors that run on PHP 8.2: Pest 3 (PHPUnit 11), PHPStan 2, Psalm 7, Rector 2 and php-cs-fixer 3. Pest 4 needs PHP 8.3. Checked on PHP 8.6: pest, phpstan, psalm and rector work, and php-cs-fixer stops because it knows PHP syntax only up to 8.5 (`PHP_CS_FIXER_IGNORE_ENV=1` overrides that).

## Architecture

Two files hold everything: `src/Implementations/Psr20/Clocks.php` (`final class Clocks extends Implementation implements ClocksContract`) and its interface `src/Contracts/Implementations/Psr20/ClocksContract.php`. Keep them in sync.

`PsrDiscovery\` maps to `src/` here and in every other suite package, so these classes share one namespace with the core's. Everything is static and process-global.

Registry API (shown for `Clocks`):

- `candidates()` lazily builds the ordered `CandidatesCollection` of implementations that can be constructed with no configuration. Order is priority: the first installed match wins. Mock libraries come first on purpose. None is offered yet: `psr-mock/clock-implementation` is not published (its repository holds a licence and a README), and a comment at the top of `candidates()` marks where its candidate goes when the package exists.
- `allCandidates()` is `candidates()` plus implementations that are recognised but need configuration to construct (their builder is `static fn (): null => null`). Here it adds one such entry: `aeon-php/calendar`, whose `Psr20CalendarAdapter` wraps a calendar. `Discover` keeps the collection object it is first given, so `add()`, `prefer()` and `set()` rebuild that object in place through `refreshExtendedCandidates()`.
- `discover()`, `singleton()` and `discoveries()` delegate to `Discover::clock()`, `Discover::clock(singleton: true)` and `Discover::clocks()` in the core, unless `use()` supplied an instance. The registry keeps no singleton of its own, so `Clocks::singleton()` and `Discover::clock(singleton: true)` return the same object.
- `add()`, `prefer()` and `set()` change the candidates collection and rebuild the `allCandidates()` list. They leave an instance set with `use()` in place.
- `use(?ClockInterface $instance)` pins an instance and `using()` returns it. `Discover::clock()` asks `using()` before it looks at any candidate, so the pinned instance is returned there too, with or without `singleton: true`. `use(null)` returns to discovery.

What the core does with this class, and what follows from it:

- `Discover` builds the name of the registry class, `Implementations\Psr20\Clocks` below its own namespace, and calls `using()`, `candidates()` and `allCandidates()` on it. The name is not a literal, so a build whose namespace a prefixing tool renamed still finds its registry. Renaming the class, its namespace or those methods makes discovery throw `SupportPackageNotFoundException` until `discovery` is changed and released too.
- A candidate matches when `Composer\InstalledVersions::satisfies()` accepts its package name and constraint. The implementation class itself is never checked, and builders name it as a string default (`string $class = '\Vendor\Client'`) so nothing needs it installed. The analysers cannot see a wrong class name or constructor argument in a builder. The `installed implementations` tests can, but only for packages in `require-dev`; for anything else, check the upstream source at the lowest and the highest version of the range.
- `CandidatesCollection` is keyed by package name. Adding a second entry for the same package replaces the first, so two version ranges of one package cannot map to different classes.
- `Discover` remembers the matched candidate per interface until the candidate list changes. A `prefer()`, `add()` or `set()` made after a discovery takes effect on the next `Discover::clock()` call and replaces its singleton.
- `Discover` also keeps the collection object it first received. A test that resets only the registry's private statics changes what `Clocks::candidates()` returns but not what `Discover` iterates, and tests run in random order. That is why `beforeEach` here resets `Discover`'s statics too.

## What is built and in what order

Decided when the package was created. Do not change any of these without asking.

- **Only a clock that tells the current time is built.** A frozen, mock, offset or ticking clock is never built, even where it can be constructed with no arguments (`Symfony\Component\Clock\MockClock`, `EventSauce\Clock\TestClock`, `DuoClock\TimeSpy`).
- **Each clock is built as its package ships it, so the timezone of `now()` differs.** `eventsauce/clock`, `lendable/clock`, `wikimedia/timestamp`, `ergebnis/clock`, `nexusphp/clock` and `tempest/clock` always return UTC; the others return PHP's default timezone. Where a package has a UTC clock and a system-timezone one, the system-timezone one is built: `Lcobucci\Clock\SystemClock::fromSystemTimezone()` and not `fromUTC()`, `Beste\Clock\SystemClock::create()` and not `UTCClock::create()`. `Ergebnis\Clock\UtcClock` is built because the `SystemClock` of that package needs a timezone argument. `Nexus\Clock\SystemClock` takes an optional timezone that defaults to UTC, and is built without it. The README documents the difference, and two tests hold it.
- **The default timezone is not read at the same moment by all of them.** `nesbot/carbon`, `beste/clock`, `sanmai/duoclock`, `cakephp/chronos`, `bag2/clock` and `arokettu/system-clock` read it on every `now()`. `lcobucci/clock`, `okvpn/clock-lts` and `orisai/clock` read it when the clock is constructed. `Symfony\Component\Clock\Clock` takes it from Symfony's global clock, which reads it once, when a Symfony clock is first used in the process. That is why `symfony/clock` is not in the dataset of the default-timezone test: the result there depends on which test ran first.
- **`nesbot/carbon` comes first.** Carbon 3 requires `symfony/clock`, so an application with Carbon 3 has both, and Carbon is only ever returned if it ranks above `symfony/clock`. After it come `symfony/clock`, `lcobucci/clock` and `beste/clock`, then the rest by monthly installs on Packagist when the package was created. `symfony/symfony` sits next to `symfony/clock`. A clock added after 1.0.0 goes last, whatever its installs: placed higher, it would change what an application that already has a lower-ranked clock gets from a minor release. 1.1.0 placed `bag2/clock` and `nexusphp/clock` by installs, above `arokettu/system-clock`, and 1.1.1 moved them to the end.
- **`nesbot/carbon` is built as `Carbon\FactoryImmutable`** and `symfony/clock` as **`Symfony\Component\Clock\Clock`, not `NativeClock`**. Both follow the time a test sets: `CarbonImmutable::setTestNow()` (on Carbon 3 also `Carbon::setTestNow()`, on Carbon 2 not), and the clock passed to `Clock::set()`. `NativeClock` exists from 6.2 and `Clock` from 6.3, which is why the range starts at `^6.3`. Two tests hold this.
- **The list is the widely installed clock libraries.** 68 packages declared `psr/clock-implementation` when the package was created. The 15 clock libraries here had more than 500 installs a month, and `symfony/symfony` joins them because it ships `symfony/clock`. Thirteen were in 1.0.0; `bag2/clock` and `nexusphp/clock`, about 1,000 installs a month each, followed in 1.1.0 and rank last. `aeon-php/calendar` needs an argument and is listed, not built. `tempest/clock` is here whatever its installs, with `tempest/framework`, which replaces it: Tempest requires two registries of this suite itself. Its `PsrClock` needs a Tempest clock, and the builder gives it `GenericClock`, the system clock. It was listed until 1.2.0 built it, last. Two more packages above that line have a clock that builds without arguments and were left out because they are not clock libraries: `cosmastech/statsd-client-adapter` and `phoneburner/pinch-core`.

What the ranges rest on. Each bound was checked by installing the release and loading its classes, on PHP 8.2 where the release installs there:

- `nesbot/carbon`: `FactoryImmutable` implements PSR-20 from 2.69.0; in 2.68 it does not.
- `symfony/clock` 6.2 has `NativeClock` and no `Clock`.
- `lcobucci/clock` 2.2 and `beste/clock` 2.2 implement PSR-20 only through `stella-maris/clock`, and only when a release of it that extends the PSR interface is installed. From 2.3 both always do.
- `cakephp/chronos` has `ClockFactory` from 3.1. `EventSauce\Clock\SystemClock` is a PSR-20 clock from 1.2. `Ergebnis\Clock\UtcClock` exists from 2.9; before that every clock of the package needs an argument. `wikimedia/timestamp` has its `Clock` from 5.0, `lendable/clock` implements PSR-20 from 2.2 and `orisai/clock` from 1.1.
- `bag2/clock` 0.1.0 requires a development version of `psr/clock`, and 1.0.0 is its first release on the published interface. Its `FixedClock` and `ProgressingFixedClock` are never built. `nexusphp/clock` has one release, 1.0.0.
- `arokettu/system-clock` 1.0 names its class `Arokettu\SystemClock\SystemClock` and 2.0 renamed it to `Arokettu\Clock\SystemClock`. A candidate maps to one class, so only `^2.0` is offered.
- `tempest/clock` has `PsrClock` from 1.0 (0.0.7 has none). `new PsrClock(new GenericClock())` was run at 1.0.0, 2.0.0, 3.0.0 and the newest release of each major, from the package and from `tempest/framework`; it builds its `DateTimeImmutable` from a timestamp, which is UTC. Releases 1 and 2 need PHP 8.4 and 3 needs 8.5. `aeon-php/calendar` has `Psr20CalendarAdapter` from 1.0.11 and does not require `psr/clock` itself.
- `okvpn/clock-lts` replaces `lcobucci/clock` and ships its classes, and `symfony/symfony` replaces `symfony/clock`. Composer reports a replaced package as installed, so with either of them the candidate of the replaced package matches first. Their own candidates make `Discover::clocks()` name the package that is really installed.
- Packagist advisories cover every `nesbot/carbon` release up to 3.15.1, and Composer does not install a release an advisory covers. The dev install therefore resolves Carbon to 3.15.2 or newer with the lowest versions too, and this suite never builds the `^2.69` term. It was checked by hand at 2.69.0, 2.73.0 and 3.0.0, and the `clock-ranges-carbon-2` cell of `integration-tests`, which turns that refusal off, installs Carbon 2.73 and builds it.
- `beste/clock` 4 needs PHP 8.3, `symfony/clock` 8 needs PHP 8.4, and the newest `lcobucci/clock` and `lendable/clock` releases need PHP 8.4, so the highest-versions job on PHP 8.2 stops below them and the jobs on newer PHP versions reach them.
- `lendable/clock` resolves to 2.2.0 with the lowest versions and to a 4.x release with the highest on every PHP version, so its `^3.0` term is never installed here. The `clock-ranges` scenario of `integration-tests` installs it, and `okvpn/clock-lts` next to it. The `symfony` 6, 7 and 8 cells there install `symfony/symfony`.

## Changing the candidate list

This is what nearly every change to this repo is.

1. Add or edit a `CandidateEntity::create(package:, version:, builder:)` call in `candidates()` (constructible with no configuration) or `refreshExtendedCandidates()` (needs configuration, builder returns null; these are what `allCandidates()` adds to `candidates()`). Position sets priority, and a new clock goes at the end of `candidates()`. Constraints are written `'^5.0 | ^6.0 | ^7.0'`.
2. Builders follow `static fn (string $class = '\Vendor\Class'): object => new $class()`. Three differ: `lcobucci/clock`, `okvpn/clock-lts` and `beste/clock` are built through a static factory (`$class::fromSystemTimezone()`, `$class::create()`), because their constructors need a timezone or are private. A static call on a class name held in a string returns `mixed` to the analysers, so these three builders declare `: mixed` instead of `: object` (`CandidateEntity::build()` rejects anything that is not an object). `tempest/clock` and `tempest/framework` name a second class, Tempest's system clock, and pass an instance of it to the constructor of the first.
3. Update the "Implementations" lists in `README.md` and add a `CHANGELOG.md` entry.
4. Update the expected package lists in the "priority order" and `allCandidates()` tests. If the package can be installed next to the others, also add it to `require-dev` with the same range (written with `||`, as `composer-normalize` wants) and to the `installed implementations` dataset.

## Conventions

Enforced by php-cs-fixer (`src/` and `tests/`) and rector (`src/`), so run `composer phpcs:fix` instead of formatting by hand: `declare(strict_types=1)`, `final` classes, Yoda comparisons, `! $x` spacing, static closures, trailing commas in multiline lists, and class members sorted alphabetically within their visibility group (a new method goes in alphabetical position, not at the end). Static closures are not enforced in `tests/`, where Pest binds each test closure to the test case. Psalm reports a method that overrides or implements another without `#[Override]`.

Commit subjects follow the other registries: `feat:`, `fix:`, `chore:`, `docs:`, `change:` and `release: X.Y.Z`. `CHANGELOG.md` follows Keep a Changelog and credits the contributor and PR. Releases are tagged `X.Y.Z` on `1.x`.
