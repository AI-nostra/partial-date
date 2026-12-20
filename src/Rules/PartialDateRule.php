<?php

declare(strict_types=1);

namespace AiNostra\PartialDate\Rules;

use AiNostra\PartialDate\PartialDate;
use AiNostra\PartialDate\Precision;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates a partial date string: "1985", "1985-03", "1985-03-12", with optional ?, ~ or %.
 *
 *     'born_on' => ['required', PartialDateRule::make()->atLeast(Precision::Month)->notInFuture()],
 *
 * The plain string rule 'partial_date' is also registered.
 */
final class PartialDateRule implements ValidationRule
{
    private Precision $minimumPrecision = Precision::Year;

    private bool $allowQualifiers = true;

    private bool $notInFuture = false;

    public static function make(): self
    {
        return new self;
    }

    /** Require at least this much of the date to be known. */
    public function atLeast(Precision $precision): self
    {
        $this->minimumPrecision = $precision;

        return $this;
    }

    /** Reject the ?, ~ and % qualifiers. */
    public function withoutQualifiers(): self
    {
        $this->allowQualifiers = false;

        return $this;
    }

    /** Reject dates that are definitely after today ("2026" is still allowed during 2026). */
    public function notInFuture(): self
    {
        $this->notInFuture = true;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $date = is_string($value) ? PartialDate::tryParse($value) : null;

        if ($date === null) {
            $fail('The :attribute must be a date written as YYYY, YYYY-MM or YYYY-MM-DD.');

            return;
        }

        if (! $date->precision()->isAtLeast($this->minimumPrecision)) {
            $fail(match ($this->minimumPrecision) {
                Precision::Day => 'The :attribute must include the year, month and day.',
                default => 'The :attribute must include at least the year and month.',
            });

            return;
        }

        if (! $this->allowQualifiers && $date->isQualified()) {
            $fail('The :attribute cannot be marked as uncertain or approximate.');

            return;
        }

        if ($this->notInFuture && $date->isDefinitelyAfter(CarbonImmutable::today())) {
            $fail('The :attribute cannot be in the future.');
        }
    }
}
