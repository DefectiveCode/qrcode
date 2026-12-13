<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\PhoneNumber;

class PhoneNumberTest extends TestCase
{
    public function testItKeepsThe4xPayloadCoercesIntegersAndParsesItBack(): void
    {
        $this->assertSame('tel:555-555-5555', (string) new PhoneNumber('555-555-5555'));
        $this->assertSame('tel:5555555555', (string) new PhoneNumber(5555555555));
        $this->assertEquals(PhoneNumber::number('+1 555 555 5555'), PhoneNumber::parse('tel:+1 555 555 5555'));
        $this->assertNull(PhoneNumber::parse('tel:'));
        $this->assertSame('tel:+1-555-555-5555', (string) PhoneNumber::number('+1 555 555 5555'));
        $this->assertSame('tel:*100%23', (string) PhoneNumber::number('*100#'));
        $this->assertEquals(PhoneNumber::number('*100#'), PhoneNumber::parse('tel:*100%23'));
    }
}
