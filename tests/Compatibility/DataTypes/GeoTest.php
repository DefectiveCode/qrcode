<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Compatibility\DataTypes;

use DefectiveCode\QrCode\DataTypes\Geo;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\Compatibility\CompatibilityTestCase;

#[Group('compatibility')]
class GeoTest extends CompatibilityTestCase
{
    public function testItGeneratesTheProperFormatForAGeoCoordinate(): void
    {
        $geo = new Geo(...[10.254, -30.254]);

        $properFormat = 'geo:10.254,-30.254';

        $this->assertEquals($properFormat, strval($geo));
    }
}
