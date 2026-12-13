<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Encoder\Render\Color;

class InsufficientContrast extends InvalidArgumentException
{
    public static function tinted(float $contrast, float $maximum): self
    {
        return new self(sprintf('A tinted or Halftone image paint reaches a contrast ratio of at most %2$g:1, because its light pixels may be as dark as the light floor (%1$g given). Lower the contrast or turn tint off.', $contrast, $maximum));
    }

    public static function luma(Color $background, int $gap): self
    {
        return new self(sprintf('An image paint needs a background at least %d BT.601 luma above black (%d, %d, %d).', $gap, $background->red, $background->green, $background->blue));
    }

    public static function for(Color $color, Color $background, float $ratio = 3): self
    {
        return new self(sprintf(
            'Every foreground, frame and ball color must be darker than the background with a contrast ratio of at least %g:1 (%d, %d, %d, %d on %d, %d, %d, %d).',
            $ratio,
            $color->red,
            $color->green,
            $color->blue,
            $color->alpha,
            $background->red,
            $background->green,
            $background->blue,
            $background->alpha,
        ));
    }
}
