<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use RuntimeException;

class NoRasterEngine extends RuntimeException
{
    public static function available(): self
    {
        return new self('No PNG engine is installed; install ext-gd, ext-imagick or jcupitt/vips with ffi.enable=1.');
    }
}
