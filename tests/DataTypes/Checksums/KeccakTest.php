<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes\Checksums;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Checksums\Base58;
use DefectiveCode\QrCode\DataTypes\Checksums\Keccak;

class KeccakTest extends TestCase
{
    /**
     * @see https://github.com/XKCP/XKCP Keccak[r=1088,c=512]; the 135, 136 and 200 byte rows are OpenSSL 3.6 KECCAK-256 digests
     */
    public function testItHashesTheReferenceVectors(): void
    {
        collect([
            '' => 'c5d2460186f7233c927e7db2dcc703c0e500b653ca82273b7bfad8045d85a470',
            'abc' => '4e03657aea45a94fc7d47ba826c8d667c0d1e6e33a64a036ec44f58fa12d6c45',
            str_repeat("\xA3", 135) => '3d28d08c3dacab77392064a939f3e7f8d03f2e02e2c664ac08a05f63ac652626',
            str_repeat("\xA3", 136) => 'b82d89d96e5575d11a9e1f4cabb2a45e60899e69a19a724cd796bdcf13511018',
            str_repeat("\xA3", 200) => '3a57666b048777f2c953dc4456f45a2588e1cb6f2da760122d530ac2ce607d4a',
        ])->each(fn (string $digest, string $bytes) => $this->assertSame($digest, bin2hex(Keccak::hash256($bytes))));
    }

    /**
     * @see https://github.com/ethereum/ERCs/blob/master/ERCS/erc-55.md#test-cases
     */
    public function testItChecksumsTheEip55Addresses(): void
    {
        collect([
            '0x52908400098527886E0F7030069857D2E4169EE7',
            '0x8617E340B3D01FA5F11F306F4090FD50E238070D',
            '0xde709f2102306220921060314715629080e2fb77',
            '0x27b1fdb04752bbc536007a920d24acb045561c26',
            '0x5aAeb6053F3E94C9b9A09f33669435E7Ef1BeAed',
            '0xfB6916095ca1df60bB79Ce92cE3Ea74c37c5d359',
            '0xdbF03B407c01E7cD3CBea99509d93f8DDDC8C6FB',
            '0xD1220A0cf47c7B9Be7A2E6BA89F429762e7b9aDb',
        ])->each(fn (string $address) => $this->assertSame($address, $this->checksum($address)));
    }

    /**
     * @see https://docs.getmonero.org/public-address/standard-address/
     */
    public function testItChecksumsTheMoneroStandardAddress(): void
    {
        $bytes = (string) Base58::monero('4AdUndXHHZ6cfufTMvppY6JwXNouMBzSkbLYfpAV5Usx3skxNgYeYTRj5UzqtReoS44qo9mtmXCqY45DJ852K5Jv2684Rge');

        $this->assertSame('a57120a3', bin2hex(substr(Keccak::hash256(substr($bytes, 0, -4)), 0, 4)));
    }

    protected function checksum(string $address): string
    {
        $hex = strtolower(substr($address, 2));
        $hash = bin2hex(Keccak::hash256($hex));

        return '0x'.implode(array_map(fn (string $character, int $index) => hexdec($hash[$index]) >= 8 ? strtoupper($character) : $character, str_split($hex), array_keys(str_split($hex))));
    }
}
