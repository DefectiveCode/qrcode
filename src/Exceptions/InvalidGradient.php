<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Encoder\Render\Stop;
use DefectiveCode\QrCode\Encoder\Render\Gradient;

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
        return new self(sprintf('A radial gradient needs a centre within 1000 of the box and a radius from 0.001 to 10000 (%g, %g, %g).', $centerX, $centerY, $radius));
    }

    public static function type(string $type): self
    {
        return new self(sprintf('The gradient type must be vertical, horizontal, diagonal, inverse_diagonal or radial (%s).', $type));
    }
}
