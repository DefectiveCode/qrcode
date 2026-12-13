<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use ReflectionClass;
use InvalidArgumentException;
use DefectiveCode\QrCode\Shared\ModuleType;
use DefectiveCode\QrCode\DataTypes\DataType;

class InvalidLogo extends InvalidArgumentException
{
    public static function bounds(float $scale, int $padding): self
    {
        return new self(sprintf('The logo scale must be above 0 and at most 1, and its padding from 0 to 4 modules (%g, %d).', $scale, $padding));
    }

    public static function declaration(): self
    {
        return new self('The SVG logo must not contain a DOCTYPE or ENTITY declaration.');
    }

    public static function svg(): self
    {
        return new self('The SVG logo must be well-formed XML of at most 16 MiB with an svg root element in the http://www.w3.org/2000/svg namespace.');
    }

    public static function size(): self
    {
        return new self('The SVG logo needs a viewBox of four finite numbers, or a width and height in pixels, each above 0.');
    }

    public static function box(float $width, float $height): self
    {
        return new self(sprintf('The logo must be at least 0.01 modules on each side (%g x %g). Use a larger scale or a less extreme aspect ratio.', $width, $height));
    }

    public static function overlaps(ModuleType $type): self
    {
        return new self(sprintf('The logo knock-out covers %s modules, which error correction cannot restore. Use a smaller logo scale or padding, or encode at a higher version.', $type->name));
    }

    public static function percentage(): self
    {
        return new self('$percentage must be less than 1');
    }

    /**
     * @param  class-string<DataType>  $type
     */
    public static function required(string $type): self
    {
        return new self(sprintf('The %s data type requires its own logo, so it cannot be combined with merge() or mergeString().', (new ReflectionClass($type))->getShortName()));
    }
}
