<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use Closure;

readonly class Move implements Operation
{
    public function __construct(public float $x, public float $y, public bool $joins = false) {}

    public function map(Closure $point): self
    {
        return new self(...[...$point($this->x, $this->y), $this->joins]);
    }
}
