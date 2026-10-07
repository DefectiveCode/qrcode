<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Compatibility\DataTypes;

use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\DataTypes\WiFi;
use DefectiveCode\QrCode\Tests\Compatibility\CompatibilityTestCase;

#[Group('compatibility')]
class WiFiTest extends CompatibilityTestCase
{
    public function testItGeneratesAProperFormatWithJustTheSsid(): void
    {
        $wifi = new WiFi(...[
            0 => [
                'ssid' => 'foo',
            ],
        ]);

        $properFormat = 'WIFI:S:foo;;';

        $this->assertEquals($properFormat, strval($wifi));
    }

    public function testItGeneratesAProperFormatForASsidThatIsHidden(): void
    {
        $wifi = new WiFi(...[
            0 => [
                'ssid' => 'foo',
                'hidden' => 'true',
            ],
        ]);

        $properFormat = 'WIFI:S:foo;H:true;;';

        $this->assertEquals($properFormat, strval($wifi));
    }

    public function testItGeneratesAProperFormatForASsidEncryptionAndPassword(): void
    {
        $wifi = new WiFi(...[
            0 => [
                'ssid' => 'foo',
                'encryption' => 'WPA',
                'password' => 'bar',
            ],
        ]);

        $properFormat = 'WIFI:T:WPA;S:foo;P:bar;;';

        $this->assertEquals($properFormat, strval($wifi));
    }

    public function testItGeneratesAProperFormatForASsidEncryptionPasswordAndIsHidden(): void
    {
        $wifi = new WiFi(...[
            0 => [
                'ssid' => 'foo',
                'encryption' => 'WPA',
                'password' => 'bar',
                'hidden' => 'true',
            ],
        ]);

        $properFormat = 'WIFI:T:WPA;S:foo;P:bar;H:true;;';

        $this->assertEquals($properFormat, strval($wifi));
    }
}
