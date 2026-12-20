<?php

declare(strict_types=1);

namespace AiNostra\PartialDate;

use AiNostra\PartialDate\Casts\AsPartialDate;
use Illuminate\Database\Schema\Blueprint;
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

        $this->registerBlueprintMacros();
    }

    private function registerBlueprintMacros(): void
    {
        /*
         * $table->partialDate('born_on');                  // born_on + born_on_earliest + born_on_latest
         * $table->partialDate('born_on', bounds: false);   // born_on only
         * $table->partialDate('died_on', nullable: true);
         */
        Blueprint::macro('partialDate', function (string $column, bool $bounds = true, bool $nullable = false): void {
            /** @var Blueprint $this */
            $this->string($column, 16)->nullable($nullable);

            if ($bounds) {
                $earliest = $column.AsPartialDate::EARLIEST_SUFFIX;
                $latest = $column.AsPartialDate::LATEST_SUFFIX;

                $this->date($earliest)->nullable($nullable);
                $this->date($latest)->nullable($nullable);
                $this->index([$earliest, $latest]);
            }
        });

        Blueprint::macro('dropPartialDate', function (string $column, bool $bounds = true): void {
            /** @var Blueprint $this */
            if ($bounds) {
                $earliest = $column.AsPartialDate::EARLIEST_SUFFIX;
                $latest = $column.AsPartialDate::LATEST_SUFFIX;

                $this->dropIndex([$earliest, $latest]);
                $this->dropColumn([$column, $earliest, $latest]);

                return;
            }

            $this->dropColumn($column);
        });
    }
}
