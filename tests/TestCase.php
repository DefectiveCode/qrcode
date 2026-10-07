<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests;

use Carbon\Carbon;
use DefectiveCode\QrCode\Config;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Carbon::setTestNow('1988-12-15 06:00:00');
    }

    protected function tearDown(): void
    {
        Config::use(Config::fromEnvironment());

        parent::tearDown();
    }
}
