<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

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

    public function testItWritesEnterpriseAndSaeFields(): void
    {
        $enterprise = new WiFi(['ssid' => 'Corp', 'encryption' => 'WPA2-EAP', 'eap' => 'PEAP', 'anonymousIdentity' => 'anon', 'identity' => 'ada', 'password' => 'p', 'phase2' => 'MSCHAPV2']);
        $fluent = WiFi::network('Corp')->password('p')->enterprise('PEAP', 'ada', 'anon', 'MSCHAPV2');
        $sae = WiFi::network('Home')->encryption('SAE')->password('p')->transitionDisable(1);

        $this->assertSame('WIFI:T:WPA2-EAP;S:Corp;P:p;E:PEAP;A:anon;I:ada;PH2:MSCHAPV2;;', (string) $enterprise);
        $this->assertEquals($enterprise, $fluent);
        $this->assertSame('WPA2-EAP-TLS', WiFi::network('Corp')->encryption('WPA2-EAP-TLS')->enterprise('TLS', 'ada')->encryption);
        $this->assertSame('WIFI:T:SAE;R:1;S:Home;P:p;;', (string) $sae);
        $this->assertEquals(new WiFi(['ssid' => 'Home', 'encryption' => 'SAE', 'password' => 'p', 'transitionDisable' => 1]), $sae);
        $this->assertEquals($enterprise, WiFi::parse((string) $enterprise));
        $this->assertEquals($sae, WiFi::parse((string) $sae));
        $this->assertSame('WIFI:R:f;S:x;;', (string) WiFi::network('x')->transitionDisable(15));
    }

    public function testItReadsQuotedValuesAndKeepsTheSecurityTypeConsistent(): void
    {
        $this->assertEquals(new WiFi(['ssid' => 'CAFE', 'password' => '"x"']), WiFi::parse('WIFI:S:"CAFE";P:\"x\";;'));
        $this->assertSame('WPA2-EAP', WiFi::network('Corp')->encryption('WPA')->enterprise('PEAP', 'ada')->encryption);
        $this->assertNull(WiFi::parse('WIFI:S:x;E:PEAP;I:;;'));
        $this->assertThrows(fn () => new WiFi(['ssid' => 'x', 'transitionDisable' => 'abc']), InvalidPayload::class, 'bitmap must be 0 to 15 (abc)');
    }

    public function testItRejectsABadBitmapOrAnEapMethodWithoutAnIdentity(): void
    {
        $this->assertNull(WiFi::parse('WIFI:R:10;S:x;;'));
        $this->assertNull(WiFi::parse('WIFI:R:z;S:x;;'));
        $this->assertNull(WiFi::parse('WIFI:R:;S:x;;'));
        $this->assertNull(WiFi::parse('WIFI:T:WPA;P:p;;'));
        $this->assertNull(WiFi::parse('WIFI:T:WPA;S:;P:p;;'));
        $this->assertNull(WiFi::parse('WIFI:S:x;E:PEAP;;'));
        $this->assertThrows(fn () => new WiFi(['ssid' => 'x', 'transitionDisable' => 16]), InvalidPayload::class, 'The Wi-Fi transition-disable bitmap must be 0 to 15 (16).');

        $this->expectException(InvalidPayload::class);
        $this->expectExceptionMessage('A Wi-Fi EAP method needs an identity.');

        new WiFi(['ssid' => 'Corp', 'eap' => 'PEAP']);
    }
}
