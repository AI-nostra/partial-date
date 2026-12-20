<?php

declare(strict_types=1);

namespace AiNostra\PartialDate;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An age in full years that is only known within bounds, because the birth date
 * (or the reference date) is a partial date. Born "1985", on 2026-06-01: 40–41.
 */
final readonly class AgeRange implements JsonSerializable, Stringable
{
    public function __construct(
        public int $min,
        public int $max,
    ) {
        if ($min < 0 || $max < $min) {
            throw new InvalidArgumentException(sprintf('Invalid age range %d–%d.', $min, $max));
        }
    }

    public function isExact(): bool
    {
        return $this->min === $this->max;
    }

    public function contains(int $age): bool
    {
        return $age >= $this->min && $age <= $this->max;
    }

    /**
     * True only when every possible age is at least $age (e.g. certainly an adult).
     */
    public function isDefinitelyAtLeast(int $age): bool
    {
        return $this->min >= $age;
    }

    /**
     * True when some possible age is at least $age.
     */
    public function isPossiblyAtLeast(int $age): bool
    {
        return $this->max >= $age;
    }

    public function isDefinitelyUnder(int $age): bool
    {
        return $this->max < $age;
    }

    public function toString(): string
    {
        return $this->isExact()
            ? (string) $this->min
            : sprintf('%d–%d', $this->min, $this->max);
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    /**
     * @return array{min: int, max: int}
     */
    public function jsonSerialize(): array
    {
        return ['min' => $this->min, 'max' => $this->max];
    }
}
