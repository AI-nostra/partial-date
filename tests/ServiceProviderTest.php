<?php

declare(strict_types=1);

use AiNostra\PartialDate\PartialDateServiceProvider;

it('registers the service provider', function (): void {
    expect(app()->getProviders(PartialDateServiceProvider::class))->not->toBeEmpty();
});
