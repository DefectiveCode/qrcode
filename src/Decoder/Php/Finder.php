<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder\Php;

readonly class Finder
{
    public function __construct(public float $x, public float $y, public float $module, public int $count = 1) {}

    public function near(self $other): bool
    {
        return abs($this->x - $other->x) <= $this->module && abs($this->y - $other->y) <= $this->module && abs($this->module - $other->module) <= max(1, $this->module / 2);
    }

    public function merged(self $other): self
    {
        $count = $this->count + $other->count;

        return new self(
            ($this->x * $this->count + $other->x * $other->count) / $count,
            ($this->y * $this->count + $other->y * $other->count) / $count,
            ($this->module * $this->count + $other->module * $other->count) / $count,
            $count,
        );
    }

    public function distance(self $other): float
    {
        return hypot($this->x - $other->x, $this->y - $other->y);
    }
}
