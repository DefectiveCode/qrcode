<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidShape;

class LeafModule extends ClassyModule
{
    public function __construct(protected float $radius = 1.0)
    {
        if (! ($radius >= 0.5 && $radius <= 1)) {
            throw InvalidShape::between('radius', $radius, 0.5, 1);
        }
    }

    /**
     * @return array<int, Quadrant>
     */
    protected function quadrants(Neighbors $around): array
    {
        return [];
    }
}
