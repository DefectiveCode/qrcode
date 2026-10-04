<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Render;

use DefectiveCode\QrCode\Render\Style;
use DefectiveCode\QrCode\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\InvalidStyle;

class StyleTest extends TestCase
{
    #[DataProvider('invalid')]
    public function testItRejectsASizeOrMarginOutOfRange(int $size, int $margin): void
    {
        $this->expectException(InvalidStyle::class);
        $this->expectExceptionMessage("The style size must be at least 1 and the margin at least 0 ({$size}, {$margin}).");

        new Style(size: $size, margin: $margin);
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function invalid(): array
    {
        return ['size 0' => [0, 4], 'margin -1' => [300, -1]];
    }
}
