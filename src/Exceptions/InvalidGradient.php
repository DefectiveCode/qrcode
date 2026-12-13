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

    public static function circle(float $centreX, float $centreY, float $radius): self
    {
        return new self(sprintf('A radial gradient needs a centre within 1000 of the box and a finite radius of at least 0.001 (%g, %g, %g).', $centreX, $centreY, $radius));
    }

    public static function epsRadius(float $radius, float $maximum): self
    {
        return new self(sprintf('EPS draws a radial gradient with a radius of at most %g (%g). Use a smaller radius or another format.', $maximum, $radius));
    }

    public static function type(string $type): self
    {
        return new self(sprintf('The gradient type must be vertical, horizontal, diagonal, inverse_diagonal or radial (%s).', $type));
    }
}
