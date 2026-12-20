<?php

declare(strict_types=1);

use AiNostra\PartialDate\Precision;
use AiNostra\PartialDate\Rules\PartialDateRule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;

function partialDatePasses(mixed $value, mixed $rule): bool
{
    return Validator::make(['date' => $value], ['date' => [$rule]])->passes();
}

it('registers the partial_date string rule', function (): void {
    expect(partialDatePasses('1985-03', 'partial_date'))->toBeTrue()
        ->and(partialDatePasses('1985-13', 'partial_date'))->toBeFalse()
        ->and(partialDatePasses(1985, 'partial_date'))->toBeFalse();
});

it('validates the format', function (): void {
    expect(partialDatePasses('1985', PartialDateRule::make()))->toBeTrue()
        ->and(partialDatePasses('1985-03-12?', PartialDateRule::make()))->toBeTrue()
        ->and(partialDatePasses('12.03.1985', PartialDateRule::make()))->toBeFalse()
        ->and(partialDatePasses(['1985'], PartialDateRule::make()))->toBeFalse();
});

it('requires a minimum precision', function (): void {
    $rule = PartialDateRule::make()->atLeast(Precision::Month);

    expect(partialDatePasses('1985', $rule))->toBeFalse()
        ->and(partialDatePasses('1985-03', $rule))->toBeTrue()
        ->and(partialDatePasses('1985-03', PartialDateRule::make()->atLeast(Precision::Day)))->toBeFalse();
});

it('can reject qualifiers', function (): void {
    $rule = PartialDateRule::make()->withoutQualifiers();

    expect(partialDatePasses('1985~', $rule))->toBeFalse()
        ->and(partialDatePasses('1985', $rule))->toBeTrue();
});

it('rejects dates definitely in the future', function (): void {
    CarbonImmutable::setTestNow('2026-12-20');
    $rule = PartialDateRule::make()->notInFuture();

    expect(partialDatePasses('2026', $rule))->toBeTrue()
        ->and(partialDatePasses('2026-12-20', $rule))->toBeTrue()
        ->and(partialDatePasses('2026-12-21', $rule))->toBeFalse()
        ->and(partialDatePasses('2027', $rule))->toBeFalse();

    CarbonImmutable::setTestNow();
});

it('uses a readable message', function (): void {
    $validator = Validator::make(['born_on' => '1985'], ['born_on' => [PartialDateRule::make()->atLeast(Precision::Day)]]);

    expect($validator->errors()->first('born_on'))->toBe('The born on must include the year, month and day.');
});
