<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

readonly class Style
{
    public function __construct(
        public int $size = 300,
        public int $margin = 4,
        public ModuleShape $module = new SquareModule,
        public EyeShape $eye = new SquareEye,
        public Fill $fill = new Fill,
    ) {}
}
