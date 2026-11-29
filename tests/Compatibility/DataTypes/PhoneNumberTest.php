<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Compatibility\DataTypes;

use PHPUnit\Framework\Attributes\Group;
use DefectiveCode\QrCode\DataTypes\PhoneNumber;
use DefectiveCode\QrCode\Tests\Compatibility\CompatibilityTestCase;

#[Group('compatibility')]
class PhoneNumberTest extends CompatibilityTestCase
{
    public function testItGeneratesTheProperFormatForCallingAPhoneNumber(): void
    {
        $phoneNumber = new PhoneNumber(...['555-555-5555']);

        $properFormat = 'tel:555-555-5555';

        $this->assertEquals($properFormat, strval($phoneNumber));
    }
}
