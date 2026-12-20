<?php

declare(strict_types=1);

namespace AiNostra\PartialDate;

use AiNostra\PartialDate\Casts\AsPartialDate;
use AiNostra\PartialDate\Exceptions\InvalidPartialDate;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\Castable;
use JsonSerializable;
use Stringable;

/**
 * A calendar date known to year, month or day precision: "1985", "1985-03" or "1985-03-12".
 *
 * The string form follows EDTF (ISO 8601-2) level 0, plus the level 1 qualifiers for the
 * whole date: "?" uncertain, "~" approximate, "%" both. A partial date covers a range of
 * days, from earliest() to latest(); comparisons say whether a relation holds for every
 * day in that range ("definitely") or for at least one ("possibly").
 *
 * Dates are calendar days with no time zone. A DateTimeInterface is read as the calendar
 * day it shows in its own time zone.
 */
final readonly class PartialDate implements Castable, JsonSerializable, Stringable
{
    private const string PATTERN = '/^(\d{4})(?:-(\d{2})(?:-(\d{2}))?)?([?~%])?$/';

    private function __construct(
        public int $year,
        public ?int $month,
        public ?int $day,
        public bool $uncertain,
        public bool $approximate,
    ) {}

    public static function of(
        int $year,
        ?int $month = null,
        ?int $day = null,
        bool $uncertain = false,
        bool $approximate = false,
    ): self {
        if ($day !== null && $month === null) {
            throw InvalidPartialDate::dayWithoutMonth();
        }

        $valid = $year >= 1 && $year <= 9999
            && ($month === null || ($month >= 1 && $month <= 12))
            && ($day === null || checkdate($month, $day, $year));

        if (! $valid) {
            throw InvalidPartialDate::outOfRange($year, $month, $day);
        }

        return new self($year, $month, $day, $uncertain, $approximate);
    }

    public static function parse(string $value): self
    {
        if (preg_match(self::PATTERN, trim($value), $m, PREG_UNMATCHED_AS_NULL) !== 1) {
            throw InvalidPartialDate::format($value);
        }

        $qualifier = $m[4] ?? null;

        return self::of(
            year: (int) $m[1],
            month: isset($m[2]) ? (int) $m[2] : null,
            day: isset($m[3]) ? (int) $m[3] : null,
            uncertain: $qualifier === '?' || $qualifier === '%',
            approximate: $qualifier === '~' || $qualifier === '%',
        );
    }

    public static function tryParse(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        try {
            return self::parse($value);
        } catch (InvalidPartialDate) {
            return null;
        }
    }

    /**
     * A fully known date, taken from the calendar day $date shows in its own time zone.
     */
    public static function fromDate(DateTimeInterface $date): self
    {
        return self::of((int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j'));
    }

    public function precision(): Precision
    {
        return match (true) {
            $this->day !== null => Precision::Day,
            $this->month !== null => Precision::Month,
            default => Precision::Year,
        };
    }

    public function isComplete(): bool
    {
        return $this->day !== null;
    }

    public function isQualified(): bool
    {
        return $this->uncertain || $this->approximate;
    }

    /**
     * The same date without the ?, ~ or % qualifier.
     */
    public function withoutQualifiers(): self
    {
        return new self($this->year, $this->month, $this->day, false, false);
    }

    /**
     * First day the date can be, at midnight in the application time zone.
     */
    public function earliest(): CarbonImmutable
    {
        return self::toCarbon($this->earliestKey());
    }

    /**
     * Last day the date can be, at midnight in the application time zone.
     */
    public function latest(): CarbonImmutable
    {
        return self::toCarbon($this->latestKey());
    }

    /** Every day this date can be falls before every day $other can be. */
    public function isDefinitelyBefore(self|DateTimeInterface $other): bool
    {
        return $this->latestKey() < self::bounds($other)[0];
    }

    /** Some day this date can be falls before some day $other can be. */
    public function isPossiblyBefore(self|DateTimeInterface $other): bool
    {
        return $this->earliestKey() < self::bounds($other)[1];
    }

    /** Every day this date can be falls after every day $other can be. */
    public function isDefinitelyAfter(self|DateTimeInterface $other): bool
    {
        return $this->earliestKey() > self::bounds($other)[1];
    }

    /** Some day this date can be falls after some day $other can be. */
    public function isPossiblyAfter(self|DateTimeInterface $other): bool
    {
        return $this->latestKey() > self::bounds($other)[0];
    }

    /** The two dates can be the same day: their ranges share at least one day. */
    public function overlaps(self|DateTimeInterface $other): bool
    {
        [$otherEarliest, $otherLatest] = self::bounds($other);

        return $this->earliestKey() <= $otherLatest && $otherEarliest <= $this->latestKey();
    }

    /** Every day $other can be lies within this date's range: "1985" contains "1985-03". */
    public function contains(self|DateTimeInterface $other): bool
    {
        [$otherEarliest, $otherLatest] = self::bounds($other);

        return $this->earliestKey() <= $otherEarliest && $otherLatest <= $this->latestKey();
    }

    /** Same year, month, day and qualifiers. */
    public function equals(self $other): bool
    {
        return $this->toString() === $other->toString();
    }

    /**
     * Ordering for sorting: by earliest day, then by latest day. Returns -1, 0 or 1.
     */
    public function compareTo(self $other): int
    {
        return [$this->earliestKey(), $this->latestKey()] <=> [$other->earliestKey(), $other->latestKey()];
    }

    /**
     * Age in full years on $on (default: today), treating this date as a birth date.
     * A birthday on 29 February is reached on 1 March in common years.
     *
     * @throws InvalidPartialDate when $on is definitely before this date
     */
    public function ageOn(self|DateTimeInterface|null $on = null): AgeRange
    {
        $on ??= CarbonImmutable::today();
        [$onEarliest, $onLatest] = self::bounds($on);

        $max = self::fullYears($this->earliestKey(), $onLatest);

        if ($max < 0) {
            $reference = $on instanceof self ? $on->toString() : $on->format('Y-m-d');

            throw InvalidPartialDate::referenceBeforeDate($this->toString(), $reference);
        }

        return new AgeRange(max(0, self::fullYears($this->latestKey(), $onEarliest)), $max);
    }

    public function toString(): string
    {
        $value = sprintf('%04d', $this->year);

        if ($this->month !== null) {
            $value .= sprintf('-%02d', $this->month);
        }

        if ($this->day !== null) {
            $value .= sprintf('-%02d', $this->day);
        }

        return $value.match (true) {
            $this->uncertain && $this->approximate => '%',
            $this->uncertain => '?',
            $this->approximate => '~',
            default => '',
        };
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function jsonSerialize(): string
    {
        return $this->toString();
    }

    /**
     * Lets a model declare `'born_on' => PartialDate::class` in its casts.
     *
     * @param  array<int, string>  $arguments
     */
    public static function castUsing(array $arguments): AsPartialDate
    {
        return new AsPartialDate(...$arguments);
    }

    private function earliestKey(): int
    {
        return self::key($this->year, $this->month ?? 1, $this->day ?? 1);
    }

    private function latestKey(): int
    {
        $month = $this->month ?? 12;

        return self::key($this->year, $month, $this->day ?? self::daysInMonth($this->year, $month));
    }

    /**
     * @return array{0: int, 1: int} earliest and latest day as YYYYMMDD integers
     */
    private static function bounds(self|DateTimeInterface $value): array
    {
        if ($value instanceof self) {
            return [$value->earliestKey(), $value->latestKey()];
        }

        $key = (int) $value->format('Ymd');

        return [$key, $key];
    }

    private static function key(int $year, int $month, int $day): int
    {
        return $year * 10000 + $month * 100 + $day;
    }

    /** Full years from day $from to day $to, both YYYYMMDD integers. Negative when $to is earlier. */
    private static function fullYears(int $from, int $to): int
    {
        $years = intdiv($to, 10000) - intdiv($from, 10000);

        return $to % 10000 < $from % 10000 ? $years - 1 : $years;
    }

    private static function daysInMonth(int $year, int $month): int
    {
        return (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))->format('t');
    }

    private static function toCarbon(int $key): CarbonImmutable
    {
        return CarbonImmutable::createMidnightDate(intdiv($key, 10000), intdiv($key % 10000, 100), $key % 100);
    }
}
