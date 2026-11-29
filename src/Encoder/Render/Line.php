<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Closure;

readonly class Line implements Operation
{
    public function __construct(public float $x, public float $y) {}

    public function map(Closure $point): self
    {
        return new self(...$point($this->x, $this->y));
    }
}
