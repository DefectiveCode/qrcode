<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

readonly class Canvas
{
    /**
     * @param  array<int, Layer>  $layers
     */
    public function __construct(public int $size, public int $extent, public Color $background, public array $layers) {}
}
