<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use ReflectionClass;
use InvalidArgumentException;
use DefectiveCode\QrCode\Encoder\Render\Format;
use DefectiveCode\QrCode\Encoder\Render\Backend\Backend;

class UnsupportedFormat extends InvalidArgumentException
{
    public static function on(Backend $backend, Format $format): self
    {
        return new self(sprintf("%s can't write %s on this system.", (new ReflectionClass($backend))->getShortName(), strtoupper($format->name())));
    }

    public static function anywhere(Format $format): self
    {
        return new self(sprintf('No installed engine can write %s. Install libvips, Imagick or GD with %s support.', strtoupper($format->name()), strtoupper($format->name())));
    }
}
