<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes\Geo;
use DefectiveCode\QrCode\Tests\TestCase;

class GeoTest extends TestCase
{
    public function testItKeepsThe4xPayloadAndParsesItBack(): void
    {
        $this->assertSame('geo:10.254,-30.254', (string) new Geo(10.254, -30.254));
        $this->assertEquals(Geo::at('40.7', '-74.0'), Geo::parse('geo:40.7,-74.0'));
        $this->assertEquals(new Geo('1', '2'), Geo::parse('GEO:1,2;u=35'));
        $this->assertNull(Geo::parse('geo:1'));
    }
}
