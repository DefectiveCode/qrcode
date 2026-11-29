<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Compatibility;

use DefectiveCode\QrCode\Config;
use DefectiveCode\QrCode\Tests\TestCase;

abstract class CompatibilityTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::use(Config::current()->with(typeLogos: false));
    }
}
