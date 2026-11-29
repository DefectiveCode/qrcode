<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

readonly class Run
{
    public function __construct(public int $x, public int $y, public int $length, public Direction $direction = Direction::Horizontal) {}
}
