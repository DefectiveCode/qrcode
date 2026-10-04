<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use DefectiveCode\QrCode\Exceptions\InvalidGradient;

readonly class LinearGradient implements Paint
{
    /**
     * @param  list<Stop>  $stops
     */
    public function __construct(public array $stops, public float $angle = 0.0, public Space $space = Space::Symbol)
    {
        if (! Stop::ascending($this->stops)) {
            throw InvalidGradient::for($this);
        }
    }

    /**
     * @return list<Color>
     */
    public function colors(): array
    {
        return array_map(fn (Stop $stop) => $stop->color, $this->stops);
    }
}
