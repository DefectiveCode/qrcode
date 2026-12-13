<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidStyle extends InvalidArgumentException
{
    public static function for(int $size, int $margin): self
    {
        return new self(sprintf('The style size must be at least 1 and the margin at least 0 (%d, %d).', $size, $margin));
    }

    /**
     * @param  list<string>  $names
     */
    public static function module(string $style, array $names): self
    {
        return new self(sprintf('$style must be %s. %s is not a valid.', collect($names)->join(', ', ', or '), $style));
    }

    public static function moduleSize(float $size): self
    {
        return new self(sprintf('$size must be between 0 and 1.  %s is not valid.', $size));
    }

    /**
     * @param  list<string>  $names
     */
    public static function eye(string $style, array $names): self
    {
        return new self(sprintf('$style must be %s. %s is not a valid eye style.', collect($names)->join(', ', ' or '), $style));
    }

    public static function halftoneEye(): self
    {
        return new self('An eye paint cannot use the Halftone image style. Use a color, a gradient, or the Texture or Mosaic image style.');
    }

    public static function eyeNumber(int $eyeNumber): self
    {
        return new self(sprintf('$eyeNumber must be 0, 1, or 2.  %d is not valid.', $eyeNumber));
    }
}
