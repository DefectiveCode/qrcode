<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

readonly class Fill
{
    public function __construct(
        public Paint $foreground = new Color(0, 0, 0),
        public Color $background = new Color(255, 255, 255),
    ) {}
}
