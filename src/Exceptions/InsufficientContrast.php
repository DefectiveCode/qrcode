<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Encoder\Render\Color;

class InsufficientContrast extends InvalidArgumentException
{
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
