<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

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
        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $hex, $matches) !== 1) {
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

    /**
     * @return list<Color>
     */
    public function colors(): array
    {
        return [$this];
    }
}
