<?php

declare(strict_types=1);

namespace AiNostra\PartialDate;

/**
 * How much of a date is known.
 */
enum Precision: string
{
    case Year = 'year';
    case Month = 'month';
    case Day = 'day';

    /**
     * Higher is more precise: Year (1) < Month (2) < Day (3).
     */
    public function rank(): int
    {
        return match ($this) {
            self::Year => 1,
            self::Month => 2,
            self::Day => 3,
        };
    }

    public function isAtLeast(self $other): bool
    {
        return $this->rank() >= $other->rank();
    }
}
