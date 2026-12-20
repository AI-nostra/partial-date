<?php

declare(strict_types=1);

namespace AiNostra\PartialDate\Exceptions;

use InvalidArgumentException;

final class InvalidPartialDate extends InvalidArgumentException
{
    public static function format(string $value): self
    {
        return new self(sprintf(
            'Invalid partial date "%s". Expected YYYY, YYYY-MM or YYYY-MM-DD, optionally followed by ?, ~ or %%.',
            $value,
        ));
    }

    public static function outOfRange(int $year, ?int $month, ?int $day): self
    {
        return new self(sprintf(
            'Invalid partial date: year %d, month %s, day %s.',
            $year,
            $month === null ? 'unknown' : (string) $month,
            $day === null ? 'unknown' : (string) $day,
        ));
    }

    public static function dayWithoutMonth(): self
    {
        return new self('A partial date cannot have a day without a month.');
    }

    public static function referenceBeforeDate(string $date, string $reference): self
    {
        return new self(sprintf('The reference date %s is before %s.', $reference, $date));
    }
}
