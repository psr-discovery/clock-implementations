<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\{Semver, VersionParser};
use Lcobucci\Clock\SystemClock;
use Psr\Clock\ClockInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr20\Clocks;
use Symfony\Component\Clock\{Clock, MockClock};
use Tempest\Clock\{GenericClock, PsrClock};

require_once __DIR__ . '/../../../Fixtures/tempest.php';

beforeEach(function (): void {
    foreach ([Clocks::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons', 'snapshots'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

it('keeps the default candidates when prefer() is the first call', function (): void {
    Clocks::prefer('symfony/clock');

    $packages = array_keys(Clocks::candidates()->all());

    expect($packages[0] ?? null)->toBe('symfony/clock');
    expect($packages)->toContain('nesbot/carbon');
});

it('reports the instance passed to use() through using()', function (): void {
    $instance = mock(ClockInterface::class);
    Clocks::use($instance);

    expect(Clocks::using())->toBe($instance);
});

it('makes Discover::clock() return the instance passed to use()', function (): void {
    $instance = mock(ClockInterface::class);
    Clocks::use($instance);

    expect(Discover::clock())->toBe($instance);
});

it('keeps nesbot/carbon buildable in allCandidates()', function (): void {
    expect(Clocks::allCandidates()->get('nesbot/carbon'))->toBe(Clocks::candidates()->get('nesbot/carbon'));
});

it('leaves out the releases of a package that lack the PSR-20 class it names', function (string $package, string $without, string $with): void {
    $version = Clocks::allCandidates()->get($package)?->getVersion() ?? '';

    expect(Semver::satisfies($with, $version))->toBeTrue()
        ->and(Semver::satisfies($without, $version))->toBeFalse();
})->with([
    'aeon-php/calendar' => ['aeon-php/calendar', '1.0.9', '1.0.11'],
    'arokettu/system-clock' => ['arokettu/system-clock', '1.0.0', '2.0.0'],
    'bag2/clock' => ['bag2/clock', '0.1.0', '1.0.0'],
    'beste/clock' => ['beste/clock', '2.2.0', '2.3.0'],
    'cakephp/chronos' => ['cakephp/chronos', '3.0.4', '3.1.0'],
    'ergebnis/clock' => ['ergebnis/clock', '2.8.0', '2.9.0'],
    'eventsauce/clock' => ['eventsauce/clock', '1.1.0', '1.2.0'],
    'lcobucci/clock' => ['lcobucci/clock', '2.2.0', '2.3.0'],
    'lendable/clock' => ['lendable/clock', '2.1.0', '2.2.0'],
    'nesbot/carbon' => ['nesbot/carbon', '2.68.1', '2.69.0'],
    'orisai/clock' => ['orisai/clock', '1.0.0', '1.1.0'],
    'symfony/clock' => ['symfony/clock', '6.2.12', '6.3.0'],
    'symfony/symfony' => ['symfony/symfony', '6.2.14', '6.3.0'],
    'tempest/clock' => ['tempest/clock', '0.0.7', '1.0.0'],
    'wikimedia/timestamp' => ['wikimedia/timestamp', '4.2.0', '5.0.0'],
]);

it('adds to the list allCandidates() already returned', function (): void {
    $all = Clocks::allCandidates();

    Clocks::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));

    expect($all->has('vendor/custom'))->toBeTrue();
});

it('replaces the list allCandidates() already returned when set() is called', function (): void {
    $all = Clocks::allCandidates();

    Clocks::set(CandidatesCollection::create([
        'vendor/custom' => CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect($all->has('vendor/custom'))->toBeTrue();
    expect($all->has('nesbot/carbon'))->toBeFalse();
});

it('reorders the list allCandidates() already returned when prefer() is called', function (): void {
    $all = Clocks::allCandidates();

    Clocks::prefer('symfony/clock');

    expect(array_key_first($all->all()))->toBe('symfony/clock');
});

it('keeps the candidates that need configuration when set() is called', function (): void {
    $all = Clocks::allCandidates();

    Clocks::set(CandidatesCollection::create());

    expect($all->has('aeon-php/calendar'))->toBeTrue();
});

it('shares its singleton with Discover', function (): void {
    Clocks::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(ClockInterface::class)),
    ]));

    expect(Clocks::singleton())->toBe(Discover::clock(singleton: true));
});

it('keeps the instance passed to use() when its candidates change', function (): void {
    $instance = mock(ClockInterface::class);
    Clocks::use($instance);

    Clocks::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));
    Clocks::prefer('vendor/custom');
    Clocks::set(CandidatesCollection::create());

    expect(Clocks::using())->toBe($instance);
});

