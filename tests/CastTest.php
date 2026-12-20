<?php

declare(strict_types=1);

use AiNostra\PartialDate\Casts\AsPartialDate;
use AiNostra\PartialDate\PartialDate;
use Illuminate\Database\Eloquent\Model;

/**
 * @property-read PartialDate|null $born_on
 * @property-read PartialDate|null $died_on
 * @property-write PartialDate|DateTimeInterface|string|null $born_on
 * @property-write PartialDate|DateTimeInterface|string|null $died_on
 */
final class CastTestPerson extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'born_on' => AsPartialDate::class.':born_on_from,born_on_to',
            'died_on' => PartialDate::class,
        ];
    }
}

it('stores the string form and both bounds', function (): void {
    $person = new CastTestPerson(['born_on' => '1985-02']);

    expect($person->getAttributes())->toMatchArray([
        'born_on' => '1985-02',
        'born_on_from' => '1985-02-01',
        'born_on_to' => '1985-02-28',
    ]);
});

it('reads a PartialDate back', function (): void {
    $person = new CastTestPerson;
    $person->setRawAttributes(['born_on' => '1985?']);

    expect($person->born_on)->toBeInstanceOf(PartialDate::class)
        ->and($person->born_on?->uncertain)->toBeTrue();
});

it('accepts PartialDate and DateTime values', function (): void {
    $person = new CastTestPerson;
    $person->born_on = PartialDate::of(1985, 3);
    $person->died_on = new DateTimeImmutable('2020-05-04 10:00');

    expect($person->getAttributes())->toMatchArray([
        'born_on' => '1985-03',
        'born_on_from' => '1985-03-01',
        'born_on_to' => '1985-03-31',
        'died_on' => '2020-05-04',
    ]);
});

it('works through the Castable shortcut without bound columns', function (): void {
    $person = new CastTestPerson(['died_on' => '2020']);

    expect($person->getAttributes())->toBe(['died_on' => '2020'])
        ->and($person->died_on?->toString())->toBe('2020');
});

it('clears the value and both bounds when set to null', function (): void {
    $person = new CastTestPerson(['born_on' => '1985']);
    $person->born_on = null;

    expect($person->getAttributes())->toMatchArray([
        'born_on' => null,
        'born_on_from' => null,
        'born_on_to' => null,
    ]);
});

it('rejects invalid strings', function (): void {
    new CastTestPerson(['born_on' => '1985-13']);
})->throws(InvalidArgumentException::class);
