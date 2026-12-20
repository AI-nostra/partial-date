# ai-nostra/partial-date

Dates known to year, month or day precision (`1985`, `1985-03`, `1985-03-12`) for Laravel:
a value object, comparisons that respect imprecision, age ranges, an Eloquent cast and
validation rules.

> **Read-only repository.** This is a split of the [AI-nostra/ecosystem](https://github.com/AI-nostra/ecosystem)
> monorepo. Please open issues and pull requests there.

## Installation

```bash
composer require ai-nostra/partial-date
```

Requires PHP 8.4+ and Laravel 13. The service provider is discovered automatically.

## The value object

```php
use AiNostra\PartialDate\PartialDate;

$born = PartialDate::parse('1985-03');      // or PartialDate::of(1985, 3)
$born->precision();                          // Precision::Month
$born->earliest()->toDateString();           // "1985-03-01"
$born->latest()->toDateString();             // "1985-03-31"
(string) $born;                              // "1985-03"

PartialDate::tryParse('1985-13');            // null instead of an exception
PartialDate::fromDate(now());                // a fully known date
```

The string form is [EDTF](https://www.loc.gov/standards/datetime/) (ISO 8601-2) level 0,
plus the level 1 qualifiers for the whole date: `1985?` uncertain, `1985~` approximate,
`1985%` both. Years 0001–9999 are supported.

## Comparing: definitely or possibly

A partial date is a range of days, so most questions have two answers:

```php
$year  = PartialDate::parse('1985');
$march = PartialDate::parse('1985-03');

$year->isDefinitelyBefore($march);   // false: 1985-01-01 … 1985-12-31 overlaps March
$year->isPossiblyBefore($march);     // true
$year->contains($march);             // true
$year->overlaps($march);             // true
$march->isDefinitelyBefore(new DateTime('1985-04-01')); // true
```

`compareTo()` gives a stable order for sorting (earliest day, then latest day).
Plain dates are read as the calendar day they show in their own time zone.

## Age

```php
PartialDate::parse('1985-03-12')->ageOn(PartialDate::parse('2026-03-12'))->toString(); // "41"

$age = PartialDate::parse('1985')->ageOn(new DateTime('2026-06-01'));
$age->min;                      // 40
$age->max;                      // 41
$age->isDefinitelyAtLeast(18);  // true
```

`ageOn()` defaults to today. Someone born on 29 February turns a year older on 1 March in
common years.

## Eloquent

```php
use AiNostra\PartialDate\Casts\AsPartialDate;
use AiNostra\PartialDate\PartialDate;

protected function casts(): array
{
    return [
        'died_on' => PartialDate::class,                                // string column only
        'born_on' => AsPartialDate::class.':born_on_from,born_on_to',  // plus bound columns
    ];
}
```

The main column (a short string, e.g. `VARCHAR(16)`) stores the EDTF form. The optional
bound columns (`DATE`) receive the earliest and latest possible day, so queries can use
indexes:

```php
Person::where('born_on_to', '<', '2008-01-01');    // definitely born before 2008
Person::where('born_on_from', '<', '2008-01-01');  // possibly born before 2008
```

## Validation

```php
use AiNostra\PartialDate\Precision;
use AiNostra\PartialDate\Rules\PartialDateRule;

'born_on' => ['required', 'partial_date'],
'born_on' => ['required', PartialDateRule::make()->atLeast(Precision::Month)->notInFuture()],
'issued_on' => [PartialDateRule::make()->atLeast(Precision::Day)->withoutQualifiers()],
```

## License

MIT. See [LICENSE](LICENSE).
