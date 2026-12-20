<?php

declare(strict_types=1);

namespace AiNostra\PartialDate\Tests;

use AiNostra\PartialDate\PartialDateServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [PartialDateServiceProvider::class];
    }
}
