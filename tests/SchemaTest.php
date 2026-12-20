<?php

declare(strict_types=1);

use AiNostra\PartialDate\Casts\AsPartialDate;
use AiNostra\PartialDate\PartialDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * @property-read PartialDate|null $born_on
 * @property-write PartialDate|string|null $born_on
 */
final class SchemaTestPerson extends Model
{
    protected $table = 'schema_test_people';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['born_on' => AsPartialDate::withBounds()];
    }
}

beforeEach(function (): void {
    Schema::create('schema_test_people', function (Blueprint $table): void {
        $table->id();
        $table->partialDate('born_on', nullable: true);
        $table->partialDate('note', bounds: false, nullable: true);
    });
});

it('creates the value and bound columns', function (): void {
    expect(Schema::getColumnListing('schema_test_people'))
        ->toEqualCanonicalizing(['id', 'born_on', 'born_on_earliest', 'born_on_latest', 'note']);
});

it('round-trips through the database and supports range queries', function (): void {
    SchemaTestPerson::query()->create(['born_on' => '1985']);
    SchemaTestPerson::query()->create(['born_on' => '1990-06-15']);

    $definitelyBefore1986 = SchemaTestPerson::query()->where('born_on_latest', '<', '1986-01-01')->count();
    $first = SchemaTestPerson::query()->orderBy('id')->firstOrFail();

    expect($definitelyBefore1986)->toBe(1)
        ->and($first->born_on?->toString())->toBe('1985')
        ->and($first->getAttributes()['born_on_latest'])->toBe('1985-12-31');
});

it('drops the columns again', function (): void {
    Schema::table('schema_test_people', function (Blueprint $table): void {
        $table->dropPartialDate('born_on');
    });

    expect(Schema::getColumnListing('schema_test_people'))->toEqualCanonicalizing(['id', 'note']);
});
