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
}
