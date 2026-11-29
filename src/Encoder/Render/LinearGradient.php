<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidGradient;

readonly class LinearGradient extends Gradient
{
    /**
     * @param  list<Stop>  $stops
     */
    public function __construct(array $stops, public float $angle = 0.0, Space $space = Space::Symbol)
    {
        parent::__construct($stops, $space);

        if (! is_finite($this->angle)) {
            throw InvalidGradient::angle($this->angle);
        }
    }

    /**
     * @return array{float, float, float}
     */
    public function axis(float $width, float $height): array
    {
        $cos = cos(deg2rad($this->angle));
        $sin = sin(deg2rad($this->angle));
        $spread = abs($cos) + abs($sin);
        $length = $spread / hypot($cos / $width, $sin / $height);

        return [$length, $cos / $width / $spread * $length, $sin / $height / $spread * $length];
    }
}
