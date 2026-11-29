<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidGradient;

readonly class RadialGradient extends Gradient
{
    protected const float MAX_CENTER = 1000.0;

    protected const float MIN_RADIUS = 0.001;

    protected const float MAX_RADIUS = 10000.0;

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

        if (! (abs($this->centerX) <= self::MAX_CENTER && abs($this->centerY) <= self::MAX_CENTER && $this->radius >= self::MIN_RADIUS && $this->radius <= self::MAX_RADIUS)) {
            throw InvalidGradient::circle($this->centerX, $this->centerY, $this->radius);
        }
    }
}
