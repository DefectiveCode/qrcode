<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Encoder\Render\Color;

class InvalidColor extends InvalidArgumentException
{
    public static function for(Color $color): self
    {
        return new self(sprintf('The color channels must be between 0 and 255 (%d, %d, %d, %d).', $color->red, $color->green, $color->blue, $color->alpha));
    }

    public static function hex(string $hex): self
    {
        return new self(sprintf('The hex color must be #rgb, #rrggbb or #rrggbbaa (%s).', $hex));
    }

    public static function alpha(int $alpha): self
    {
        return new self(sprintf('The alpha must be from 0 to 100 (%d).', $alpha));
    }
}
