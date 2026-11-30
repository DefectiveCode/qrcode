<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use InvalidArgumentException;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Email;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class EmailTest extends TestCase
{
    public function testItKeepsThe4xPayloads(): void
    {
        $this->assertSame('mailto:foo@bar.com', (string) new Email('foo@bar.com'));
        $this->assertSame('mailto:foo@bar.com?subject=foo&body=bar', (string) new Email('foo@bar.com', 'foo', 'bar'));
        $this->assertSame('mailto:foo@bar.com?subject=foo', (string) new Email('foo@bar.com', 'foo'));
        $this->assertSame('mailto:?subject=foo', (string) new Email(null, 'foo'));
        $this->assertSame('mailto:foo@bar.com?subject=', (string) new Email('foo@bar.com', ''));
    }

    public function testItThrowsForAnInvalidAddress(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectException(InvalidPayload::class);
        $this->expectExceptionMessage('The email address "foo" is invalid.');

        new Email('foo');
    }

    public function testItPercentEncodesTheQuery(): void
    {
        $this->assertSame(
            'mailto:foo@bar.com?subject=Hello%20World&body=Line%201%0D%0ALine%202%20%26%20more%2Bplus%20%C3%A9',
            (string) new Email('foo@bar.com', 'Hello World', "Line 1\nLine 2 & more+plus é"),
        );
    }

    public function testItPercentEncodesTheAddressSoItCannotAddHeaders(): void
    {
        $email = Email::to('a?cc=victim@evil.com')->subject('Hi');

        $this->assertSame('mailto:a%3Fcc%3Dvictim@evil.com?subject=Hi', (string) $email);
        $this->assertEquals($email, Email::parse((string) $email));
        $this->assertEquals(Email::to('a%41@b.com'), Email::parse((string) Email::to('a%41@b.com')));
        $this->assertEquals(new Email('a@b.com', '1+1', "x\ny"), Email::parse('mailto:a@b.com?subject=1+1&body=x%0D%0Ay'));
        $this->assertNull(Email::parse('mailto:a@b.com?subject=a&subject=b'));
    }

    public function testSettersReturnANewInstanceAndParseReadsEveryForm(): void
    {
        $a = Email::to('a@b.com');
        $b = $a->subject('Hi')->body('Yo');

        $this->assertSame('mailto:a@b.com', (string) $a);
        $this->assertSame('mailto:a@b.com?subject=Hi&body=Yo', (string) $b);
        $this->assertEquals($b, Email::parse((string) $b));
        $this->assertEquals(new Email('a@b.com', 'Hi', 'Line 1'), Email::parse('MATMSG:TO:a@b.com;SUB:Hi;BODY:Line 1;;'));
        $this->assertEquals(new Email('a@b.com', 'Hi', 'a:b'), Email::parse('SMTP:a@b.com:Hi:a:b'));
        $this->assertEquals(new Email(null, 'foo'), Email::parse('mailto:?subject=foo'));
        $this->assertEquals(new Email('a@b.com'), Email::parse('mailto:a%40b.com'));
        $this->assertNull(Email::parse('mailto:foo'));
        $this->assertNull(Email::parse('hello'));
    }
}
