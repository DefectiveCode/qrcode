<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidImage extends InvalidArgumentException
{
    public static function format(): self
    {
        return new self('The image must be a raster image that an installed image engine can read.');
    }

    public static function size(int $width, int $height, int $maximum): self
    {
        return new self(sprintf('The image must be from 1 to %d pixels on each side (%d x %d).', $maximum, $width, $height));
    }

    public static function memory(int $width, int $height, int $needed, int $free): self
    {
        return new self(sprintf('GD needs about %d MB to read this image (%d x %d) and memory_limit leaves %d MB; install Imagick or enable FFI, or raise memory_limit.', intdiv($needed, 1_048_576), $width, $height, intdiv(max(0, $free), 1_048_576)));
    }

    public static function unreadable(): self
    {
        return new self('The image cannot be read.');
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

    public static function remote(string $url): self
    {
        return new self(sprintf('The image URL must be http or https on a public address and answer 2xx with at most 16 MiB, without redirects (%s).', $url));
    }
}
