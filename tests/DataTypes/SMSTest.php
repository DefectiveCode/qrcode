<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes\SMS;
use DefectiveCode\QrCode\Tests\TestCase;

class SMSTest extends TestCase
{
    /**
     * @see https://www.rfc-editor.org/rfc/rfc5724#section-2.5
     */
    public function testItWritesRfc5724AndEncodesTheNumber(): void
    {
        $this->assertSame('sms:555-555-5555', (string) new SMS('555-555-5555'));
        $this->assertSame('sms:?body=foo', (string) new SMS(null, 'foo'));
        $this->assertSame('sms:+15105550101?body=hello%20there', (string) new SMS('+15105550101', 'hello there'));
        $this->assertSame('sms:+1555%3Fbody%3Dpwn', (string) SMS::to('+1555?body=pwn'));
        $this->assertEquals(SMS::to('+1555?body=pwn'), SMS::parse('sms:+1555%3Fbody%3Dpwn'));
        $this->assertEquals(new SMS('555', '1+1'), SMS::parse('sms:555?x=1&body=1+1'));
        $this->assertEquals(new SMS('555', 'old'), SMS::parse('sms:555&body=old'));
        $this->assertNull(SMS::parse('sms:555?body=a&body=b'));
    }

    public function testItEncodesTheBodyCoercesNumbersAndParsesEveryForm(): void
    {
        $sms = SMS::to('555')->message('Hello World & you?');

        $this->assertSame('sms:555?body=Hello%20World%20%26%20you%3F', (string) $sms);
        $this->assertSame('sms:5555555555?body=42', (string) new SMS(5555555555, 42));
        $this->assertEquals($sms, SMS::parse((string) $sms));
        $this->assertEquals(new SMS(null, 'foo'), SMS::parse('sms:&body=foo'));
        $this->assertEquals(new SMS('555', 'a:b'), SMS::parse('SMSTO:555:a:b'));
        $this->assertEquals(new SMS('555', 'hi'), SMS::parse('mmsto:555:hi'));
        $this->assertEquals(new SMS('555', 'hi there'), SMS::parse('sms:555?body=hi%20there'));
    }
}
