<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Shared\ModuleType;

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
        return new self('The SVG logo must be well-formed XML with an svg root element.');
    }

    public static function size(): self
    {
        return new self('The SVG logo needs a viewBox or a width and height above 0.');
    }

    public static function overlaps(ModuleType $type): self
    {
        return new self(sprintf('The logo knock-out covers %s modules, which error correction cannot restore. Use a smaller logo scale or padding, or encode at a higher version.', $type->name));
    }

    public static function percentage(): self
    {
        return new self('$percentage must be less than 1');
    }
}
