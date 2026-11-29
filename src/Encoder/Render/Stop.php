<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

readonly class Stop
{
    public function __construct(public float $offset, public Color $color) {}
}
