<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

readonly class Neighbors
{
    public function __construct(
        public bool $north,
        public bool $east,
        public bool $south,
        public bool $west,
        public bool $northEast,
        public bool $southEast,
        public bool $southWest,
        public bool $northWest,
    ) {}
}
