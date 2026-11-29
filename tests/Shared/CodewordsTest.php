<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Codewords;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class CodewordsTest extends TestCase
{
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
