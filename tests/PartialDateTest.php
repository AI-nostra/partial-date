<?php

declare(strict_types=1);

use AiNostra\PartialDate\Exceptions\InvalidPartialDate;
use AiNostra\PartialDate\PartialDate;
use AiNostra\PartialDate\Precision;
use Carbon\CarbonImmutable;

describe('parsing', function (): void {
    it('parses each precision', function (string $value, Precision $precision): void {
        $date = PartialDate::parse($value);

        expect($date->precision())->toBe($precision)
            ->and($date->toString())->toBe($value);
    })->with([
        ['1985', Precision::Year],
        ['1985-03', Precision::Month],
        ['1985-03-12', Precision::Day],
        ['0001-01-01', Precision::Day],
    ]);

    it('parses the EDTF qualifiers', function (string $value, bool $uncertain, bool $approximate): void {
        $date = PartialDate::parse($value);

        expect($date->uncertain)->toBe($uncertain)
            ->and($date->approximate)->toBe($approximate)
            ->and($date->isQualified())->toBeTrue()
            ->and($date->toString())->toBe($value);
    })->with([
        ['1985?', true, false],
        ['1985-03~', false, true],
        ['1985-03-12%', true, true],
    ]);

    it('trims surrounding whitespace', function (): void {
        expect(PartialDate::parse(' 1985-03 ')->toString())->toBe('1985-03');
    });

    it('rejects invalid input', function (string $value): void {
        PartialDate::parse($value);
    })->with([
        '', '85', '1985-3', '1985/03', '1985-13', '1985-00', '1985-02-30', '1985-04-31',
        '0000', '1985-03-12T10:00', '1985??', 'abcd',
    ])->throws(InvalidPartialDate::class);

    it('accepts 29 February only in leap years', function (): void {
        expect(PartialDate::parse('2024-02-29')->day)->toBe(29)
            ->and(PartialDate::tryParse('2023-02-29'))->toBeNull();
    });

    it('returns null from tryParse for invalid or null input', function (): void {
        expect(PartialDate::tryParse(null))->toBeNull()
            ->and(PartialDate::tryParse('nope'))->toBeNull()
            ->and(PartialDate::tryParse('1985'))->toBeInstanceOf(PartialDate::class);
    });
});

describe('construction', function (): void {
    it('builds from parts', function (): void {
        expect(PartialDate::of(1985, 3)->toString())->toBe('1985-03')
            ->and(PartialDate::of(1985, approximate: true)->toString())->toBe('1985~');
    });

    it('rejects a day without a month', function (): void {
        PartialDate::of(1985, null, 12);
    })->throws(InvalidPartialDate::class, 'day without a month');

    it('builds from a date using its own calendar day', function (): void {
        $late = new DateTimeImmutable('2026-12-31 23:30', new DateTimeZone('Asia/Tbilisi'));

        expect(PartialDate::fromDate($late)->toString())->toBe('2026-12-31');
    });

    it('drops qualifiers', function (): void {
        expect(PartialDate::parse('1985-03%')->withoutQualifiers()->toString())->toBe('1985-03');
    });
});

describe('bounds', function (): void {
    it('knows its earliest and latest day', function (string $value, string $earliest, string $latest): void {
        $date = PartialDate::parse($value);

        expect($date->earliest()->toDateString())->toBe($earliest)
            ->and($date->latest()->toDateString())->toBe($latest)
            ->and($date->earliest()->format('H:i:s'))->toBe('00:00:00');
    })->with([
        ['1985', '1985-01-01', '1985-12-31'],
        ['1985-02', '1985-02-01', '1985-02-28'],
        ['2024-02', '2024-02-01', '2024-02-29'],
        ['1985-03-12', '1985-03-12', '1985-03-12'],
    ]);
});

