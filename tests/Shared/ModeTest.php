<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Shared;

use DefectiveCode\QrCode\Shared\Mode;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ModeTest extends TestCase
{
    /**
     * @param  array{int, int, int, int}  $widths
     */
    #[DataProvider('widths')]
    public function testItWidensTheCharacterCountWithEachVersionClass(Mode $mode, array $widths): void
    {
        $this->assertSame($widths, [$mode->countBits(9), $mode->countBits(10), $mode->countBits(26), $mode->countBits(27)]);
    }

    /**
     * @return array<string, array{Mode, array{int, int, int, int}}>
     */
    public static function widths(): array
    {
        return [
            'numeric' => [Mode::Numeric, [10, 12, 12, 14]],
            'alphanumeric' => [Mode::Alphanumeric, [9, 11, 11, 13]],
            'byte' => [Mode::Byte, [8, 16, 16, 16]],
            'kanji' => [Mode::Kanji, [8, 10, 10, 12]],
            'auto' => [Mode::Auto, [0, 0, 0, 0]],
        ];
    }
}
