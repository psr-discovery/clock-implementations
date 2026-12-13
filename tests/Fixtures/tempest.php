<?php

declare(strict_types=1);

namespace Tempest\Clock;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

final class GenericClock
{
}

final class PsrClock implements ClockInterface
{
    public function __construct(
        public readonly GenericClock $clock,
    ) {
    }

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
