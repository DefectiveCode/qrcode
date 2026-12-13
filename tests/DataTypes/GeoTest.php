<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\DataTypes\Geo;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class GeoTest extends TestCase
{
    public function testItKeepsThe4xPayloadAndParsesItBack(): void
    {
        $this->assertSame('geo:10.254,-30.254', (string) new Geo(10.254, -30.254));
        $this->assertEquals(Geo::at('40.7', '-74.0'), Geo::parse('geo:40.7,-74.0'));
        $this->assertEquals(new Geo('1', '2', uncertainty: '35'), Geo::parse('GEO:1,2;u=35'));
        $this->assertNull(Geo::parse('geo:1'));
    }

    /**
     * @see https://www.rfc-editor.org/rfc/rfc5870#section-6.1
     */
    public function testItKeepsAltitudeAndUncertaintyAndNeverWritesExponents(): void
    {
        $this->assertSame('geo:48.2010,16.3695,183', (string) Geo::parse('geo:48.2010,16.3695,183'));
        $this->assertSame('geo:48.198634,16.371648;u=40', (string) Geo::parse('geo:48.198634,16.371648;crs=wgs84;u=40'));
        $this->assertSame('geo:0.00001,-0.00005', (string) Geo::at(0.00001, -0.00005));
        $this->assertThrows(fn () => Geo::at(90.1, 0), InvalidPayload::class, 'The coordinate "90.1"');
        $this->assertNull(Geo::parse('geo:abc,def'));
        $this->assertNull(Geo::parse('geo:1,181'));
        $this->assertNull(Geo::parse('geo:1,2;crs=other'));
    }

    public function testItTreatsOnlySemicolonsAsExtensionSeparators(): void
    {
        $this->assertEquals(Geo::at('1', '2'), DataTypes::detect('geo:1,2;foo=red&crs'));
        $this->assertEquals(Geo::at('1', '2')->uncertainty('5'), DataTypes::detect('geo:1,2;foo=red&u=9;u=5'));
        $this->assertNull(DataTypes::detect('geo:1,2;foo=red&crs;crs=other'));
    }
}
