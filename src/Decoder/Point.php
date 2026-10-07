<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

readonly class Point
{
    public function __construct(
        public int $x,
        public int $y,
    ) {}
}
