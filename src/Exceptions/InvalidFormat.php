<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidFormat extends InvalidArgumentException
{
    public static function for(string $option, int $value, int $min, int $max): self
    {
        return new self(sprintf('The format %s must be from %d to %d (%d).', $option, $min, $max, $value));
    }
}