dataset('installed implementations', [
    'nesbot/carbon',
    'symfony/clock',
    'lcobucci/clock',
    'beste/clock',
    'sanmai/duoclock',
    'cakephp/chronos',
    'eventsauce/clock',
    'wikimedia/timestamp',
    'ergebnis/clock',
    'lendable/clock',
    'orisai/clock',
    'arokettu/system-clock',
    'bag2/clock',
]);

it('lists its candidates in priority order', function (): void {
    expect(array_keys(Clocks::candidates()->all()))->toBe([
        'nesbot/carbon',
        'symfony/clock',
        'symfony/symfony',
        'lcobucci/clock',
        'beste/clock',
        'sanmai/duoclock',
        'cakephp/chronos',
        'okvpn/clock-lts',
        'eventsauce/clock',
        'wikimedia/timestamp',
        'ergebnis/clock',
        'lendable/clock',
        'orisai/clock',
        'arokettu/system-clock',
        'bag2/clock',
        'nexusphp/clock',
        'tempest/clock',
        'tempest/framework',
    ]);
});

it('appends the candidates that need configuration in allCandidates()', function (): void {
    expect(array_keys(Clocks::allCandidates()->all()))->toBe([
        ...array_keys(Clocks::candidates()->all()),
        'aeon-php/calendar',
    ]);
});

it('gives every candidate a version constraint Composer can parse', function (): void {
    $parser = new VersionParser();

    foreach (Clocks::allCandidates()->all() as $candidate) {
        expect($parser->parseConstraints($candidate->getVersion()))->toBeInstanceOf(ConstraintInterface::class);
    }
});

it('discovers and builds each implementation installed for development', function (string $package): void {
    $candidate = Clocks::candidates()->get($package);

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    Clocks::prefer($package);

    expect($built)->toBeInstanceOf(ClockInterface::class)
        ->and(Discover::clock())->toBeInstanceOf($built::class);
})->with('installed implementations');

it('builds the class of the package each replaces for okvpn/clock-lts and symfony/symfony', function (): void {
    expect(Clocks::candidates()->get('okvpn/clock-lts')?->build())->toBeInstanceOf(SystemClock::class)
        ->and(Clocks::candidates()->get('symfony/symfony')?->build())->toBeInstanceOf(Clock::class);
});

it('builds the PSR-20 clock of Tempest around its system clock for tempest/clock and tempest/framework', function (string $package): void {
    $candidate = Clocks::candidates()->get($package);
    $built = $candidate?->build();

    expect($built)->toBeInstanceOf(PsrClock::class)
        ->and($built?->clock)->toBeInstanceOf(GenericClock::class)
        ->and($candidate?->getVersion())->toBe(Clocks::candidates()->get('tempest/clock')?->getVersion());
})->with(['tempest/clock', 'tempest/framework']);

it('builds a clock that tells the time in the default timezone of PHP', function (string $package): void {
    $default = date_default_timezone_get();
    date_default_timezone_set('Asia/Tokyo');

    try {
        $timezone = Clocks::candidates()->get($package)?->build()->now()->getTimezone()->getName();
    } finally {
        date_default_timezone_set($default);
    }

    expect($timezone)->toBe('Asia/Tokyo');
})->with([
    'nesbot/carbon',
    'lcobucci/clock',
    'beste/clock',
    'sanmai/duoclock',
    'cakephp/chronos',
    'orisai/clock',
    'arokettu/system-clock',
    'bag2/clock',
]);

