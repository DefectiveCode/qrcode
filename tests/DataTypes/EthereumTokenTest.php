<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Currency;
use DefectiveCode\QrCode\DataTypes\EthereumToken;
use DefectiveCode\QrCode\Exceptions\InvalidPayload;

class EthereumTokenTest extends TestCase
{
    public const string USDC = '0xA0b86991c6218b36c1d19D4a2e9Eb0cE3606eB48';

    /**
     * @see https://eips.ethereum.org/EIPS/eip-681
     */
    public function testItParsesTheEip681ExampleAndNormalisesTheAddresses(): void
    {
        $token = EthereumToken::parse('ethereum:0x89205a3a3b2a69de6dbf7f01ed13b2108b2c43e7/transfer?address=0x8e23ee67d1332ad560396262c48ffbb01f93d052&uint256=1');

        $this->assertEquals(new EthereumToken('0x89205a3a3b2a69de6dbf7f01ed13b2108b2c43e7', '0x8e23ee67d1332ad560396262c48ffbb01f93d052', 1, 0), $token);
        $this->assertSame('ethereum:0x89205A3A3b2A69De6Dbf7f01ED13B2108B2c43e7@1/transfer?address=0x8e23Ee67d1332aD560396262C48ffbB01F93D052&uint256=1', (string) $token);
        $this->assertEquals($token, DataTypes::detect((string) $token));
    }

    public function testItConvertsTheAmountWithTheTokenDecimalsAndChain(): void
    {
        $polygon = EthereumToken::transfer(self::USDC, CryptoTest::EIP55, '1.5', 6)->chain(Currency::Polygon);

        $this->assertSame('ethereum:'.self::USDC.'@1/transfer?address='.CryptoTest::EIP55.'&uint256=1500000', (string) EthereumToken::transfer(strtolower(self::USDC), CryptoTest::EIP55, '1.5', 6));
        $this->assertSame('ethereum:'.self::USDC.'@137/transfer?address='.CryptoTest::EIP55.'&uint256=1500000', (string) $polygon);
        $this->assertSame('ethereum:'.self::USDC.'@1/transfer?address='.CryptoTest::EIP55.'&uint256=250000000000000000000', (string) EthereumToken::transfer(self::USDC, CryptoTest::EIP55, 250, 18));
        $this->assertEquals(new EthereumToken(self::USDC, CryptoTest::EIP55, '1500000', 0, Currency::Polygon), EthereumToken::parse((string) $polygon));
        $this->assertEquals(new EthereumToken(self::USDC, CryptoTest::EIP55, '2014000000000000000', 0), EthereumToken::parse('ethereum:'.self::USDC.'/transfer?address='.CryptoTest::EIP55.'&uint256=2.014e18'));
    }

    public function testItRejectsANonEvmChainBadAddressesAndAmounts(): void
    {
        $this->assertThrows(fn () => EthereumToken::transfer(self::USDC, CryptoTest::EIP55, 1, 6)->chain(Currency::Bitcoin), InvalidPayload::class, 'Token transfers need an EVM chain (Bitcoin).');
        $this->assertThrows(fn () => EthereumToken::transfer(self::USDC, '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAeD', 1, 6), InvalidPayload::class, 'The Ethereum address');
        $this->assertThrows(fn () => EthereumToken::transfer(self::USDC, CryptoTest::EIP55, '1.0000001', 6), InvalidPayload::class);
        $this->assertThrows(fn () => EthereumToken::transfer(self::USDC, CryptoTest::EIP55, 1, 78), InvalidPayload::class);
        $this->assertThrows(fn () => EthereumToken::transfer(self::USDC, CryptoTest::EIP55, '1', PHP_INT_MAX), InvalidPayload::class, 'The token decimals must be 0 to 77');
        $this->assertThrows(fn () => EthereumToken::transfer(self::USDC, CryptoTest::EIP55, '1', 100_000_000), InvalidPayload::class, 'The token decimals must be 0 to 77');
        $this->assertThrows(fn () => EthereumToken::transfer(self::USDC, CryptoTest::EIP55, '115792089237316195423570985008687907853269984665640564039457584007913129639936', 0), InvalidPayload::class);
        $this->assertSame(EthereumToken::MAXIMUM, EthereumToken::transfer(self::USDC, CryptoTest::EIP55, EthereumToken::MAXIMUM, 0)->amount);

        collect([
            'ethereum:'.self::USDC.'/transfer?address='.CryptoTest::EIP55,
            'ethereum:'.self::USDC.'/transfer?address='.CryptoTest::EIP55.'&uint256=1&gas=1',
            'ethereum:'.self::USDC.'@999/transfer?address='.CryptoTest::EIP55.'&uint256=1',
            'ethereum:'.self::USDC.'/transfer?address='.CryptoTest::EIP55.'&uint256=1.5',
            'ethereum:'.self::USDC.'/approve?address='.CryptoTest::EIP55.'&uint256=1',
            'ethereum:'.self::USDC.'/TRANSFER?address='.CryptoTest::EIP55.'&uint256=1',
            'ethereum:'.self::USDC.'/transfer?uint256=1&address='.CryptoTest::EIP55,
            'ethereum:'.self::USDC.'/transfer?address='.CryptoTest::EIP55.'&uint256=1&uint256=2',
        ])->each(fn (string $payload) => $this->assertNull(EthereumToken::parse($payload), $payload));
    }
}
