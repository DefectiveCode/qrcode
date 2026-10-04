<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Render;

use InvalidArgumentException;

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
        public EyeShape $eye = new SquareEye,
        public Fill $fill = new Fill,
    ) {
        if ($size < 1 || $margin < 0) {
            throw new InvalidArgumentException(sprintf('The style size must be at least 1 and the margin at least 0 (%d, %d).', $size, $margin));
        }

        $this->size = $size;
        $this->margin = $margin;
    }
}
