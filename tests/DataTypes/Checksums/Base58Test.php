<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\DataTypes\Checksums;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\DataTypes\Checksums\Base58;

class Base58Test extends TestCase
{
    /**
     * @see https://github.com/bitcoin/bitcoin/blob/master/src/test/data/base58_encode_decode.json
     */
    public function testItDecodesBitcoinCoreVectors(): void
    {
        /** @var list<array{string, string}> $vectors */
        $vectors = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/Checksums/base58_encode_decode.json'), true);

        $this->assertCount(21, $vectors);

        collect($vectors)->each(fn (array $vector) => $this->assertSame(strtolower($vector[0]), bin2hex((string) Base58::decode($vector[1]))));
    }

    /**
     * @see https://github.com/bitcoin/bitcoin/blob/master/src/test/data/key_io_valid.json
     */
    public function testItChecksTheMainnetBase58AddressesOfBitcoinCore(): void
    {
        /** @var list<array{string, string, array{chain: string, isPrivkey: bool}}> $rows */
        $rows = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/Fixtures/Checksums/key_io_valid.json'), true);
        $vectors = collect($rows)
            ->filter(fn (array $vector) => $vector[2]['chain'] === 'main' && ! $vector[2]['isPrivkey'] && preg_match('/^(76a914|a914)/', $vector[1]) === 1);

        $this->assertCount(6, $vectors);

        $vectors->each(function (array $vector): void {
            $version = str_starts_with($vector[1], '76a914') ? 0 : 5;

            $this->assertSame($version, Base58::version($vector[0]));
            $this->assertSame(sprintf('%02x', $version).substr($vector[1], $version === 0 ? 6 : 4, 40), bin2hex((string) Base58::check($vector[0])));
        });
    }

    public function testItRejectsABadChecksumOrCharacter(): void
    {
        $this->assertNull(Base58::check('1FsSia9rv4NeEwvJ2GvXrX7LyxYspbN2mp'));
        $this->assertNull(Base58::version('1FsSia9rv4NeEwvJ2GvXrX7LyxYspbN2m0'));
        $this->assertNull(Base58::decode('0OIl'));
    }

    /**
     * @see https://docs.getmonero.org/public-address/standard-address/
     */
    public function testItDecodesAMoneroAddressInBlocks(): void
    {
        $this->assertSame(
            '12eda9fe8dfcdd25d5430ea64229d04f6b41b2e5a1587c29cd499a63eb79d117113076a02b73d130fb904c9e91075fcd16f735c6850dfadb125eb826d96a113f09a57120a3',
            bin2hex((string) Base58::monero('4AdUndXHHZ6cfufTMvppY6JwXNouMBzSkbLYfpAV5Usx3skxNgYeYTRj5UzqtReoS44qo9mtmXCqY45DJ852K5Jv2684Rge')),
        );
        $this->assertNull(Base58::monero('zzzzzzzzzzz'));
        $this->assertNull(Base58::monero('1234'));
    }
}
