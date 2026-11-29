<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class RoundedBall implements EyeBall
{
    public function __construct(protected float $radius = 1)
    {
        if (! ($radius > 0 && $radius <= 1.5)) {
            throw InvalidShape::for('radius', $radius, 1.5);
        }
    }

    public function path(): Path
    {
        return (new Path)->roundedRectangle(2, 2, 3, 3, $this->radius, $this->radius, $this->radius, $this->radius);
    }
}
