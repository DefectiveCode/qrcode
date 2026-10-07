<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use RuntimeException;

class CodeNotFound extends RuntimeException
{
    public static function in(): self
    {
        return new self('No QR code was found in the image.');
    }
}
