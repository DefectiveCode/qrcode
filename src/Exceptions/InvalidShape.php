<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Exceptions;

use InvalidArgumentException;

class InvalidShape extends InvalidArgumentException
{
    public static function for(string $parameter, float $value, float $maximum): self
    {
        return new self(sprintf('The shape %s must be greater than 0 and at most %s (%G).', $parameter, $maximum, $value));
    }
}
