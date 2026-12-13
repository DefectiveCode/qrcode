<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidColor;

readonly class Color implements Paint
{
    public function __construct(public int $red, public int $green, public int $blue, public int $alpha = 255)
    {
        if (collect([$red, $green, $blue, $alpha])->contains(fn (int $channel) => $channel < 0 || $channel > 255)) {
            throw InvalidColor::for($this);
        }
    }

    public static function hex(string $hex): self
    {
        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})\z/i', $hex, $matches) !== 1) {
            throw InvalidColor::hex($hex);
        }

        $digits = strlen($matches[1]) === 3 ? implode(array_map(fn (string $digit) => $digit.$digit, str_split($matches[1]))) : $matches[1];

        return new self(...array_map(fn (string $channel) => intval($channel, 16), str_split($digits, 2)));
    }

    public static function black(): self
    {
        return new self(0, 0, 0);
    }

    public static function white(): self
    {
        return new self(255, 255, 255);
    }

    public static function linear(float $channel): float
    {
        return $channel / 255 <= 0.04045 ? $channel / 255 / 12.92 : (($channel / 255 + 0.055) / 1.055) ** 2.4;
    }

    public static function luminance(float $red, float $green, float $blue): float
    {
        return 0.2126 * self::linear($red) + 0.7152 * self::linear($green) + 0.0722 * self::linear($blue);
    }

    public static function ratio(float $lighter, float $darker): float
    {
        return ($lighter + 0.05) / ($darker + 0.05);
    }

    public function over(Color $under): self
    {
        return new self(...array_map(
            fn (int $channel, int $below) => (int) round(($channel * $this->alpha + $below * (255 - $this->alpha)) / 255),
            [$this->red, $this->green, $this->blue],
            [$under->red, $under->green, $under->blue],
        ));
    }

    /**
     * @return list<Color>
     */
    public function colors(): array
    {
        return [$this];
    }
}
