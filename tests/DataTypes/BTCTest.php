<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes\BTC;
use DefectiveCode\QrCode\Tests\TestCase;

class BTCTest extends TestCase
{
    public function testItKeepsThe4xPayloads(): void
    {
        $this->assertSame('bitcoin:btcaddress?amount=0.0034', (string) new BTC('btcaddress', 0.0034));
        $this->assertSame('bitcoin:btcaddress?amount=0.0034&label=label', (string) new BTC('btcaddress', 0.0034, ['label' => 'label']));
        $this->assertSame(
            'bitcoin:btcaddress?amount=0.0034&label=label&message=message&r='.urlencode('https://www.returnaddress.com'),
            (string) new BTC('btcaddress', 0.0034, ['label' => 'label', 'message' => 'message', 'returnAddress' => 'https://www.returnaddress.com']),
        );
        $this->assertSame('bitcoin:1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa?', (string) new BTC('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa'));
        $this->assertSame('bitcoin:addr?amount=0', (string) new BTC('addr', 0));
    }

    /**
     * @see https://github.com/bitcoin/bips/blob/master/bip-0021.mediawiki#examples
     */
    public function testItFollowsBip21AndNeverWritesExponents(): void
    {
        $address = '175tWpb8K1S7NmH4Zx6rewF9WQrcZv245W';

        $this->assertSame("bitcoin:{$address}?amount=0.00001", (string) new BTC($address, 0.00001));
        $this->assertEquals(new BTC($address), BTC::parse("bitcoin:{$address}?somethingyoudontunderstand=50&somethingelseyoudontget=999"));
        $this->assertNull(BTC::parse("bitcoin:{$address}?req-somethingyoudontunderstand=50&req-somethingelseyoudontget=999"));
        $this->assertNull(BTC::parse("bitcoin:{$address}?amount=1,5"));
        $this->assertNull(BTC::parse("bitcoin:{$address}?lightning=lnbc1"));
    }

    public function testItPercentEncodesTheQuery(): void
    {
        $this->assertSame('bitcoin:addr?amount=1&label=Hello%20World%20%26%20co', (string) new BTC('addr', 1, ['label' => 'Hello World & co']));
    }

    public function testItBuildsFluentlyAndParsesItsOwnPayload(): void
    {
        $btc = BTC::address('addr')->amount(1)->label('x');

        $this->assertEquals(new BTC('addr', 1, ['label' => 'x']), $btc);
        $this->assertEquals($btc, BTC::parse((string) $btc));
        $this->assertEquals(new BTC('btcaddress', '0.0034', ['label' => 'a b', 'message' => 'm', 'returnAddress' => 'https://x.test']), BTC::parse('bitcoin:btcaddress?amount=0.0034&label=a+b&message=m&r=https%3A%2F%2Fx.test'));
        $this->assertNull(BTC::parse('litecoin:addr'));
    }
}
