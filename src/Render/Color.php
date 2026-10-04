<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use InvalidArgumentException;

readonly class Color implements Paint
{
    public function __construct(public int $red, public int $green, public int $blue, public int $alpha = 255)
    {
        if (collect([$red, $green, $blue, $alpha])->contains(fn (int $channel) => $channel < 0 || $channel > 255)) {
            throw new InvalidArgumentException(sprintf('The color channels must be between 0 and 255 (%d, %d, %d, %d).', $red, $green, $blue, $alpha));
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
