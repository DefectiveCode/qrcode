<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Closure;

readonly class Curve implements Operation
{
    public function __construct(
        public float $x1,
        public float $y1,
        public float $x2,
        public float $y2,
        public float $x,
        public float $y,
    ) {}

    public function map(Closure $point): self
    {
        return new self(...$point($this->x1, $this->y1), ...$point($this->x2, $this->y2), ...$point($this->x, $this->y));
    }
}
