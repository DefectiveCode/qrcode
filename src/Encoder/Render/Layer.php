<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

readonly class Layer
{
    public function __construct(public Path $path, public Paint $paint) {}
}
