<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\DataTypes\BTC;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Crypto;
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class CryptoTest extends TestCase
{
    public const string SEGWIT = 'BC1QW508D6QEJXTDG4Y5R3ZARVARY0C5XW7KV8F3T4';

    public const string EIP55 = '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed';

    public function testItWritesLowercaseBech32AndRoundTrips(): void
    {
        $crypto = new Crypto(Currency::Bitcoin, self::SEGWIT, 0.001, 'Ada');

        $this->assertSame('bitcoin:bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4?amount=0.001&label=Ada', (string) $crypto);
        $this->assertEquals($crypto, Crypto::parse((string) $crypto));
        $this->assertEquals($crypto, Crypto::bitcoin(self::SEGWIT)->amount('0.00100')->label('Ada'));
        $this->assertSame('bitcoin:1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa?message=Thanks%20%26%20bye', (string) Crypto::bitcoin('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa')->message('Thanks & bye'));
        $this->assertSame('bitcoincash:qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a?amount=1', (string) Crypto::bitcoinCash('bitcoincash:qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a')->amount('1.0'));
        $this->assertSame('solana:So11111111111111111111111111111111111111112?amount=0.000000001', (string) Crypto::solana('So11111111111111111111111111111111111111112')->amount('0.000000001'));
    }

    public function testItWritesEvmAmountsAsIntegerWeiWithTheChainId(): void
    {
        $ethereum = new Crypto(Currency::Ethereum, strtolower(self::EIP55), 1.5);
        $polygon = Crypto::polygon(strtolower(self::EIP55))->amount('1.5');

        $this->assertSame('ethereum:0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed@1?value=1500000000000000000', (string) $ethereum);
        $this->assertEquals($ethereum, Crypto::parse('ethereum:'.self::EIP55.'?value=1.5e+18'));
        $this->assertEquals(Crypto::ethereum(self::EIP55)->amount('1'), Crypto::parse('ethereum:'.self::EIP55.'@1?value=1.0e18'));
        $this->assertSame('ethereum:0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed@137?value=1500000000000000000', (string) $polygon);
        $this->assertSame('ethereum:0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed@43114?value=1', (string) Crypto::avalanche(self::EIP55)->amount('0.000000000000000001'));
        $this->assertEquals($ethereum, Crypto::parse((string) $ethereum));
        $this->assertEquals($polygon, Crypto::parse((string) $polygon));
        $this->assertEquals(Crypto::ethereum(self::EIP55)->amount('2.014'), Crypto::parse('ethereum:0x5aaeb6053f3e94c9b9a09f33669435e7ef1beaed?value=2.014e18'));
        $this->assertNull(Crypto::parse('ethereum:0x5aaeb6053f3e94c9b9a09f33669435e7ef1beaed?value=1.5'));
        $this->assertNull(Crypto::parse('ethereum:0x5aaeb6053f3e94c9b9a09f33669435e7ef1beaed?value=0'));
    }

    /**
     * @see https://docs.getmonero.org/public-address/standard-address/
     */
    public function testItRenamesTheMoneroKeys(): void
    {
        $monero = Crypto::monero(CurrencyTest::MONERO)->amount('0.000000000001')->label('Ada')->message('Rent');

        $this->assertSame('monero:'.CurrencyTest::MONERO.'?tx_amount=0.000000000001&recipient_name=Ada&tx_description=Rent', (string) $monero);
        $this->assertEquals($monero, Crypto::parse((string) $monero));
    }

    public function testItRejectsBadAddressesAmountsAndFields(): void
    {
        $this->assertThrows(fn () => Crypto::bitcoin(substr(self::SEGWIT, 0, -1).'5'), InvalidPayload::class, 'The Bitcoin address "BC1QW508D6QEJXTDG4Y5R3ZARVARY0C5XW7KV8F3T5" is malformed or fails its checksum.');
        $this->assertThrows(fn () => Crypto::bitcoin(self::SEGWIT)->amount('0.000000001'), InvalidPayload::class, 'The amount "0.000000001" is out of range or has more than 8 decimals.');
        $this->assertStringEndsWith('?amount=0.0000001', (string) Crypto::bitcoin(self::SEGWIT)->amount(1.0E-7));
        $this->assertThrows(fn () => Crypto::bitcoin(self::SEGWIT)->amount(1.0E-9), InvalidPayload::class);
        $this->assertThrows(fn () => Crypto::bitcoin(self::SEGWIT)->amount(0), InvalidPayload::class);
        $this->assertThrows(fn () => Crypto::bitcoin(self::SEGWIT)->amount(str_repeat('9', 21)), InvalidPayload::class);
        $this->assertThrows(fn () => Crypto::ethereum(self::EIP55)->amount('1.5')->label('x'), InvalidPayload::class, 'Ethereum payments have no label.');
        $this->assertThrows(fn () => Crypto::ethereum('0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAeD'), InvalidPayload::class);
    }

    public function testItParsesStrictlyAboutKeysChainsAndChecksums(): void
    {
        collect([
            'bitcoin:'.substr(self::SEGWIT, 0, -1).'5?amount=1',
            'bitcoin:'.self::SEGWIT.'?amount=0.000000001',
            'bitcoin:'.self::SEGWIT.'?req-foo=1',
            'bitcoin:'.self::SEGWIT.'?lightning=lnbc1',
            'bitcoin:'.self::SEGWIT.'?r=https://x.test',
            'bitcoin:'.self::SEGWIT.'?',
            'bitcoin:'.self::SEGWIT.'@137',
            'ethereum:'.self::EIP55.'@999?value=1',
            'ethereum:'.self::EIP55.'?label=x',
            'ethereum:'.self::EIP55.'/transfer?address='.self::EIP55,
            'monero:'.CurrencyTest::MONERO.'?amount=1',
            'bitcoin:'.self::SEGWIT.'?amount=1&amount=2',
            'bitcoin:'.self::SEGWIT.'@1',
            'bitcoin:'.str_repeat('1', 100000),
        ])->each(fn (string $payload) => $this->assertNull(Crypto::parse($payload), $payload));

        $this->assertThrows(fn () => Crypto::solana('So11111111111111111111111111111111111111112')->amount('18446744073.709551616'), InvalidPayload::class);
        $this->assertSame('18446744073.709551615', Crypto::solana('So11111111111111111111111111111111111111112')->amount('18446744073.709551615')->amount);
        $this->assertSame('0.00001', Crypto::bitcoin(self::SEGWIT)->amount(0.00001)->amount);
        $this->assertSame('1234567.12345678', Crypto::bitcoin(self::SEGWIT)->amount(1234567.12345678)->amount);

        $this->assertEquals(Crypto::bitcoin(self::SEGWIT), Crypto::parse('BITCOIN:'.self::SEGWIT));
    }

    public function testItDetectsCryptoForARealAddressAndFallsBackToBtc(): void
    {
        $this->assertEquals(Crypto::bitcoin('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa')->amount('0.5'), DataTypes::detect((string) new BTC('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', 0.5)));
        $this->assertInstanceOf(BTC::class, DataTypes::detect('bitcoin:btcaddress?'));
        $this->assertInstanceOf(BTC::class, DataTypes::detect('bitcoin:1Wh4bh'));
        $this->assertEquals(Crypto::bitcoin(self::SEGWIT)->amount('1'), DataTypes::detect('BITCOIN:'.self::SEGWIT.'?AMOUNT=1'));
        $this->assertNull(Crypto::parse('ethereum:'.self::EIP55.'?VALUE=1'));
        $this->assertNull(DataTypes::detect('bitcoin:'.self::SEGWIT.'?lightning=lnbc1'));
        $this->assertNull(DataTypes::detect('bitcoin:'.self::SEGWIT.'?req-somethingyoudontunderstand=50'));
        $this->assertEquals(Crypto::polygon(self::EIP55), DataTypes::detect('ethereum:'.self::EIP55.'@137'));
    }
}
