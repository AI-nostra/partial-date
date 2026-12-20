<?php

declare(strict_types=1);

namespace AiNostra\PartialDate;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

final class PartialDateServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Validator::extend(
            'partial_date',
            static fn (string $attribute, mixed $value): bool => is_string($value) && PartialDate::tryParse($value) !== null,
            'The :attribute must be a date written as YYYY, YYYY-MM or YYYY-MM-DD.',
        );
    }
}
