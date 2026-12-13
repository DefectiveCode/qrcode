<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use Throwable;
use ReflectionClass;
use RuntimeException;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;

class UnsupportedFormat extends RuntimeException
{
    public static function on(Backend $backend, Format $format, ?Throwable $previous = null): self
    {
        return new self(sprintf("%s can't write %s on this system.", (new ReflectionClass($backend))->getShortName(), strtoupper($format->name())), previous: $previous);
    }

    public static function dimensions(Format $format, int $size, int $maximum): self
    {
        return new self(sprintf('%s images are limited to %d pixels on each side (%d).', strtoupper($format->name()), $maximum, $size));
    }

    public static function memory(Format $format, int $size, int $needed, int $free): self
    {
        return new self(sprintf('Rendering this %s (%d x %d) with GD needs about %d MB and memory_limit leaves %d MB; install Imagick or libvips, render it smaller, or raise memory_limit.', strtoupper($format->name()), $size, $size, intdiv($needed, 1_048_576), intdiv(max(0, $free), 1_048_576)));
    }

    public static function imageMagick6(): self
    {
        return new self('The Imagick engine needs ImageMagick 7, and this ext-imagick is built on ImageMagick 6. ImageMagick 6 draws translucent gradients wrongly, 6.9.11 drops AVIF transparency and 6.9.12 ignores WebP quality. Upgrade ImageMagick to 7 and rebuild ext-imagick against it, or remove ext-imagick so libvips or GD render instead.');
    }

    public static function anywhere(Format $format): self
    {
        return new self(sprintf('No installed engine can write %s. Install libvips, Imagick or GD with %s support.', strtoupper($format->name()), strtoupper($format->name())));
    }
}
