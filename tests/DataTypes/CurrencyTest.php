<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Currency;

class CurrencyTest extends TestCase
{
    public const string MONERO = '4AdUndXHHZ6cfufTMvppY6JwXNouMBzSkbLYfpAV5Usx3skxNgYeYTRj5UzqtReoS44qo9mtmXCqY45DJ852K5Jv2684Rge';

    public function testItCarriesTheSchemeChainDecimalsAndKeysOfEachCase(): void
    {
        $this->assertSame(
            [
                'Bitcoin' => ['bitcoin', null, 8, 'amount'],
                'Litecoin' => ['litecoin', null, 8, 'amount'],
                'Dogecoin' => ['dogecoin', null, 8, 'amount'],
                'BitcoinCash' => ['bitcoincash', null, 8, 'amount'],
                'Ethereum' => ['ethereum', 1, 18, 'value'],
                'Polygon' => ['ethereum', 137, 18, 'value'],
                'BnbSmartChain' => ['ethereum', 56, 18, 'value'],
                'Arbitrum' => ['ethereum', 42161, 18, 'value'],
                'Optimism' => ['ethereum', 10, 18, 'value'],
                'Base' => ['ethereum', 8453, 18, 'value'],
                'Avalanche' => ['ethereum', 43114, 18, 'value'],
                'Monero' => ['monero', null, 12, 'tx_amount'],
                'Solana' => ['solana', null, 9, 'amount'],
            ],
            collect(Currency::cases())->mapWithKeys(fn (Currency $currency) => [$currency->name => [$currency->scheme(), $currency->chainId(), $currency->decimals(), $currency->keys()['amount']]])->all(),
        );
        $this->assertSame(['amount' => 'tx_amount', 'label' => 'recipient_name', 'message' => 'tx_description'], Currency::Monero->keys());
        $this->assertSame(['amount' => 'value', 'label' => null, 'message' => null], Currency::Base->keys());
    }

    /**
     * @see https://github.com/bitcoin/bips/blob/master/bip-0173.mediawiki#test-vectors
     * @see https://github.com/bitcoincashorg/bitcoincash.org/blob/master/spec/cashaddr.md#examples-of-address-translation
     * @see https://github.com/ethereum/ERCs/blob/master/ERCS/erc-55.md#test-cases
     * @see https://docs.getmonero.org/public-address/standard-address/
     */
    public function testItAcceptsRealAddressesAndRejectsAOneCharacterChange(): void
    {
        collect([
            [Currency::Bitcoin, 'BC1QW508D6QEJXTDG4Y5R3ZARVARY0C5XW7KV8F3T4', 'BC1QW508D6QEJXTDG4Y5R3ZARVARY0C5XW7KV8F3T5'],
            [Currency::Bitcoin, 'bc1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vqzk5jj0', 'bc1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vqzk5jj1'],
            [Currency::Bitcoin, '1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', '1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNb'],
            [Currency::Litecoin, 'LVg2kJoFNg45Nbpy53h7Fe1wKyeXVRhMH9', 'LVg2kJoFNg45Nbpy53h7Fe1wKyeXVRhMH8'],
            [Currency::Dogecoin, 'DH5yaieqoZN36fDVciNyRueRGvGLR3mr7L', 'DH5yaieqoZN36fDVciNyRueRGvGLR3mr7M'],
            [Currency::BitcoinCash, 'bitcoincash:qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a', 'qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6b'],
            [Currency::Ethereum, '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed', '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAeD'],
            [Currency::Monero, self::MONERO, substr(self::MONERO, 0, -1).'f'],
            [Currency::Solana, 'So11111111111111111111111111111111111111112', 'So1111111111111111111111111111111111111111'],
        ])->each(function (array $row): void {
            $this->assertTrue($row[0]->valid($row[1]), $row[1]);
            $this->assertFalse($row[0]->valid($row[2]), $row[2]);
        });

        $this->assertTrue(Currency::Polygon->valid('0x5aaeb6053f3e94c9b9a09f33669435e7ef1beaed'));
        $this->assertFalse(Currency::Bitcoin->valid('LVg2kJoFNg45Nbpy53h7Fe1wKyeXVRhMH9'));
        $this->assertFalse(Currency::Bitcoin->valid(str_repeat('1', 5000)));
        $this->assertFalse(Currency::Bitcoin->valid('1Wh4bh'));
        $this->assertFalse(Currency::Bitcoin->valid('17GuhfEA8T1Zvj872QAa'));
    }

    public function testItNormalisesBech32CashAddrAndEvmAddresses(): void
    {
        $this->assertSame('bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kv8f3t4', Currency::Bitcoin->normalised('BC1QW508D6QEJXTDG4Y5R3ZARVARY0C5XW7KV8F3T4'));
        $this->assertSame('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', Currency::Bitcoin->normalised('1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa'));
        $this->assertSame('qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a', Currency::BitcoinCash->normalised('BITCOINCASH:QPM2QSZNHKS23Z7629MMS6S4CWEF74VCWVY22GDX6A'));
        $this->assertTrue(Currency::BitcoinCash->valid('bitcoincash:ppm2qsznhks23z7629mms6s4cwef74vcwvn0h829pq'));
        $this->assertFalse(Currency::BitcoinCash->valid('bitcoincash:a5a8yrhz'));
        $this->assertFalse(Currency::BitcoinCash->valid('BITCOINCASH:qpm2qsznhks23z7629mms6s4cwef74vcwvy22gdx6a'));
        $this->assertFalse(Currency::BitcoinCash->valid('bitcoincash:qpzry9x8gf2tvdw0s3jn54khce6mua7lcw20ayyn'));
        $this->assertSame('0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed', Currency::Arbitrum->normalised('0x5AAEB6053F3E94C9B9A09F33669435E7EF1BEAED'));
    }
}
