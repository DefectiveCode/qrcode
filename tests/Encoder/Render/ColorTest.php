<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Encoder\Render;

use DefectiveCode\QrCode\Tests\TestCase;
use DefectiveCode\QrCode\Encoder\Render\Color;
use PHPUnit\Framework\Attributes\DataProvider;
use DefectiveCode\QrCode\Exceptions\InvalidColor;

class ColorTest extends TestCase
{
    public function testItRejectsChannelsOutsideTheByteRange(): void
    {
        $this->expectException(InvalidColor::class);

        new Color(0, 256, 0);
    }

    #[DataProvider('hexes')]
    public function testItParsesHex(string $hex, Color $expected): void
    {
        $this->assertEquals($expected, Color::hex($hex));
    }

    /**
     * @return array<string, array{string, Color}>
     */
    public static function hexes(): array
    {
        return [
            '#rgb' => ['#1Af', new Color(0x11, 0xAA, 0xFF)],
            '#rrggbb' => ['#1e3A8a', new Color(0x1E, 0x3A, 0x8A)],
            '#rrggbbaa' => ['#1E3A8A80', new Color(0x1E, 0x3A, 0x8A, 0x80)],
        ];
    }

    #[DataProvider('invalidHexes')]
    public function testItRejectsInvalidHex(string $hex): void
    {
        $this->expectException(InvalidColor::class);
        $this->expectExceptionMessage("The hex color must be #rgb, #rrggbb or #rrggbbaa ({$hex}).");

        Color::hex($hex);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidHexes(): array
    {
        return [
            'no hash' => ['1e3a8a'],
            'four digits' => ['#1e3a'],
            'non-hex digit' => ['#1e3a8g'],
            'too long' => ['#1e3a8a801'],
        ];
    }
}
