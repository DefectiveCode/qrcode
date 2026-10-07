<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes\Upi;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class UpiTest extends TestCase
{
    public function testItKeepsTheAtSignLiteralAndWritesTwoDecimals(): void
    {
        $this->assertSame('upi://pay?pa=shop@okaxis&pn=Shop&am=10.50&cu=INR&tn=Order%201', (string) new Upi('shop@okaxis', 'Shop', 10.5, 'Order 1'));
        $this->assertSame('upi://pay?pa=shop@okaxis&pn=Shop%20%26%20Co&cu=INR&tr=T1&mc=5411', (string) Upi::payee('shop@okaxis', 'Shop & Co')->reference('T1')->merchantCode('5411'));
    }

    public function testItParsesItsOwnPayload(): void
    {
        $upi = Upi::payee('shop@okaxis', 'Shop')->amount(10.5)->note('Order 1');
        $string = Upi::payee('shop@okaxis', 'Shop')->amount('10.5');

        $this->assertEquals($upi, Upi::parse((string) $upi));
        $this->assertSame('10.50', $string->amount);
        $this->assertEquals($string, Upi::parse((string) $string));
        $this->assertSame('500000.00', Upi::payee('shop@okaxis', 'Shop')->amount(500000)->amount);
        $this->assertNull(Upi::parse('upi://pay?pa=shop@okaxis&pn=Shop&am=500000.01'));
        $this->assertNull(Upi::parse('upi://pay?pa=shop&pn=Shop'));
        $this->assertNull(Upi::parse('upi://pay?pa=shop@okaxis'));
        $this->assertNull(Upi::parse('upi://pay?pa=shop@okaxis&pn=Shop&am=1.234'));
    }

    public function testItRejectsAnInvalidAddressOrAmount(): void
    {
        $this->assertThrows(fn () => Upi::payee('shop', 'Shop'), InvalidPayload::class, 'The UPI address "shop" is not a valid VPA.');
        $this->assertThrows(fn () => Upi::payee('shop@okaxis', 'Shop')->amount(0), InvalidPayload::class);
        $this->assertThrows(fn () => Upi::payee('shop@okaxis', 'Shop')->amount(str_repeat('9', 400)), InvalidPayload::class);
        $this->assertThrows(fn () => Upi::payee("shop@okaxis\n", 'Shop'), InvalidPayload::class);

        $this->expectException(InvalidPayload::class);

        Upi::payee('shop@okaxis', 'Shop')->amount('1.234');
    }
}
