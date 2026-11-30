<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidImage extends InvalidArgumentException
{
    public const int FORMAT = 1;

    public const int MEMORY = 2;

    public static function format(): self
    {
        return new self('The image must be a raster image that an installed image engine can read.', self::FORMAT);
    }

    public static function size(int $width, int $height, int $maximum): self
    {
        return new self(sprintf('The image must be from 1 to %d pixels on each side (%d x %d).', $maximum, $width, $height));
    }

    public static function memory(int $width, int $height, int $needed, int $free): self
    {
        return new self(sprintf('Reading this image (%d x %d) needs about %d MB and memory_limit leaves %d MB; raise memory_limit.', $width, $height, intdiv($needed, 1_048_576), intdiv(max(0, $free), 1_048_576)), self::MEMORY);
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
        return new self(sprintf('The image URL must be http or https on a public address and answer 2xx with at most 16 MiB within 5 seconds (host: %s).', parse_url($url, PHP_URL_HOST) ?: 'none'));
    }

    public static function client(): self
    {
        return new self('Merging a URL needs Symfony HttpClient: composer require symfony/http-client symfony/http-foundation.');
    }
}
