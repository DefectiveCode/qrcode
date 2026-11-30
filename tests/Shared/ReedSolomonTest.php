<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared;

use Random\Randomizer;
use Random\Engine\Mt19937;
use DefectiveCode\QrCode\Shared\Version;
use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Codewords;
use DefectiveCode\QrCode\Shared\ReedSolomon;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Shared\ErrorCorrection;

class ReedSolomonTest extends TestCase
{
    #[DataProvider('symbols')]
    public function testItReturnsACleanBlockUnchanged(int $version, ErrorCorrection $errorCorrection): void
    {
        $block = self::block($version, $errorCorrection);

        $this->assertSame($block, ReedSolomon::correct($block, Version::eccCodewordsPerBlock($version, $errorCorrection), Codewords::correctable($version, $errorCorrection)));
    }

    #[DataProvider('symbols')]
    public function testItRestoresTheBlockFromAsManyErrorsAsItCanCorrect(int $version, ErrorCorrection $errorCorrection): void
    {
        $block = self::block($version, $errorCorrection);
        $correctable = Codewords::correctable($version, $errorCorrection);

        $this->assertSame($block, ReedSolomon::correct(self::damaged($block, $correctable, 0), Version::eccCodewordsPerBlock($version, $errorCorrection), $correctable));
    }

    #[DataProvider('symbols')]
    public function testItNeverReturnsAWrongBlockPastItsCapacity(int $version, ErrorCorrection $errorCorrection): void
    {
        $block = self::block($version, $errorCorrection);
        $ecc = Version::eccCodewordsPerBlock($version, $errorCorrection);
        $corrected = ReedSolomon::correct(self::damaged($block, Codewords::correctable($version, $errorCorrection) + 1, 0), $ecc, Codewords::correctable($version, $errorCorrection));

        $this->assertTrue($corrected === null || ReedSolomon::remainder(array_slice($corrected, 0, -$ecc), ReedSolomon::divisor($ecc)) === array_slice($corrected, -$ecc));
    }

    #[DataProvider('symbols')]
    public function testItRestoresTheDataWhenOnlyTheErrorCorrectionCodewordsAreDamaged(int $version, ErrorCorrection $errorCorrection): void
    {
        $block = self::block($version, $errorCorrection);
        $ecc = Version::eccCodewordsPerBlock($version, $errorCorrection);
        $correctable = Codewords::correctable($version, $errorCorrection);

        $this->assertSame($block, ReedSolomon::correct(self::damaged($block, $correctable, count($block) - $ecc), $ecc, $correctable));
    }

    /**
     * @return array<string, array{int, ErrorCorrection}>
     */
    public static function symbols(): array
    {
        return [
            '1-M' => [1, ErrorCorrection::Medium],
            '5-H' => [5, ErrorCorrection::High],
            '25-H' => [25, ErrorCorrection::High],
            '40-L' => [40, ErrorCorrection::Low],
        ];
    }

    /**
     * @return list<int>
     */
    protected static function block(int $version, ErrorCorrection $errorCorrection): array
    {
        $ecc = Version::eccCodewordsPerBlock($version, $errorCorrection);
        $randomizer = new Randomizer(new Mt19937($version));
        $data = array_map(fn () => $randomizer->getInt(0, 255), range(1, intdiv(Codewords::total($version), Version::errorCorrectionBlocks($version, $errorCorrection)) - $ecc));

        return [...$data, ...ReedSolomon::remainder($data, ReedSolomon::divisor($ecc))];
    }

    /**
     * @param  list<int>  $block
     * @return list<int>
     */
    protected static function damaged(array $block, int $errors, int $from): array
    {
        $randomizer = new Randomizer(new Mt19937($errors));
        $positions = array_slice($randomizer->shuffleArray(range($from, count($block) - 1)), 0, $errors);

        return array_values(array_replace($block, array_combine($positions, array_map(fn (int $position) => $block[$position] ^ $randomizer->getInt(1, 255), $positions))));
    }
}
