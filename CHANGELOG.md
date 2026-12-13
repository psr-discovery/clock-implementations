# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-12-13

### Added

-   `tempest/framework` is recognised at `^1.0 | ^2.0 | ^3.0`. It replaces `tempest/clock`, and `Discover::clocks()` now names the package that is installed.

### Changed

-   `tempest/clock` is instantiated automatically. `Discover::clock()` returns `Tempest\Clock\PsrClock` around Tempest's system clock, in UTC; until now `Discover::clocks()` listed the package and nothing was built. It ranks last, so an application that already gets a clock keeps it.

## [1.1.1] - 2026-12-13

### Fixed

-   `bag2/clock` and `nexusphp/clock` rank last, below `arokettu/system-clock`. 1.1.0 placed them above it, so an application with `arokettu/system-clock` and one of the two got a different clock from `Discover::clock()` than it did with 1.0.0.

## [1.1.0] - 2026-12-13

### Added

-   `bag2/clock` and `nexusphp/clock` are instantiated automatically. `bag2/clock` returns PHP's default timezone and `nexusphp/clock` returns UTC. They rank below every clock 1.0.0 built except `arokettu/system-clock`.

## [1.0.0] - 2026-12-13

### Added

-   First release. `Discover::clock()` and `Discover::clocks()` discover [PSR-20 Clock](https://www.php-fig.org/psr/psr-20/) implementations. They need `psr-discovery/discovery` 1.6 or later.
-   The system clocks of 14 packages are instantiated automatically: `nesbot/carbon` first, then `symfony/clock`, `lcobucci/clock`, `beste/clock` and ten more. `Discover::clocks()` also lists `tempest/clock` and `aeon-php/calendar`, whose PSR-20 classes need an argument. A frozen or mock clock is never instantiated.
