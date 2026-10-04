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

    public static function black(): self
    {
        return new self(0, 0, 0);
    }

    public static function white(): self
    {
        return new self(255, 255, 255);
    }
}
