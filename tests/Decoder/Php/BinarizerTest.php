<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Decoder\Php;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Shared\Image\Luma;
use DefectiveCode\QrCode\Decoder\Php\Binarizer;
use DefectiveCode\QrCode\Tests\Fixtures\Corpus;

class BinarizerTest extends TestCase
{
    protected const int MODULE = 8;

    public function testItReadsEveryModuleCentreUnderAFourToOneLightingGradient(): void
    {
        $matrix = Corpus::matrix('https://defectivecode.com/qr');
        $side = ($matrix->size + 8) * self::MODULE;
        $dark = fn (int $x, int $y) => $x >= 4 && $y >= 4 && $x < $matrix->size + 4 && $y < $matrix->size + 4 && $matrix->isDark($x - 4, $y - 4);
        $pixels = implode(array_map(fn (int $index) => chr(0xFF & (int) (($dark(intdiv($index % $side, self::MODULE), intdiv(intdiv($index, $side), self::MODULE)) ? 50 : 240) * (1 - 0.75 * ($index % $side) / $side))), range(0, $side * $side - 1)));
        $bits = Binarizer::bits(new Luma($side, $side, $pixels, 1.0));

        $this->assertSame([], collect(range(0, $matrix->size ** 2 - 1))
            ->reject(fn (int $index) => ($bits->at(($index % $matrix->size + 4.5) * self::MODULE, (intdiv($index, $matrix->size) + 4.5) * self::MODULE) === "\x01") === $matrix->isDark($index % $matrix->size, intdiv($index, $matrix->size)))
            ->values()
            ->all());
    }

    public function testAUniformFrameHasNoDarkPixels(): void
    {
        $this->assertStringNotContainsString("\x01", Binarizer::bits(new Luma(320, 240, str_repeat("\x80", 320 * 240), 1.0))->bits);
    }
}