describe('comparison', function (): void {
    it('separates definitely from possibly', function (): void {
        $year = PartialDate::parse('1985');
        $march = PartialDate::parse('1985-03');
        $next = PartialDate::parse('1986-01');

        expect($year->isDefinitelyBefore($next))->toBeTrue()
            ->and($year->isDefinitelyBefore($march))->toBeFalse()
            ->and($year->isPossiblyBefore($march))->toBeTrue()
            ->and($year->isPossiblyAfter($march))->toBeTrue()
            ->and($year->isDefinitelyAfter($march))->toBeFalse()
            ->and($next->isDefinitelyAfter($year))->toBeTrue()
            ->and($next->isPossiblyBefore($year))->toBeFalse();
    });

    it('compares with plain dates', function (): void {
        $march = PartialDate::parse('1985-03');

        expect($march->isDefinitelyBefore(new DateTimeImmutable('1985-04-01')))->toBeTrue()
            ->and($march->isDefinitelyBefore(new DateTimeImmutable('1985-03-31')))->toBeFalse()
            ->and($march->isPossiblyBefore(new DateTimeImmutable('1985-03-31')))->toBeTrue()
            ->and($march->contains(new DateTimeImmutable('1985-03-15 18:00')))->toBeTrue()
            ->and($march->contains(new DateTimeImmutable('1985-04-01')))->toBeFalse();
    });

    it('treats a day as not before itself', function (): void {
        $day = PartialDate::parse('1985-03-12');

        expect($day->isPossiblyBefore($day))->toBeFalse()
            ->and($day->isPossiblyAfter($day))->toBeFalse()
            ->and($day->overlaps($day))->toBeTrue();
    });

    it('checks overlap and containment', function (): void {
        $year = PartialDate::parse('1985');

        expect($year->overlaps(PartialDate::parse('1985-12-31')))->toBeTrue()
            ->and($year->overlaps(PartialDate::parse('1986')))->toBeFalse()
            ->and($year->contains(PartialDate::parse('1985-03')))->toBeTrue()
            ->and(PartialDate::parse('1985-03')->contains($year))->toBeFalse();
    });

    it('checks equality including qualifiers', function (): void {
        expect(PartialDate::parse('1985-03')->equals(PartialDate::of(1985, 3)))->toBeTrue()
            ->and(PartialDate::parse('1985-03')->equals(PartialDate::parse('1985-03?')))->toBeFalse();
    });

    it('sorts by earliest day, then latest day', function (): void {
        $dates = array_map(PartialDate::parse(...), ['1986', '1985-03', '1985', '1985-01-01', '1984-12-31']);

        usort($dates, static fn (PartialDate $a, PartialDate $b): int => $a->compareTo($b));

        expect(array_map(strval(...), $dates))->toBe(['1984-12-31', '1985-01-01', '1985', '1985-03', '1986']);
    });
});

describe('age', function (): void {
    it('computes exact ages', function (string $birth, string $on, int $age): void {
        expect(PartialDate::parse($birth)->ageOn(PartialDate::parse($on))->toString())->toBe((string) $age);
    })->with([
        'day before birthday' => ['1985-03-12', '2026-03-11', 40],
        'on birthday' => ['1985-03-12', '2026-03-12', 41],
        'on day of birth' => ['1985-03-12', '1985-03-12', 0],
        'leap day, common year' => ['2000-02-29', '2026-02-28', 25],
        'leap day, 1 March' => ['2000-02-29', '2026-03-01', 26],
    ]);

    it('gives a range when the birth date is partial', function (): void {
        $age = PartialDate::parse('1985')->ageOn(new DateTimeImmutable('2026-06-01'));

        expect($age->min)->toBe(40)
            ->and($age->max)->toBe(41)
            ->and($age->isExact())->toBeFalse()
            ->and($age->toString())->toBe('40–41')
            ->and($age->isDefinitelyAtLeast(18))->toBeTrue()
            ->and($age->isPossiblyAtLeast(41))->toBeTrue()
            ->and($age->isDefinitelyAtLeast(41))->toBeFalse();
    });

    it('gives a range when the reference date is partial', function (): void {
        $age = PartialDate::parse('1985-03-12')->ageOn(PartialDate::parse('2026'));

        expect([$age->min, $age->max])->toBe([40, 41]);
    });

    it('never goes below zero when the dates overlap', function (): void {
        $age = PartialDate::parse('2026')->ageOn(new DateTimeImmutable('2026-06-01'));

        expect([$age->min, $age->max])->toBe([0, 0]);
    });

    it('defaults to today', function (): void {
        CarbonImmutable::setTestNow('2026-12-20');

        expect(PartialDate::parse('2000-12-21')->ageOn()->toString())->toBe('25');

        CarbonImmutable::setTestNow();
    });

    it('rejects a reference date before the birth date', function (): void {
        PartialDate::parse('1985-03-12')->ageOn(PartialDate::parse('1985-03-11'));
    })->throws(InvalidPartialDate::class, 'is before');
});

describe('serialization', function (): void {
    it('serializes to its string form', function (): void {
        expect(json_encode(['born' => PartialDate::parse('1985-03~')]))->toBe('{"born":"1985-03~"}')
            ->and((string) PartialDate::parse('1985'))->toBe('1985');
    });
});
