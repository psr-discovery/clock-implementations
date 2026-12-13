**Lightweight library that discovers available [PSR-20 Clock](https://www.php-fig.org/psr/psr-20/) implementations by searching for a list of well-known packages that implement the relevant interface, and returns an instance of the first one that is found.**

![coverage](https://raw.githubusercontent.com/psr-discovery/clock-implementations/coverlint/coverage.svg)

This package is part of the [PSR Discovery](https://github.com/psr-discovery) utility suite, which also supports [PSR-18 HTTP Clients](https://github.com/psr-discovery/http-client-implementations), [PSR-17 HTTP Factories](https://github.com/psr-discovery/http-factory-implementations), [PSR-16 Simple Caches](https://github.com/psr-discovery/simple-cache-implementations), [PSR-14 Event Dispatchers](https://github.com/psr-discovery/event-dispatcher-implementations), [PSR-11 Containers](https://github.com/psr-discovery/container-implementations), [PSR-6 Caches](https://github.com/psr-discovery/cache-implementations) and [PSR-3 Logs](https://github.com/psr-discovery/log-implementations).

This is largely intended for inclusion in libraries like SDKs that wish to support PSR-20 Clocks without requiring hard dependencies on specific implementations or demanding extra configuration by users.

-   [Requirements](#requirements)
-   [Implementations](#implementations)
-   [Installation](#installation)
-   [Usage](#usage)
-   [Timezones](#timezones)
-   [Test Clocks](#test-clocks)
-   [Handling Failures](#handling-failures)
-   [Singletons](#singletons)
-   [Mocking Priority](#mocking-priority)
-   [Preferring an Implementation](#preferring-an-implementation)
-   [Using a Specific Implementation](#using-a-specific-implementation)

## Requirements

-   PHP 8.2+
-   Composer 2.0+

Successful discovery requires the presence of a compatible implementation in the host application. This library does not install any implementations for you.

## Implementations

The following `psr/clock-implementation` implementations are discovered and instantiated automatically:

-   [arokettu/system-clock](https://github.com/arokettu/php-system-clock) ^2.0
-   [bag2/clock](https://github.com/bag2php/clock) ^1.0
-   [beste/clock](https://github.com/beste/clock) ^2.3 | ^3.0 | ^4.0
-   [cakephp/chronos](https://github.com/cakephp/chronos) ^3.1
-   [ergebnis/clock](https://github.com/ergebnis/clock) ^2.9
-   [eventsauce/clock](https://github.com/EventSaucePHP/Clock) ^1.2
-   [lcobucci/clock](https://github.com/lcobucci/clock) ^2.3 | ^3.0
-   [lendable/clock](https://github.com/Lendable/clock) ^2.2 | ^3.0 | ^4.0
-   [nesbot/carbon](https://github.com/CarbonPHP/carbon) ^2.69 | ^3.0
-   [nexusphp/clock](https://github.com/NexusPHP/clock) ^1.0
-   [okvpn/clock-lts](https://github.com/okvpn/clock-lts) ^1.0
-   [orisai/clock](https://github.com/orisai/clock) ^1.1
-   [sanmai/duoclock](https://github.com/sanmai/DuoClock) ^0.1
-   [symfony/clock](https://github.com/symfony/clock) ^6.3 | ^7.0 | ^8.0
-   [symfony/symfony](https://github.com/symfony/symfony) ^6.3 | ^7.0 | ^8.0
-   [tempest/clock](https://github.com/tempestphp/tempest-clock) ^1.0 | ^2.0 | ^3.0
-   [tempest/framework](https://github.com/tempestphp/tempest-framework) ^1.0 | ^2.0 | ^3.0
-   [wikimedia/timestamp](https://github.com/wikimedia/mediawiki-libs-Timestamp) ^5.0

The following implementations can be discovered, but require manual instantiation due to their configuration requirements:

-   [aeon-php/calendar](https://github.com/aeon-php/calendar) ^1.0.11

If [a particular implementation](https://packagist.org/providers/psr/clock-implementation) is missing that you'd like to see, please open a pull request adding support.

## Installation

```bash
composer require psr-discovery/clock-implementations
```

## Usage

```php
use PsrDiscovery\Discover;

// Return an instance of the first discovered PSR-20 Clock implementation, or null.
$clock = Discover::clock();

if ($clock !== null) {
    $now = $clock->now();
}
```

Only a clock that tells the current time is instantiated. A frozen, mock or offset clock is never returned, unless the application passes one to [`use()`](#using-a-specific-implementation).

When several of these packages are installed, `nesbot/carbon` is used first, then `symfony/clock`, `lcobucci/clock` and `beste/clock`. Carbon 3 requires `symfony/clock`, so an application with Carbon 3 has both and gets Carbon's clock. See [Preferring an Implementation](#preferring-an-implementation) to change that.

You can also use `Discover::clocks()` to retrieve an array with all discovered implementations. This is useful if you want to support implementations that can't be instantiated without configuration.

```php
use PsrDiscovery\Discover;

$clocks = Discover::clocks();

foreach ($clocks as $clock) {
    echo sprintf('Discovered %s (supports %s)', $clock->getPackage(), $clock->getVersion());
}
```

## Timezones

PSR-20 does not say which timezone `now()` returns, and the supported clocks differ:

-   `ergebnis/clock`, `eventsauce/clock`, `lendable/clock`, `nexusphp/clock`, `tempest/clock` and `wikimedia/timestamp` always return UTC.
-   The others return PHP's default timezone. `lcobucci/clock`, `okvpn/clock-lts` and `orisai/clock` read it when the clock is created, and `symfony/clock` reads it when a Symfony clock is first used in the process, so a later `date_default_timezone_set()` does not reach them.

Set the timezone yourself where it matters:

```php
use PsrDiscovery\Discover;

$now = Discover::clock()?->now()->setTimezone(new DateTimeZone('UTC'));
```

## Test Clocks

Two of the clocks follow the time a test has set in their own library:

-   `nesbot/carbon` is instantiated as `Carbon\FactoryImmutable`, which returns the time set with `CarbonImmutable::setTestNow()`. Carbon 3 shares that time with `Carbon::setTestNow()`; Carbon 2 does not.
-   `symfony/clock` is instantiated as `Symfony\Component\Clock\Clock`, which returns the time of the clock passed to `Clock::set()`, such as a `MockClock`.

With any other clock, pass a clock of your own to [`use()`](#using-a-specific-implementation) to set the time in a test.

## Handling Failures

If the library is unable to discover a suitable PSR-20 implementation, the `Discover::clock()` discovery method will simply return `null`. This allows you to handle the failure gracefully, for example by falling back to a default implementation.

Example:

```php
use PsrDiscovery\Discover;

$clock = Discover::clock();

if ($clock === null) {
    // No suitable Clock implementation was discovered.
    // Fall back to a default implementation.
    $clock = new DefaultClock();
}
```

## Singletons

By default, the `Discover::clock()` method will always return a new instance of the discovered implementation. If you wish to use a singleton instance instead, simply pass `true` to the `$singleton` parameter of the discovery method.

Example:

```php
use PsrDiscovery\Discover;

// $clock1 !== $clock2 (default)
$clock1 = Discover::clock();
$clock2 = Discover::clock();

// $clock1 === $clock2
$clock1 = Discover::clock(singleton: true);
$clock2 = Discover::clock(singleton: true);
```

## Mocking Priority

This library will give priority to searching for a known, available mocking library before searching for a real implementation. This is to allow for easier testing of code that uses this library.

The expectation is that these mocking libraries will always be installed as development dependencies, and therefore if they are available, they are intended to be used.

No PSR-20 mocking library is supported yet. Support for one from [psr-mock](https://github.com/psr-mock) is planned.

## Preferring an Implementation

If you wish to prefer a specific implementation over others, you can `prefer()` it by package name:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr20\Clocks;

// Prefer a specific implementation of PSR-20 over others.
Clocks::prefer('symfony/clock');

// Return an instance of Symfony\Component\Clock\Clock,
// or the next available from the list of candidates,
// Returns null if none are discovered.
$clock = Discover::clock();
```

This will cause the `clock()` method to return the preferred implementation if it is available, otherwise, it will fall back to the default behavior.

Note that assigning a preferred implementation will give it priority over the default preference of mocking libraries.

## Using a Specific Implementation

If you wish to skip discovery and supply the implementation yourself, pass an instance to `use()`:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr20\Clocks;

// Use this instance instead of discovering one.
Clocks::use(new \Symfony\Component\Clock\MockClock('2026-01-01 00:00:00'));

// Returns the instance passed to use().
$clock = Discover::clock();

// Pass null to return to normal discovery.
Clocks::use(null);
```

The `clock()` method returns that same instance on every call, with or without `singleton: true`, until you pass `null` to `use()`. `Clocks::using()` returns the instance currently in use, or `null`.

---

This library is not produced or endorsed by, or otherwise affiliated with, the PHP-FIG.
