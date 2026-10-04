<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Exceptions\InvalidGradient;

readonly class RadialGradient extends Gradient
{
    /**
     * @param  list<Stop>  $stops
     */
    public function __construct(
        array $stops,
        public float $centerX = 0.5,
        public float $centerY = 0.5,
        public float $radius = 0.5,
        Space $space = Space::Symbol,
    ) {
        parent::__construct($stops, $space);

        if (! (is_finite($this->centerX) && is_finite($this->centerY) && $this->radius > 0 && is_finite($this->radius))) {
            throw InvalidGradient::circle($this->centerX, $this->centerY, $this->radius);
        }
    }
}