it('builds a clock that tells the time in UTC whatever the default timezone of PHP is', function (string $package): void {
    $default = date_default_timezone_get();
    date_default_timezone_set('Asia/Tokyo');

    try {
        $offset = Clocks::candidates()->get($package)?->build()->now()->getOffset();
    } finally {
        date_default_timezone_set($default);
    }

    expect($offset)->toBe(0);
})->with([
    'eventsauce/clock',
    'wikimedia/timestamp',
    'ergebnis/clock',
    'lendable/clock',
]);

it('builds a nesbot/carbon clock that follows the test time of Carbon', function (): void {
    $clock = Clocks::candidates()->get('nesbot/carbon')?->build();
    CarbonImmutable::setTestNow('2001-02-03 04:05:06');

    try {
        $year = $clock?->now()->format('Y');
    } finally {
        CarbonImmutable::setTestNow();
    }

    expect($year)->toBe('2001');
});

it('builds a symfony/clock clock that follows the global clock of Symfony', function (): void {
    $clock = Clocks::candidates()->get('symfony/clock')?->build();
    $global = Clock::get();
    Clock::set(new MockClock('2001-02-03 04:05:06'));

    try {
        $year = $clock?->now()->format('Y');
    } finally {
        Clock::set($global);
    }

    expect($year)->toBe('2001');
});

it('returns the same candidates collection on every call', function (): void {
    expect(Clocks::candidates())->toBe(Clocks::candidates())
        ->and(Clocks::allCandidates())->toBe(Clocks::allCandidates());
});

it('discovers a candidate passed to add() once it is preferred', function (): void {
    $instance = mock(ClockInterface::class);
    Clocks::add(CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance));
    Clocks::prefer('pestphp/pest');

    expect(Clocks::discover())->toBe($instance);
});

it('discovers only from the candidates passed to set()', function (): void {
    $instance = mock(ClockInterface::class);
    Clocks::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance),
    ]));

    expect(Clocks::discover())->toBe($instance);
});

it('discovers nothing when no candidate is installed', function (): void {
    Clocks::set(CandidatesCollection::create([
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect(Clocks::discover())->toBeNull()
        ->and(Clocks::singleton())->toBeNull();
});

it('builds a new instance on every discover() call', function (): void {
    Clocks::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(ClockInterface::class)),
    ]));

    expect(Clocks::discover())->toBeInstanceOf(ClockInterface::class)->not->toBe(Clocks::discover());
});

it('returns one instance from singleton()', function (): void {
    Clocks::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(ClockInterface::class)),
    ]));

    expect(Clocks::singleton())->toBeInstanceOf(ClockInterface::class)->toBe(Clocks::singleton());
});

it('returns the instance passed to use() from discover() and singleton()', function (): void {
    $instance = mock(ClockInterface::class);
    Clocks::use($instance);

    expect(Clocks::discover())->toBe($instance)
        ->and(Clocks::singleton())->toBe($instance);
});

it('returns to discovery when use() is given null', function (): void {
    $discovered = mock(ClockInterface::class);
    Clocks::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $discovered),
    ]));
    Clocks::use(mock(ClockInterface::class));
    Clocks::use(null);

    expect(Clocks::using())->toBeNull()
        ->and(Clocks::discover())->toBe($discovered);
});

it('lists the installed candidates through discoveries()', function (): void {
    Clocks::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => new stdClass()),
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    $packages = array_map(static fn (CandidateEntity $candidate): string => $candidate->getPackage(), Clocks::discoveries());

    expect($packages)->toContain('pestphp/pest')->not->toContain('vendor/missing');
});
