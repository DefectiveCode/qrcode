<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Decoder;

readonly class Corners
{
    public function __construct(
        public Point $topLeft,
        public Point $topRight,
        public Point $bottomRight,
        public Point $bottomLeft,
    ) {}
}
