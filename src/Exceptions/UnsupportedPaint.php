<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Encoder\Render\Paint;

class UnsupportedPaint extends InvalidArgumentException
{
    public static function for(Paint $paint): self
    {
        return new self(sprintf('The %s paint is not supported by this backend.', $paint::class));
    }

    public static function vips(): self
    {
        return new self('SVG logos render on GD, Imagick and EPS only through jcupitt/vips with libvips and ffi.enable=1. Install it, or use a raster logo.');
    }
}
