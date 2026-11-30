<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Compatibility\DataTypes;

use DefectiveCode\QrCode\DataTypes\SMS;
use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\Tests\Compatibility\CompatibilityTestCase;

#[Group('compatibility')]
class SMSTest extends CompatibilityTestCase
{
    public function testItGeneratesAProperFormatWithAPhoneNumber(): void
    {
        $sms = new SMS(...['555-555-5555']);

        $properFormat = 'sms:555-555-5555';

        $this->assertEquals($properFormat, strval($sms));
    }

    public function testItGenerateAProperFormatWithAMessage(): void
    {
        $sms = new SMS(...[null, 'foo']);

        $properFormat = 'sms:?body=foo';

        $this->assertEquals($properFormat, strval($sms));
    }

    public function testItGeneratesAProperFormatWithAPhoneNumberAndMessage(): void
    {
        $sms = new SMS(...['555-555-5555', 'foo']);

        $properFormat = 'sms:555-555-5555?body=foo';

        $this->assertEquals($properFormat, strval($sms));
    }
}
