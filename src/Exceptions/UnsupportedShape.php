<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Render\Path;

class UnsupportedShape extends InvalidArgumentException
{
    public static function for(Path $path): self
    {
        return new self("GD can't draw this path; use the Imagick or libvips engine");
    }
}
