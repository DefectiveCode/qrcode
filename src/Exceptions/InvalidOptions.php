<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;
use DefectiveCode\QrCode\Encoder\EncodeOptions;

class InvalidOptions extends InvalidArgumentException
{
    public static function for(EncodeOptions $options): self
    {
        return new self(sprintf('The encode options are invalid (version: %s, eci: %s).', $options->version ?? 'auto', $options->eci ?? 'none'));
    }

    public static function dataType(string $name): self
    {
        return new self(sprintf('The data type "%s" needs a lowercase alphanumeric name starting with a letter and a class extending DataType.', $name));
    }

    public static function typeLogo(string $key): self
    {
        return new self(sprintf('The type logo override "%s" needs a lowercase type name (or crypto.<currency>) and a Logo, an image path or false.', $key));
    }

    public static function errorCorrection(string $errorCorrection): self
    {
        return new self(sprintf('The error correction must be L, M, Q or H (%s).', $errorCorrection));
    }
}
