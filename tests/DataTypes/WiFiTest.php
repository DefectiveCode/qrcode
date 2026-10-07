<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\Tests\TestCase;

class WiFiTest extends TestCase
{
    public function testItKeepsThe4xPayloadsWithTheClosingSemicolon(): void
    {
        $this->assertSame('WIFI:S:foo;;', (string) new WiFi(['ssid' => 'foo']));
        $this->assertSame('WIFI:S:foo;H:true;;', (string) new WiFi(['ssid' => 'foo', 'hidden' => 'true']));
        $this->assertSame('WIFI:T:WPA;S:foo;P:bar;;', (string) new WiFi(['ssid' => 'foo', 'encryption' => 'WPA', 'password' => 'bar']));
        $this->assertSame('WIFI:T:WPA;S:foo;P:bar;H:true;;', (string) new WiFi(['ssid' => 'foo', 'encryption' => 'WPA', 'password' => 'bar', 'hidden' => 'true']));
    }

    public function testItEscapesNormalisesHiddenAndCoercesNumbers(): void
    {
        $this->assertSame('WIFI:T:WPA;S:My\;Net\:\"x\"\\\;P:p\;a\,s;;', (string) new WiFi(['ssid' => 'My;Net:"x"\\', 'password' => 'p;a,s', 'encryption' => 'WPA']));
        $this->assertSame('WIFI:S:foo;H:true;;', (string) new WiFi(['ssid' => 'foo', 'hidden' => true]));
        $this->assertSame('WIFI:S:foo;;', (string) new WiFi(['ssid' => 'foo', 'hidden' => false]));
        $this->assertSame('WIFI:S:foo;;', (string) new WiFi(['ssid' => 'foo', 'hidden' => 'false']));
        $this->assertSame('WIFI:;', (string) new WiFi([]));
        $this->assertSame('WIFI:S:1234;P:12345678;;', (string) new WiFi(['ssid' => 1234, 'password' => 12345678]));
    }

    public function testItBuildsFluentlyAndParsesItsOwnPayload(): void
    {
        $wifi = WiFi::network('Home')->encryption('WPA')->password('p');
        $escaped = new WiFi(['ssid' => 'My;Net:"x"\\', 'password' => 'p;a,s', 'encryption' => 'WPA', 'hidden' => true]);

        $this->assertEquals(new WiFi(['ssid' => 'Home', 'encryption' => 'WPA', 'password' => 'p']), $wifi);
        $this->assertEquals($wifi, WiFi::parse((string) $wifi));
        $this->assertEquals($escaped, WiFi::parse((string) $escaped));
        $this->assertNull(WiFi::parse('wifi:S:foo;;'));
    }
}
