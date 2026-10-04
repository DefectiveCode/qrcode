<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidOptions extends InvalidArgumentException
{
    public static function for(?int $version, ?int $eci): self
    {
        return new self(sprintf('The encode options are invalid (version: %s, eci: %s).', $version ?? 'auto', $eci ?? 'none'));
    }
}
