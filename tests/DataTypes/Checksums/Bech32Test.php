<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes\Checksums;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Checksums\Bech32;

class Bech32Test extends TestCase
{
    /**
     * @see https://github.com/bitcoin/bips/blob/master/bip-0173.mediawiki#test-vectors
     * @see https://github.com/bitcoin/bips/blob/master/bip-0350.mediawiki#test-vectors-for-bech32m
     */
    public function testItDecodesTheValidStringsOfEachVariant(): void
    {
        collect([
            'A12UEL5L' => 'bech32',
            'a12uel5l' => 'bech32',
            'an83characterlonghumanreadablepartthatcontainsthenumber1andtheexcludedcharactersbio1tt5tgs' => 'bech32',
            'abcdef1qpzry9x8gf2tvdw0s3jn54khce6mua7lmqqqxw' => 'bech32',
            '11qqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqc8247j' => 'bech32',
            'split1checkupstagehandshakeupstreamerranterredcaperred2y9e3w' => 'bech32',
            '?1ezyfcl' => 'bech32',
            'A1LQFN3A' => 'bech32m',
            'a1lqfn3a' => 'bech32m',
            'an83characterlonghumanreadablepartthatcontainsthetheexcludedcharactersbioandnumber11sg7hg6' => 'bech32m',
            'abcdef1l7aum6echk45nj3s0wdvt2fg8x9yrzpqzd3ryx' => 'bech32m',
            '11llllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllllludsr8' => 'bech32m',
            'split1checkupstagehandshakeupstreamerranterredcaperredlc445v' => 'bech32m',
            '?1v759aa' => 'bech32m',
        ])->each(fn (string $variant, string $encoded) => $this->assertSame($variant, Bech32::decode($encoded)['variant'] ?? null, $encoded));
    }

    /**
     * @see https://github.com/bitcoin/bips/blob/master/bip-0173.mediawiki#test-vectors
     * @see https://github.com/bitcoin/bips/blob/master/bip-0350.mediawiki#test-vectors-for-bech32m
     */
    public function testItRejectsTheInvalidStringsOfEachVariant(): void
    {
        collect([
            "\x201nwldj5", "\x7F1axkwrx", "\x801eym55h", 'an84characterslonghumanreadablepartthatcontainsthenumber1andtheexcludedcharactersbio1569pvx',
            'pzry9x0s0muk', '1pzry9x0s0muk', 'x1b4n0q5v', 'li1dgmt3', "de1lg7wt\xFF", 'A1G7SGD8', '10a06t8', '1qzzfhee',
            "\x201xj0phk", "\x7F1g6xzxy", "\x801vctc34", 'an84characterslonghumanreadablepartthatcontainsthetheexcludedcharactersbioandnumber11d6pts4',
            'qyrz8wqd2c9m', '1qyrz8wqd2c9m', 'y1b0jsk6g', 'lt1igcx5c0', 'in1muywd', 'mm1crxm3i', 'au1s5cgom', 'M1VUXWEZ', '16plkw9', '1p2gdwpf',
        ])->each(fn (string $encoded) => $this->assertNull(Bech32::decode($encoded), $encoded));
    }

    public function testItLiftsTheLengthLimitWhenAsked(): void
    {
        $this->assertNull(Bech32::decode('an84characterslonghumanreadablepartthatcontainsthenumber1andtheexcludedcharactersbio1569pvx'));
        $this->assertSame('bech32', Bech32::decode('an84characterslonghumanreadablepartthatcontainsthenumber1andtheexcludedcharactersbio1569pvx', limit: false)['variant'] ?? null);
    }

    /**
     * @see https://github.com/bitcoin/bips/blob/master/bip-0350.mediawiki#test-vectors-for-v0-v16-native-segregated-witness-addresses
     */
    public function testItReadsTheValidSegwitAddresses(): void
    {
        collect([
            'BC1QW508D6QEJXTDG4Y5R3ZARVARY0C5XW7KV8F3T4' => '0014751e76e8199196d454941c45d1b3a323f1433bd6',
            'tb1qrp33g0q5c5txsp9arysrx4k6zdkfs4nce4xj0gdcccefvpysxf3q0sl5k7' => '00201863143c14c5166804bd19203356da136c985678cd4d27a1b8c6329604903262',
            'bc1pw508d6qejxtdg4y5r3zarvary0c5xw7kw508d6qejxtdg4y5r3zarvary0c5xw7kt5nd6y' => '5128751e76e8199196d454941c45d1b3a323f1433bd6751e76e8199196d454941c45d1b3a323f1433bd6',
            'BC1SW50QGDZ25J' => '6002751e',
            'bc1zw508d6qejxtdg4y5r3zarvaryvaxxpcs' => '5210751e76e8199196d454941c45d1b3a323',
            'tb1qqqqqp399et2xygdj5xreqhjjvcmzhxw4aywxecjdzew6hylgvsesrxh6hy' => '0020000000c4a5cad46221b2a187905e5266362b99d5e91c6ce24d165dab93e86433',
            'tb1pqqqqp399et2xygdj5xreqhjjvcmzhxw4aywxecjdzew6hylgvsesf3hn0c' => '5120000000c4a5cad46221b2a187905e5266362b99d5e91c6ce24d165dab93e86433',
            'bc1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vqzk5jj0' => '512079be667ef9dcbbac55a06295ce870b07029bfcdb2dce28d959f2815b16f81798',
        ])->each(function (string $script, string $address): void {
            $witness = Bech32::witness(substr(strtolower($address), 0, 2), $address);

            $this->assertNotNull($witness, $address);
            $this->assertSame($script, sprintf('%02x%02x', $witness['version'] === 0 ? 0 : 0x50 + $witness['version'], strlen($witness['program'])).bin2hex($witness['program']));
        });
    }

    /**
     * @see https://github.com/bitcoin/bips/blob/master/bip-0350.mediawiki#test-vectors-for-v0-v16-native-segregated-witness-addresses
     */
    public function testItRejectsTheInvalidSegwitAddresses(): void
    {
        collect([
            'tc1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vq5zuyut',
            'bc1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vqh2y7hd',
            'tb1z0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vqglt7rf',
            'BC1S0XLXVLHEMJA6C4DQV22UAPCTQUPFHLXM9H8Z3K2E72Q4K9HCZ7VQ54WELL',
            'bc1qw508d6qejxtdg4y5r3zarvary0c5xw7kemeawh',
            'tb1q0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vq24jc47',
            'bc1p38j9r5y49hruaue7wxjce0updqjuyyx0kh56v8s25huc6995vvpql3jow4',
            'BC130XLXVLHEMJA6C4DQV22UAPCTQUPFHLXM9H8Z3K2E72Q4K9HCZ7VQ7ZWS8R',
            'bc1pw5dgrnzv',
            'bc1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7v8n0nx0muaewav253zgeav',
            'BC1QR508D6QEJXTDG4Y5R3ZARVARYV98GJ9P',
            'tb1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vq47Zagq',
            'bc1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7v07qwwzcrf',
            'tb1p0xlxvlhemja6c4dqv22uapctqupfhlxm9h8z3k2e72q4k9hcz7vpggkg4j',
            'bc1gmk9yu',
        ])->each(function (string $address): void {
            $this->assertNull(Bech32::witness('bc', $address), $address);
            $this->assertNull(Bech32::witness('tb', $address), $address);
        });
    }
}
