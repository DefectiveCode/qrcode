<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\EncodeOptions;

class DataTooLong extends InvalidArgumentException
{
    public static function for(string $data, EncodeOptions $options): self
    {
        return new self(sprintf('The data (%d bytes) is too long to encode at %s error correction.', strlen($data), $options->errorCorrection->name));
    }
}
