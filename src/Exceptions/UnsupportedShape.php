<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Render\ModuleShape;

class UnsupportedShape extends InvalidArgumentException
{
    public static function for(): self
    {
        return new self("GD can't draw this path; use the Imagick or libvips engine.");
    }

    public static function halftoneShape(ModuleShape $shape): self
    {
        return new self(sprintf('The Halftone image style needs SquareModule (%s given).', $shape::class));
    }

    public static function halftoneVersion(int $version, int $cap): self
    {
        return new self(sprintf('The Halftone image style scans up to version %d (version %d given).', $cap, $version));
    }
}
