<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidGradient;

readonly class RadialGradient extends Gradient
{
    protected const float MAX_CENTRE = 1000.0;

    protected const float MIN_RADIUS = 0.001;

    protected const float WIDEST = 1_000_000.0;

    /**
     * @param  list<Stop>  $stops
     */
    public function __construct(
        array $stops,
        public float $centreX = 0.5,
        public float $centreY = 0.5,
        public float $radius = 0.5,
        Space $space = Space::Symbol,
    ) {
        parent::__construct($stops, $space);

        if (! (abs($this->centreX) <= self::MAX_CENTRE && abs($this->centreY) <= self::MAX_CENTRE && $this->radius >= self::MIN_RADIUS && is_finite($this->radius * self::WIDEST))) {
            throw InvalidGradient::circle($this->centreX, $this->centreY, $this->radius);
        }
    }
}
