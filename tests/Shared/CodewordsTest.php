<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared;

use DefectiveCode\QrCode\Shared\Version;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Codewords;
use DefectiveCode\QrCode\Encoder\Php\Segment;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Encoder\EncodeOptions;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class CodewordsTest extends TestCase
{
    public function testItTerminatesAndPadsTheDataCodewords(): void
    {
        $codewords = Codewords::for(Segment::for('HELLO WORLD', new EncodeOptions), 1, ErrorCorrection::Quartile);

        $this->assertSame([32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236], array_slice($codewords, 0, 13));
    }

    public function testItAppendsReedSolomonErrorCorrection(): void
    {
        $codewords = Codewords::for(Segment::for('HELLO WORLD', new EncodeOptions), 1, ErrorCorrection::Medium);

        $this->assertSame([32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236, 17, 236, 17, 196, 35, 39, 119, 235, 215, 231, 226, 93, 23], $codewords);
    }

    #[DataProvider('layouts')]
    public function testItMapsEveryInterleavedCodewordToTheBlockItCameFrom(int $version, ErrorCorrection $errorCorrection): void
    {
        $codewords = new class extends Codewords
        {
            /**
             * @return list<int>
             */
            public static function tags(int $version, ErrorCorrection $errorCorrection): array
            {
                $blocks = self::blocks(range(0, Version::dataCodewords($version, $errorCorrection) - 1), $version, $errorCorrection);
                $ecc = Version::eccCodewordsPerBlock($version, $errorCorrection);

                return [
                    ...self::interleave($blocks->map(fn (array $block, int $index) => array_fill(0, count($block), $index))),
                    ...self::interleave($blocks->map(fn (array $block, int $index) => array_fill(0, $ecc, $index))),
                ];
            }
        };

        $tags = $codewords::tags($version, $errorCorrection);

        $this->assertCount(Codewords::total($version), $tags);
        $this->assertSame($tags, array_map(fn (int $codeword) => Codewords::block($codeword, $version, $errorCorrection), array_keys($tags)));
    }

    public function testItCountsEveryCodewordInTheSymbol(): void
    {
        $this->assertSame([26, 3706], [Codewords::total(1), Codewords::total(40)]);
    }

    #[DataProvider('capacities')]
    public function testItReservesTheMisdecodeProtectionCodewords(int $version, ErrorCorrection $errorCorrection, int $correctable): void
    {
        $this->assertSame($correctable, Codewords::correctable($version, $errorCorrection));
    }

    /**
     * @return array<string, array{int, ErrorCorrection}>
     */
    public static function layouts(): array
    {
        return [
            '1-M single block' => [1, ErrorCorrection::Medium],
            '3-Q equal blocks' => [3, ErrorCorrection::Quartile],
            '5-H short and long blocks' => [5, ErrorCorrection::High],
            '25-H short and long blocks' => [25, ErrorCorrection::High],
        ];
    }

    /**
     * @return array<string, array{int, ErrorCorrection, int}>
     */
    public static function capacities(): array
    {
        return [
            '1-L p=3' => [1, ErrorCorrection::Low, 2],
            '1-M p=2' => [1, ErrorCorrection::Medium, 4],
            '2-L p=2' => [2, ErrorCorrection::Low, 4],
            '3-L p=1' => [3, ErrorCorrection::Low, 7],
            '5-Q p=0' => [5, ErrorCorrection::Quartile, 9],
        ];
    }
}
