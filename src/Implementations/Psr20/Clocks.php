<?php

declare(strict_types=1);

namespace PsrDiscovery\Implementations\Psr20;

use Override;
use Psr\Clock\ClockInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Contracts\Implementations\Psr20\ClocksContract;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Implementation;

final class Clocks extends Implementation implements ClocksContract
{
    private static ?CandidatesCollection $candidates = null;

    private static ?CandidatesCollection $extendedCandidates = null;

    private static ?ClockInterface $using = null;

    #[Override]
    public static function add(CandidateEntity $candidate): void
    {
        parent::add($candidate);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function allCandidates(): CandidatesCollection
    {
        if (self::$extendedCandidates instanceof CandidatesCollection) {
            return self::$extendedCandidates;
        }

        $extendedCandidates = CandidatesCollection::create();
        self::$extendedCandidates = $extendedCandidates;
        self::refreshExtendedCandidates();

        return $extendedCandidates;
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function candidates(): CandidatesCollection
    {
        if (self::$candidates instanceof CandidatesCollection) {
            return self::$candidates;
        }

        self::$candidates = CandidatesCollection::create();

        // psr-mock/clock-implementation is not published yet. Its candidate goes here, ahead of the others, when it is.

        self::$candidates->add(CandidateEntity::create(
            package: 'nesbot/carbon',
            version: '^2.69 | ^3.0',
            builder: static fn (string $class = '\Carbon\FactoryImmutable'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'symfony/clock',
            version: '^6.3 | ^7.0 | ^8.0',
            builder: static fn (string $class = '\Symfony\Component\Clock\Clock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'symfony/symfony',
            version: '^6.3 | ^7.0 | ^8.0',
            builder: static fn (string $class = '\Symfony\Component\Clock\Clock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'lcobucci/clock',
            version: '^2.3 | ^3.0',
            builder: static fn (string $class = '\Lcobucci\Clock\SystemClock'): mixed => $class::fromSystemTimezone(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'beste/clock',
            version: '^2.3 | ^3.0 | ^4.0',
            builder: static fn (string $class = '\Beste\Clock\SystemClock'): mixed => $class::create(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'sanmai/duoclock',
            version: '^0.1',
            builder: static fn (string $class = '\DuoClock\DuoClock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'cakephp/chronos',
            version: '^3.1',
            builder: static fn (string $class = '\Cake\Chronos\ClockFactory'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'okvpn/clock-lts',
            version: '^1.0',
            builder: static fn (string $class = '\Lcobucci\Clock\SystemClock'): mixed => $class::fromSystemTimezone(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'eventsauce/clock',
            version: '^1.2',
            builder: static fn (string $class = '\EventSauce\Clock\SystemClock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'wikimedia/timestamp',
            version: '^5.0',
            builder: static fn (string $class = '\Wikimedia\Timestamp\Clock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'ergebnis/clock',
            version: '^2.9',
            builder: static fn (string $class = '\Ergebnis\Clock\UtcClock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'lendable/clock',
            version: '^2.2 | ^3.0 | ^4.0',
            builder: static fn (string $class = '\Lendable\Clock\SystemClock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'orisai/clock',
            version: '^1.1',
            builder: static fn (string $class = '\Orisai\Clock\SystemClock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'arokettu/system-clock',
            version: '^2.0',
            builder: static fn (string $class = '\Arokettu\Clock\SystemClock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'bag2/clock',
            version: '^1.0',
            builder: static fn (string $class = '\Bag2\Clock\StandardClock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'nexusphp/clock',
            version: '^1.0',
            builder: static fn (string $class = '\Nexus\Clock\SystemClock'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'tempest/clock',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (string $class = '\Tempest\Clock\PsrClock', string $clock = '\Tempest\Clock\GenericClock'): object => new $class(new $clock()),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'tempest/framework',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (string $class = '\Tempest\Clock\PsrClock', string $clock = '\Tempest\Clock\GenericClock'): object => new $class(new $clock()),
        ));

        return self::$candidates;
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function discover(): ?ClockInterface
    {
        if (self::$using instanceof ClockInterface) {
            return self::$using;
        }

        return Discover::clock();
    }

    #[Override]
    public static function discoveries(): array
    {
        return Discover::clocks();
    }

    #[Override]
    public static function prefer(string $package): void
    {
        parent::prefer($package);
        self::refreshExtendedCandidates();
    }

    #[Override]
    public static function set(CandidatesCollection $candidates): void
    {
        self::$candidates ??= CandidatesCollection::create();
        parent::set($candidates);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function singleton(): ?ClockInterface
    {
        if (self::$using instanceof ClockInterface) {
            return self::$using;
        }

        return Discover::clock(singleton: true);
    }

    #[Override]
    public static function use(?ClockInterface $instance): void
    {
        self::$using = $instance;
    }

    #[Override]
    public static function using(): ?ClockInterface
    {
        return self::$using;
    }

    private static function refreshExtendedCandidates(): void
    {
        $extendedCandidates = self::$extendedCandidates;

        if (! $extendedCandidates instanceof CandidatesCollection) {
            return;
        }

        $extendedCandidates->set(self::candidates());

        $extendedCandidates->add(CandidateEntity::create(
            package: 'aeon-php/calendar',
            version: '^1.0.11',
            builder: static fn (): null => null,
        ));
    }
}
