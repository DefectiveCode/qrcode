<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes\Checksums;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Checksums\CashAddr;

class CashAddrTest extends TestCase
{
    /**
     * @see https://github.com/bitcoincashorg/bitcoincash.org/blob/master/spec/cashaddr.md#examples-of-address-translation
     */
    public function testItValidatesTheSpecAddresses(): void
    {
        collect([
            'bitcoincash:qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a',
            'bitcoincash:qr95sy3j9xwd2ap32xkykttr4cvcu7as4y0qverfuy',
            'bitcoincash:qqq3728yw0y47sqn6l2na30mcw6zm78dzqre909m2r',
            'bitcoincash:ppm2qsznhks23z7629mms6s4cwef74vcwvn0h829pq',
            'bitcoincash:pr95sy3j9xwd2ap32xkykttr4cvcu7as4yc93ky28e',
            'bitcoincash:pqq3728yw0y47sqn6l2na30mcw6zm78dzq5ucqzc37',
            'BITCOINCASH:QPM2QSZNHKS23Z7629MMS6S4CWEF74VCWVY22GDX6A',
            'prefix:x64nx6hz',
            'p:gpf8m4h7',
            'bitcoincash:qpzry9x8gf2tvdw0s3jn54khce6mua7lcw20ayyn',
            'bchtest:testnetaddress4d6njnut',
            'bchreg:555555555555555555555555555555555555555555555udxmlmrz',
        ])->each(fn (string $address) => $this->assertTrue(CashAddr::checksum(...explode(':', strtolower(strstr($address, ':', true) ?: '').strstr($address, ':'), 2)), $address));
    }

    public function testItRejectsATypoMixedCaseOrTheWrongPrefix(): void
    {
        $this->assertFalse(CashAddr::checksum('bitcoincash', 'qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6b'));
        $this->assertFalse(CashAddr::checksum('bitcoincash', 'qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdX6a'));
        $this->assertFalse(CashAddr::checksum('bchtest', 'qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a'));
    }

    public function testItValidatesTheVersionByteAndHashLengthOfAnAddress(): void
    {
        $this->assertTrue(CashAddr::valid('bitcoincash', 'qr95sy3j9xwd2ap32xkykttr4cvcu7as4y0qverfuy'));
        $this->assertTrue(CashAddr::valid('bitcoincash', 'pqq3728yw0y47sqn6l2na30mcw6zm78dzq5ucqzc37'));
        $this->assertFalse(CashAddr::valid('prefix', 'x64nx6hz'));
        $this->assertFalse(CashAddr::valid('bitcoincash', 'qpzry9x8gf2tvdw0s3jn54khce6mua7lcw20ayyn'));
        $this->assertFalse(CashAddr::valid('bchtest', 'testnetaddress4d6njnut'));
    }
}
