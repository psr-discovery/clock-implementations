# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-13

### Added

-   First release. `Discover::clock()` and `Discover::clocks()` discover [PSR-20 Clock](https://www.php-fig.org/psr/psr-20/) implementations. They need `psr-discovery/discovery` 1.6 or later.
-   The system clocks of 14 packages are instantiated automatically: `nesbot/carbon` first, then `symfony/clock`, `lcobucci/clock`, `beste/clock` and ten more. `Discover::clocks()` also lists `tempest/clock` and `aeon-php/calendar`, whose PSR-20 classes need an argument. A frozen or mock clock is never instantiated.
