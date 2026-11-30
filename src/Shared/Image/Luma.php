<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Shared\Image;

readonly class Luma
{
    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    public function __construct(
        public int $width,
        public int $height,
        public string $pixels,
        public float $scale,
        public float $scaleY = 1.0,
    ) {}
}
