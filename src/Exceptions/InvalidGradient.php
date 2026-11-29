<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Render\Stop;
use DefectiveCode\QrCode\Render\Gradient;

class InvalidGradient extends InvalidArgumentException
{
    public static function for(Gradient $gradient): self
    {
        return new self(sprintf(
            'A gradient needs at least 2 stops with offsets from 0 to 1 in ascending order (%s).',
            collect($gradient->stops)->map(fn (Stop $stop) => sprintf('%g', $stop->offset))->implode(', '),
        ));
    }

    public static function angle(float $angle): self
    {
        return new self(sprintf('A linear gradient needs a finite angle (%g).', $angle));
    }

    public static function circle(float $centerX, float $centerY, float $radius): self
    {
        return new self(sprintf('A radial gradient needs a centre within 1000 of the box and a finite radius of at least 0.001 (%g, %g, %g).', $centerX, $centerY, $radius));
    }
}
