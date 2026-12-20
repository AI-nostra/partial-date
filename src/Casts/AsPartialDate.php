<?php

declare(strict_types=1);

namespace AiNostra\PartialDate\Casts;

use AiNostra\PartialDate\PartialDate;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Stores a PartialDate in a string column as its EDTF form ("1985-03", "1985?").
 *
 * Optionally also writes the earliest and latest possible day to two DATE columns,
 * so range queries can use an index:
 *
 *     protected function casts(): array
 *     {
 *         return [
 *             'born_on' => AsPartialDate::class.':born_on_from,born_on_to',
 *         ];
 *     }
 *
 *     Person::where('born_on_to', '<', '2008-01-01');   // definitely born before 2008
 *     Person::where('born_on_from', '<', '2008-01-01'); // possibly born before 2008
 *
 * @implements CastsAttributes<PartialDate, PartialDate|DateTimeInterface|string|null>
 */
final readonly class AsPartialDate implements CastsAttributes
{
    public function __construct(
        private ?string $earliestColumn = null,
        private ?string $latestColumn = null,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?PartialDate
    {
        return match (true) {
            $value === null => null,
            $value instanceof PartialDate => $value,
            is_string($value) => PartialDate::parse($value),
            default => throw new InvalidArgumentException(sprintf('Cannot read [%s] as a partial date.', $key)),
        };
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, string|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        $date = match (true) {
            $value === null => null,
            $value instanceof PartialDate => $value,
            $value instanceof DateTimeInterface => PartialDate::fromDate($value),
            default => PartialDate::parse($value),
        };

        $stored = [$key => $date?->toString()];

        if ($this->earliestColumn !== null) {
            $stored[$this->earliestColumn] = $date?->earliest()->toDateString();
        }

        if ($this->latestColumn !== null) {
            $stored[$this->latestColumn] = $date?->latest()->toDateString();
        }

        return $stored;
    }
}
