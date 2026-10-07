<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class RoundedFrame implements EyeFrame
{
    public function __construct(protected float $radius = 2)
    {
        if (! ($radius > 0 && $radius <= 3.5)) {
            throw InvalidShape::for('radius', $radius, 3.5);
        }
    }

    public function path(): Path
    {
        $inner = max($this->radius - 1, 0);

        return (new Path)
            ->roundedRectangle(0, 0, 7, 7, $this->radius, $this->radius, $this->radius, $this->radius)
            ->roundedRectangle(1, 1, 5, 5, $inner, $inner, $inner, $inner, clockwise: false);
    }
}
