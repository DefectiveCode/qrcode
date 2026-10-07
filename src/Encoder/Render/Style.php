<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Encoder\Render;

use DefectiveCode\QrCode\Exceptions\InvalidStyle;

readonly class Style
{
    /** @var int<1, max> */
    public int $size;

    /** @var int<0, max> */
    public int $margin;

    public function __construct(
        int $size = 300,
        int $margin = 4,
        public ModuleShape $module = new SquareModule,
        public EyeShape $eye = new Eye,
        public Fill $fill = new Fill,
        public ?Logo $logo = null,
        public bool $ignoreScanLimits = false,
        public bool $mandatedLogo = false,
    ) {
        if ($size < 1 || $margin < 0) {
            throw InvalidStyle::for($size, $margin);
        }

        $this->size = $size;
        $this->margin = $margin;
    }
}
