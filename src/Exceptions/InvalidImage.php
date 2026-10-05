<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidImage extends InvalidArgumentException
{
    public static function format(string $bytes): self
    {
        return new self(sprintf('The image must be PNG, JPEG, GIF or WebP (%s).', bin2hex(substr($bytes, 0, 8))));
    }

    public static function size(int $width, int $height, int $maximum): self
    {
        return new self(sprintf('The image must be from 1 to %d pixels on each side (%d x %d).', $maximum, $width, $height));
    }

    public static function unreadable(string $source): self
    {
        return new self(sprintf('The image cannot be decoded (%s).', $source));
    }

    public static function contrast(float $contrast): self
    {
        return new self(sprintf('The image contrast must be from 3 to 21 (%g).', $contrast));
    }

    public static function scale(float $scale): self
    {
        return new self(sprintf('The image scale must be above 0 and at most 1 (%g).', $scale));
    }

    public static function position(float $x, float $y): self
    {
        return new self(sprintf('The image position must be from 0 to 1 on each axis (%g, %g).', $x, $y));
    }
}
